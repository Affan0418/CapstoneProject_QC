<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RegionDashboardController extends Controller
{
    public function index(Request $request)
    {
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $agencyId = $request->filled('agency_id') ? (int) $request->input('agency_id') : null;

        // Terima 'month' (dipakai Blade), fallback ke 'periode' / 'periode_ps'; default 'all'
        $selectedPeriod = trim((string) $request->input(
            'month',
            $request->input('periode', $request->input('periode_ps', 'all'))
        ));
        if (
            $selectedPeriod === ''
            || ($selectedPeriod !== 'all' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedPeriod) !== 1)
        ) {
            $selectedPeriod = 'all';
        }

        $salesSearch = trim((string) $request->input('sales_search', ''));
        $salesSort   = (string) $request->input('sales_sort', 'total_desc');
        if (! in_array($salesSort, ['total_desc', 'edukasi_desc', 'qc_pct_desc', 'qc_pct_asc', 'paham_desc'], true)) {
            $salesSort = 'total_desc';
        }

        // 1. Master Branches (aman jika kolom is_active belum ada)
        $allBranches = collect();
        $branches    = collect();
        if (Schema::hasTable('branches')) {
            $branchCols      = ['id', 'name'];
            $hasBranchActive = Schema::hasColumn('branches', 'is_active');
            if ($hasBranchActive) {
                $branchCols[] = 'is_active';
            }
            $allBranches = DB::table('branches')->orderBy('name')->get($branchCols);
            $branches    = $hasBranchActive
                ? $allBranches->filter(fn ($b) => (bool) $b->is_active)->values()
                : $allBranches;
        }
        $branchMap = $allBranches->pluck('name', 'id');

        if ($branchId !== null && ! $branchMap->has($branchId)) {
            $branchId = null;
        }

        // 2. Master Agencies (cascading ketat sesuai agencies.branch_id: 1 agency = 1 branch)
        $allAgencies      = collect();
        $activeAgencies   = collect();
        $hasAgenciesTable = Schema::hasTable('agencies');
        $hasAgencyActive  = false;
        $hasAgencyBranch  = false;

        if ($hasAgenciesTable) {
            $agencyCols      = ['id', 'name'];
            $hasAgencyActive = Schema::hasColumn('agencies', 'is_active');
            $hasAgencyBranch = Schema::hasColumn('agencies', 'branch_id');

            if ($hasAgencyActive) {
                $agencyCols[] = 'is_active';
            }
            if ($hasAgencyBranch) {
                $agencyCols[] = 'branch_id';
            }

            $allAgencies    = DB::table('agencies')->orderBy('name')->get($agencyCols);
            $activeAgencies = $hasAgencyActive
                ? $allAgencies->filter(fn ($ag) => (bool) $ag->is_active)->values()
                : $allAgencies;
        }
        $agencyMap = $allAgencies->pluck('name', 'id');

        $agencies = $activeAgencies;
        if ($branchId !== null) {
            if ($hasAgencyBranch) {
                $agencies = $activeAgencies
                    ->filter(fn ($ag) => (int) ($ag->branch_id ?? 0) === $branchId)
                    ->values();
            } elseif (
                Schema::hasTable('customers')
                && Schema::hasColumn('customers', 'branch_id')
                && Schema::hasColumn('customers', 'agency_id')
            ) {
                $linkedAgencyIds = DB::table('customers')
                    ->where('branch_id', $branchId)
                    ->whereNotNull('agency_id')
                    ->distinct()
                    ->pluck('agency_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $agencies = $activeAgencies
                    ->filter(fn ($ag) => in_array((int) $ag->id, $linkedAgencyIds, true))
                    ->values();
            }
        }

        // Reset agency_id otomatis jika agency sebelumnya tidak dimiliki branch terpilih
        if ($agencyId !== null && ! $agencies->contains(fn ($ag) => (int) $ag->id === $agencyId)) {
            $agencyId = null;
        }

        // Nilai default
        $periods                  = collect();
        $selectedBranchName       = $branchId !== null ? ($branchMap->get($branchId) ?? null) : null;
        $selectedAgencyName       = $agencyId !== null ? ($agencyMap->get($agencyId) ?? null) : null;
        $selectedPeriodLabel      = 'Semua Periode';
        $hasActiveFilter          = ($branchId !== null) || ($agencyId !== null) || ($selectedPeriod !== 'all');

        $totalPelanggan           = 0;
        $qcSelesai                = 0;
        $qcInProgress             = 0;
        $belumDihubungi           = 0;
        $pahamBilling             = 0;
        $perluDiedukasi           = 0;
        $branchStats              = collect();
        $agencyPerformance        = collect();
        $salesPerformance         = collect();
        $agencyPerformancePayload = [];
        $salesPerformancePayload  = [];

        if (! Schema::hasTable('customers')) {
            return view('dashboards.region', compact(
                'branches',
                'agencies',
                'periods',
                'branchId',
                'agencyId',
                'selectedPeriod',
                'selectedBranchName',
                'selectedAgencyName',
                'selectedPeriodLabel',
                'hasActiveFilter',
                'salesSearch',
                'salesSort',
                'totalPelanggan',
                'qcSelesai',
                'qcInProgress',
                'belumDihubungi',
                'pahamBilling',
                'perluDiedukasi',
                'branchStats',
                'agencyPerformance',
                'salesPerformance',
                'agencyPerformancePayload',
                'salesPerformancePayload'
            ));
        }

        $hasCustBranch    = Schema::hasColumn('customers', 'branch_id');
        $hasCustAgency    = Schema::hasColumn('customers', 'agency_id');
        $hasCustTanggalPs = Schema::hasColumn('customers', 'tanggal_ps');

        // 3. Opsi Periode PS dinamis dari tanggal_ps (langsung DISTINCT di SQL)
        if ($hasCustTanggalPs) {
            $periods = DB::table('customers')
                ->whereNotNull('tanggal_ps')
                ->selectRaw("DISTINCT DATE_FORMAT(tanggal_ps, '%Y-%m') as ym")
                ->orderByDesc('ym')
                ->pluck('ym')
                ->filter(fn ($ym) => is_string($ym) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym) === 1)
                ->values()
                ->map(fn (string $ym) => [
                    'value' => $ym,
                    'label' => Carbon::createFromFormat('!Y-m', $ym)
                        ->locale('id')
                        ->translatedFormat('F Y'),
                ]);
        }

        if ($selectedPeriod !== 'all') {
            $matchedPeriod       = $periods->firstWhere('value', $selectedPeriod);
            $selectedPeriodLabel = $matchedPeriod['label'] ?? $selectedPeriod;
        }

        $hasQcTable    = Schema::hasTable('qc_records') && Schema::hasColumn('qc_records', 'customer_id');
        $hasSalesTable = Schema::hasTable('sales');

        // Cek riwayat percobaan panggilan di qc_calls (opsional & aman terhadap perbedaan FK)
        $calledIds      = collect();
        $callLookupMode = null;
        if (Schema::hasTable('qc_calls')) {
            if (Schema::hasColumn('qc_calls', 'customer_id')) {
                $callLookupMode = 'customer_id';
                $calledIds      = DB::table('qc_calls')
                    ->whereNotNull('customer_id')
                    ->distinct()
                    ->pluck('customer_id')
                    ->flip();
            } elseif (Schema::hasColumn('qc_calls', 'qc_record_id')) {
                $callLookupMode = 'qc_record_id';
                $calledIds      = DB::table('qc_calls')
                    ->whereNotNull('qc_record_id')
                    ->distinct()
                    ->pluck('qc_record_id')
                    ->flip();
            }
        }

        // 4. Query dasar terfilter periode saja (dipakai untuk % QC per Branch agar semua branch tetap tampil)
        $baseQuery = DB::table('customers');

        if ($hasQcTable) {
            $latestQcSub = DB::table('qc_records')
                ->selectRaw('MAX(id) as id, customer_id')
                ->groupBy('customer_id');

            $baseQuery->leftJoinSub($latestQcSub, 'latest_qc', function ($join) {
                $join->on('latest_qc.customer_id', '=', 'customers.id');
            })->leftJoin('qc_records', 'qc_records.id', '=', 'latest_qc.id');
        }

        if ($selectedPeriod !== 'all' && $hasCustTanggalPs) {
            $periodStart = Carbon::createFromFormat('!Y-m', $selectedPeriod)->startOfMonth();
            $periodNext  = $periodStart->copy()->addMonth();

            $baseQuery->where('customers.tanggal_ps', '>=', $periodStart->toDateString())
                      ->where('customers.tanggal_ps', '<', $periodNext->toDateString());
        }

        $selectColumns = ['customers.id'];
        foreach (['branch_id', 'agency_id', 'kode_sf', 'nama_sf'] as $col) {
            if (Schema::hasColumn('customers', $col)) {
                $selectColumns[] = "customers.{$col}";
            }
        }

        if ($hasQcTable) {
            $selectColumns[] = 'qc_records.id as qc_id';
            foreach (['qc_status', 'final_call_status', 'pemahaman_billing'] as $qCol) {
                if (Schema::hasColumn('qc_records', $qCol)) {
                    $selectColumns[] = "qc_records.{$qCol}";
                }
            }
        }

        $allPeriodRecords = $baseQuery->get($selectColumns);

        // Filter aktif untuk KPI, Donut, Performa Agency & Performa Sales
        $records = $allPeriodRecords;
        if ($branchId !== null && $hasCustBranch) {
            $records = $records->filter(fn ($r) => (int) ($r->branch_id ?? 0) === $branchId);
        }
        if ($agencyId !== null && $hasCustAgency) {
            $records = $records->filter(fn ($r) => (int) ($r->agency_id ?? 0) === $agencyId);
        }
        $records = $records->values();

        // Helper klasifikasi status QC & percobaan panggilan (seragam dengan Branch & Monitoring Agency)
        $hasCalls = function ($row) use ($calledIds, $callLookupMode): bool {
            if ($callLookupMode === 'customer_id') {
                return $calledIds->has($row->id);
            }
            if ($callLookupMode === 'qc_record_id' && ! empty($row->qc_id)) {
                return $calledIds->has($row->qc_id);
            }
            return false;
        };

        $isComplete = function ($row): bool {
            $status = strtolower(trim((string) ($row->qc_status ?? '')));
            return in_array($status, ['complete', 'selesai', 'done', 'sudah_qc', 'sudah qc'], true);
        };

        $isBelumDihubungi = function ($row) use ($isComplete, $hasCalls): bool {
            if ($isComplete($row)) {
                return false;
            }

            $callStatus       = strtolower(trim((string) ($row->final_call_status ?? '')));
            $alreadyAttempted = $callStatus !== '' && $callStatus !== 'belum_dihubungi';

            return ! $alreadyAttempted && ! $hasCalls($row);
        };

        $isInProgress = function ($row) use ($isComplete, $isBelumDihubungi): bool {
            return ! $isComplete($row) && ! $isBelumDihubungi($row);
        };

        $isPaham = function ($row): bool {
            $val = strtolower(trim((string) ($row->pemahaman_billing ?? '')));
            return in_array($val, ['paham', 'sudah_paham'], true);
        };

        $isPerluEdukasi = function ($row): bool {
            $val = strtolower(trim((string) ($row->pemahaman_billing ?? '')));
            return in_array($val, ['perlu_diedukasi', 'perlu diedukasi', 'perlu_edukasi', 'perlu edukasi'], true);
        };

        // 5. KPI Utama & Pemahaman Billing
        $totalPelanggan = $records->count();
        $qcSelesai      = $records->filter($isComplete)->count();
        $belumDihubungi = $records->filter($isBelumDihubungi)->count();
        $qcInProgress   = $records->filter($isInProgress)->count();

        $pahamBilling   = $records->filter($isPaham)->count();
        $perluDiedukasi = $records->filter($isPerluEdukasi)->count();

        // 6. % QC Selesai per Branch (selalu tampilkan semua branch untuk perbandingan & switch cepat)
        $displayBranches = $branches;
        if ($branchId !== null && ! $displayBranches->contains(fn ($b) => (int) $b->id === $branchId)) {
            $inactiveBranch = $allBranches->firstWhere('id', $branchId);
            if ($inactiveBranch) {
                $displayBranches = $displayBranches->push($inactiveBranch)->values();
            }
        }

        $branchStats = $displayBranches->map(function ($branch) use ($allPeriodRecords, $isComplete) {
            $branchRows = $allPeriodRecords->filter(fn ($r) => (int) ($r->branch_id ?? 0) === (int) $branch->id);
            $total      = $branchRows->count();
            $selesai    = $branchRows->filter($isComplete)->count();
            $pct        = $total > 0 ? round(($selesai / $total) * 100, 1) : 0.0;

            return (object) [
                'id'         => $branch->id,
                'name'       => $branch->name,
                'total'      => $total,
                'sudah_qc'   => $selesai,
                'percentage' => $pct,
            ];
        })->values();

        // 7. Performa Agency (1 agency = 1 branch via agencies.branch_id; termasuk agency aktif 0/0)
        $masterAgenciesById = $allAgencies->keyBy(fn ($a) => (int) $a->id);

        $agencyGrouped = $records
            ->filter(fn ($r) => ! empty($r->agency_id))
            ->groupBy(fn ($r) => (int) $r->agency_id);

        $targetAgencyIds = $agencyGrouped->keys()->map(fn ($id) => (int) $id);

        $includedActiveAgencyIds = $activeAgencies
            ->filter(function ($ag) use ($hasAgencyBranch, $branchId, $agencyId) {
                if ($agencyId !== null) {
                    return (int) $ag->id === $agencyId;
                }
                if ($branchId !== null && $hasAgencyBranch) {
                    return (int) ($ag->branch_id ?? 0) === $branchId;
                }
                return true;
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        $agencyPerformance = $targetAgencyIds
            ->merge($includedActiveAgencyIds)
            ->unique()
            ->map(function (int $agId) use (
                $masterAgenciesById,
                $agencyGrouped,
                $branchMap,
                $hasAgencyBranch,
                $hasAgencyActive,
                $isComplete,
                $isPaham,
                $isPerluEdukasi
            ) {
                $ag      = $masterAgenciesById->get($agId);
                $group   = $agencyGrouped->get($agId, collect());
                $total   = $group->count();
                $selesai = $group->filter($isComplete)->count();
                $paham   = $group->filter($isPaham)->count();
                $edukasi = $group->filter($isPerluEdukasi)->count();

                $qcPct      = $total > 0 ? round(($selesai / $total) * 100, 1) : 0.0;
                $edukasiPct = $total > 0 ? round(($edukasi / $total) * 100, 1) : 0.0;

                $resolvedBranchId = ($hasAgencyBranch && ! empty($ag?->branch_id))
                    ? (int) $ag->branch_id
                    : $group->pluck('branch_id')->filter()->map(fn ($id) => (int) $id)->first();

                $branchName = $resolvedBranchId
                    ? ($branchMap->get($resolvedBranchId) ?? ('Branch #' . $resolvedBranchId))
                    : 'Belum dipetakan';

                $agName = $ag?->name ?? ('Agency #' . $agId);

                return (object) [
                    'id'             => $agId,
                    'name'           => $agName,
                    'agency_name'    => $agName,
                    'branch_name'    => $branchName,
                    'is_active'      => $ag && $hasAgencyActive ? (bool) $ag->is_active : true,
                    'total'          => $total,
                    'sudah_qc'       => $selesai,
                    'qc_pct'         => $qcPct,
                    'qc_selesai_pct' => $qcPct,
                    'paham_billing'  => $paham,
                    'perlu_edukasi'  => $edukasi,
                    'edukasi_pct'    => $edukasiPct,
                ];
            })
            ->sort(function ($a, $b) {
                return ($b->qc_pct <=> $a->qc_pct)
                    ?: ($b->sudah_qc <=> $a->sudah_qc)
                    ?: ($b->total <=> $a->total)
                    ?: strcmp(strtolower((string) $a->name), strtolower((string) $b->name));
            })
            ->values();

        $agencyPerformancePayload = $agencyPerformance
            ->map(fn ($a) => [
                'id'            => (int) $a->id,
                'name'          => (string) $a->name,
                'branch_name'   => (string) $a->branch_name,
                'is_active'     => (bool) $a->is_active,
                'total'         => (int) $a->total,
                'qc_selesai'    => (int) $a->sudah_qc,
                'qc_pct'        => (float) $a->qc_pct,
                'paham_billing' => (int) $a->paham_billing,
                'perlu_edukasi' => (int) $a->perlu_edukasi,
                'edukasi_pct'   => (float) $a->edukasi_pct,
            ])
            ->values()
            ->all();

        // 8. Performa Sales (seluruh SF dikirim ringan via JSON untuk search/sort/pagination instan)
        $salesMasterByCode = collect();
        if ($hasSalesTable && Schema::hasColumn('sales', 'kode_sf')) {
            $salesMasterByCode = DB::table('sales')
                ->when(
                    $branchId !== null && Schema::hasColumn('sales', 'branch_id'),
                    fn ($q) => $q->where('branch_id', $branchId)
                )
                ->get()
                ->keyBy(fn ($sf) => strtolower(trim((string) ($sf->kode_sf ?? ''))));
        }

        $allSalesPerformance = $records
            ->filter(fn ($r) => trim((string) ($r->kode_sf ?? '')) !== '' || trim((string) ($r->nama_sf ?? '')) !== '')
            ->groupBy(function ($r) {
                $kode = strtolower(trim((string) ($r->kode_sf ?? '')));
                return $kode !== '' ? 'code:' . $kode : 'name:' . strtolower(trim((string) ($r->nama_sf ?? '')));
            })
            ->map(function (Collection $group) use ($salesMasterByCode, $branchMap, $isComplete, $isPaham, $isPerluEdukasi) {
                $first    = $group->first();
                $kodeRaw  = trim((string) ($first->kode_sf ?? ''));
                $sfMaster = $kodeRaw !== '' ? $salesMasterByCode->get(strtolower($kodeRaw)) : null;

                $namaSf = $group->pluck('nama_sf')
                    ->map(fn ($v) => trim((string) ($v ?? '')))
                    ->first(fn ($v) => $v !== '')
                    ?? (trim((string) ($sfMaster->nama_sf ?? '')) ?: '-');

                $branchNames = $group->pluck('branch_id')
                    ->filter()
                    ->unique()
                    ->map(fn ($id) => $branchMap->get((int) $id))
                    ->filter()
                    ->implode(', ');

                if ($branchNames === '' && isset($sfMaster->branch_id)) {
                    $branchNames = $branchMap->get((int) $sfMaster->branch_id) ?? '-';
                }

                $total   = $group->count();
                $selesai = $group->filter($isComplete)->count();
                $paham   = $group->filter($isPaham)->count();
                $edukasi = $group->filter($isPerluEdukasi)->count();

                $qcPct      = $total > 0 ? round(($selesai / $total) * 100, 1) : 0.0;
                $edukasiPct = $total > 0 ? round(($edukasi / $total) * 100, 1) : 0.0;

                return (object) [
                    'kode_sf'        => $kodeRaw !== '' ? $kodeRaw : ($sfMaster->kode_sf ?? '-'),
                    'nama_sf'        => $namaSf,
                    'branch_name'    => $branchNames !== '' ? $branchNames : '-',
                    'total'          => $total,
                    'sudah_qc'       => $selesai,
                    'qc_selesai_pct' => $qcPct,
                    'paham_billing'  => $paham,
                    'perlu_edukasi'  => $edukasi,
                    'edukasi_pct'    => $edukasiPct,
                ];
            })
            ->sort(function ($a, $b) {
                return ($b->total <=> $a->total)
                    ?: ($b->perlu_edukasi <=> $a->perlu_edukasi)
                    ?: ($b->sudah_qc <=> $a->sudah_qc)
                    ?: strcmp(strtolower((string) $a->nama_sf), strtolower((string) $b->nama_sf));
            })
            ->values();

        $salesPerformancePayload = $allSalesPerformance
            ->map(fn ($s) => [
                'kode_sf'       => (string) $s->kode_sf,
                'nama_sf'       => (string) $s->nama_sf,
                'branch_name'   => (string) $s->branch_name,
                'total'         => (int) $s->total,
                'qc_selesai'    => (int) $s->sudah_qc,
                'qc_pct'        => (float) $s->qc_selesai_pct,
                'paham_billing' => (int) $s->paham_billing,
                'perlu_edukasi' => (int) $s->perlu_edukasi,
                'edukasi_pct'   => (float) $s->edukasi_pct,
            ])
            ->values()
            ->all();

        // Tetap sediakan $salesPerformance (Collection) untuk kompatibilitas
        $salesList = $allSalesPerformance;
        if ($salesSearch !== '') {
            $keyword   = strtolower($salesSearch);
            $salesList = $salesList->filter(fn ($item) =>
                str_contains(strtolower((string) $item->kode_sf), $keyword)
                || str_contains(strtolower((string) $item->nama_sf), $keyword)
                || str_contains(strtolower((string) $item->branch_name), $keyword)
            );
        }

        $salesPerformance = match ($salesSort) {
            'edukasi_desc' => $salesList->sortByDesc('perlu_edukasi')->values(),
            'qc_pct_desc'  => $salesList->sortByDesc('qc_selesai_pct')->values(),
            'qc_pct_asc'   => $salesList->sortBy('qc_selesai_pct')->values(),
            'paham_desc'   => $salesList->sortByDesc('paham_billing')->values(),
            default        => $salesList->sortByDesc('total')->values(),
        };

        return view('dashboards.region', compact(
            'branches',
            'agencies',
            'periods',
            'branchId',
            'agencyId',
            'selectedPeriod',
            'selectedBranchName',
            'selectedAgencyName',
            'selectedPeriodLabel',
            'hasActiveFilter',
            'salesSearch',
            'salesSort',
            'totalPelanggan',
            'qcSelesai',
            'qcInProgress',
            'belumDihubungi',
            'pahamBilling',
            'perluDiedukasi',
            'branchStats',
            'agencyPerformance',
            'salesPerformance',
            'agencyPerformancePayload',
            'salesPerformancePayload'
        ));
    }
}