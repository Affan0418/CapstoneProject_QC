<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgencyCustomerController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $agencyId = $user->agency_id;

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $query = DB::table('customers')
            ->leftJoin('qc_records', 'qc_records.customer_id', '=', 'customers.id')
            ->where('customers.agency_id', $agencyId);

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
                    ->orWhere('qc_records.qc_status', '!=', 'Sudah QC');
            });
        } elseif ($status === 'sudah_qc') {
            $query->where('qc_records.qc_status', 'Sudah QC');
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
            ->orderByRaw("CASE WHEN qc_records.qc_status = 'Sudah QC' THEN 1 ELSE 0 END ASC")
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

        $customerData = DB::table('customers')
            ->where('id', $customer)
            ->where('agency_id', $user->agency_id)
            ->first();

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
        $user = $request->user();

        $customerData = DB::table('customers')
            ->where('id', $customer)
            ->where('agency_id', $user->agency_id)
            ->first();

        abort_if(! $customerData, 404);

        $validated = $request->validate([
            'tanggal_qc'                => ['required', 'date'],
            'final_call_status'         => ['required', 'string', 'max:100'],
            'validasi_nama'             => ['required', 'string', 'max:50'],
            'validasi_email'            => ['required', 'string', 'max:50'],
            'validasi_no_hp'            => ['required', 'string', 'max:50'],
            'no_hp_alternatif'          => ['nullable', 'string', 'max:30'],
            'validasi_alamat'           => ['required', 'string', 'max:50'],
            'hasil_validasi_data'       => ['required', 'string', 'max:50'],
            'validasi_paket'            => ['required', 'string', 'max:50'],
            'validasi_kecepatan'        => ['required', 'string', 'max:50'],
            'hasil_validasi_experience' => ['required', 'string', 'max:100'],
            'info_biaya_bulanan'        => ['required', 'string', 'max:50'],
            'info_siklus_prorata'       => ['required', 'string', 'max:50'],
            'info_no_internet'          => ['required', 'string', 'max:50'],
            'pemahaman_billing'         => ['required', 'in:Paham,Perlu Diedukasi'],
            'edukasi_118'               => ['required', 'string', 'max:50'],
            'edukasi_my_telkomsel'      => ['required', 'string', 'max:50'],
            'edukasi_jadwal_billing'    => ['required', 'string', 'max:50'],
            'edukasi_larangan_reseller' => ['required', 'string', 'max:50'],
            'hasil_close_call'          => ['required', 'string', 'max:100'],
            'qc_status'                 => ['required', 'in:Sudah QC,Belum QC'],
            'catatan'                   => ['nullable', 'string', 'max:1000'],
        ]);

        $payload = array_merge($validated, [
            'customer_id' => $customerData->id,
            'pic_qc'      => $user->name,
            'qc_by'       => 'Agency',
            'updated_by'  => $user->id,
            'updated_at'  => now(),
        ]);

        $existing = DB::table('qc_records')
            ->where('customer_id', $customerData->id)
            ->first();

        if ($existing) {
            DB::table('qc_records')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            $payload['created_by'] = $user->id;
            $payload['created_at'] = now();
            DB::table('qc_records')->insert($payload);
        }

        return redirect()
            ->route('agency.dashboard')
            ->with('success', "Hasil QC pelanggan {$customerData->nama_pelanggan} berhasil disimpan.");
    }
}
