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

        $customerId = $this->createCustomer($branchId, $agencyId, '001');

        return compact('branchId', 'agencyId', 'regionUser', 'branchUser', 'agencyUser', 'customerId');
    }

    private function createCustomer(int $branchId, int $agencyId, string $code = '002', array $overrides = []): int
    {
        return DB::table('customers')->insertGetId(array_merge([
            'branch_id'         => $branchId,
            'agency_id'         => $agencyId,
            'service_id'        => "SRV-{$code}",
            'order_id'          => "ORD-{$code}",
            'nama_pelanggan'    => "Pelanggan {$code}",
            'email'             => "pelanggan{$code}@example.com",
            'no_hp_utama'       => '081234567890',
            'alamat_pemasangan' => 'Jl. Merdeka No. 1',
            'paket'             => 'IndiHome 50Mbps',
            'created_at'        => now(),
            'updated_at'        => now(),
        ], $overrides));
    }

    private function completeQcPayload(array $overrides = []): array
    {
        return array_merge([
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
        ], $overrides);
    }

    public function test_agency_tidak_bisa_mengedit_qc_yang_sudah_dikunci_region(): void
    {
        $data = $this->seedBasicData();

        DB::table('qc_records')->insert([
            'customer_id' => $data['customerId'],
            'qc_by'       => $data['regionUser']->id,
            'pic_qc'      => $data['regionUser']->name,
            'tanggal_qc'  => '2026-12-10',
            'qc_status'   => 'in_progress',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $response = $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '2026-12-20',
            ]);

        $response->assertStatus(403);

        $this->assertDatabaseHas('qc_records', [
            'customer_id' => $data['customerId'],
            'qc_by'       => $data['regionUser']->id,
            'tanggal_qc'  => '2026-12-10',
            'qc_status'   => 'in_progress',
        ]);
    }

    public function test_admin_branch_terkunci_oleh_region_tapi_bisa_mengedit_qc_milik_agency(): void
    {
        $data = $this->seedBasicData();
        $agencyOwnedCustomerId = $this->createCustomer($data['branchId'], $data['agencyId'], '002');

        DB::table('qc_records')->insert([
            [
                'customer_id' => $data['customerId'],
                'qc_by'       => $data['regionUser']->id,
                'pic_qc'      => $data['regionUser']->name,
                'tanggal_qc'  => '2026-12-10',
                'qc_status'   => 'in_progress',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'customer_id' => $agencyOwnedCustomerId,
                'qc_by'       => $data['agencyUser']->id,
                'pic_qc'      => $data['agencyUser']->name,
                'tanggal_qc'  => '2026-12-10',
                'qc_status'   => 'in_progress',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);

        // Ditolak saat QC dikunci Region
        $this->actingAs($data['branchUser'])
            ->put(route('branch.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '2026-12-20',
            ])
            ->assertStatus(403);

        // Diizinkan saat QC sebelumnya diisi Agency
        $this->actingAs($data['branchUser'])
            ->put(route('branch.customers.qc.update', $agencyOwnedCustomerId), [
                'tanggal_qc' => '2026-12-20',
            ])
            ->assertRedirect(route('branch.customers.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('qc_records', [
            'customer_id' => $agencyOwnedCustomerId,
            'qc_by'       => $data['branchUser']->id,
            'tanggal_qc'  => '2026-12-20',
        ]);
    }

    public function test_region_bisa_mengedit_qc_milik_agency(): void
    {
        $data = $this->seedBasicData();

        DB::table('qc_records')->insert([
            'customer_id' => $data['customerId'],
            'qc_by'       => $data['agencyUser']->id,
            'pic_qc'      => $data['agencyUser']->name,
            'tanggal_qc'  => '2026-12-10',
            'qc_status'   => 'in_progress',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $this->actingAs($data['regionUser'])
            ->put(route('region.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '2026-12-20',
            ])
            ->assertRedirect(route('region.reports.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('qc_records', [
            'customer_id' => $data['customerId'],
            'qc_by'       => $data['regionUser']->id,
            'tanggal_qc'  => '2026-12-20',
        ]);
    }

    public function test_akses_pelanggan_lintas_agency_dan_lintas_branch_menghasilkan_404(): void
    {
        $data = $this->seedBasicData();

        $otherAgencyId = DB::table('agencies')->insertGetId([
            'branch_id'  => $data['branchId'],
            'name'       => 'Agency Lain',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherBranchId = DB::table('branches')->insertGetId([
            'name'       => 'Branch Lain',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherBranchAgencyId = DB::table('agencies')->insertGetId([
            'branch_id'  => $otherBranchId,
            'name'       => 'Agency Branch Lain',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sameBranchOtherAgencyCustomerId = $this->createCustomer($data['branchId'], $otherAgencyId, '002');
        $otherBranchCustomerId = $this->createCustomer($otherBranchId, $otherBranchAgencyId, '003');

        $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $sameBranchOtherAgencyCustomerId), [
                'tanggal_qc' => '2026-12-20',
            ])
            ->assertStatus(404);

        $this->actingAs($data['branchUser'])
            ->put(route('branch.customers.qc.update', $otherBranchCustomerId), [
                'tanggal_qc' => '2026-12-20',
            ])
            ->assertStatus(404);

        $this->actingAs($data['regionUser'])
            ->put(route('region.customers.qc.update', $otherBranchCustomerId), [
                'tanggal_qc' => '2026-12-20',
            ])
            ->assertRedirect(route('region.reports.index'))
            ->assertSessionHasNoErrors();
    }

    public function test_panggilan_berhenti_di_status_connected_dan_status_akhir_complete(): void
    {
        $data = $this->seedBasicData();

        $response = $this->actingAs($data['branchUser'])
            ->put(route('branch.customers.qc.update', $data['customerId']), $this->completeQcPayload());

        $response->assertRedirect(route('branch.customers.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('qc_records', [
            'customer_id'               => $data['customerId'],
            'qc_by'                     => $data['branchUser']->id,
            'pic_qc'                    => $data['branchUser']->name,
            'tanggal_qc'                => '2026-12-20',
            'final_call_status'         => 'terhubung',
            'hasil_validasi_data'       => 'valid_customer',
            'hasil_validasi_experience' => 'valid_order',
            'pemahaman_billing'         => 'paham',
            'hasil_close_call'          => 'edukasi_tersampaikan',
            'qc_status'                 => 'complete',
        ]);

        $qcRecordId = DB::table('qc_records')->where('customer_id', $data['customerId'])->value('id');
        $this->assertDatabaseCount('qc_calls', 2);
        $this->assertDatabaseHas('qc_calls', [
            'qc_record_id' => $qcRecordId,
            'attempt_no'   => 1,
            'status'       => 'no_answer',
            'called_at'    => '2026-12-20 09:00:00',
        ]);
        $this->assertDatabaseHas('qc_calls', [
            'qc_record_id' => $qcRecordId,
            'attempt_no'   => 2,
            'status'       => 'connected',
            'called_at'    => '2026-12-20 10:00:00',
        ]);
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
            ->assertRedirect(route('agency.customers.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('qc_records', [
            'customer_id'               => $data['customerId'],
            'qc_by'                     => $data['agencyUser']->id,
            'final_call_status'         => 'gagal_dihubungi',
            'hasil_validasi_data'       => 'belum_diverifikasi',
            'hasil_validasi_experience' => 'belum_diverifikasi',
            'pemahaman_billing'         => 'belum_dikonfirmasi',
            'hasil_close_call'          => 'belum_dilakukan',
            'qc_status'                 => 'in_progress',
        ]);

        $qcRecordId = DB::table('qc_records')->where('customer_id', $data['customerId'])->value('id');
        $this->assertDatabaseCount('qc_calls', 3);
        $this->assertDatabaseHas('qc_calls', ['qc_record_id' => $qcRecordId, 'attempt_no' => 1, 'status' => 'no_answer']);
        $this->assertDatabaseHas('qc_calls', ['qc_record_id' => $qcRecordId, 'attempt_no' => 2, 'status' => 'busy']);
        $this->assertDatabaseHas('qc_calls', ['qc_record_id' => $qcRecordId, 'attempt_no' => 3, 'status' => 'rejected']);
    }

    public function test_panggilan_berhenti_jika_urutan_attempt_bolong(): void
    {
        $data = $this->seedBasicData();

        $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '2026-12-20',
                'calls'      => [
                    1 => ['status' => ''],
                    2 => ['status' => 'connected'],
                ],
            ])
            ->assertRedirect(route('agency.customers.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('qc_records', [
            'customer_id'       => $data['customerId'],
            'final_call_status' => 'belum_dihubungi',
            'qc_status'         => 'in_progress',
        ]);

        $this->assertDatabaseCount('qc_calls', 0);
    }

    public function test_update_ulang_menghapus_attempt_berlebih_dan_mempertahankan_legacy_extra_calls(): void
    {
        $data = $this->seedBasicData();

        $qcRecordId = DB::table('qc_records')->insertGetId([
            'customer_id' => $data['customerId'],
            'qc_by'       => $data['agencyUser']->id,
            'pic_qc'      => $data['agencyUser']->name,
            'tanggal_qc'  => '2026-12-19',
            'qc_status'   => 'in_progress',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        DB::table('qc_calls')->insert([
            [
                'qc_record_id' => $qcRecordId,
                'attempt_no'   => 1,
                'called_at'    => '2026-12-19 09:00:00',
                'status'       => 'no_answer',
                'created_by'   => $data['agencyUser']->name,
                'updated_by'   => $data['agencyUser']->name,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
            [
                'qc_record_id' => $qcRecordId,
                'attempt_no'   => 2,
                'called_at'    => '2026-12-19 10:00:00',
                'status'       => 'busy',
                'created_by'   => $data['agencyUser']->name,
                'updated_by'   => $data['agencyUser']->name,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
            [
                'qc_record_id' => $qcRecordId,
                'attempt_no'   => 3,
                'called_at'    => '2026-12-19 11:00:00',
                'status'       => 'rejected',
                'created_by'   => $data['agencyUser']->name,
                'updated_by'   => $data['agencyUser']->name,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
            [
                'qc_record_id' => $qcRecordId,
                'attempt_no'   => 4,
                'called_at'    => '2026-12-19 12:00:00',
                'status'       => 'no_answer',
                'created_by'   => $data['agencyUser']->name,
                'updated_by'   => $data['agencyUser']->name,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
        ]);

        $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '2026-12-20',
                'calls'      => [
                    1 => ['status' => 'connected', 'called_at' => '2026-12-20 08:30:00'],
                ],
            ])
            ->assertRedirect(route('agency.customers.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('qc_records', [
            'id'                => $qcRecordId,
            'final_call_status' => 'terhubung',
        ]);

        $this->assertDatabaseCount('qc_calls', 2);
        $this->assertDatabaseHas('qc_calls', [
            'qc_record_id' => $qcRecordId,
            'attempt_no'   => 1,
            'status'       => 'connected',
            'called_at'    => '2026-12-20 08:30:00',
        ]);
        $this->assertDatabaseMissing('qc_calls', ['qc_record_id' => $qcRecordId, 'attempt_no' => 2]);
        $this->assertDatabaseMissing('qc_calls', ['qc_record_id' => $qcRecordId, 'attempt_no' => 3]);
        $this->assertDatabaseHas('qc_calls', [
            'qc_record_id' => $qcRecordId,
            'attempt_no'   => 4,
            'status'       => 'no_answer',
        ]);
    }

    public function test_field_pelanggan_kosong_dilewati_saat_menghitung_validasi_data_dan_experience(): void
    {
        $data = $this->seedBasicData();
        $incompleteCustomerId = $this->createCustomer($data['branchId'], $data['agencyId'], '002', [
            'email' => '',
            'paket' => '',
        ]);

        $payload = $this->completeQcPayload();
        unset($payload['validasi_email'], $payload['validasi_paket']);

        $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $incompleteCustomerId), $payload)
            ->assertRedirect(route('agency.customers.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('qc_records', [
            'customer_id'               => $incompleteCustomerId,
            'validasi_email'            => 'belum_diverifikasi',
            'validasi_paket'            => 'belum_diverifikasi',
            'hasil_validasi_data'       => 'valid_customer',
            'hasil_validasi_experience' => 'valid_order',
            'qc_status'                 => 'complete',
        ]);
    }

    public function test_sanitasi_return_to_menolak_url_eksternal_dan_menerima_path_internal(): void
    {
        $data = $this->seedBasicData();

        $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '2026-12-20',
                'return_to'  => 'https://evil.example/phish',
            ])
            ->assertRedirect(route('agency.customers.index'))
            ->assertSessionHasNoErrors();

        $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '2026-12-20',
                'return_to'  => '//evil.example/phish',
            ])
            ->assertRedirect(route('agency.customers.index'))
            ->assertSessionHasNoErrors();

        $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '2026-12-20',
                'return_to'  => '/agency/customers?tab=pending',
            ])
            ->assertRedirect('/agency/customers?tab=pending')
            ->assertSessionHasNoErrors();
    }

    public function test_validasi_gagal_jika_tanggal_qc_kosong(): void
    {
        $data = $this->seedBasicData();

        $response = $this->actingAs($data['agencyUser'])
            ->put(route('agency.customers.qc.update', $data['customerId']), [
                'tanggal_qc' => '',
            ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['tanggal_qc']);

        $this->assertDatabaseCount('qc_records', 0);
        $this->assertDatabaseCount('qc_calls', 0);
    }
}