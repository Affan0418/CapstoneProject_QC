<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgencyDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $branchId = $user->branch_id;
        $agencyId = $user->agency_id;

        abort_if(
            ! $branchId || ! $agencyId,
            403,
            'Akun Anda belum terhubung dengan cabang atau agency aktif.'
        );

        // Terima parameter `month` (dari Blade) maupun `periode` (kompatibilitas lama)
        $selectedPeriod = trim((string) $request->query('month', $request->query('periode', 'all')));
        if ($selectedPeriod === '') {
            $selectedPeriod = 'all';
        }

        $startDate = null;
        $endDate = null;
        $parsedPeriod = null;

        if ($selectedPeriod !== 'all' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedPeriod) === 1) {
            try {
                $parsedPeriod = Carbon::createFromFormat('Y-m', $selectedPeriod)->startOfMonth();
                $startDate = $parsedPeriod->copy()->startOfMonth()->toDateString();
                $endDate = $parsedPeriod->copy()->endOfMonth()->toDateString();
            } catch (\Throwable $e) {
                $selectedPeriod = 'all';
            }
        } else {
            $selectedPeriod = 'all';
        }

        // Daftar periode PS tersedia untuk dropdown filter
        $periods = DB::table('customers')
            ->where('branch_id', $branchId)
            ->where('agency_id', $agencyId)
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

        $completeStatuses = ['complete', 'Sudah QC', 'sudah_qc'];

        $baseQuery = DB::table('customers')
            ->leftJoin('qc_records', 'qc_records.customer_id', '=', 'customers.id')
            ->where('customers.branch_id', $branchId)
            ->where('customers.agency_id', $agencyId);

        if ($startDate && $endDate) {
            $baseQuery->whereBetween('customers.tanggal_ps', [$startDate, $endDate]);
        }

        // 1. Ringkasan KPI Utama
        $summary = (clone $baseQuery)
            ->selectRaw("
                COUNT(customers.id) as total_customers,
                SUM(CASE WHEN qc_records.qc_status IN ('complete', 'Sudah QC', 'sudah_qc') THEN 1 ELSE 0 END) as sudah_qc,
                SUM(CASE WHEN qc_records.pemahaman_billing IN ('paham', 'Paham') THEN 1 ELSE 0 END) as paham,
                SUM(CASE WHEN qc_records.pemahaman_billing IN ('perlu_diedukasi', 'perlu_edukasi', 'Perlu Diedukasi') THEN 1 ELSE 0 END) as perlu_diedukasi
            ")
            ->first();

        $totalPelanggan = (int) ($summary->total_customers ?? 0);
        $sudahQc = (int) ($summary->sudah_qc ?? 0);
        $belumQc = max(0, $totalPelanggan - $sudahQc);
        $pahamBilling = (int) ($summary->paham ?? 0);
        $perluDiedukasi = (int) ($summary->perlu_diedukasi ?? 0);

        // 2. Data Grafik Tren PS vs Selesai QC
        $trendLabels = [];
        $trendPs = [];
        $trendQc = [];

        $bulanSingkat = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        if ($parsedPeriod && $startDate && $endDate) {
            $trendSubtitle = 'Perbandingan pelanggan PS masuk vs selesai QC harian pada bulan terpilih';

            $psDaily = DB::table('customers')
                ->where('branch_id', $branchId)
                ->where('agency_id', $agencyId)
                ->whereBetween('tanggal_ps', [$startDate, $endDate])
                ->selectRaw('DATE(tanggal_ps) as dt, COUNT(*) as total')
                ->groupBy('dt')
                ->pluck('total', 'dt');

            $qcDaily = DB::table('qc_records')
                ->join('customers', 'customers.id', '=', 'qc_records.customer_id')
                ->where('customers.branch_id', $branchId)
                ->where('customers.agency_id', $agencyId)
                ->whereIn('qc_records.qc_status', $completeStatuses)
                ->whereBetween('qc_records.tanggal_qc', [$startDate, $endDate])
                ->selectRaw('DATE(qc_records.tanggal_qc) as dt, COUNT(*) as total')
                ->groupBy('dt')
                ->pluck('total', 'dt');

            $cursor = $parsedPeriod->copy()->startOfMonth();
            $lastDay = $parsedPeriod->copy()->endOfMonth();

            while ($cursor->lte($lastDay)) {
                $key = $cursor->toDateString();
                $trendLabels[] = $cursor->format('d') . ' ' . ($bulanSingkat[(int) $cursor->format('m')] ?? '');
                $trendPs[] = (int) ($psDaily[$key] ?? 0);
                $trendQc[] = (int) ($qcDaily[$key] ?? 0);
                $cursor->addDay();
            }
        } else {
            $trendSubtitle = 'Perbandingan volume pelanggan PS masuk vs selesai QC per bulan';

            $psMonthly = DB::table('customers')
                ->where('branch_id', $branchId)
                ->where('agency_id', $agencyId)
                ->whereNotNull('tanggal_ps')
                ->selectRaw("DATE_FORMAT(tanggal_ps, '%Y-%m') as ym, COUNT(*) as total")
                ->groupBy('ym')
                ->pluck('total', 'ym')
                ->toArray();

            $qcMonthly = DB::table('qc_records')
                ->join('customers', 'customers.id', '=', 'qc_records.customer_id')
                ->where('customers.branch_id', $branchId)
                ->where('customers.agency_id', $agencyId)
                ->whereIn('qc_records.qc_status', $completeStatuses)
                ->whereNotNull('qc_records.tanggal_qc')
                ->selectRaw("DATE_FORMAT(qc_records.tanggal_qc, '%Y-%m') as ym, COUNT(*) as total")
                ->groupBy('ym')
                ->pluck('total', 'ym')
                ->toArray();

            $allMonths = array_unique(array_merge(array_keys($psMonthly), array_keys($qcMonthly)));
            sort($allMonths);

            if (empty($allMonths)) {
                $allMonths = [now()->format('Y-m')];
            }

            foreach ($allMonths as $ym) {
                [$y, $m] = explode('-', $ym);
                $trendLabels[] = ($bulanSingkat[(int) $m] ?? $m) . ' ' . $y;
                $trendPs[] = (int) ($psMonthly[$ym] ?? 0);
                $trendQc[] = (int) ($qcMonthly[$ym] ?? 0);
            }
        }

        // 3. Data Donut Status Koneksi Panggilan (seluruh pelanggan dalam 4 bucket standar)
        $callRaw = (clone $baseQuery)
            ->selectRaw("
                SUM(CASE WHEN LOWER(COALESCE(NULLIF(TRIM(qc_records.final_call_status), ''), 'belum_dihubungi')) IN ('terhubung', 'connected') THEN 1 ELSE 0 END) as terhubung,
                SUM(CASE WHEN LOWER(COALESCE(NULLIF(TRIM(qc_records.final_call_status), ''), 'belum_dihubungi')) = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN LOWER(COALESCE(NULLIF(TRIM(qc_records.final_call_status), ''), 'belum_dihubungi')) IN ('gagal_dihubungi', 'not_connected') THEN 1 ELSE 0 END) as gagal_dihubungi,
                SUM(CASE WHEN LOWER(COALESCE(NULLIF(TRIM(qc_records.final_call_status), ''), 'belum_dihubungi')) NOT IN ('terhubung', 'connected', 'in_progress', 'gagal_dihubungi', 'not_connected') THEN 1 ELSE 0 END) as belum_dihubungi
            ")
            ->first();

        $callCounts = [
            'terhubung' => (int) ($callRaw->terhubung ?? 0),
            'in_progress' => (int) ($callRaw->in_progress ?? 0),
            'gagal_dihubungi' => (int) ($callRaw->gagal_dihubungi ?? 0),
            'belum_dihubungi' => (int) ($callRaw->belum_dihubungi ?? 0),
        ];

        $pctOfTotal = fn (int $n): int => $totalPelanggan > 0 ? (int) round(($n / $totalPelanggan) * 100) : 0;

        $callBreakdown = [
            [
                'key' => 'terhubung',
                'label' => 'Tersambung',
                'count' => $callCounts['terhubung'],
                'pct' => $pctOfTotal($callCounts['terhubung']),
                'color' => '#16a34a',
                'dot_class' => 'dot-green',
                'progress_class' => '',
            ],
            [
                'key' => 'in_progress',
                'label' => 'In Progress',
                'count' => $callCounts['in_progress'],
                'pct' => $pctOfTotal($callCounts['in_progress']),
                'color' => '#f59e0b',
                'dot_class' => 'dot-amber',
                'progress_class' => 'progress-amber',
            ],
            [
                'key' => 'gagal_dihubungi',
                'label' => 'Gagal Dihubungi',
                'count' => $callCounts['gagal_dihubungi'],
                'pct' => $pctOfTotal($callCounts['gagal_dihubungi']),
                'color' => '#e11d2e',
                'dot_class' => 'ag-dot-red',
                'progress_class' => 'ag-progress-red',
            ],
            [
                'key' => 'belum_dihubungi',
                'label' => 'Belum Dihubungi',
                'count' => $callCounts['belum_dihubungi'],
                'pct' => $pctOfTotal($callCounts['belum_dihubungi']),
                'color' => '#64748b',
                'dot_class' => 'ag-dot-slate',
                'progress_class' => 'ag-progress-slate',
            ],
        ];

        // 4. Performa Tim Sales Force (gabung aman di PHP agar bebas bentrok ONLY_FULL_GROUP_BY & NULL/string kosong)
        $rawSales = (clone $baseQuery)
            ->groupBy('customers.kode_sf', 'customers.nama_sf')
            ->selectRaw("
                customers.kode_sf,
                customers.nama_sf,
                COUNT(customers.id) as total,
                SUM(CASE WHEN qc_records.qc_status IN ('complete', 'Sudah QC', 'sudah_qc') THEN 1 ELSE 0 END) as sudah_qc,
                SUM(CASE WHEN qc_records.pemahaman_billing IN ('paham', 'Paham') THEN 1 ELSE 0 END) as paham_billing,
                SUM(CASE WHEN qc_records.pemahaman_billing IN ('perlu_diedukasi', 'perlu_edukasi', 'Perlu Diedukasi') THEN 1 ELSE 0 END) as perlu_diedukasi
            ")
            ->get();

        $salesPerformance = $rawSales
            ->map(function ($row) {
                $code = trim((string) ($row->kode_sf ?? ''));
                $name = trim((string) ($row->nama_sf ?? ''));
                $normCode = $code !== '' ? $code : '-';
                $normName = $name !== '' ? $name : ($code !== '' ? $code : 'Tanpa SF');

                return (object) [
                    'group_key' => mb_strtolower($normCode) . '||' . mb_strtolower($normName),
                    'kode_sf' => $normCode,
                    'nama_sf' => $normName,
                    'total' => (int) ($row->total ?? 0),
                    'sudah_qc' => (int) ($row->sudah_qc ?? 0),
                    'paham_billing' => (int) ($row->paham_billing ?? 0),
                    'perlu_diedukasi' => (int) ($row->perlu_diedukasi ?? 0),
                ];
            })
            ->groupBy('group_key')
            ->map(function ($items) {
                $first = $items->first();

                return (object) [
                    'kode_sf' => $first->kode_sf,
                    'nama_sf' => $first->nama_sf,
                    'total' => (int) $items->sum('total'),
                    'sudah_qc' => (int) $items->sum('sudah_qc'),
                    'paham_billing' => (int) $items->sum('paham_billing'),
                    'perlu_diedukasi' => (int) $items->sum('perlu_diedukasi'),
                ];
            })
            ->sort(function ($a, $b) {
                return ($b->total <=> $a->total)
                    ?: ($b->sudah_qc <=> $a->sudah_qc)
                    ?: strcmp(mb_strtolower($a->nama_sf), mb_strtolower($b->nama_sf));
            })
            ->values();

        return view('dashboards.agency', compact(
            'totalPelanggan',
            'sudahQc',
            'belumQc',
            'pahamBilling',
            'perluDiedukasi',
            'periods',
            'selectedPeriod',
            'trendLabels',
            'trendPs',
            'trendQc',
            'trendSubtitle',
            'callBreakdown',
            'salesPerformance'
        ));
    }
}