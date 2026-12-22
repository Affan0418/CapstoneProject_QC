<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QcControllerTest extends TestCase
{
    use RefreshDatabase;

    private function seedBasicData(): array
    {
        $branchId = DB::table('branches')->insertGetId([
            'name'       => 'Branch Test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $agencyId = DB::table('agencies')->insertGetId([
            'branch_id'  => $branchId,
            'name'       => 'Agency Test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $regionUser = User::factory()->create([
            'role'      => 'region',
            'is_active' => true,
        ]);

        $branchUser = User::factory()->create([
            'role'      => 'admin_branch',
            'branch_id' => $branchId,
            'is_active' => true,
        ]);

        $agencyUser = User::factory()->create([
            'role'      => 'agency',
            'branch_id' => $branchId,
            'agency_id' => $agencyId,
            'is_active' => true,
        ]);

        $customerId = DB::table('customers')->insertGetId([
            'branch_id'         => $branchId,
            'agency_id'         => $agencyId,
            'service_id'        => 'SRV-001',
            'order_id'          => 'ORD-001',
            'nama_pelanggan'    => 'Budi Santoso',
            'email'             => 'budi@example.com',
            'no_hp_utama'       => '081234567890',
            'alamat_pemasangan' => 'Jl. Merdeka No. 1',
            'paket'             => 'IndiHome 50Mbps',
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        return compact('branchId', 'agencyId', 'regionUser', 'branchUser', 'agencyUser', 'customerId');
    }

    public function test_agency_tidak_bisa_mengedit_qc_yang_sudah_dikunci_region(): void
    {
        $data = $this->seedBasicData();

        DB::table('qc_records')->insert([
            'customer_id' => $data['customerId'],
            'qc_by'       => $data['regionUser']->id,
            'pic_qc'      => $data['regionUser']->name,
            'tanggal_qc'  => now()->toDateString(),
            'qc_status'   => 'in_progress',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $response = $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => now()->toDateString(),
            ]);

        $response->assertStatus(403);
    }

    public function test_panggilan_berhenti_di_status_connected_dan_status_akhir_complete(): void
    {
        $data = $this->seedBasicData();

        $payload = [
            'tanggal_qc' => '2026-12-20',
            'calls'      => [
                1 => ['status' => 'no_answer', 'called_at' => '2026-12-20 09:00:00'],
                2 => ['status' => 'connected', 'called_at' => '2026-12-20 10:00:00'],
                3 => ['status' => 'busy', 'called_at' => '2026-12-20 11:00:00'],
            ],
            'validasi_nama'             => 'valid',
            'validasi_email'            => 'valid',
            'validasi_no_hp'            => 'valid',
            'validasi_alamat'           => 'valid',
            'validasi_paket'            => 'sesuai',
            'validasi_kecepatan'        => 'sesuai',
            'info_biaya_bulanan'        => 'sudah_dijelaskan',
            'info_siklus_prorata'       => 'sudah_dijelaskan',
            'info_no_internet'          => 'sudah_dijelaskan',
            'edukasi_118'               => 'sudah_dijelaskan',
            'edukasi_my_telkomsel'      => 'sudah_dijelaskan',
            'edukasi_jadwal_billing'    => 'sudah_dijelaskan',
            'edukasi_larangan_reseller' => 'sudah_dijelaskan',
        ];

        $response = $this->actingAs($data['branchUser'])
            ->put(route('branch.customers.qc.update', $data['customerId']), $payload);

        $response->assertRedirect();

        $this->assertDatabaseHas('qc_records', [
            'customer_id'       => $data['customerId'],
            'final_call_status' => 'terhubung',
            'qc_status'         => 'complete',
        ]);

        $qcRecordId = DB::table('qc_records')->where('customer_id', $data['customerId'])->value('id');
        $this->assertDatabaseCount('qc_calls', 2);
        $this->assertDatabaseMissing('qc_calls', [
            'qc_record_id' => $qcRecordId,
            'attempt_no'   => 3,
        ]);
    }

    public function test_tiga_kali_gagal_dihubungi_menghasilkan_status_gagal_dihubungi_dan_tetap_in_progress(): void
    {
        $data = $this->seedBasicData();

        $payload = [
            'tanggal_qc' => '2026-12-20',
            'calls'      => [
                1 => ['status' => 'no_answer'],
                2 => ['status' => 'busy'],
                3 => ['status' => 'rejected'],
            ],
        ];

        $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('qc_records', [
            'customer_id'       => $data['customerId'],
            'final_call_status' => 'gagal_dihubungi',
            'qc_status'         => 'in_progress',
        ]);
    }

    public function test_validasi_gagal_jika_tanggal_qc_kosong(): void
    {
        $data = $this->seedBasicData();

        $response = $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '',
            ]);

        $response->assertSessionHasErrors(['tanggal_qc']);
    }
}