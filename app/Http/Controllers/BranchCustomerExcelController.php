<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BranchCustomerExcelController extends Controller
{
    private const MAX_ERROR_DETAILS = 100;

    private const HEADERS = [
        'SERVICE_ID',
        'ORDER_ID',
        'BRANCH',
        'CLUSTER',
        'CITY',
        'STO',
        'AGENCY',
        'TEAM_LEADER',
        'KODE_SF',
        'NAMA_SF',
        'NAMA_PELANGGAN',
        'NO_HP_UTAMA',
        'ALAMAT_PEMASANGAN',
        'PAKET',
        'HARGA_PAKET',
        'BIAYA_PASANG',
        'TANGGAL_PS',
        'TANGGAL MULAI BAYAR TAGIHAN',
    ];

    public function importForm(): View
    {
        return view('branch.customers.import', [
            'headers' => self::HEADERS,
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Pelanggan');

        foreach (self::HEADERS as $index => $header) {
            $colLetter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($colLetter . '1', $header);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count(self::HEADERS));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'],
            ],
        ]);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'template_import_pelanggan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
            'duplicate_mode' => ['nullable', 'in:skip,update'],
        ], [
            'file.required' => 'Silakan pilih file Excel terlebih dahulu.',
            'file.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $user = $request->user();
        $branchId = $user->branch_id;
        abort_if(!$branchId, 403, 'Akun Anda tidak terhubung dengan cabang manapun.');

        $branchNameRaw = (string) ($user->branch?->name ?? '');
        $branchKeyNormalized = $this->normalizeBranchComparison($branchNameRaw);
        $duplicateMode = (string) $request->input('duplicate_mode', 'skip');
        $hasAgencyBranchCol = Schema::hasTable('agencies') && Schema::hasColumn('agencies', 'branch_id');

        $spreadsheet = $this->loadSpreadsheet($request->file('file'));
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();
        $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        if ($highestRow < 2) {
            return back()->withErrors(['file' => 'File Excel kosong atau tidak memiliki baris data.']);
        }

        // Cari baris header secara otomatis (cek baris 1 sampai maksimal baris 15)
        $headerRow = null;
        $headerMap = [];
        $scanLimit = min($highestRow, 15);

        for ($r = 1; $r <= $scanLimit; $r++) {
            $tempMap = [];
            for ($col = 1; $col <= $highestColIndex; $col++) {
                $colLetter = Coordinate::stringFromColumnIndex($col);
                $rawVal = (string) $sheet->getCell($colLetter . $r)->getFormattedValue();
                $normalized = $this->normalizeHeader($rawVal);
                if ($normalized !== '') {
                    $tempMap[$normalized] = $col;
                }
            }

            if (isset($tempMap['SERVICE_ID']) || isset($tempMap['ORDER_ID'])) {
                $headerRow = $r;
                $headerMap = $tempMap;
                break;
            }
        }

        if ($headerRow === null) {
            return back()->withErrors([
                'file' => "Header 'SERVICE_ID' dan 'ORDER_ID' tidak ditemukan pada 15 baris pertama file. Pastikan nama kolom sesuai template.",
            ]);
        }

        foreach (['SERVICE_ID', 'ORDER_ID', 'NAMA_PELANGGAN'] as $requiredHeader) {
            if (!isset($headerMap[$requiredHeader])) {
                return back()->withErrors([
                    'file' => "Kolom wajib '{$requiredHeader}' tidak ditemukan pada baris header (baris ke-{$headerRow}).",
                ]);
            }
        }

        // Muat seluruh Agency & Sales agar bentrok lintas cabang / UNIQUE terdeteksi sebelum insert
        $agencies = Agency::all()
            ->keyBy(fn ($a) => $this->normalizeLookupKey($a->name));

        $allSales = Sale::all();
        $salesByCode = $allSales->keyBy(fn ($s) => strtoupper(trim($s->kode_sf)));
        $salesByName = $allSales->keyBy(fn ($s) => $this->normalizeLookupKey($s->nama_sf));

        $importedCount = 0;
        $updatedCount = 0;
        $duplicateCount = 0;
        $newSalesCount = 0;
        $newAgenciesCount = 0;
        $rowErrors = [];

        $addError = function (int $row, string $serviceId, string $orderId, string $reason) use (&$rowErrors): void {
            $rowErrors[] = [
                'row' => $row,
                'service_id' => $serviceId !== '' ? $serviceId : '-',
                'order_id' => $orderId !== '' ? $orderId : '-',
                'reason' => $reason,
            ];
        };

        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
            $getVal = function (string $headerName) use ($sheet, $headerMap, $row): string {
                if (!isset($headerMap[$headerName])) {
                    return '';
                }
                $colLetter = Coordinate::stringFromColumnIndex($headerMap[$headerName]);
                $val = (string) $sheet->getCell($colLetter . $row)->getFormattedValue();
                return trim(str_replace("\xC2\xA0", ' ', $val));
            };

            // Jaga SERVICE_ID jika Excel memformatnya sebagai notasi ilmiah (mis. 1.11732E+11)
            $serviceIdText = $getVal('SERVICE_ID');
            if (isset($headerMap['SERVICE_ID']) && preg_match('/[eE]\+/', $serviceIdText) === 1) {
                $sidColLetter = Coordinate::stringFromColumnIndex($headerMap['SERVICE_ID']);
                $rawSid = $sheet->getCell($sidColLetter . $row)->getValue();
                if (is_numeric($rawSid)) {
                    $serviceIdText = sprintf('%.0f', (float) $rawSid);
                }
            }

            $serviceIdRaw = preg_replace('/\D/', '', $serviceIdText) ?? '';
            $orderId = $getVal('ORDER_ID');
            $namaPelanggan = $getVal('NAMA_PELANGGAN');

            if ($serviceIdRaw === '' && $orderId === '' && $namaPelanggan === '') {
                continue;
            }

            if ($serviceIdRaw === '' || $orderId === '' || $namaPelanggan === '') {
                $addError($row, $serviceIdRaw, $orderId, 'SERVICE_ID, ORDER_ID, dan NAMA_PELANGGAN wajib diisi.');
                continue;
            }

            if (strlen($serviceIdRaw) > 19) {
                $addError($row, $serviceIdRaw, $orderId, 'SERVICE_ID melebihi batas digit yang diizinkan (maksimal 19 digit).');
                continue;
            }

            // Validasi BRANCH fleksibel (mengabaikan awalan "Branch", "Witel", atau "Cabang")
            $rawBranch = $getVal('BRANCH');
            $excelBranchKey = $this->normalizeBranchComparison($rawBranch);
            if (
                $excelBranchKey !== '' &&
                $branchKeyNormalized !== '' &&
                !str_contains($excelBranchKey, $branchKeyNormalized) &&
                !str_contains($branchKeyNormalized, $excelBranchKey)
            ) {
                $addError($row, $serviceIdRaw, $orderId, "Branch '{$rawBranch}' tidak sesuai dengan cabang Anda ({$branchNameRaw}).");
                continue;
            }

            $rawAgencyName = trim(preg_replace('/\s+/', ' ', $getVal('AGENCY')) ?? '');
            $agencyKey = $this->normalizeLookupKey($rawAgencyName);
            $excelKodeSf = strtoupper($getVal('KODE_SF'));
            $excelNamaSf = $getVal('NAMA_SF');

            $noHp = preg_replace('/[^0-9+]/', '', $getVal('NO_HP_UTAMA')) ?? '';
            if ($noHp !== '' && str_starts_with($noHp, '8')) {
                $noHp = '0' . $noHp;
            }

            $lengthError = $this->validateRowLengths([
                ['label' => 'ORDER_ID', 'value' => $orderId, 'max' => 50],
                ['label' => 'NAMA_PELANGGAN', 'value' => $namaPelanggan, 'max' => 150],
                ['label' => 'NO_HP_UTAMA', 'value' => $noHp, 'max' => 20],
                ['label' => 'AGENCY', 'value' => $rawAgencyName, 'max' => 100],
                ['label' => 'CLUSTER', 'value' => $getVal('CLUSTER'), 'max' => 100],
                ['label' => 'CITY', 'value' => $getVal('CITY'), 'max' => 100],
                ['label' => 'STO', 'value' => $getVal('STO'), 'max' => 50],
                ['label' => 'TEAM_LEADER', 'value' => $getVal('TEAM_LEADER'), 'max' => 100],
                ['label' => 'KODE_SF', 'value' => $excelKodeSf, 'max' => 50],
                ['label' => 'NAMA_SF', 'value' => $excelNamaSf, 'max' => 100],
                ['label' => 'PAKET', 'value' => $getVal('PAKET'), 'max' => 150],
            ]);

            if ($lengthError !== null) {
                $addError($row, $serviceIdRaw, $orderId, $lengthError);
                continue;
            }

            $existingCustomer = null;
            if ($duplicateMode === 'skip') {
                $exists = Customer::where('service_id', $serviceIdRaw)
                    ->orWhere('order_id', $orderId)
                    ->exists();

                if ($exists) {
                    $duplicateCount++;
                    continue;
                }
            } else {
                $existingByService = Customer::where('service_id', $serviceIdRaw)->first();
                $existingByOrder = Customer::where('order_id', $orderId)->first();

                if ($existingByService && $existingByOrder && $existingByService->id !== $existingByOrder->id) {
                    $addError($row, $serviceIdRaw, $orderId, 'SERVICE_ID dan ORDER_ID merujuk ke dua data pelanggan yang berbeda.');
                    continue;
                }

                $existingCustomer = $existingByService ?? $existingByOrder;
                if ($existingCustomer && (int) $existingCustomer->branch_id !== (int) $branchId) {
                    $addError($row, $serviceIdRaw, $orderId, 'Data sudah terdaftar di cabang lain sehingga tidak dapat diperbarui.');
                    continue;
                }
            }

            $hargaPaket = $this->parseNumericCell($sheet, $headerMap['HARGA_PAKET'] ?? null, $row);
            $biayaPasang = $this->parseNumericCell($sheet, $headerMap['BIAYA_PASANG'] ?? null, $row);
            $tanggalPs = $this->parseExcelDate($sheet, $headerMap['TANGGAL_PS'] ?? null, $row);
            $tanggalBayar = $this->parseExcelDate($sheet, $headerMap['TANGGAL_MULAI_BAYAR_TAGIHAN'] ?? null, $row);

            $pendingAgency = null;
            $pendingAgencyKey = null;
            $pendingSale = null;
            $pendingSaleCode = null;
            $pendingSaleNameKey = null;
            $updatedSale = null;
            $isUpdate = false;

            try {
                DB::transaction(function () use (
                    $agencies,
                    $salesByCode,
                    $salesByName,
                    &$pendingAgency,
                    &$pendingAgencyKey,
                    &$pendingSale,
                    &$pendingSaleCode,
                    &$pendingSaleNameKey,
                    &$updatedSale,
                    &$isUpdate,
                    $existingCustomer,
                    $rawAgencyName,
                    $agencyKey,
                    $hasAgencyBranchCol,
                    $branchNameRaw,
                    $excelKodeSf,
                    $excelNamaSf,
                    $serviceIdRaw,
                    $orderId,
                    $branchId,
                    $getVal,
                    $namaPelanggan,
                    $noHp,
                    $hargaPaket,
                    $biayaPasang,
                    $tanggalPs,
                    $tanggalBayar,
                    $user
                ) {
                    // Validasi kepemilikan branch & auto-create Agency dengan branch_id cabang aktif
                    $agencyId = null;
                    if ($agencyKey !== '') {
                        if (isset($agencies[$agencyKey])) {
                            $matchedAgency = $agencies[$agencyKey];

                            if ($hasAgencyBranchCol) {
                                if (empty($matchedAgency->branch_id)) {
                                    throw new \RuntimeException("Agency '{$rawAgencyName}' belum dipetakan ke cabang manapun (branch_id kosong).");
                                }
                                if ((int) $matchedAgency->branch_id !== (int) $branchId) {
                                    throw new \RuntimeException("Agency '{$rawAgencyName}' terdaftar di cabang lain dan tidak boleh dipakai di cabang Anda ({$branchNameRaw}).");
                                }
                            }

                            if (!$existingCustomer && isset($matchedAgency->is_active) && !(bool) $matchedAgency->is_active) {
                                throw new \RuntimeException("Agency '{$rawAgencyName}' sedang berstatus nonaktif.");
                            }

                            $agencyId = $matchedAgency->id;
                        } else {
                            $newAgencyData = [
                                'name' => $rawAgencyName,
                                'is_active' => true,
                                'created_by' => $user->name,
                                'updated_by' => $user->name,
                            ];
                            if ($hasAgencyBranchCol) {
                                $newAgencyData['branch_id'] = $branchId;
                            }

                            $newAgency = Agency::create($newAgencyData);
                            $agencyId = $newAgency->id;
                            $pendingAgency = $newAgency;
                            $pendingAgencyKey = $agencyKey;
                        }
                    }

                    // Auto-sync Kode SF ke tabel master sales
                    $kodeSf = null;
                    $namaSf = null;
                    if ($excelKodeSf !== '') {
                        if (isset($salesByCode[$excelKodeSf])) {
                            $sale = $salesByCode[$excelKodeSf];
                            if (
                                (int) $sale->branch_id === (int) $branchId &&
                                empty($sale->nama_sf) &&
                                $excelNamaSf !== ''
                            ) {
                                $targetNameKey = $this->normalizeLookupKey($excelNamaSf);
                                if (isset($salesByName[$targetNameKey]) && $salesByName[$targetNameKey]->id !== $sale->id) {
                                    throw new \RuntimeException("NAMA_SF '{$excelNamaSf}' sudah digunakan oleh Kode SF {$salesByName[$targetNameKey]->kode_sf}.");
                                }
                                $sale->update([
                                    'nama_sf' => $excelNamaSf,
                                    'updated_by' => $user->name,
                                ]);
                                $updatedSale = $sale;
                            }

                            $kodeSf = $sale->kode_sf;
                            $namaSf = $sale->nama_sf ?: ($excelNamaSf !== '' ? $excelNamaSf : null);
                        } else {
                            $candidateNamaSf = $excelNamaSf !== '' ? $excelNamaSf : $excelKodeSf;
                            $candidateNameKey = $this->normalizeLookupKey($candidateNamaSf);

                            if (isset($salesByName[$candidateNameKey])) {
                                $conflictSale = $salesByName[$candidateNameKey];
                                throw new \RuntimeException("NAMA_SF '{$candidateNamaSf}' sudah digunakan oleh Kode SF {$conflictSale->kode_sf}.");
                            }

                            $sale = Sale::create([
                                'kode_sf' => $excelKodeSf,
                                'nama_sf' => $candidateNamaSf,
                                'branch_id' => $branchId,
                                'created_by' => $user->name,
                                'updated_by' => $user->name,
                            ]);

                            $pendingSale = $sale;
                            $pendingSaleCode = $excelKodeSf;
                            $pendingSaleNameKey = $candidateNameKey;

                            $kodeSf = $sale->kode_sf;
                            $namaSf = $sale->nama_sf;
                        }
                    }

                    if ($existingCustomer) {
                        $isUpdate = true;
                        $existingCustomer->update([
                            'service_id' => $serviceIdRaw,
                            'order_id' => $orderId,
                            'agency_id' => $agencyId ?? $existingCustomer->agency_id,
                            'cluster' => $getVal('CLUSTER') !== '' ? $getVal('CLUSTER') : $existingCustomer->cluster,
                            'city' => $getVal('CITY') !== '' ? $getVal('CITY') : $existingCustomer->city,
                            'sto' => $getVal('STO') !== '' ? $getVal('STO') : $existingCustomer->sto,
                            'team_leader' => $getVal('TEAM_LEADER') !== '' ? $getVal('TEAM_LEADER') : $existingCustomer->team_leader,
                            'kode_sf' => $kodeSf ?? $existingCustomer->kode_sf,
                            'nama_sf' => $namaSf ?? $existingCustomer->nama_sf,
                            'nama_pelanggan' => $namaPelanggan,
                            'no_hp_utama' => $noHp !== '' ? $noHp : $existingCustomer->no_hp_utama,
                            'alamat_pemasangan' => $getVal('ALAMAT_PEMASANGAN') !== '' ? $getVal('ALAMAT_PEMASANGAN') : $existingCustomer->alamat_pemasangan,
                            'paket' => $getVal('PAKET') !== '' ? $getVal('PAKET') : $existingCustomer->paket,
                            'harga_paket' => $getVal('HARGA_PAKET') !== '' ? $hargaPaket : $existingCustomer->harga_paket,
                            'biaya_pasang' => $getVal('BIAYA_PASANG') !== '' ? $biayaPasang : $existingCustomer->biaya_pasang,
                            'tanggal_ps' => $tanggalPs ?? $existingCustomer->tanggal_ps,
                            'tanggal_mulai_bayar_tagihan' => $tanggalBayar ?? $existingCustomer->tanggal_mulai_bayar_tagihan,
                            'updated_by' => $user->name,
                        ]);

                        $existingCustomer->qcRecord()->firstOrCreate(
                            ['customer_id' => $existingCustomer->id],
                            [
                                'final_call_status' => 'belum_dihubungi',
                                'qc_status' => 'in_progress',
                                'created_by' => $user->name,
                                'updated_by' => $user->name,
                            ]
                        );
                    } else {
                        $customer = Customer::create([
                            'service_id' => $serviceIdRaw,
                            'order_id' => $orderId,
                            'branch_id' => $branchId,
                            'agency_id' => $agencyId,
                            'cluster' => $getVal('CLUSTER') ?: null,
                            'city' => $getVal('CITY') ?: null,
                            'sto' => $getVal('STO') ?: null,
                            'team_leader' => $getVal('TEAM_LEADER') ?: null,
                            'kode_sf' => $kodeSf,
                            'nama_sf' => $namaSf,
                            'nama_pelanggan' => $namaPelanggan,
                            'no_hp_utama' => $noHp ?: null,
                            'alamat_pemasangan' => $getVal('ALAMAT_PEMASANGAN') ?: null,
                            'paket' => $getVal('PAKET') ?: null,
                            'harga_paket' => $hargaPaket,
                            'biaya_pasang' => $biayaPasang,
                            'tanggal_ps' => $tanggalPs,
                            'tanggal_mulai_bayar_tagihan' => $tanggalBayar,
                            'created_by' => $user->name,
                            'updated_by' => $user->name,
                        ]);

                        $customer->qcRecord()->create([
                            'final_call_status' => 'belum_dihubungi',
                            'qc_status' => 'in_progress',
                            'created_by' => $user->name,
                            'updated_by' => $user->name,
                        ]);
                    }
                });

                if ($pendingAgency && $pendingAgencyKey !== null) {
                    $agencies[$pendingAgencyKey] = $pendingAgency;
                    $newAgenciesCount++;
                }
                if ($pendingSale && $pendingSaleCode !== null && $pendingSaleNameKey !== null) {
                    $salesByCode[$pendingSaleCode] = $pendingSale;
                    $salesByName[$pendingSaleNameKey] = $pendingSale;
                    $newSalesCount++;
                }
                if ($updatedSale) {
                    $salesByCode[strtoupper(trim($updatedSale->kode_sf))] = $updatedSale;
                    $salesByName[$this->normalizeLookupKey($updatedSale->nama_sf)] = $updatedSale;
                }

                if ($isUpdate) {
                    $updatedCount++;
                } else {
                    $importedCount++;
                }
            } catch (\Throwable $e) {
                $addError($row, $serviceIdRaw, $orderId, $this->formatRowException($e, $row));
            }
        }

        $failedCount = count($rowErrors);
        $totalProcessed = $importedCount + $updatedCount + $duplicateCount + $failedCount;

        if ($totalProcessed === 0) {
            $status = 'warning';
            $title = 'Tidak Ada Data Diproses';
            $message = 'File terbaca, namun tidak ditemukan baris data yang dapat diproses (seluruh baris kosong).';
        } elseif ($importedCount === 0 && $updatedCount === 0 && $failedCount > 0) {
            $status = 'error';
            $title = 'Import Gagal Diproses';
            $message = "Seluruh {$failedCount} baris data gagal diimpor. Silakan periksa detail error di bawah.";
        } elseif ($importedCount === 0 && $updatedCount === 0 && $duplicateCount > 0) {
            $status = 'warning';
            $title = 'Semua Data Sudah Terdaftar';
            $message = "{$duplicateCount} baris dilewati karena SERVICE_ID atau ORDER_ID sudah ada di database.";
        } elseif ($failedCount > 0) {
            $status = 'warning';
            $title = 'Import Selesai dengan Catatan';
            $parts = [];
            if ($importedCount > 0) {
                $parts[] = "{$importedCount} baru";
            }
            if ($updatedCount > 0) {
                $parts[] = "{$updatedCount} diperbarui";
            }
            if ($duplicateCount > 0) {
                $parts[] = "{$duplicateCount} dilewati";
            }
            $parts[] = "{$failedCount} gagal";
            $message = 'Ringkasan hasil: ' . implode(', ', $parts) . '.';
        } else {
            $status = 'success';
            $title = 'Import Data Berhasil';
            $parts = [];
            if ($importedCount > 0) {
                $parts[] = "{$importedCount} data baru berhasil ditambahkan";
            }
            if ($updatedCount > 0) {
                $parts[] = "{$updatedCount} data berhasil diperbarui";
            }
            $message = implode(' dan ', $parts) . '.';
            if ($duplicateCount > 0) {
                $message .= " ({$duplicateCount} baris duplikat dilewati).";
            }
        }

        $summary = [
            'status' => $status,
            'title' => $title,
            'message' => $message,
            'file_name' => $request->file('file')->getClientOriginalName(),
            'finished_at' => now()->locale('id')->translatedFormat('d M Y, H:i') . ' WIB',
            'total_rows' => $totalProcessed,
            'imported' => $importedCount,
            'updated' => $updatedCount,
            'skipped' => $duplicateCount,
            'failed' => $failedCount,
            'new_sales' => $newSalesCount,
            'new_agencies' => $newAgenciesCount,
            'duplicate_mode' => $duplicateMode,
            'errors' => array_slice($rowErrors, 0, self::MAX_ERROR_DETAILS),
            'total_errors' => $failedCount,
            'errors_truncated' => $failedCount > self::MAX_ERROR_DETAILS,
            'error_limit' => self::MAX_ERROR_DETAILS,
        ];

        if ($importedCount === 0 && $updatedCount === 0) {
            return back()->with('import_summary', $summary);
        }

        return redirect()
            ->route('branch.dashboard')
            ->with('import_summary', $summary);
    }

    private function validateRowLengths(array $rules): ?string
    {
        foreach ($rules as $rule) {
            if ($rule['value'] !== '' && mb_strlen($rule['value']) > $rule['max']) {
                return "Kolom {$rule['label']} melebihi batas {$rule['max']} karakter.";
            }
        }

        return null;
    }

    private function formatRowException(\Throwable $e, int $row): string
    {
        if ($e instanceof \RuntimeException) {
            return $e->getMessage();
        }

        if ($e instanceof QueryException) {
            $sqlCode = $e->errorInfo[1] ?? null;

            return match ($sqlCode) {
                1062 => 'Terjadi duplikasi data pada kolom unik (SERVICE_ID, ORDER_ID, Agency, atau Kode/Nama SF).',
                1406 => 'Salah satu nilai pada baris ini melebihi batas panjang kolom database.',
                1264 => 'Nilai angka (SERVICE_ID/harga/biaya) di luar rentang yang didukung.',
                1452 => 'Referensi relasi data (Branch/Agency/Sales) tidak valid.',
                default => 'Gagal menyimpan data ke database (kode SQL: ' . ($sqlCode ?? 'unknown') . ').',
            };
        }

        Log::warning('Gagal memproses baris import pelanggan', [
            'row' => $row,
            'exception' => $e->getMessage(),
        ]);

        return 'Terjadi kesalahan saat memproses baris ini.';
    }

    private function loadSpreadsheet($uploadedFile)
    {
        $path = $uploadedFile->getRealPath();
        $ext = strtolower($uploadedFile->getClientOriginalExtension());

        if (in_array($ext, ['csv', 'txt'], true)) {
            $handle = fopen($path, 'r');
            $firstLine = $handle ? (fgets($handle) ?: '') : '';
            if ($handle) {
                fclose($handle);
            }

            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Csv();
            $reader->setDelimiter($delimiter);
            $reader->setEnclosure('"');
            $reader->setInputEncoding('UTF-8');

            return $reader->load($path);
        }

        return IOFactory::load($path);
    }

    private function normalizeHeader(string $header): string
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $clean = str_replace(["\xC2\xA0", "\r", "\n", "\t"], ' ', $clean);
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);

        return str_replace(' ', '_', strtoupper($clean));
    }

    private function normalizeLookupKey(string $value): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', str_replace("\xC2\xA0", ' ', $value)) ?? $value);
        return strtolower($clean);
    }

    private function normalizeBranchComparison(string $name): string
    {
        $clean = $this->normalizeLookupKey($name);
        $clean = preg_replace('/^(branch|witel|cabang)\s+/', '', $clean) ?? $clean;
        return trim($clean);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $branchId = $user->branch_id;
        abort_if(!$branchId, 403, 'Akun Anda tidak terhubung dengan cabang manapun.');

        $customers = Customer::with(['branch', 'agency'])
            ->where('branch_id', $branchId)
            ->orderByDesc('tanggal_ps')
            ->orderByDesc('id')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Pelanggan');

        foreach (self::HEADERS as $index => $header) {
            $colLetter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($colLetter . '1', $header);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count(self::HEADERS));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'],
            ],
        ]);

        $rowNum = 2;
        foreach ($customers as $c) {
            $sheet->setCellValueExplicit("A{$rowNum}", (string) $c->service_id, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$rowNum}", (string) $c->order_id, DataType::TYPE_STRING);
            $sheet->setCellValue("C{$rowNum}", $c->branch?->name ?? '');
            $sheet->setCellValue("D{$rowNum}", $c->cluster ?? '');
            $sheet->setCellValue("E{$rowNum}", $c->city ?? '');
            $sheet->setCellValue("F{$rowNum}", $c->sto ?? '');
            $sheet->setCellValue("G{$rowNum}", $c->agency?->name ?? '');
            $sheet->setCellValue("H{$rowNum}", $c->team_leader ?? '');
            $sheet->setCellValue("I{$rowNum}", $c->kode_sf ?? '');
            $sheet->setCellValue("J{$rowNum}", $c->nama_sf ?? '');
            $sheet->setCellValue("K{$rowNum}", $c->nama_pelanggan);
            $sheet->setCellValueExplicit("L{$rowNum}", (string) ($c->no_hp_utama ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("M{$rowNum}", $c->alamat_pemasangan ?? '');
            $sheet->setCellValue("N{$rowNum}", $c->paket ?? '');
            $sheet->setCellValue("O{$rowNum}", (float) $c->harga_paket);
            $sheet->setCellValue("P{$rowNum}", (float) $c->biaya_pasang);
            $sheet->setCellValue("Q{$rowNum}", $c->tanggal_ps ? $c->tanggal_ps->format('Y-m-d') : '');
            $sheet->setCellValue("R{$rowNum}", $c->tanggal_mulai_bayar_tagihan ? $c->tanggal_mulai_bayar_tagihan->format('Y-m-d') : '');

            $rowNum++;
        }

        $branchSlug = str($user->branch?->name ?? 'branch')->slug('_');
        $fileName = "data_pelanggan_{$branchSlug}_" . now()->format('Ymd_His') . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function parseNumericCell($sheet, ?int $colIndex, int $row): float
    {
        if ($colIndex === null) {
            return 0;
        }

        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
        $cell = $sheet->getCell($colLetter . $row);
        $raw = $cell->getValue();

        if (is_int($raw) || is_float($raw)) {
            return max(0, round((float) $raw, 2));
        }

        return $this->parseNumeric((string) $cell->getFormattedValue());
    }

    private function parseNumeric(string $value): float
    {
        $trimmed = trim(str_replace("\xC2\xA0", ' ', $value));
        if ($trimmed === '') {
            return 0;
        }

        $clean = preg_replace('/[^0-9.,]/', '', $trimmed) ?? '';
        if ($clean === '') {
            return 0;
        }

        $hasComma = str_contains($clean, ',');
        $hasDot = str_contains($clean, '.');

        if ($hasComma && $hasDot) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
            return max(0, (float) $clean);
        }

        if ($hasComma) {
            if (preg_match('/,\d{1,2}$/', $clean) === 1) {
                return max(0, (float) str_replace(',', '.', $clean));
            }
            return max(0, (float) str_replace(',', '', $clean));
        }

        if ($hasDot) {
            if (preg_match('/\.\d{1,2}$/', $clean) === 1) {
                return max(0, (float) $clean);
            }
            return max(0, (float) str_replace('.', '', $clean));
        }

        return max(0, (float) $clean);
    }

    private function parseExcelDate($sheet, ?int $colIndex, int $row): ?string
    {
        if ($colIndex === null) {
            return null;
        }

        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
        $cell = $sheet->getCell($colLetter . $row);
        $raw = $cell->getValue();

        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        try {
            if (is_numeric($raw) && ExcelDate::isDateTime($cell)) {
                return ExcelDate::excelToDateTimeObject($raw)->format('Y-m-d');
            }

            $formatted = trim((string) $cell->getFormattedValue());
            foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y'] as $format) {
                try {
                    return Carbon::createFromFormat($format, $formatted)->format('Y-m-d');
                } catch (\Throwable) {
                    // Coba format berikutnya
                }
            }

            return Carbon::parse($formatted)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}