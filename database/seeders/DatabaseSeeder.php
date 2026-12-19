<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');
        $now = now();

        // 1. Akun Admin Region (akses lintas cabang & agency)
        User::updateOrCreate(
            ['email' => 'region@qc.com'],
            [
                'name'       => 'Admin Region',
                'password'   => $password,
                'role'       => 'region',
                'branch_id'  => null,
                'agency_id'  => null,
                'is_active'  => true,
                'created_by' => 'System Seeder',
            ]
        );

        // 2. Pasangan Cabang & Agency sesuai Opsi 1 (branch_id + agency_id)
        $assignments = [
            [
                'branch_name'  => 'Branch Palembang',
                'branch_email' => 'branch.palembang@qc.com',
                'agency_name'  => 'Telkom Akses',
                'agency_email' => 'agency.palembang@qc.com',
            ],
            [
                'branch_name'  => 'Branch Palembang',
                'branch_email' => 'branch.palembang@qc.com',
                'agency_name'  => 'PT. Mitra Jaya Palembang',
                'agency_email' => 'agency.mitrajaya.plg@qc.com',
            ],
            [
                'branch_name'  => 'Branch Bengkulu',
                'branch_email' => 'branch.bengkulu@qc.com',
                'agency_name'  => 'PT. Sinar Telekom Indonesia',
                'agency_email' => 'agency.bengkulu@qc.com',
            ],
        ];

        foreach ($assignments as $item) {
            // Cari branch berdasarkan nama; buat baru jika belum ada di tabel branches
            $branch = DB::table('branches')
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($item['branch_name']))])
                ->first();

            if (! $branch) {
                $branchId = DB::table('branches')->insertGetId([
                    'name'       => $item['branch_name'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $branchNameLabel = $item['branch_name'];
                $branchStatus = 'BARU';
            } else {
                $branchId = $branch->id;
                $branchNameLabel = $branch->name;
                $branchStatus = 'DITEMUKAN';
            }

            // Akun Admin Branch (terkunci ke branch_id, tanpa agency_id)
            User::updateOrCreate(
                ['email' => $item['branch_email']],
                [
                    'name'       => "Admin Branch {$branchNameLabel}",
                    'password'   => $password,
                    'role'       => 'admin_branch',
                    'branch_id'  => $branchId,
                    'agency_id'  => null,
                    'is_active'  => true,
                    'created_by' => 'System Seeder',
                ]
            );

            // Cari agency; buat baru jika belum ada di tabel agencies
$agency = DB::table('agencies')
    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($item['agency_name']))])
    ->first();

if (! $agency) {
    $agencyId = DB::table('agencies')->insertGetId([
        'branch_id'  => $branchId, // <-- tambahkan ini
        'name'       => $item['agency_name'],
        'is_active'  => true,
        'created_by' => 'System Seeder',
        'updated_by' => 'System Seeder',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $agencyNameLabel = $item['agency_name'];
    $agencyStatus = 'BARU';
} else {
    $agencyId = $agency->id;
    $agencyNameLabel = $agency->name;

    if (! $agency->is_active || empty($agency->branch_id)) {
        DB::table('agencies')
            ->where('id', $agencyId)
            ->update([
                'branch_id'  => $agency->branch_id ?: $branchId,
                'is_active'  => true,
                'updated_by' => 'System Seeder',
                'updated_at' => $now,
            ]);
    }
    $agencyStatus = 'DITEMUKAN';
}

            // Akun Agency (terkunci ke branch_id + agency_id)
            User::updateOrCreate(
                ['email' => $item['agency_email']],
                [
                    'name'       => "SPV {$agencyNameLabel} ({$branchNameLabel})",
                    'password'   => $password,
                    'role'       => 'agency',
                    'branch_id'  => $branchId,
                    'agency_id'  => $agencyId,
                    'is_active'  => true,
                    'created_by' => 'System Seeder',
                ]
            );

            $totalCustomers = DB::table('customers')
                ->where('branch_id', $branchId)
                ->where('agency_id', $agencyId)
                ->count();

            $this->command?->info(
                "[{$branchNameLabel}] Branch ID: {$branchId} ({$branchStatus}) | "
                . "Agency: {$agencyNameLabel} (ID: {$agencyId}, {$agencyStatus}) | "
                . "Pelanggan cocok: {$totalCustomers}"
            );
        }
    }
}