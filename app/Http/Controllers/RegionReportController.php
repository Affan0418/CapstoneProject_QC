<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RegionReportController extends Controller
{
    public function index(Request $request)
    {
        $ctx = $this->resolveFilterContext($request);

        $branchId             = $ctx['branchId'];
        $agencyId             = $ctx['agencyId'];
        $qcStatus             = $ctx['qcStatus'];
        $billingStatus        = $ctx['billingStatus'];
        $selectedPeriod       = $ctx['selectedPeriod'];
        $search               = $ctx['search'];
        $branches             = $ctx['branches'];
        $agencies             = $ctx['agencies'];
        $periods              = $ctx['periods'];
        $selectedBranchName   = $ctx['selectedBranchName'];
        $selectedAgencyName   = $ctx['selectedAgencyName'];
        $selectedQcLabel      = $ctx['selectedQcLabel'];
        $selectedBillingLabel = $ctx['selectedBillingLabel'];
        $selectedPeriodLabel  = $ctx['selectedPeriodLabel'];
        $hasActiveFilter      = $ctx['hasActiveFilter'];

        $baseQuery = $this->buildFilteredQuery($ctx);

        if (! $baseQuery) {
            $reports = new LengthAwarePaginator([], 0, 15, 1, [
                'path'  => $request->url(),
                'query' => $request->query(),
            ]);
            $totalPelanggan = 0;
            $qcSelesai      = 0;
            $pahamBilling   = 0;
            $perluDiedukasi = 0;

            return view('region.reports.index', compact(
                'branches',
                'agencies',
                'periods',
                'branchId',
                'agencyId',
                'qcStatus',
                'billingStatus',
                'selectedPeriod',
                'search',
                'selectedBranchName',
                'selectedAgencyName',
                'selectedQcLabel',
                'selectedBillingLabel',
                'selectedPeriodLabel',
                'hasActiveFilter',
                'reports',
                'totalPelanggan',
                'qcSelesai',
                'pahamBilling',
                'perluDiedukasi'
            ));
        }

        $calledIds = $this->getCalledIds($ctx['callLookupMode']);

        $statCols = ['customers.id'];
        if ($ctx['hasQcTable']) {
            $statCols[] = 'qc_records.id as qc_id';
            if ($ctx['hasQcStatusCol']) {
                $statCols[] = 'qc_records.qc_status';
            }
            if ($ctx['hasFinalCallCol']) {
                $statCols[] = 'qc_records.final_call_status';
            }
            if ($ctx['hasBillingCol']) {
                $statCols[] = 'qc_records.pemahaman_billing';
            }
        }

        $allForStats    = (clone $baseQuery)->select($statCols)->get();
        $totalPelanggan = $allForStats->count();
        $qcSelesai      = $allForStats->filter(
            fn ($row) => $this->classifyQcStatus($row, $calledIds, $ctx)['stage'] === 'complete'
        )->count();
        $pahamBilling   = $allForStats->filter(
            fn ($row) => $this->classifyBillingStatus($row->pemahaman_billing ?? null)['stage'] === 'paham'
        )->count();
        $perluDiedukasi = $allForStats->filter(
            fn ($row) => $this->classifyBillingStatus($row->pemahaman_billing ?? null)['stage'] === 'perlu_diedukasi'
        )->count();

        $reports = (clone $baseQuery)
            ->orderByDesc('customers.id')
            ->paginate(15)
            ->withQueryString();

        $reports->getCollection()->transform(function ($row) use ($calledIds, $ctx) {
            return $this->decorateReportRow($row, $calledIds, $ctx);
        });

        return view('region.reports.index', compact(
            'branches',
            'agencies',
            'periods',
            'branchId',
            'agencyId',
            'qcStatus',
            'billingStatus',
            'selectedPeriod',
            'search',
            'selectedBranchName',
            'selectedAgencyName',
            'selectedQcLabel',
            'selectedBillingLabel',
            'selectedPeriodLabel',
            'hasActiveFilter',
            'reports',
            'totalPelanggan',
            'qcSelesai',
            'pahamBilling',
            'perluDiedukasi'
        ));
    }

    public function exportCsv(Request $request)
    {
        $ctx       = $this->resolveFilterContext($request);
        $query     = $this->buildFilteredQuery($ctx);
        $calledIds = $this->getCalledIds($ctx['callLookupMode']);

        $records = $query
            ? $query->orderByDesc('customers.id')->get()->map(
                fn ($row) => $this->decorateReportRow($row, $calledIds, $ctx)
            )
            : collect();

        $periodSlug = $ctx['selectedPeriod'] === 'all'
            ? 'Semua_Periode'
            : preg_replace('/[^A-Za-z0-9_-]/', '_', $ctx['selectedPeriod']);
        $filename = "Laporan_QC_Region_Sumbagsel_{$periodSlug}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'No',
                'Service ID',
                'Order ID',
                'Nama Pelanggan',
                'No. HP Utama',
                'Branch',
                'Agency (SPV)',
                'Kode SF',
                'Nama SF',
                'Paket',
                'Tanggal PS',
                'Status Panggilan Akhir',
                'Status QC',
                'Pemahaman Billing',
                'PIC QC',
                'Tanggal QC',
                'Catatan QC',
            ], ';');

            foreach ($records as $index => $row) {
                $tanggalPs = '-';
                if (! empty($row->tanggal_ps)) {
                    try {
                        $tanggalPs = Carbon::parse($row->tanggal_ps)->format('Y-m-d');
                    } catch (\Throwable $e) {
                        $tanggalPs = (string) $row->tanggal_ps;
                    }
                }

                $tanggalQc = '-';
                if (! empty($row->tanggal_qc)) {
                    try {
                        $tanggalQc = Carbon::parse($row->tanggal_qc)->format('Y-m-d');
                    } catch (\Throwable $e) {
                        $tanggalQc = (string) $row->tanggal_qc;
                    }
                }

                fputcsv($file, [
                    $index + 1,
                    $row->service_id ?? '-',
                    $row->order_id ?? '-',
                    $row->nama_pelanggan ?? '-',
                    $row->no_hp_utama ?? '-',
                    $row->branch_name ?? '-',
                    $row->agency_name ?? '-',
                    $row->kode_sf ?? '-',
                    $row->nama_sf ?? '-',
                    $row->paket ?? '-',
                    $tanggalPs,
                    $row->final_call_status ?? '-',
                    $row->qc_label ?? 'Belum Dihubungi',
                    $row->billing_label ?? 'Belum Dikonfirmasi',
                    $row->pic_qc ?? '-',
                    $tanggalQc,
                    $row->catatan ?? '-',
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function resolveFilterContext(Request $request): array
    {
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $agencyId = $request->filled('agency_id') ? (int) $request->input('agency_id') : null;
        $search   = trim((string) $request->input('q', $request->input('search', '')));

        $rawQcStatus = strtolower(trim((string) $request->input('qc_status', $request->input('status_qc', ''))));
        $qcStatus = match ($rawQcStatus) {
            'complete', 'selesai', 'done', 'sudah_qc', 'sudah qc' => 'complete',
            'in_progress', 'in progress', 'progress', 'proses'    => 'in_progress',
            'belum_qc', 'belum', 'belum_dihubungi'                => 'belum_qc',
            default                                               => '',
        };

        $rawBilling = strtolower(trim((string) $request->input('billing_status', $request->input('pemahaman_billing', ''))));
        $billingStatus = match ($rawBilling) {
            'paham', 'sudah_paham'                                                            => 'paham',
            'perlu_edukasi', 'perlu_diedukasi', 'perlu edukasi', 'perlu diedukasi', 'edukasi' => 'perlu_diedukasi',
            'belum_dikonfirmasi', 'belum'                                                     => 'belum_dikonfirmasi',
            default                                                                           => '',
        };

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

        $allBranches     = collect();
        $branches        = collect();
        $hasBranchActive = Schema::hasTable('branches') && Schema::hasColumn('branches', 'is_active');
        if (Schema::hasTable('branches')) {
            $bCols       = $hasBranchActive ? ['id', 'name', 'is_active'] : ['id', 'name'];
            $allBranches = DB::table('branches')->orderBy('name')->get($bCols);
            $branches    = $hasBranchActive
                ? $allBranches->filter(fn ($b) => (bool) $b->is_active)->values()
                : $allBranches;
        }
        $branchMap = $allBranches->pluck('name', 'id');

        if ($branchId !== null && ! $branchMap->has($branchId)) {
            $branchId = null;
        }

        $allAgencies    = collect();
        $activeAgencies = collect();
        if (Schema::hasTable('agencies')) {
            $aCols           = ['id', 'name'];
            $hasAgencyActive = Schema::hasColumn('agencies', 'is_active');
            $hasAgencyBranch = Schema::hasColumn('agencies', 'branch_id');
            if ($hasAgencyActive) {
                $aCols[] = 'is_active';
            }
            if ($hasAgencyBranch) {
                $aCols[] = 'branch_id';
            }
            $allAgencies    = DB::table('agencies')->orderBy('name')->get($aCols);
            $activeAgencies = $hasAgencyActive
                ? $allAgencies->filter(fn ($a) => (bool) $a->is_active)->values()
                : $allAgencies;
        }
        $agencyMap = $allAgencies->pluck('name', 'id');

        $agencies = $activeAgencies;
        if ($branchId !== null) {
            if (Schema::hasTable('agencies') && Schema::hasColumn('agencies', 'branch_id')) {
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

        if ($agencyId !== null && ! $agencies->contains(fn ($ag) => (int) $ag->id === $agencyId)) {
            $agencyId = null;
        }

        $periods = collect();
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'tanggal_ps')) {
            $periods = DB::table('customers')
                ->whereNotNull('tanggal_ps')
                ->distinct()
                ->pluck('tanggal_ps')
                ->map(function ($date) {
                    try {
                        return Carbon::parse($date)->format('Y-m');
                    } catch (\Throwable $e) {
                        return null;
                    }
                })
                ->filter()
                ->unique()
                ->sortDesc()
                ->values()
                ->map(fn ($ym) => [
                    'value' => $ym,
                    'label' => Carbon::createFromFormat('!Y-m', $ym)
                        ->startOfMonth()
                        ->locale('id')
                        ->translatedFormat('F Y'),
                ]);
        }

        $hasQcTable      = Schema::hasTable('qc_records');
        $hasQcStatusCol  = $hasQcTable && Schema::hasColumn('qc_records', 'qc_status');
        $hasFinalCallCol = $hasQcTable && Schema::hasColumn('qc_records', 'final_call_status');
        $hasBillingCol   = $hasQcTable && Schema::hasColumn('qc_records', 'pemahaman_billing');
        $hasQcByCol      = $hasQcTable && Schema::hasColumn('qc_records', 'qc_by');
        $hasUsersTable   = Schema::hasTable('users');

        $callLookupMode = null;
        if (Schema::hasTable('qc_calls')) {
            if (Schema::hasColumn('qc_calls', 'customer_id')) {
                $callLookupMode = 'customer_id';
            } elseif (Schema::hasColumn('qc_calls', 'qc_record_id')) {
                $callLookupMode = 'qc_record_id';
            }
        }

        $selectedBranchName   = $branchId !== null ? ($branchMap->get($branchId) ?? null) : null;
        $selectedAgencyName   = $agencyId !== null ? ($agencyMap->get($agencyId) ?? null) : null;
        $selectedQcLabel      = match ($qcStatus) {
            'complete'    => 'QC Selesai',
            'in_progress' => 'QC In Progress',
            'belum_qc'    => 'Belum Dihubungi',
            default       => 'Semua Status QC',
        };
        $selectedBillingLabel = match ($billingStatus) {
            'paham'              => 'Sudah Paham',
            'perlu_diedukasi'    => 'Perlu Diedukasi',
            'belum_dikonfirmasi' => 'Belum Dikonfirmasi',
            default              => 'Semua Status Billing',
        };
        $selectedPeriodLabel = 'Semua Periode';
        if ($selectedPeriod !== 'all') {
            $matchedPeriod       = $periods->firstWhere('value', $selectedPeriod);
            $selectedPeriodLabel = $matchedPeriod['label'] ?? $selectedPeriod;
        }

        $hasActiveFilter = ($branchId !== null)
            || ($agencyId !== null)
            || ($qcStatus !== '')
            || ($billingStatus !== '')
            || ($selectedPeriod !== 'all')
            || ($search !== '');

        return compact(
            'branches',
            'agencies',
            'periods',
            'branchMap',
            'agencyMap',
            'branchId',
            'agencyId',
            'qcStatus',
            'billingStatus',
            'selectedPeriod',
            'search',
            'selectedBranchName',
            'selectedAgencyName',
            'selectedQcLabel',
            'selectedBillingLabel',
            'selectedPeriodLabel',
            'hasActiveFilter',
            'hasQcTable',
            'hasQcStatusCol',
            'hasFinalCallCol',
            'hasBillingCol',
            'hasQcByCol',
            'hasUsersTable',
            'callLookupMode'
        );
    }

    private function buildFilteredQuery(array $ctx): ?Builder
    {
        if (! Schema::hasTable('customers')) {
            return null;
        }

        $query = DB::table('customers');

        $hasBranchesJoin = Schema::hasTable('branches') && Schema::hasColumn('customers', 'branch_id');
        if ($hasBranchesJoin) {
            $query->leftJoin('branches', 'branches.id', '=', 'customers.branch_id');
        }

        $hasAgenciesJoin = Schema::hasTable('agencies') && Schema::hasColumn('customers', 'agency_id');
        if ($hasAgenciesJoin) {
            $query->leftJoin('agencies', 'agencies.id', '=', 'customers.agency_id');
        }

        if ($ctx['hasQcTable']) {
            $latestQcSub = DB::table('qc_records')
                ->selectRaw('MAX(id) as id, customer_id')
                ->groupBy('customer_id');

            $query->leftJoinSub($latestQcSub, 'latest_qc', function ($join) {
                $join->on('latest_qc.customer_id', '=', 'customers.id');
            })->leftJoin('qc_records', 'qc_records.id', '=', 'latest_qc.id');
        }

        $hasQcUsersJoin = $ctx['hasQcTable'] && $ctx['hasQcByCol'] && $ctx['hasUsersTable'];
        if ($hasQcUsersJoin) {
            $query->leftJoin('users as qc_users', 'qc_users.id', '=', 'qc_records.qc_by');
        }

        if ($ctx['branchId'] !== null && Schema::hasColumn('customers', 'branch_id')) {
            $query->where('customers.branch_id', $ctx['branchId']);
        }
        if ($ctx['agencyId'] !== null && Schema::hasColumn('customers', 'agency_id')) {
            $query->where('customers.agency_id', $ctx['agencyId']);
        }

        if (
            $ctx['selectedPeriod'] !== 'all'
            && Schema::hasColumn('customers', 'tanggal_ps')
            && preg_match('/^\d{4}-\d{2}$/', $ctx['selectedPeriod'])
        ) {
            [$year, $month] = explode('-', $ctx['selectedPeriod']);
            $query->whereYear('customers.tanggal_ps', (int) $year)
                  ->whereMonth('customers.tanggal_ps', (int) $month);
        }

        $searchableCustomerCols = array_values(array_filter(
            ['nama_pelanggan', 'service_id', 'order_id', 'no_hp_utama', 'kode_sf', 'nama_sf'],
            fn ($col) => Schema::hasColumn('customers', $col)
        ));

        if ($ctx['search'] !== '' && (! empty($searchableCustomerCols) || $hasBranchesJoin || $hasAgenciesJoin)) {
            $keyword = $ctx['search'];
            $query->where(function ($q) use ($keyword, $searchableCustomerCols, $hasBranchesJoin, $hasAgenciesJoin) {
                $first = true;
                foreach ($searchableCustomerCols as $col) {
                    $method = $first ? 'where' : 'orWhere';
                    $q->{$method}("customers.{$col}", 'like', "%{$keyword}%");
                    $first = false;
                }
                if ($hasBranchesJoin) {
                    $method = $first ? 'where' : 'orWhere';
                    $q->{$method}('branches.name', 'like', "%{$keyword}%");
                    $first = false;
                }
                if ($hasAgenciesJoin) {
                    $method = $first ? 'where' : 'orWhere';
                    $q->{$method}('agencies.name', 'like', "%{$keyword}%");
                }
            });
        }

        if ($ctx['qcStatus'] !== '' && $ctx['hasQcTable'] && $ctx['hasQcStatusCol']) {
            $completeSql  = "LOWER(TRIM(COALESCE(qc_records.qc_status, ''))) IN ('complete', 'selesai', 'done', 'sudah_qc', 'sudah qc')";
            $notComplete  = "LOWER(TRIM(COALESCE(qc_records.qc_status, ''))) NOT IN ('complete', 'selesai', 'done', 'sudah_qc', 'sudah qc')";
            $attemptedSql = "LOWER(TRIM(COALESCE(qc_records.final_call_status, ''))) NOT IN ('', 'belum_dihubungi')";
            $progressSql  = "LOWER(TRIM(COALESCE(qc_records.qc_status, ''))) IN ('in progress', 'in_progress', 'proses')";

            $hasCallSignals = $ctx['hasFinalCallCol'] || $ctx['callLookupMode'] !== null;

            if ($ctx['qcStatus'] === 'complete') {
                $query->whereRaw($completeSql);
            } elseif ($ctx['qcStatus'] === 'in_progress') {
                $query->whereRaw($notComplete)->where(function ($q) use ($ctx, $hasCallSignals, $attemptedSql, $progressSql) {
                    if ($hasCallSignals) {
                        $usedFirst = false;
                        if ($ctx['hasFinalCallCol']) {
                            $q->whereRaw($attemptedSql);
                            $usedFirst = true;
                        }
                        if ($ctx['callLookupMode'] === 'customer_id') {
                            $method = $usedFirst ? 'orWhereExists' : 'whereExists';
                            $q->{$method}(function ($sub) {
                                $sub->select(DB::raw(1))
                                    ->from('qc_calls')
                                    ->whereColumn('qc_calls.customer_id', 'customers.id');
                            });
                        } elseif ($ctx['callLookupMode'] === 'qc_record_id') {
                            $method = $usedFirst ? 'orWhereExists' : 'whereExists';
                            $q->{$method}(function ($sub) {
                                $sub->select(DB::raw(1))
                                    ->from('qc_calls')
                                    ->whereColumn('qc_calls.qc_record_id', 'qc_records.id');
                            });
                        }
                    } else {
                        $q->whereRaw($progressSql);
                    }
                });
            } elseif ($ctx['qcStatus'] === 'belum_qc') {
                $query->whereRaw($notComplete)->where(function ($q) use ($ctx, $hasCallSignals, $attemptedSql, $progressSql) {
                    if ($hasCallSignals) {
                        if ($ctx['hasFinalCallCol']) {
                            $q->whereRaw("NOT ({$attemptedSql})");
                        }
                        if ($ctx['callLookupMode'] === 'customer_id') {
                            $q->whereNotExists(function ($sub) {
                                $sub->select(DB::raw(1))
                                    ->from('qc_calls')
                                    ->whereColumn('qc_calls.customer_id', 'customers.id');
                            });
                        } elseif ($ctx['callLookupMode'] === 'qc_record_id') {
                            $q->whereNotExists(function ($sub) {
                                $sub->select(DB::raw(1))
                                    ->from('qc_calls')
                                    ->whereColumn('qc_calls.qc_record_id', 'qc_records.id');
                            });
                        }
                    } else {
                        $q->whereRaw("NOT ({$progressSql})");
                    }
                });
            }
        }

        if ($ctx['billingStatus'] !== '' && $ctx['hasQcTable'] && $ctx['hasBillingCol']) {
            if ($ctx['billingStatus'] === 'paham') {
                $query->whereRaw("LOWER(TRIM(COALESCE(qc_records.pemahaman_billing, ''))) IN ('paham', 'sudah_paham')");
            } elseif ($ctx['billingStatus'] === 'perlu_diedukasi') {
                $query->whereRaw("LOWER(TRIM(COALESCE(qc_records.pemahaman_billing, ''))) IN ('perlu_diedukasi', 'perlu diedukasi', 'perlu_edukasi', 'perlu edukasi')");
            } elseif ($ctx['billingStatus'] === 'belum_dikonfirmasi') {
                $query->whereRaw("LOWER(TRIM(COALESCE(qc_records.pemahaman_billing, ''))) NOT IN ('paham', 'sudah_paham', 'perlu_diedukasi', 'perlu diedukasi', 'perlu_edukasi', 'perlu edukasi')");
            }
        }

        $selects = ['customers.id'];
        foreach ([
            'service_id',
            'order_id',
            'nama_pelanggan',
            'no_hp_utama',
            'kode_sf',
            'nama_sf',
            'paket',
            'tanggal_ps',
        ] as $col) {
            if (Schema::hasColumn('customers', $col)) {
                $selects[] = "customers.{$col}";
            }
        }

        if ($hasBranchesJoin) {
            $selects[] = 'branches.name as branch_name';
        }
        if ($hasAgenciesJoin) {
            $selects[] = 'agencies.name as agency_name';
        }
        if ($ctx['hasQcTable']) {
            $selects[] = 'qc_records.id as qc_id';
            foreach ([
                'qc_by',
                'qc_status',
                'final_call_status',
                'pemahaman_billing',
                'pic_qc',
                'tanggal_qc',
                'catatan',
            ] as $qCol) {
                if (Schema::hasColumn('qc_records', $qCol)) {
                    $selects[] = "qc_records.{$qCol}";
                }
            }
        }
        if ($hasQcUsersJoin) {
            $selects[] = 'qc_users.name as qc_by_name';
            if (Schema::hasColumn('users', 'role')) {
                $selects[] = 'qc_users.role as qc_by_role';
            }
        }

        return $query->select($selects);
    }

    private function getCalledIds(?string $callLookupMode): Collection
    {
        if ($callLookupMode === 'customer_id') {
            return DB::table('qc_calls')
                ->whereNotNull('customer_id')
                ->distinct()
                ->pluck('customer_id')
                ->flip();
        }

        if ($callLookupMode === 'qc_record_id') {
            return DB::table('qc_calls')
                ->whereNotNull('qc_record_id')
                ->distinct()
                ->pluck('qc_record_id')
                ->flip();
        }

        return collect();
    }

    private function classifyQcStatus(object $row, Collection $calledIds, array $ctx): array
    {
        $status = strtolower(trim((string) ($row->qc_status ?? '')));
        if (in_array($status, ['complete', 'selesai', 'done', 'sudah_qc', 'sudah qc'], true)) {
            return ['stage' => 'complete', 'label' => 'QC Selesai', 'badge' => 'badge-success'];
        }

        $callStatus        = $ctx['hasFinalCallCol'] ? strtolower(trim((string) ($row->final_call_status ?? ''))) : '';
        $attemptedByStatus = $ctx['hasFinalCallCol'] && $callStatus !== '' && $callStatus !== 'belum_dihubungi';

        $attemptedByCalls = false;
        if ($ctx['callLookupMode'] === 'customer_id') {
            $attemptedByCalls = $calledIds->has($row->id);
        } elseif ($ctx['callLookupMode'] === 'qc_record_id' && ! empty($row->qc_id)) {
            $attemptedByCalls = $calledIds->has($row->qc_id);
        }

        if ($ctx['hasFinalCallCol'] || $ctx['callLookupMode'] !== null) {
            if ($attemptedByStatus || $attemptedByCalls) {
                return ['stage' => 'in_progress', 'label' => 'In Progress', 'badge' => 'badge-warning'];
            }
            return ['stage' => 'belum_dihubungi', 'label' => 'Belum Dihubungi', 'badge' => 'badge-neutral'];
        }

        if (in_array($status, ['in progress', 'in_progress', 'proses'], true)) {
            return ['stage' => 'in_progress', 'label' => 'In Progress', 'badge' => 'badge-warning'];
        }

        return ['stage' => 'belum_dihubungi', 'label' => 'Belum Dihubungi', 'badge' => 'badge-neutral'];
    }

    private function classifyBillingStatus(?string $rawBilling): array
    {
        $val = strtolower(trim((string) ($rawBilling ?? '')));
        if (in_array($val, ['paham', 'sudah_paham'], true)) {
            return ['stage' => 'paham', 'label' => 'Sudah Paham', 'badge' => 'badge-info'];
        }
        if (in_array($val, ['perlu_diedukasi', 'perlu diedukasi', 'perlu_edukasi', 'perlu edukasi'], true)) {
            return ['stage' => 'perlu_diedukasi', 'label' => 'Perlu Diedukasi', 'badge' => 'badge-warning'];
        }

        return ['stage' => 'belum_dikonfirmasi', 'label' => 'Belum Dikonfirmasi', 'badge' => 'badge-neutral'];
    }

    private function decorateReportRow(object $row, Collection $calledIds, array $ctx): object
    {
        $qc      = $this->classifyQcStatus($row, $calledIds, $ctx);
        $billing = $this->classifyBillingStatus($row->pemahaman_billing ?? null);

        $row->qc_stage      = $qc['stage'];
        $row->qc_label      = $qc['label'];
        $row->qc_badge      = $qc['badge'];
        $row->billing_stage = $billing['stage'];
        $row->billing_label = $billing['label'];
        $row->billing_badge = $billing['badge'];

        $qcByRole = strtolower(trim((string) ($row->qc_by_role ?? '')));
        $row->qc_role_label = match ($qcByRole) {
            'region'       => 'Region',
            'admin_branch' => 'Branch',
            'agency'       => 'Agency',
            default        => null,
        };
        $row->has_qc_activity = ! empty($row->qc_by)
            || $qc['stage'] === 'complete'
            || $qc['stage'] === 'in_progress';

        return $row;
    }
}