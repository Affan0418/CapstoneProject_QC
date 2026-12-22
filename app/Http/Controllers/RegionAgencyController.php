<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RegionAgencyController extends Controller
{
    public function index(Request $request)
    {
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $search   = trim((string) $request->input('q', $request->input('search', '')));
        $status   = strtolower(trim((string) $request->input('status', '')));
        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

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

        // 1. Master Branches (aktif untuk dropdown, semua untuk lookup nama)
        $allBranches     = collect();
        $branches        = collect();
        $hasBranchActive = Schema::hasTable('branches') && Schema::hasColumn('branches', 'is_active');

        if (Schema::hasTable('branches')) {
            $branchCols  = $hasBranchActive ? ['id', 'name', 'is_active'] : ['id', 'name'];
            $allBranches = DB::table('branches')->orderBy('name')->get($branchCols);
            $branches    = $hasBranchActive
                ? $allBranches->filter(fn ($b) => (bool) $b->is_active)->values()
                : $allBranches;
        }
        $branchMap = $allBranches->pluck('name', 'id');

        if ($branchId !== null && ! $branchMap->has($branchId)) {
            $branchId = null;
        }

        // 2. Opsi Periode PS dinamis dari kolom customers.tanggal_ps
        $periods           = collect();
        $hasCustomersTable = Schema::hasTable('customers');
        $hasCustBranch     = $hasCustomersTable && Schema::hasColumn('customers', 'branch_id');
        $hasCustAgency     = $hasCustomersTable && Schema::hasColumn('customers', 'agency_id');
        $hasCustTanggalPs  = $hasCustomersTable && Schema::hasColumn('customers', 'tanggal_ps');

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
                        ->startOfMonth()
                        ->locale('id')
                        ->translatedFormat('F Y'),
                ]);
        }

        // Label metadata dinamis untuk Hero Banner & Reset Filter
        $selectedBranchName  = $branchId !== null ? ($branchMap->get($branchId) ?? null) : null;
        $selectedStatusLabel = match ($status) {
            'active'   => 'Agency Aktif',
            'inactive' => 'Agency Nonaktif',
            default    => 'Semua Status',
        };
        $selectedPeriodLabel = 'Semua Periode';
        if ($selectedPeriod !== 'all') {
            $matchedPeriod       = $periods->firstWhere('value', $selectedPeriod);
            $selectedPeriodLabel = $matchedPeriod['label'] ?? $selectedPeriod;
        }
        $hasActiveFilter = ($branchId !== null)
            || ($status !== '')
            || ($selectedPeriod !== 'all')
            || ($search !== '');

        // 3. Master Agencies (ambil kolom secara defensif)
        $allAgencies     = collect();
        $hasAgencyActive = false;
        $hasAgencyBranch = false;

        if (Schema::hasTable('agencies')) {
            $agencyCols = ['id', 'name'];
            foreach ([
                'code', 'kode_agency',
                'pic_name', 'nama_pic', 'contact_person',
                'phone', 'pic_phone', 'no_hp', 'no_hp_pic',
                'is_active', 'branch_id',
            ] as $optCol) {
                if (Schema::hasColumn('agencies', $optCol)) {
                    $agencyCols[] = $optCol;
                }
            }
            $hasAgencyActive = in_array('is_active', $agencyCols, true);
            $hasAgencyBranch = in_array('branch_id', $agencyCols, true);

            $allAgencies = DB::table('agencies')->orderBy('name')->get($agencyCols);
        }

        // Fallback lookup kontak PIC dari tabel users (role = agency)
        $picUsersByAgency = collect();
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'agency_id')) {
            $userCols = ['agency_id', 'name'];
            foreach (['phone', 'no_hp', 'no_telepon', 'branch_id'] as $uCol) {
                if (Schema::hasColumn('users', $uCol)) {
                    $userCols[] = $uCol;
                }
            }

            $userQuery = DB::table('users')->whereNotNull('agency_id');
            if (Schema::hasColumn('users', 'role')) {
                $userQuery->where('role', 'agency');
            }
            if ($branchId !== null && in_array('branch_id', $userCols, true)) {
                $userQuery->where('branch_id', $branchId);
            }
            $picUsersByAgency = $userQuery->orderBy('id')->get($userCols)->groupBy('agency_id');
        }

        // 4. Fallback relasi Branch-Agency dari customers (dipakai HANYA jika agencies.branch_id belum ada / NULL)
        $customerBranchesByAgency = collect();
        if ($hasCustAgency && $hasCustBranch) {
            $customerBranchesByAgency = DB::table('customers')
                ->whereNotNull('agency_id')
                ->whereNotNull('branch_id')
                ->distinct()
                ->get(['agency_id', 'branch_id'])
                ->groupBy(fn ($r) => (int) $r->agency_id)
                ->map(fn ($rows) => $rows->pluck('branch_id')->map(fn ($id) => (int) $id)->unique()->values()->all());
        }

        // 5. Query Customers + 1 QC record terbaru per pelanggan sesuai filter Branch & Periode PS
        $records = collect();
        if ($hasCustomersTable) {
            $customerQuery = DB::table('customers');
            $hasQcTable    = Schema::hasTable('qc_records') && Schema::hasColumn('qc_records', 'customer_id');

            if ($hasQcTable) {
                $latestQcSub = DB::table('qc_records')
                    ->selectRaw('MAX(id) as id, customer_id')
                    ->groupBy('customer_id');

                $customerQuery->leftJoinSub($latestQcSub, 'latest_qc', function ($join) {
                    $join->on('latest_qc.customer_id', '=', 'customers.id');
                })->leftJoin('qc_records', 'qc_records.id', '=', 'latest_qc.id');
            }

            if ($branchId !== null && $hasCustBranch) {
                $customerQuery->where('customers.branch_id', $branchId);
            }

            if ($selectedPeriod !== 'all' && $hasCustTanggalPs) {
                $periodStart = Carbon::createFromFormat('!Y-m', $selectedPeriod)->startOfMonth();
                $periodNext  = $periodStart->copy()->addMonth();

                $customerQuery->where('customers.tanggal_ps', '>=', $periodStart->toDateString())
                              ->where('customers.tanggal_ps', '<', $periodNext->toDateString());
            }

            $selectCols = ['customers.id'];
            if ($hasCustBranch) {
                $selectCols[] = 'customers.branch_id';
            }
            if ($hasCustAgency) {
                $selectCols[] = 'customers.agency_id';
            }

            if ($hasQcTable) {
                $selectCols[] = 'qc_records.id as qc_id';
                if (Schema::hasColumn('qc_records', 'qc_status')) {
                    $selectCols[] = 'qc_records.qc_status';
                }
                if (Schema::hasColumn('qc_records', 'pemahaman_billing')) {
                    $selectCols[] = 'qc_records.pemahaman_billing';
                }
            }

            $records = $customerQuery->get($selectCols);
        }

        // Helper klasifikasi status QC & Pemahaman Billing (sinkron dengan Dashboard Region & Branch)
        $isComplete = function ($row): bool {
            $val = strtolower(trim((string) ($row->qc_status ?? '')));
            return in_array($val, ['complete', 'selesai', 'done', 'sudah_qc', 'sudah qc'], true);
        };

        $isPaham = function ($row): bool {
            $val = strtolower(trim((string) ($row->pemahaman_billing ?? '')));
            return in_array($val, ['paham', 'sudah_paham'], true);
        };

        $isPerluEdukasi = function ($row): bool {
            $val = strtolower(trim((string) ($row->pemahaman_billing ?? '')));
            return in_array($val, ['perlu_diedukasi', 'perlu diedukasi', 'perlu_edukasi', 'perlu edukasi'], true);
        };

        // 6. Susun data kinerja per Agency
        $agencies = $allAgencies
            ->map(function ($ag) use (
                $records,
                $branchMap,
                $customerBranchesByAgency,
                $picUsersByAgency,
                $hasAgencyActive,
                $hasAgencyBranch,
                $branchId,
                $isComplete,
                $isPaham,
                $isPerluEdukasi
            ) {
                $agId     = (int) $ag->id;
                $isActive = $hasAgencyActive ? (bool) $ag->is_active : true;

                // Aturan 1 agency = 1 branch: utamakan penuh agencies.branch_id
                $linkedBranchIds = collect();
                if ($hasAgencyBranch && ! empty($ag->branch_id)) {
                    $linkedBranchIds->push((int) $ag->branch_id);
                } else {
                    foreach ($customerBranchesByAgency->get($agId, []) as $cBranchId) {
                        $linkedBranchIds->push((int) $cBranchId);
                    }
                }
                $linkedBranchIds = $linkedBranchIds->unique()->values()->all();

                $displayBranchIds = $branchId !== null ? [$branchId] : $linkedBranchIds;
                $branchNameText   = collect($displayBranchIds)
                    ->map(fn ($id) => $branchMap->get($id))
                    ->filter()
                    ->implode(', ');

                $singleBranchId = count($displayBranchIds) === 1 ? $displayBranchIds[0] : null;

                // Ambil data pelanggan & metrik QC agency
                $agRows  = $records->filter(fn ($r) => (int) ($r->agency_id ?? 0) === $agId);
                $total   = $agRows->count();
                $selesai = $agRows->filter($isComplete)->count();
                $paham   = $agRows->filter($isPaham)->count();
                $edukasi = $agRows->filter($isPerluEdukasi)->count();
                $pct     = $total > 0 ? round(($selesai / $total) * 100, 1) : 0;

                // Kontak PIC: prioritaskan kolom agencies, fallback akun user pada branch yang sama
                $picUsers = $picUsersByAgency->get($agId, collect());
                $picUser  = $singleBranchId !== null
                    ? ($picUsers->first(fn ($u) => isset($u->branch_id) && (int) $u->branch_id === $singleBranchId) ?? $picUsers->first())
                    : $picUsers->first();

                $picName  = trim((string) ($ag->pic_name ?? $ag->nama_pic ?? $ag->contact_person ?? ''))
                    ?: trim((string) ($picUser->name ?? ''));
                $picPhone = trim((string) ($ag->pic_phone ?? $ag->no_hp_pic ?? $ag->phone ?? $ag->no_hp ?? ''))
                    ?: trim((string) ($picUser->phone ?? $picUser->no_hp ?? $picUser->no_telepon ?? ''));

                return (object) [
                    'id'                => $agId,
                    'name'              => $ag->name ?? '-',
                    'agency_name'       => $ag->name ?? '-',
                    'code'              => $ag->code ?? $ag->kode_agency ?? null,
                    'pic_name'          => $picName !== '' ? $picName : null,
                    'phone'             => $picPhone !== '' ? $picPhone : null,
                    'pic_phone'         => $picPhone !== '' ? $picPhone : null,
                    'is_active'         => $isActive,
                    'status'            => $isActive ? 'active' : 'inactive',
                    'branch_id'         => $singleBranchId,
                    'linked_branch_ids' => $linkedBranchIds,
                    'branch_name'       => $branchNameText !== '' ? $branchNameText : 'Belum dipetakan',
                    'total'             => $total,
                    'total_pelanggan'   => $total,
                    'sudah_qc'          => $selesai,
                    'qc_selesai'        => $selesai,
                    'qc_selesai_pct'    => $pct,
                    'paham_billing'     => $paham,
                    'perlu_edukasi'     => $edukasi,
                    'perlu_diedukasi'   => $edukasi,
                ];
            })
            ->filter(function ($item) use ($status, $branchId, $search) {
                if ($status === 'active' && ! $item->is_active) {
                    return false;
                }
                if ($status === 'inactive' && $item->is_active) {
                    return false;
                }
                if ($branchId !== null && ! in_array($branchId, $item->linked_branch_ids, true)) {
                    return false;
                }
                if ($search !== '') {
                    $q = strtolower($search);
                    $haystack = strtolower(implode(' ', array_filter([
                        $item->name ?? '',
                        $item->code ?? '',
                        $item->pic_name ?? '',
                        $item->phone ?? '',
                        $item->branch_name ?? '',
                    ])));
                    if (! str_contains($haystack, $q)) {
                        return false;
                    }
                }
                return true;
            })
            ->sort(function ($a, $b) {
                return ($b->qc_selesai_pct <=> $a->qc_selesai_pct)
                    ?: ($b->qc_selesai <=> $a->qc_selesai)
                    ?: ($b->total_pelanggan <=> $a->total_pelanggan)
                    ?: strcmp(strtolower((string) $a->name), strtolower((string) $b->name));
            })
            ->values();

        // 7. Hitung 4 Kartu Ringkasan KPI (rata-rata tertimbang & performa tertinggi dari seluruh data terfilter)
        $totalAgencies    = $agencies->count();
        $activeAgencies   = $agencies->where('is_active', true)->count();
        $inactiveAgencies = max(0, $totalAgencies - $activeAgencies);
        $totalCustomers   = (int) $agencies->sum('total');
        $totalQcDone      = (int) $agencies->sum('sudah_qc');
        $perluDiedukasi   = (int) $agencies->sum('perlu_edukasi');
        $avgQcCompletion  = $totalCustomers > 0 ? round(($totalQcDone / $totalCustomers) * 100, 1) : 0;

        $bestAgencyRow = $agencies
            ->filter(fn ($ag) => $ag->total > 0 && $ag->sudah_qc > 0)
            ->sort(fn ($a, $b) => ($b->qc_selesai_pct <=> $a->qc_selesai_pct)
                ?: ($b->sudah_qc <=> $a->sudah_qc)
                ?: ($b->total <=> $a->total))
            ->first();

        $bestAgencyPct  = $bestAgencyRow ? (int) round(($bestAgencyRow->sudah_qc / $bestAgencyRow->total) * 100) : 0;
        $bestAgencyName = $bestAgencyRow ? $bestAgencyRow->name : 'Belum ada QC selesai';

        return view('region.agencies.index', compact(
            'branches',
            'periods',
            'branchId',
            'status',
            'selectedPeriod',
            'search',
            'selectedBranchName',
            'selectedStatusLabel',
            'selectedPeriodLabel',
            'hasActiveFilter',
            'agencies',
            'totalAgencies',
            'activeAgencies',
            'inactiveAgencies',
            'totalCustomers',
            'totalQcDone',
            'perluDiedukasi',
            'avgQcCompletion',
            'bestAgencyName',
            'bestAgencyPct'
        ));
    }
}