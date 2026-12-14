<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        ], [
            'file.required' => 'Silakan pilih file Excel terlebih dahulu.',
            'file.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $user = $request->user();
        $branchId = $user->branch_id;
        $branchName = strtolower(trim($user->branch?->name ?? ''));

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

        // Cache lookup Agency & Sales pada cabang aktif
        $agencies = Agency::all()
            ->keyBy(fn ($a) => strtolower(trim($a->name)));

        $salesByCode = Sale::where('branch_id', $branchId)
            ->get()
            ->keyBy(fn ($s) => strtoupper(trim($s->kode_sf)));

        $importedCount = 0;
        $duplicateCount = 0;
        $newSalesCount = 0;
        $rowErrors = [];

        // Mulai baca data dari baris tepat setelah header ($headerRow + 1)
        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
            $getVal = function (string $headerName) use ($sheet, $headerMap, $row): string {
                if (!isset($headerMap[$headerName])) {
                    return '';
                }
                $colLetter = Coordinate::stringFromColumnIndex($headerMap[$headerName]);
                $val = (string) $sheet->getCell($colLetter . $row)->getFormattedValue();
                return trim(str_replace("\xC2\xA0", ' ', $val));
            };

            $serviceIdRaw = preg_replace('/\D/', '', $getVal('SERVICE_ID'));
            $orderId = $getVal('ORDER_ID');
            $namaPelanggan = $getVal('NAMA_PELANGGAN');

            // Lewati baris kosong
            if ($serviceIdRaw === '' && $orderId === '' && $namaPelanggan === '') {
                continue;
            }

            if ($serviceIdRaw === '' || $orderId === '' || $namaPelanggan === '') {
                $rowErrors[] = "Baris {$row}: SERVICE_ID, ORDER_ID, dan NAMA_PELANGGAN wajib diisi.";
                continue;
            }

            // Validasi BRANCH secara fleksibel (misal: "WITEL BENGKULU" tetap cocok dengan "Bengkulu")
            $excelBranch = strtolower($getVal('BRANCH'));
            if (
                $excelBranch !== '' &&
                $branchName !== '' &&
                !str_contains($excelBranch, $branchName) &&
                !str_contains($branchName, $excelBranch)
            ) {
                $rowErrors[] = "Baris {$row}: Branch '{$getVal('BRANCH')}' tidak sesuai dengan cabang Anda ({$user->branch?->name}).";
                continue;
            }

            // Cek duplikat service_id atau order_id
            $exists = Customer::where('service_id', $serviceIdRaw)
                ->orWhere('order_id', $orderId)
                ->exists();

            if ($exists) {
                $duplicateCount++;
                continue;
            }

            // Lookup Agency (otomatis daftarkan jika agency dari Excel belum ada di master)
            $agencyId = null;
            $rawAgencyName = $getVal('AGENCY');
            $agencyKey = strtolower($rawAgencyName);
            if ($agencyKey !== '') {
                if (!isset($agencies[$agencyKey])) {
                    $newAgency = Agency::create([
                        'name' => $rawAgencyName,
                        'is_active' => true,
                        'created_by' => $user->name,
                        'updated_by' => $user->name,
                    ]);
                    $agencies[$agencyKey] = $newAgency;
                }
                $agencyId = $agencies[$agencyKey]->id;
            }

            $excelKodeSf = strtoupper($getVal('KODE_SF'));
            $excelNamaSf = $getVal('NAMA_SF');

            // Format Nomor HP (jaga angka 0 di depan)
            $noHp = preg_replace('/[^0-9+]/', '', $getVal('NO_HP_UTAMA'));
            if ($noHp !== '' && str_starts_with($noHp, '8')) {
                $noHp = '0' . $noHp;
            }

            $tanggalPs = $this->parseExcelDate($sheet, $headerMap['TANGGAL_PS'] ?? null, $row);
            $tanggalBayar = $this->parseExcelDate($sheet, $headerMap['TANGGAL_MULAI_BAYAR_TAGIHAN'] ?? null, $row);

            DB::transaction(function () use (
                &$salesByCode,
                &$newSalesCount,
                $excelKodeSf,
                $excelNamaSf,
                $serviceIdRaw,
                $orderId,
                $branchId,
                $agencyId,
                $getVal,
                $namaPelanggan,
                $noHp,
                $tanggalPs,
                $tanggalBayar,
                $user
            ) {
                $kodeSf = null;
                $namaSf = null;

                // Auto-sync Kode SF ke tabel master sales
                if ($excelKodeSf !== '') {
                    if (!isset($salesByCode[$excelKodeSf])) {
                        $sale = Sale::firstOrCreate(
                            ['kode_sf' => $excelKodeSf],
                            [
                                'nama_sf' => $excelNamaSf !== '' ? $excelNamaSf : $excelKodeSf,
                                'branch_id' => $branchId,
                                'created_by' => $user->name,
                                'updated_by' => $user->name,
                            ]
                        );

                        if ($sale->wasRecentlyCreated) {
                            $newSalesCount++;
                        }

                        $salesByCode[$excelKodeSf] = $sale;
                    } elseif (empty($salesByCode[$excelKodeSf]->nama_sf) && $excelNamaSf !== '') {
                        $salesByCode[$excelKodeSf]->update([
                            'nama_sf' => $excelNamaSf,
                            'updated_by' => $user->name,
                        ]);
                    }

                    $kodeSf = $salesByCode[$excelKodeSf]->kode_sf;
                    $namaSf = $salesByCode[$excelKodeSf]->nama_sf ?: ($excelNamaSf !== '' ? $excelNamaSf : null);
                }

                $customer = Customer::create([
                    'service_id' => (int) $serviceIdRaw,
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
                    'harga_paket' => $this->parseNumeric($getVal('HARGA_PAKET')),
                    'biaya_pasang' => $this->parseNumeric($getVal('BIAYA_PASANG')),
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
            });

            $importedCount++;
        }

        if ($importedCount === 0 && !empty($rowErrors)) {
            return back()->with('import_errors', $rowErrors);
        }

        $message = "Berhasil mengimpor {$importedCount} data pelanggan";
        if ($newSalesCount > 0) {
            $message .= " dan mendaftarkan {$newSalesCount} Kode SF baru";
        }
        $message .= '.';

        if ($duplicateCount > 0) {
            $message .= " ({$duplicateCount} baris dilewati karena SERVICE_ID/ORDER_ID sudah terdaftar).";
        }

        $redirect = redirect()
            ->route('branch.dashboard')
            ->with('success', $message);

        if (!empty($rowErrors)) {
            $redirect->with('import_errors', $rowErrors);
        }

        return $redirect;
    }

    private function loadSpreadsheet($uploadedFile)
    {
        $path = $uploadedFile->getRealPath();
        $ext = strtolower($uploadedFile->getClientOriginalExtension());

        if (in_array($ext, ['csv', 'txt'], true)) {
            $firstLine = fgets(fopen($path, 'r')) ?: '';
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
        // Hapus UTF-8 BOM, non-breaking space, dan karakter kontrol tersembunyi
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $header);
        $clean = str_replace(["\xC2\xA0", "\r", "\n", "\t"], ' ', $clean);
        $clean = trim(preg_replace('/\s+/', ' ', $clean));

        // Ubah semua spasi menjadi underscore agar "TANGGAL MULAI BAYAR TAGIHAN" dan "SERVICE ID" tetap cocok
        return str_replace(' ', '_', strtoupper($clean));
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $branchId = $user->branch_id;

        $customers = Customer::with(['branch', 'agency'])
            ->where('branch_id', $branchId)
            ->orderByDesc('tanggal_ps')
            ->orderByDesc('id')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Pelanggan');

        // Tulis Header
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

        // Tulis Data Pelanggan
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

    private function parseNumeric(string $value): float
    {
        if ($value === '') {
            return 0;
        }
        $clean = preg_replace('/[^0-9]/', '', $value);
        return $clean !== '' ? (float) $clean : 0;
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