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
        $agencyId = $user->agency_id;

        $periode = $request->query('periode', 'all');
        $startDate = null;
        $endDate = null;
        $parsedPeriod = null;

        if ($periode && $periode !== 'all' && preg_match('/^\d{4}-\d{2}$/', $periode)) {
            try {
                $parsedPeriod = Carbon::createFromFormat('Y-m', $periode);
                $startDate = $parsedPeriod->copy()->startOfMonth()->toDateString();
                $endDate = $parsedPeriod->copy()->endOfMonth()->toDateString();
            } catch (\Throwable $e) {
                $periode = 'all';
            }
        } else {
            $periode = 'all';
        }

        $baseQuery = DB::table('customers')
            ->leftJoin('qc_records', 'qc_records.customer_id', '=', 'customers.id')
            ->where('customers.agency_id', $agencyId);

        if ($startDate && $endDate) {
            $baseQuery->whereBetween('customers.tanggal_ps', [$startDate, $endDate]);
        }

        // 1. Ringkasan KPI Utama
        $summary = (clone $baseQuery)
            ->selectRaw("
                COUNT(customers.id) as total_customers,
                SUM(CASE WHEN qc_records.qc_status = 'Sudah QC' THEN 1 ELSE 0 END) as sudah_qc,
                SUM(CASE WHEN qc_records.pemahaman_billing = 'Paham' THEN 1 ELSE 0 END) as paham,
                SUM(CASE WHEN qc_records.pemahaman_billing = 'Perlu Diedukasi' THEN 1 ELSE 0 END) as perlu_diedukasi
            ")
            ->first();

        $totalCustomers = (int) ($summary->total_customers ?? 0);
        $sudahQc = (int) ($summary->sudah_qc ?? 0);
        $belumQc = max(0, $totalCustomers - $sudahQc);
        $paham = (int) ($summary->paham ?? 0);
        $perluDiedukasi = (int) ($summary->perlu_diedukasi ?? 0);

        $qcProgressPct = $totalCustomers > 0 ? round(($sudahQc / $totalCustomers) * 100, 1) : 0;
        $belumQcPct = $totalCustomers > 0 ? round(($belumQc / $totalCustomers) * 100, 1) : 0;
        $pahamPct = $sudahQc > 0 ? round(($paham / $sudahQc) * 100, 1) : 0;
        $edukasiPct = $sudahQc > 0 ? round(($perluDiedukasi / $sudahQc) * 100, 1) : 0;

        $cards = [
            [
                'key'    => 'total',
                'label'  => 'Total Pelanggan',
                'value'  => $totalCustomers,
                'badge'  => '100%',
                'sub'    => 'Pelanggan PS ditugaskan ke Agency',
                'action' => 'Reset filter antrean',
                'tone'   => 'red',
                'icon'   => 'users',
            ],
            [
                'key'    => 'belum_qc',
                'label'  => 'Belum QC',
                'value'  => $belumQc,
                'badge'  => $belumQcPct . '%',
                'sub'    => 'Antrean panggilan verifikasi billing',
                'action' => 'Lihat antrean Belum QC',
                'tone'   => 'amber',
                'icon'   => 'clock',
            ],
            [
                'key'    => 'sudah_qc',
                'label'  => 'Sudah QC',
                'value'  => $sudahQc,
                'badge'  => $qcProgressPct . '%',
                'sub'    => 'Selesai dihubungi & dicatat',
                'action' => 'Buka daftar Sudah QC',
                'tone'   => 'blue',
                'icon'   => 'check-circle',
            ],
            [
                'key'    => 'paham',
                'label'  => 'Paham Billing',
                'value'  => $paham,
                'badge'  => $pahamPct . '%',
                'sub'    => $perluDiedukasi . ' pelanggan perlu diedukasi (' . $edukasiPct . '%)',
                'action' => 'Lihat daftar Perlu Diedukasi',
                'tone'   => 'emerald',
                'icon'   => 'shield-check',
            ],
        ];

        // 2. Data Grafik Tren
        $trendLabels = [];
        $trendPsData = [];
        $trendQcData = [];

        $bulanSingkat = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        if ($parsedPeriod && $startDate && $endDate) {
            $trendSubtitle = 'Perbandingan pelanggan PS masuk vs selesai QC harian pada bulan terpilih.';

            $psDaily = DB::table('customers')
                ->where('agency_id', $agencyId)
                ->whereBetween('tanggal_ps', [$startDate, $endDate])
                ->selectRaw('DATE(tanggal_ps) as dt, COUNT(*) as total')
                ->groupBy('dt')
                ->pluck('total', 'dt');

            $qcDaily = DB::table('qc_records')
                ->join('customers', 'customers.id', '=', 'qc_records.customer_id')
                ->where('customers.agency_id', $agencyId)
                ->where('qc_records.qc_status', 'Sudah QC')
                ->whereBetween('qc_records.tanggal_qc', [$startDate, $endDate])
                ->selectRaw('DATE(qc_records.tanggal_qc) as dt, COUNT(*) as total')
                ->groupBy('dt')
                ->pluck('total', 'dt');

            $cursor = $parsedPeriod->copy()->startOfMonth();
            $lastDay = $parsedPeriod->copy()->endOfMonth();

            while ($cursor->lte($lastDay)) {
                $key = $cursor->toDateString();
                $trendLabels[] = $cursor->format('d') . ' ' . ($bulanSingkat[(int) $cursor->format('m')] ?? '');
                $trendPsData[] = (int) ($psDaily[$key] ?? 0);
                $trendQcData[] = (int) ($qcDaily[$key] ?? 0);
                $cursor->addDay();
            }
        } else {
            $trendSubtitle = 'Perbandingan volume pelanggan PS masuk vs selesai QC per bulan.';

            $psMonthly = DB::table('customers')
                ->where('agency_id', $agencyId)
                ->whereNotNull('tanggal_ps')
                ->selectRaw("DATE_FORMAT(tanggal_ps, '%Y-%m') as ym, COUNT(*) as total")
                ->groupBy('ym')
                ->pluck('total', 'ym')
                ->toArray();

            $qcMonthly = DB::table('qc_records')
                ->join('customers', 'customers.id', '=', 'qc_records.customer_id')
                ->where('customers.agency_id', $agencyId)
                ->where('qc_records.qc_status', 'Sudah QC')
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
                $trendPsData[] = (int) ($psMonthly[$ym] ?? 0);
                $trendQcData[] = (int) ($qcMonthly[$ym] ?? 0);
            }
        }

        // 3. Data Donut Chart Status Koneksi Panggilan
        $callStatusRows = (clone $baseQuery)
            ->whereNotNull('qc_records.id')
            ->whereNotNull('qc_records.final_call_status')
            ->where('qc_records.final_call_status', '!=', '')
            ->groupBy('qc_records.final_call_status')
            ->selectRaw('qc_records.final_call_status as status, COUNT(*) as total')
            ->orderByDesc('total')
            ->get();

        $callStatusLabels = $callStatusRows->pluck('status')->values()->toArray();
        $callStatusData = $callStatusRows->pluck('total')->map(fn($v) => (int) $v)->values()->toArray();

        // 4. Performa Tim Sales Force
        $salesPerformance = (clone $baseQuery)
            ->groupBy('customers.kode_sf', 'customers.nama_sf')
            ->selectRaw("
                COALESCE(customers.kode_sf, '-') as kode_sf,
                COALESCE(NULLIF(customers.nama_sf, ''), customers.kode_sf, 'Tanpa SF') as name,
                COUNT(customers.id) as total_ps,
                SUM(CASE WHEN qc_records.qc_status = 'Sudah QC' THEN 1 ELSE 0 END) as sudah_qc,
                SUM(CASE WHEN qc_records.pemahaman_billing = 'Paham' THEN 1 ELSE 0 END) as paham,
                SUM(CASE WHEN qc_records.pemahaman_billing = 'Perlu Diedukasi' THEN 1 ELSE 0 END) as perlu_diedukasi
            ")
            ->orderByDesc('total_ps')
            ->get();

        // 5. Antrean Pelanggan Belum QC
        $pendingCustomers = (clone $baseQuery)
            ->where(function ($q) {
                $q->whereNull('qc_records.qc_status')
                    ->orWhere('qc_records.qc_status', '!=', 'Sudah QC');
            })
            ->select(
                'customers.id',
                'customers.service_id',
                'customers.nama_pelanggan as name',
                'customers.no_hp_utama as msisdn',
                'customers.paket',
                'customers.harga_paket',
                'customers.alamat_pemasangan',
                'customers.tanggal_ps as ps_date',
                'customers.nama_sf as sales_name',
                'qc_records.catatan as notes'
            )
            ->orderBy('customers.tanggal_ps', 'asc')
            ->limit(25)
            ->get();

        // 6. Pelanggan Tindak Lanjut (Perlu Diedukasi / Follow Up Ulang)
        $followUpCustomers = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('qc_records.pemahaman_billing', 'Perlu Diedukasi')
                    ->orWhere('qc_records.hasil_close_call', 'Follow Up Ulang');
            })
            ->select(
                'customers.id',
                'customers.service_id',
                'customers.nama_pelanggan as name',
                'customers.no_hp_utama as msisdn',
                'customers.paket',
                'customers.harga_paket',
                'customers.alamat_pemasangan',
                'customers.tanggal_ps as ps_date',
                'customers.nama_sf as sales_name',
                'qc_records.pemahaman_billing',
                'qc_records.hasil_close_call',
                'qc_records.catatan as notes'
            )
            ->orderByDesc('qc_records.updated_at')
            ->limit(25)
            ->get();

        return view('dashboards.agency', compact(
            'cards',
            'periode',
            'trendLabels',
            'trendPsData',
            'trendQcData',
            'trendSubtitle',
            'callStatusLabels',
            'callStatusData',
            'salesPerformance',
            'pendingCustomers',
            'followUpCustomers'
        ));
    }
}
