<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AgencyCustomerController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $query = DB::table('customers')
            ->leftJoin('qc_records', 'qc_records.customer_id', '=', 'customers.id');

        $this->applyCustomerScope($query, $user);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('customers.nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('customers.no_hp_utama', 'like', "%{$search}%")
                    ->orWhere('customers.service_id', 'like', "%{$search}%")
                    ->orWhere('customers.order_id', 'like', "%{$search}%")
                    ->orWhere('customers.nama_sf', 'like', "%{$search}%");
            });
        }

        if ($status === 'belum_qc') {
            $query->where(function ($q) {
                $q->whereNull('qc_records.qc_status')
                    ->orWhereNotIn('qc_records.qc_status', ['Sudah QC', 'sudah_qc', 'complete']);
            });
        } elseif ($status === 'sudah_qc') {
            $query->whereIn('qc_records.qc_status', ['Sudah QC', 'sudah_qc', 'complete']);
        } elseif ($status === 'perlu_diedukasi') {
            $query->where('qc_records.pemahaman_billing', 'Perlu Diedukasi');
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
                'qc_records.qc_status',
                'qc_records.pemahaman_billing',
                'qc_records.final_call_status',
                'qc_records.tanggal_qc'
            )
            ->orderByRaw("CASE WHEN qc_records.qc_status IN ('Sudah QC', 'sudah_qc', 'complete') THEN 1 ELSE 0 END ASC")
            ->orderBy('customers.tanggal_ps', 'asc')
            ->paginate(15)
            ->withQueryString();

        return view('agency.customers.index', compact(
            'customers',
            'search',
            'status'
        ));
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

        return view('agency.customers.qc', [
            'customer' => $customerData,
            'qcRecord' => $qcRecord,
        ]);
    }

    public function storeQc(Request $request, int $customer)
    {
        return $this->updateQc($request, $customer);
    }

    public function updateQc(Request $request, $customerId)
    {
        $user = $request->user();

        $customerQuery = DB::table('customers')
            ->where('customers.id', $customerId);

        $this->applyCustomerScope($customerQuery, $user);

        $customer = $customerQuery->first();

        abort_if(! $customer, 404);

        $validated = $request->validate([
            'tanggal_qc'            => ['required', 'date'],
            'week_qc'               => ['nullable', 'string', 'max:30'],
            'jam_call'              => ['nullable', 'string', 'max:15'],
            'qc_status'             => ['required', 'string', 'max:50'],
            'attempt_call'          => ['nullable', 'string', 'max:50'],
            'final_call_status'     => ['required', 'string', 'max:80'],
            'penerima_telepon'      => ['nullable', 'string', 'max:80'],
            'hubungan_penerima'     => ['nullable', 'string', 'max:120'],
            'verifikasi_nama'       => ['nullable', 'string', 'max:50'],
            'verifikasi_alamat'     => ['nullable', 'string', 'max:50'],
            'verifikasi_paket'      => ['nullable', 'string', 'max:50'],
            'verifikasi_harga'      => ['nullable', 'string', 'max:50'],
            'info_biaya_psb'        => ['nullable', 'string', 'max:80'],
            'info_prorata'          => ['nullable', 'string', 'max:80'],
            'info_tanggal_tagihan'  => ['nullable', 'string', 'max:80'],
            'info_kanal_pembayaran' => ['nullable', 'string', 'max:80'],
            'pemahaman_billing'     => ['required', 'string', 'max:50'],
            'edukasi_diberikan'     => ['nullable', 'string', 'max:80'],
            'kendala_layanan'      => ['nullable', 'string', 'max:100'],
            'hasil_close_call'      => ['required', 'string', 'max:80'],
            'kepuasan_pelanggan'    => ['nullable', 'string', 'max:50'],
            'catatan'               => ['nullable', 'string', 'max:500'],
        ]);

        $now = now();
        $existing = DB::table('qc_records')->where('customer_id', $customer->id)->first();

        $rawPayload = array_merge($validated, [
            'customer_id' => $customer->id,
            'qc_by'       => $user->id,
            'pic_qc'      => $user->name,
            'updated_by'  => $user->id,
            'updated_at'  => $now,
        ]);

        if (! $existing) {
            $rawPayload['created_by'] = $user->id;
            $rawPayload['created_at'] = $now;
        }

        $allowedColumns = Schema::getColumnListing('qc_records');
        $filteredPayload = array_intersect_key($rawPayload, array_flip($allowedColumns));

        DB::table('qc_records')->updateOrInsert(
            ['customer_id' => $customer->id],
            $filteredPayload
        );

        return redirect()
            ->route('agency.customers.index')
            ->with('success', "Checklist QC untuk {$customer->nama_pelanggan} berhasil disimpan.");
    }

    /**
     * Menyamakan isolasi data pelanggan berdasarkan agency_id dan/atau branch_id aktif.
     */
    private function applyCustomerScope($query, $user): void
    {
        $hasAgencyCol = Schema::hasColumn('customers', 'agency_id');
        $hasBranchCol = Schema::hasColumn('customers', 'branch_id');

        $agencyId = $user->agency_id ?? session('agency_id') ?? session('active_agency_id');
        $branchId = $user->branch_id ?? session('branch_id');

        if ($agencyId && ! $branchId && Schema::hasTable('agencies') && Schema::hasColumn('agencies', 'branch_id')) {
            $branchId = DB::table('agencies')->where('id', $agencyId)->value('branch_id');
        }

        if ($branchId && ! $agencyId) {
            if (Schema::hasTable('agencies') && Schema::hasColumn('agencies', 'branch_id')) {
                $agencyId = DB::table('agencies')->where('branch_id', $branchId)->value('id');
            } elseif (Schema::hasTable('branches') && Schema::hasColumn('branches', 'agency_id')) {
                $agencyId = DB::table('branches')->where('id', $branchId)->value('agency_id');
            }
        }

        if ($hasAgencyCol && $hasBranchCol && $agencyId && $branchId) {
            $query->where(function ($q) use ($agencyId, $branchId) {
                $q->where('customers.agency_id', $agencyId)
                    ->orWhere(function ($sub) use ($branchId) {
                        $sub->whereNull('customers.agency_id')
                            ->where('customers.branch_id', $branchId);
                    });
            });
        } elseif ($hasAgencyCol && $agencyId) {
            $query->where('customers.agency_id', $agencyId);
        } elseif ($hasBranchCol && $branchId) {
            $query->where('customers.branch_id', $branchId);
        }
    }
}