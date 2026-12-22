<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgencyCustomerController extends Controller
{
    private const COMPLETE_SQL = "LOWER(TRIM(COALESCE(qc_records.qc_status, ''))) IN ('complete', 'selesai', 'done', 'sudah_qc', 'sudah qc')";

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
            ->leftJoin('qc_records', 'qc_records.customer_id', '=', 'customers.id')
            ->leftJoin('users as qc_users', 'qc_users.id', '=', 'qc_records.qc_by');
        $this->applyCustomerScope($baseQuery, $user);

        if ($validMonth) {
            [$year, $monthNum] = explode('-', $month);
            $baseQuery->whereYear('customers.tanggal_ps', (int) $year)
                ->whereMonth('customers.tanggal_ps', (int) $monthNum);
        }

        $counts = [
            'total'    => (clone $baseQuery)->count(),
            'sudah_qc' => (clone $baseQuery)
                ->whereRaw(self::COMPLETE_SQL)
                ->count(),
            'belum_qc' => (clone $baseQuery)
                ->whereRaw('NOT (' . self::COMPLETE_SQL . ')')
                ->count(),
            'perlu_edukasi' => (clone $baseQuery)
                ->whereRaw("LOWER(TRIM(COALESCE(qc_records.pemahaman_billing, ''))) IN ('perlu_diedukasi', 'perlu diedukasi', 'perlu_edukasi', 'perlu edukasi')")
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
            $query->whereRaw('NOT (' . self::COMPLETE_SQL . ')');
        } elseif (in_array($status, ['sudah_qc', 'complete', 'selesai', 'done'], true)) {
            $query->whereRaw(self::COMPLETE_SQL);
        } elseif (in_array($status, ['perlu_diedukasi', 'perlu_edukasi', 'edukasi'], true)) {
            $query->whereRaw("LOWER(TRIM(COALESCE(qc_records.pemahaman_billing, ''))) IN ('perlu_diedukasi', 'perlu diedukasi', 'perlu_edukasi', 'perlu edukasi')");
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
                'qc_records.qc_by',
                'qc_records.pic_qc',
                'qc_records.qc_status',
                'qc_records.pemahaman_billing',
                'qc_records.final_call_status',
                'qc_records.tanggal_qc',
                'qc_users.name as qc_by_name',
                'qc_users.role as qc_by_role'
            )
            ->orderByRaw('CASE WHEN ' . self::COMPLETE_SQL . ' THEN 1 ELSE 0 END ASC')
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
            ->filter(fn ($ym) => is_string($ym) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym) === 1)
            ->map(fn (string $ym): array => [
                'value' => $ym,
                'label' => Carbon::createFromFormat('!Y-m', $ym)
                    ->startOfMonth()
                    ->locale('id')
                    ->translatedFormat('F Y'),
            ])
            ->values();

        return view('agency.customers.index', [
            'customers'      => $customers,
            'search'         => $search,
            'status'         => $status,
            'counts'         => $counts,
            'periods'        => $periods,
            'selectedPeriod' => $validMonth ? $month : 'all',
        ]);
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