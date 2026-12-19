<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AgencyCustomerController extends Controller
{
    public const CALL_STATUSES = [
        'connected',
        'no_answer',
        'busy',
        'rejected',
        'invalid_number',
        'not_connected',
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        $search = trim((string) $request->query('search', $request->query('q', '')));
        $status = strtolower((string) $request->query('status', 'all'));
        if ($status === '') {
            $status = 'all';
        }

        $month = (string) $request->query('month', $request->query('periode', 'all'));
        if ($month === '') {
            $month = 'all';
        }
        $validMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1;

        $baseQuery = DB::table('customers')
            ->leftJoin('qc_records', 'qc_records.customer_id', '=', 'customers.id');
        $this->applyCustomerScope($baseQuery, $user);

        if ($validMonth) {
            [$year, $monthNum] = explode('-', $month);
            $baseQuery->whereYear('customers.tanggal_ps', (int) $year)
                ->whereMonth('customers.tanggal_ps', (int) $monthNum);
        }

        $counts = [
            'total' => (clone $baseQuery)->count(),
            'sudah_qc' => (clone $baseQuery)
                ->whereIn('qc_records.qc_status', ['Sudah QC', 'sudah_qc', 'complete'])
                ->count(),
            'belum_qc' => (clone $baseQuery)
                ->where(function ($q) {
                    $q->whereNull('qc_records.qc_status')
                        ->orWhereNotIn('qc_records.qc_status', ['Sudah QC', 'sudah_qc', 'complete']);
                })
                ->count(),
            'perlu_edukasi' => (clone $baseQuery)
                ->whereIn('qc_records.pemahaman_billing', ['perlu_diedukasi', 'perlu_edukasi', 'Perlu Diedukasi'])
                ->count(),
        ];

        $query = clone $baseQuery;

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('customers.nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('customers.no_hp_utama', 'like', "%{$search}%")
                    ->orWhere('customers.service_id', 'like', "%{$search}%")
                    ->orWhere('customers.order_id', 'like', "%{$search}%")
                    ->orWhere('customers.nama_sf', 'like', "%{$search}%")
                    ->orWhere('customers.paket', 'like', "%{$search}%")
                    ->orWhere('customers.city', 'like', "%{$search}%")
                    ->orWhere('customers.cluster', 'like', "%{$search}%")
                    ->orWhere('customers.sto', 'like', "%{$search}%");
            });
        }

        if ($status === 'belum_qc') {
            $query->where(function ($q) {
                $q->whereNull('qc_records.qc_status')
                    ->orWhereNotIn('qc_records.qc_status', ['Sudah QC', 'sudah_qc', 'complete']);
            });
        } elseif (in_array($status, ['sudah_qc', 'complete', 'selesai'], true)) {
            $query->whereIn('qc_records.qc_status', ['Sudah QC', 'sudah_qc', 'complete']);
        } elseif (in_array($status, ['perlu_diedukasi', 'perlu_edukasi', 'edukasi'], true)) {
            $query->whereIn('qc_records.pemahaman_billing', ['perlu_diedukasi', 'perlu_edukasi', 'Perlu Diedukasi']);
        }

        $customers = $query
            ->select(
                'customers.id',
                'customers.service_id',
                'customers.order_id',
                'customers.nama_pelanggan',
                'customers.no_hp_utama',
                'customers.paket',
                'customers.harga_paket',
                'customers.tanggal_ps',
                'customers.kode_sf',
                'customers.nama_sf',
                'customers.city',
                'customers.cluster',
                'customers.sto',
                'qc_records.qc_status',
                'qc_records.pemahaman_billing',
                'qc_records.final_call_status',
                'qc_records.tanggal_qc'
            )
            ->orderByRaw("CASE WHEN qc_records.qc_status IN ('Sudah QC', 'sudah_qc', 'complete') THEN 1 ELSE 0 END ASC")
            ->orderByRaw('CASE WHEN customers.tanggal_ps IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('customers.tanggal_ps', 'asc')
            ->paginate(15)
            ->withQueryString();

        $periodsQuery = DB::table('customers');
        $this->applyCustomerScope($periodsQuery, $user);

        $periods = $periodsQuery
            ->whereNotNull('tanggal_ps')
            ->selectRaw("DISTINCT DATE_FORMAT(tanggal_ps, '%Y-%m') as ym")
            ->orderByDesc('ym')
            ->pluck('ym')
            ->map(fn (string $ym): array => [
                'value' => $ym,
                'label' => Carbon::createFromFormat('Y-m', $ym)
                    ->startOfMonth()
                    ->locale('id')
                    ->translatedFormat('F Y'),
            ])
            ->values();

        return view('agency.customers.index', [
            'customers' => $customers,
            'search' => $search,
            'status' => $status,
            'counts' => $counts,
            'periods' => $periods,
            'selectedPeriod' => $validMonth ? $month : 'all',
        ]);
    }

    public function editQc(Request $request, int $customer)
    {
        $user = $request->user();

        $customerQuery = DB::table('customers')
            ->where('customers.id', $customer);
        $this->applyCustomerScope($customerQuery, $user);

        $customerData = $customerQuery->first();
        abort_if(! $customerData, 404);

        $qcRecord = DB::table('qc_records')
            ->where('customer_id', $customerData->id)
            ->first();

        $qcCalls = $qcRecord
            ? DB::table('qc_calls')
                ->where('qc_record_id', $qcRecord->id)
                ->orderBy('attempt_no')
                ->get()
            : collect();

        $callsByAttempt = $qcCalls
            ->filter(fn ($row) => (int) $row->attempt_no >= 1 && (int) $row->attempt_no <= 3)
            ->keyBy(fn ($row) => (int) $row->attempt_no);

        $legacyExtraCalls = $qcCalls
            ->filter(fn ($row) => (int) $row->attempt_no > 3)
            ->values();

        $latestCall = $qcCalls->last();

        return view('agency.customers.qc', [
            'customer' => $customerData,
            'qcRecord' => $qcRecord,
            'callsByAttempt' => $callsByAttempt,
            'legacyExtraCalls' => $legacyExtraCalls,
            'latestCall' => $latestCall,
        ]);
    }

    public function updateQc(Request $request, int $customer)
    {
        $user = $request->user();

        $customerQuery = DB::table('customers')
            ->where('customers.id', $customer);
        $this->applyCustomerScope($customerQuery, $user);

        $customerData = $customerQuery->first();
        abort_if(! $customerData, 404);

        $validated = $request->validate([
            'tanggal_qc' => ['required', 'date'],

            // Riwayat percobaan panggilan berurutan (RNA 1 - 3)
            'calls' => ['nullable', 'array'],
            'calls.*.status' => ['nullable', Rule::in(self::CALL_STATUSES)],
            'calls.*.called_at' => ['nullable', 'date'],

            // Validasi data pelanggan
            'validasi_nama' => ['nullable', Rule::in(['valid', 'perlu_dikoreksi', 'belum_diverifikasi'])],
            'validasi_email' => ['nullable', Rule::in(['valid', 'perlu_dikoreksi', 'belum_diverifikasi'])],
            'validasi_no_hp' => ['nullable', Rule::in(['valid', 'perlu_dikoreksi', 'belum_diverifikasi'])],
            'no_hp_alternatif' => ['nullable', 'string', 'max:255'],
            'validasi_alamat' => ['nullable', Rule::in(['valid', 'perlu_dikoreksi', 'belum_diverifikasi'])],

            // Validasi layanan / experience
            'validasi_paket' => ['nullable', Rule::in(['sesuai', 'tidak_sesuai', 'belum_diverifikasi'])],
            'validasi_kecepatan' => ['nullable', Rule::in(['sesuai', 'tidak_sesuai', 'belum_diverifikasi'])],

            // Info tagihan / billing
            'info_biaya_bulanan' => ['nullable', Rule::in(['sudah_dijelaskan', 'belum_dijelaskan', 'tidak_relevan'])],
            'info_siklus_prorata' => ['nullable', Rule::in(['sudah_dijelaskan', 'belum_dijelaskan', 'tidak_relevan'])],
            'info_no_internet' => ['nullable', Rule::in(['sudah_dijelaskan', 'belum_dijelaskan', 'tidak_relevan'])],

            // Edukasi
            'edukasi_118' => ['nullable', Rule::in(['sudah_dijelaskan', 'belum_dijelaskan'])],
            'edukasi_my_telkomsel' => ['nullable', Rule::in(['sudah_dijelaskan', 'belum_dijelaskan'])],
            'edukasi_jadwal_billing' => ['nullable', Rule::in(['sudah_dijelaskan', 'belum_dijelaskan'])],
            'edukasi_larangan_reseller' => ['nullable', Rule::in(['sudah_dijelaskan', 'belum_dijelaskan'])],

            // Catatan tambahan
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'tanggal_qc.required' => 'Tanggal pelaksanaan QC wajib diisi.',
            'tanggal_qc.date' => 'Format tanggal pelaksanaan QC tidak valid.',
            'calls.*.status.in' => 'Status percobaan panggilan tidak valid.',
            'calls.*.called_at.date' => 'Format waktu panggilan tidak valid.',
            'no_hp_alternatif.max' => 'Nomor HP alternatif maksimal 255 karakter.',
            'catatan.max' => 'Catatan QC maksimal 2000 karakter.',
        ]);

        $now = now();

        // 1. Normalisasi percobaan panggilan RNA 1-3 secara berurutan.
        //    Jika percobaan sebelumnya kosong atau sudah connected, abaikan sisanya.
        $normalizedCalls = [];
        $connectedReached = false;
        $rawCalls = $validated['calls'] ?? [];

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $row = is_array($rawCalls[$attempt] ?? null) ? $rawCalls[$attempt] : [];
            $callStatus = trim((string) ($row['status'] ?? ''));

            if ($callStatus === '' || $connectedReached) {
                break;
            }

            $rawCalledAt = trim((string) ($row['called_at'] ?? ''));
            if ($rawCalledAt !== '') {
                try {
                    $calledAt = Carbon::parse($rawCalledAt)->format('Y-m-d H:i:s');
                } catch (\Throwable $e) {
                    $calledAt = Carbon::parse($validated['tanggal_qc'] . ' ' . $now->format('H:i:s'))->format('Y-m-d H:i:s');
                }
            } else {
                $calledAt = Carbon::parse($validated['tanggal_qc'] . ' ' . $now->format('H:i:s'))->format('Y-m-d H:i:s');
            }

            $normalizedCalls[$attempt] = [
                'attempt_no' => $attempt,
                'status' => $callStatus,
                'called_at' => $calledAt,
            ];

            if ($callStatus === 'connected') {
                $connectedReached = true;
            }
        }

        // 2. Deteksi field data PS yang terisi (field kosong otomatis dilewati).
        $hasNama = filled(trim((string) ($customerData->nama_pelanggan ?? '')));
        $hasEmail = filled(trim((string) ($customerData->email ?? '')));
        $hasNoHp = filled(trim((string) ($customerData->no_hp_utama ?? '')));
        $hasAlamat = filled(trim((string) ($customerData->alamat_pemasangan ?? '')));
        $hasPaket = filled(trim((string) ($customerData->paket ?? '')));

        $validasiNama = $hasNama ? ($validated['validasi_nama'] ?? 'belum_diverifikasi') : 'belum_diverifikasi';
        $validasiEmail = $hasEmail ? ($validated['validasi_email'] ?? 'belum_diverifikasi') : 'belum_diverifikasi';
        $validasiNoHp = $hasNoHp ? ($validated['validasi_no_hp'] ?? 'belum_diverifikasi') : 'belum_diverifikasi';
        $validasiAlamat = $hasAlamat ? ($validated['validasi_alamat'] ?? 'belum_diverifikasi') : 'belum_diverifikasi';

        $validasiPaket = $hasPaket ? ($validated['validasi_paket'] ?? 'belum_diverifikasi') : 'belum_diverifikasi';
        $validasiKecepatan = $validated['validasi_kecepatan'] ?? 'belum_diverifikasi';

        $infoBiayaBulanan = $validated['info_biaya_bulanan'] ?? 'belum_dijelaskan';
        $infoSiklusProrata = $validated['info_siklus_prorata'] ?? 'belum_dijelaskan';
        $infoNoInternet = $validated['info_no_internet'] ?? 'belum_dijelaskan';

        $edukasi118 = $validated['edukasi_118'] ?? 'belum_dijelaskan';
        $edukasiMyTelkomsel = $validated['edukasi_my_telkomsel'] ?? 'belum_dijelaskan';
        $edukasiJadwalBilling = $validated['edukasi_jadwal_billing'] ?? 'belum_dijelaskan';
        $edukasiLaranganReseller = $validated['edukasi_larangan_reseller'] ?? 'belum_dijelaskan';

        // 3. Hitung otomatis seluruh kolom rangkuman & status akhir.
        $rollups = $this->computeQcRollups(
            calls: $normalizedCalls,
            dataChecks: array_values(array_filter([
                $hasNama ? $validasiNama : null,
                $hasEmail ? $validasiEmail : null,
                $hasNoHp ? $validasiNoHp : null,
                $hasAlamat ? $validasiAlamat : null,
            ], fn ($v) => $v !== null)),
            experienceChecks: array_values(array_filter([
                $hasPaket ? $validasiPaket : null,
                $validasiKecepatan,
            ], fn ($v) => $v !== null)),
            billingChecks: [
                $infoBiayaBulanan,
                $infoSiklusProrata,
                $infoNoInternet,
            ],
            educationChecks: [
                $edukasi118,
                $edukasiMyTelkomsel,
                $edukasiJadwalBilling,
                $edukasiLaranganReseller,
            ],
        );

        $altPhone = trim((string) ($validated['no_hp_alternatif'] ?? ''));
        $catatan = trim((string) ($validated['catatan'] ?? ''));

        DB::transaction(function () use (
            $customerData,
            $user,
            $validated,
            $now,
            $normalizedCalls,
            $validasiNama,
            $validasiEmail,
            $validasiNoHp,
            $validasiAlamat,
            $validasiPaket,
            $validasiKecepatan,
            $infoBiayaBulanan,
            $infoSiklusProrata,
            $infoNoInternet,
            $edukasi118,
            $edukasiMyTelkomsel,
            $edukasiJadwalBilling,
            $edukasiLaranganReseller,
            $rollups,
            $altPhone,
            $catatan
        ) {
            $existing = DB::table('qc_records')
                ->where('customer_id', $customerData->id)
                ->first();

            $payload = [
                'customer_id' => $customerData->id,
                'pic_qc' => $user->name,
                'tanggal_qc' => $validated['tanggal_qc'],
                'qc_by' => $user->id,
                'final_call_status' => $rollups['final_call_status'],
                'validasi_nama' => $validasiNama,
                'validasi_email' => $validasiEmail,
                'validasi_no_hp' => $validasiNoHp,
                'no_hp_alternatif' => $altPhone !== '' ? $altPhone : null,
                'validasi_alamat' => $validasiAlamat,
                'hasil_validasi_data' => $rollups['hasil_validasi_data'],
                'validasi_paket' => $validasiPaket,
                'validasi_kecepatan' => $validasiKecepatan,
                'hasil_validasi_experience' => $rollups['hasil_validasi_experience'],
                'info_biaya_bulanan' => $infoBiayaBulanan,
                'info_siklus_prorata' => $infoSiklusProrata,
                'info_no_internet' => $infoNoInternet,
                'pemahaman_billing' => $rollups['pemahaman_billing'],
                'edukasi_118' => $edukasi118,
                'edukasi_my_telkomsel' => $edukasiMyTelkomsel,
                'edukasi_jadwal_billing' => $edukasiJadwalBilling,
                'edukasi_larangan_reseller' => $edukasiLaranganReseller,
                'hasil_close_call' => $rollups['hasil_close_call'],
                'qc_status' => $rollups['qc_status'],
                'catatan' => $catatan !== '' ? $catatan : null,
                'updated_by' => $user->name,
                'updated_at' => $now,
            ];

            if ($existing) {
                DB::table('qc_records')->where('id', $existing->id)->update($payload);
                $qcRecordId = (int) $existing->id;
            } else {
                $payload['created_by'] = $user->name;
                $payload['created_at'] = $now;
                $qcRecordId = (int) DB::table('qc_records')->insertGetId($payload);
            }

            // Sinkronisasi RNA 1-3 pada tabel qc_calls (data lama attempt > 3 tidak dihapus)
            $existingCalls = DB::table('qc_calls')
                ->where('qc_record_id', $qcRecordId)
                ->whereIn('attempt_no', [1, 2, 3])
                ->get()
                ->keyBy(fn ($row) => (int) $row->attempt_no);

            for ($attempt = 1; $attempt <= 3; $attempt++) {
                if (isset($normalizedCalls[$attempt])) {
                    $callData = $normalizedCalls[$attempt];
                    $existingCall = $existingCalls->get($attempt);

                    $callPayload = [
                        'qc_record_id' => $qcRecordId,
                        'attempt_no' => $attempt,
                        'called_at' => $callData['called_at'],
                        'status' => $callData['status'],
                        'updated_by' => $user->name,
                        'updated_at' => $now,
                    ];

                    if ($existingCall) {
                        DB::table('qc_calls')->where('id', $existingCall->id)->update($callPayload);
                    } else {
                        $callPayload['created_by'] = $user->name;
                        $callPayload['created_at'] = $now;
                        DB::table('qc_calls')->insert($callPayload);
                    }
                } elseif ($existingCalls->has($attempt)) {
                    DB::table('qc_calls')->where('id', $existingCalls->get($attempt)->id)->delete();
                }
            }
        });

        $statusLabel = $rollups['qc_status'] === 'complete' ? 'Complete (Selesai)' : 'In Progress';

        return redirect()
            ->route('agency.customers.index')
            ->with('success', "Checklist QC untuk {$customerData->nama_pelanggan} berhasil disimpan — Status: {$statusLabel}.");
    }

    /**
     * Hitung otomatis seluruh kolom rangkuman & status QC.
     */
    private function computeQcRollups(
        array $calls,
        array $dataChecks,
        array $experienceChecks,
        array $billingChecks,
        array $educationChecks
    ): array {
        // 1. final_call_status
        $totalAttempts = count($calls);
        $hasConnected = collect($calls)->contains(fn ($c) => $c['status'] === 'connected');

        if ($hasConnected) {
            $finalCallStatus = 'terhubung';
        } elseif ($totalAttempts === 0) {
            $finalCallStatus = 'belum_dihubungi';
        } elseif ($totalAttempts >= 3) {
            $finalCallStatus = 'gagal_dihubungi';
        } else {
            $finalCallStatus = 'in_progress';
        }

        // 2. hasil_validasi_data (field kosong sudah dikecualikan)
        if (empty($dataChecks)) {
            $hasilValidasiData = 'belum_diverifikasi';
        } elseif (in_array('perlu_dikoreksi', $dataChecks, true)) {
            $hasilValidasiData = 'data_perlu_dikoreksi';
        } elseif (collect($dataChecks)->every(fn ($v) => $v === 'valid')) {
            $hasilValidasiData = 'valid_customer';
        } else {
            $hasilValidasiData = 'belum_diverifikasi';
        }

        // 3. hasil_validasi_experience (paket kosong sudah dikecualikan)
        if (empty($experienceChecks)) {
            $hasilValidasiExperience = 'belum_diverifikasi';
        } elseif (in_array('tidak_sesuai', $experienceChecks, true)) {
            $hasilValidasiExperience = 'tidak_sesuai';
        } elseif (collect($experienceChecks)->every(fn ($v) => $v === 'sesuai')) {
            $hasilValidasiExperience = 'valid_order';
        } else {
            $hasilValidasiExperience = 'belum_diverifikasi';
        }

        // 4. pemahaman_billing
        $billingAllResolved = collect($billingChecks)
            ->every(fn ($v) => in_array($v, ['sudah_dijelaskan', 'tidak_relevan'], true));
        $billingAnyTouched = collect($billingChecks)
            ->contains(fn ($v) => in_array($v, ['sudah_dijelaskan', 'tidak_relevan'], true));

        if ($billingAllResolved) {
            $pemahamanBilling = 'paham';
        } elseif ($billingAnyTouched) {
            $pemahamanBilling = 'perlu_diedukasi';
        } else {
            $pemahamanBilling = 'belum_dikonfirmasi';
        }

        // 5. hasil_close_call
        $eduDoneCount = collect($educationChecks)->filter(fn ($v) => $v === 'sudah_dijelaskan')->count();
        if ($eduDoneCount === count($educationChecks) && $eduDoneCount > 0) {
            $hasilCloseCall = 'edukasi_tersampaikan';
        } elseif ($eduDoneCount > 0) {
            $hasilCloseCall = 'perlu_edukasi';
        } else {
            $hasilCloseCall = 'belum_dilakukan';
        }

        // 6. qc_status: 3x gagal tersambung tetap in_progress
        $isComplete = $finalCallStatus === 'terhubung'
            && $hasilValidasiData === 'valid_customer'
            && $hasilValidasiExperience === 'valid_order'
            && $pemahamanBilling === 'paham'
            && $hasilCloseCall === 'edukasi_tersampaikan';

        return [
            'final_call_status' => $finalCallStatus,
            'hasil_validasi_data' => $hasilValidasiData,
            'hasil_validasi_experience' => $hasilValidasiExperience,
            'pemahaman_billing' => $pemahamanBilling,
            'hasil_close_call' => $hasilCloseCall,
            'qc_status' => $isComplete ? 'complete' : 'in_progress',
        ];
    }

    /**
     * Mengunci isolasi data pelanggan hanya untuk branch_id AND agency_id aktif.
     */
    private function applyCustomerScope($query, $user): void
    {
        $branchId = $user->branch_id;
        $agencyId = $user->agency_id;

        abort_if(
            ! $branchId || ! $agencyId,
            403,
            'Akun Anda belum terhubung dengan cabang atau agency aktif.'
        );

        $query->where('customers.branch_id', $branchId)
            ->where('customers.agency_id', $agencyId);
    }
}