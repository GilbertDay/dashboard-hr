<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seed default privileges dan assign ke role.
 *
 * Admin   → akses semua menu (operasional + konfigurasi)
 * HR Staff → hanya menu operasional (dashboard, ranking-awal, asesmen, ranking-akhir, rekap)
 */
class PrivilegeSeeder extends Seeder
{
    public function run(): void
    {
        $privileges = [
            // ─── Operasional ────────────────────────────────────────────
            ['key' => 'dashboard',     'label' => 'Dashboard',        'group' => 'operasional'],
            ['key' => 'ranking-awal',  'label' => 'Ranking Awal',     'group' => 'operasional'],
            ['key' => 'asesmen',       'label' => 'Input Asesmen',    'group' => 'operasional'],
            ['key' => 'ranking-akhir', 'label' => 'Ranking Akhir',    'group' => 'operasional'],
            ['key' => 'rekap',         'label' => 'Rekap & Insight',  'group' => 'operasional'],

            // ─── Konfigurasi ────────────────────────────────────────────
            ['key' => 'knowledge-base', 'label' => 'Knowledge Base',  'group' => 'konfigurasi'],
            ['key' => 'posisi',         'label' => 'Posisi & Bobot',  'group' => 'konfigurasi'],
            ['key' => 'pengguna',       'label' => 'Pengguna',        'group' => 'konfigurasi'],
        ];

        $privilegeIds = [];

        foreach ($privileges as $priv) {
            $id = Str::uuid()->toString();
            $privilegeIds[$priv['key']] = $id;

            DB::table('privileges')->insert([
                'id'          => $id,
                'key'         => $priv['key'],
                'label'       => $priv['label'],
                'group'       => $priv['group'],
                'description' => null,
            ]);
        }

        // ─── Admin: akses SEMUA privilege ────────────────────────────
        foreach ($privilegeIds as $key => $privId) {
            DB::table('role_privileges')->insert([
                'id'           => Str::uuid()->toString(),
                'role'         => 'admin',
                'privilege_id' => $privId,
            ]);
        }

        // ─── HR Staff: hanya operasional ─────────────────────────────
        $staffPrivileges = ['dashboard', 'ranking-awal', 'asesmen', 'ranking-akhir', 'rekap'];
        foreach ($staffPrivileges as $key) {
            DB::table('role_privileges')->insert([
                'id'           => Str::uuid()->toString(),
                'role'         => 'hr_staff',
                'privilege_id' => $privilegeIds[$key],
            ]);
        }
    }
}
