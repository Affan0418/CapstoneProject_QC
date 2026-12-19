<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BranchDashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_unless(
            $user && $user->role === User::ROLE_BRANCH,
            403,
            'Anda tidak memiliki akses ke dashboard Branch.'
        );

        abort_unless(
            $user->branch_id !== null,
            403,
            'Akun Anda belum dipetakan ke Branch. Hubungi pengelola akun.'
        );

        $user->loadMissing('branch');
        $branch   = $user->branch;
        $branchId = (int) $user->branch_id;

        $hasQcTable = Schema::hasTable('qc_records');

        // 1. Ambil seluruh pelanggan cabang + 1 record QC terbaru per pelanggan
        $customerQuery = DB::table('customers')->where('customers.branch_id', $branchId);

        if ($hasQcTable) {
            $latestQcSub = DB::table('qc_records')
                ->selectRaw('MAX(id) as id, customer_id')
                ->groupBy('customer_id');

            $customerQuery->leftJoinSub($latestQcSub, 'latest_qc', function ($join) {
                $join->on('latest_qc.customer_id', '=', 'customers.id');
            })->leftJoin('qc_records', 'qc_records.id', '=', 'latest_qc.id');
        }

        $selectCols = ['customers.id'];
        foreach (['agency_id', 'kode_sf', 'nama_sf'] as $col) {
            if (Schema::hasColumn('customers', $col)) {
                $selectCols[] = "customers.{$col}";
            }
        }

        if ($hasQcTable) {
            $selectCols[] = 'qc_records.id as qc_id';
            foreach (['qc_status', 'final_call_status'] as $qCol) {
                if (Schema::hasColumn('qc_records', $qCol)) {
                    $selectCols[] = "qc_records.{$qCol}";
                }
            }
        }

        $records = $customerQuery->get($selectCols);

        // 2. Cek riwayat percobaan panggilan di tabel qc_calls khusus cabang ini
        $calledQcRecordIds = collect();
        if (
            $hasQcTable
            && Schema::hasTable('qc_calls')
            && Schema::hasColumn('qc_calls', 'qc_record_id')
        ) {
            $calledQcRecordIds = DB::table('qc_calls')
                ->join('qc_records', 'qc_records.id', '=', 'qc_calls.qc_record_id')
                ->join('customers', 'customers.id', '=', 'qc_records.customer_id')
                ->where('customers.branch_id', $branchId)
                ->distinct()
                ->pluck('qc_calls.qc_record_id')
                ->flip();
        }

        // 3. Klasifikasi status per pelanggan agar total selalu pas 100%
        $classified = $records->map(function ($row) use ($calledQcRecordIds) {
            $qcId = ! empty($row->qc_id) ? (int) $row->qc_id : null;
            $meta = $this->classifyQcStatus(
                $row->qc_status ?? null,
                $row->final_call_status ?? null,
                $qcId,
                $calledQcRecordIds
            );

            $row->qc_stage = $meta['stage'];
            $row->qc_label = $meta['label'];
            $row->qc_badge = $meta['badge'];

            return $row;
        });

        // 4. Hitung 4 KPI Utama & Ringkasan Panggilan
        $totalPelanggan = $classified->count();
        $qcSelesai      = $classified->where('qc_stage', 'complete')->count();
        $qcInProgress   = $classified->where('qc_stage', 'in_progress')->count();
        $belumQc        = $classified->where('qc_stage', 'belum_qc')->count();

        $connectedCalls = $classified->filter(function ($row) {
            $cs = strtolower(trim((string) ($row->final_call_status ?? '')));
            return in_array($cs, ['terhubung', 'connected'], true);
        })->count();

        $notConnectedCalls = $classified->filter(function ($row) {
            $cs = strtolower(trim((string) ($row->final_call_status ?? '')));
            return in_array($cs, ['gagal_dihubungi', 'not_connected', 'not connected'], true);
        })->count();

        $completionRate = $totalPelanggan > 0
            ? round(($qcSelesai / $totalPelanggan) * 100, 1)
            : 0;

        // 5. Penyelesaian QC per Agency (agency aktif milik branch + historis pelanggan cabang)
        $hasAgenciesTable = Schema::hasTable('agencies');
        $hasAgencyBranch  = $hasAgenciesTable && Schema::hasColumn('agencies', 'branch_id');
        $hasAgencyActive  = $hasAgenciesTable && Schema::hasColumn('agencies', 'is_active');

        $agencyMap = $hasAgenciesTable
            ? DB::table('agencies')->pluck('name', 'id')
            : collect();

        $groupedByAgency = $classified
            ->filter(fn ($r) => ! empty($r->agency_id))
            ->groupBy(fn ($r) => (int) $r->agency_id);

        $targetAgencyIds = $groupedByAgency->keys()->map(fn ($id) => (int) $id);

        if ($hasAgencyBranch) {
            $activeBranchAgencyIds = DB::table('agencies')
                ->where('branch_id', $branchId)
                ->when($hasAgencyActive, fn ($q) => $q->where('is_active', true))
                ->pluck('id')
                ->map(fn ($id) => (int) $id);

            $targetAgencyIds = $targetAgencyIds->merge($activeBranchAgencyIds);
        }

        $agencyStats = $targetAgencyIds
            ->unique()
            ->values()
            ->map(function (int $agencyId) use ($groupedByAgency, $agencyMap) {
                $group   = $groupedByAgency->get($agencyId, collect());
                $total   = $group->count();
                $selesai = $group->where('qc_stage', 'complete')->count();
                $pct     = $total > 0 ? round(($selesai / $total) * 100) : 0;
                $name    = $agencyMap->get($agencyId) ?? ('Agency #' . $agencyId);

                return (object) [
                    'id'              => $agencyId,
                    'name'            => $name,
                    'agency_name'     => $name,
                    'total'           => $total,
                    'total_pelanggan' => $total,
                    'sudah_qc'        => $selesai,
                    'qc_complete'     => $selesai,
                    'percentage'      => $pct,
                ];
            })
            ->sort(function ($a, $b) {
                return ($b->percentage <=> $a->percentage)
                    ?: ($b->sudah_qc <=> $a->sudah_qc)
                    ?: ($b->total <=> $a->total)
                    ?: strcmp(strtolower((string) $a->name), strtolower((string) $b->name));
            })
            ->values();

        // 6. Performa Sales (dikelompokkan dari pelanggan cabang + fallback nama dari master sales)
        $salesMasterByCode = collect();
        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'kode_sf')) {
            $salesMasterByCode = DB::table('sales')
                ->where('branch_id', $branchId)
                ->get()
                ->keyBy(fn ($sf) => strtolower(trim((string) ($sf->kode_sf ?? ''))));
        }

        $salesPerformance = $classified
            ->filter(fn ($r) => trim((string) ($r->kode_sf ?? '')) !== '' || trim((string) ($r->nama_sf ?? '')) !== '')
            ->groupBy(function ($r) {
                $kode = strtolower(trim((string) ($r->kode_sf ?? '')));
                return $kode !== '' ? 'code:' . $kode : 'name:' . strtolower(trim((string) ($r->nama_sf ?? '')));
            })
            ->map(function (Collection $group) use ($salesMasterByCode) {
                $first    = $group->first();
                $kodeRaw  = trim((string) ($first->kode_sf ?? ''));
                $sfMaster = $kodeRaw !== '' ? $salesMasterByCode->get(strtolower($kodeRaw)) : null;

                $namaSf = $group->pluck('nama_sf')
                    ->map(fn ($v) => trim((string) ($v ?? '')))
                    ->first(fn ($v) => $v !== '')
                    ?? (trim((string) ($sfMaster->nama_sf ?? '')) ?: '-');

                $total   = $group->count();
                $selesai = $group->where('qc_stage', 'complete')->count();
                $pct     = $total > 0 ? round(($selesai / $total) * 100) : 0;

                return (object) [
                    'kode_sf'         => $kodeRaw !== '' ? $kodeRaw : ($sfMaster->kode_sf ?? '-'),
                    'nama_sf'         => $namaSf,
                    'total'           => $total,
                    'total_pelanggan' => $total,
                    'sudah_qc'        => $selesai,
                    'qc_complete'     => $selesai,
                    'complete'        => $selesai,
                    'percentage'      => $pct,
                ];
            })
            ->sort(function ($a, $b) {
                return ($b->total <=> $a->total)
                    ?: ($b->sudah_qc <=> $a->sudah_qc)
                    ?: strcmp(strtolower((string) $a->nama_sf), strtolower((string) $b->nama_sf));
            })
            ->values();

        return view('dashboards.branch', [
            'branch'            => $branch,
            'branchName'        => $branch?->name ?? 'Branch tidak ditemukan',
            'totalPelanggan'    => $totalPelanggan,
            'qcSelesai'         => $qcSelesai,
            'qcInProgress'      => $qcInProgress,
            'belumQc'           => $belumQc,
            'connected'         => $connectedCalls,
            'notConnected'      => $notConnectedCalls,
            'connectedCalls'    => $connectedCalls,
            'notConnectedCalls' => $notConnectedCalls,
            'completionRate'    => $completionRate,
            'agencyStats'       => $agencyStats,
            'salesPerformance'  => $salesPerformance,
        ]);
    }

    private function classifyQcStatus(
        ?string $qcStatus,
        ?string $finalCallStatus,
        ?int $qcRecordId,
        Collection $calledQcRecordIds
    ): array {
        $status = strtolower(trim((string) ($qcStatus ?? '')));
        if (in_array($status, ['complete', 'selesai', 'done', 'sudah_qc', 'sudah qc'], true)) {
            return ['stage' => 'complete', 'label' => 'QC Selesai', 'badge' => 'badge-success'];
        }

        $callStatus        = strtolower(trim((string) ($finalCallStatus ?? '')));
        $attemptedByStatus = $callStatus !== '' && $callStatus !== 'belum_dihubungi';
        $attemptedByCalls  = $qcRecordId !== null && $calledQcRecordIds->has($qcRecordId);

        if ($attemptedByStatus || $attemptedByCalls) {
            return ['stage' => 'in_progress', 'label' => 'In Progress', 'badge' => 'badge-warning'];
        }

        return ['stage' => 'belum_qc', 'label' => 'Belum QC', 'badge' => 'badge-neutral'];
    }
}