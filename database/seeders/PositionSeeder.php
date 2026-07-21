<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PositionSeeder extends Seeder
{
    private array $positions = [
        [
            'slug'                 => 'cook-resto',
            'name'                 => 'Cook Resto',
            'department'           => 'Kitchen Operations',
            'type'                 => 'fulltime',
            'salary'               => null,
            'benefits'             => "BPJS Ketenagakerjaan\nBPJS Kesehatan\nMakan 1x per shift\nSeragam kerja\nBonus kehadiran",
            'job_description'      => "Memiliki keahlian memasak.\nMengelola bahan baku makanan.\nMenyiapkan dan memasak menu sesuai standar restoran.\nMenjaga kualitas dan konsistensi makanan.\nMenjaga kebersihan area dapur dan peralatan kerja.",
            'minimum_requirements' => "Kerja di lokasi\nMinimal SMA/SMK\nPengalaman 1–3 tahun\nUsia maksimal 30 tahun\nBersedia bekerja shifting\nSehat jasmani dan rohani\nPenempatan Godean, Yogyakarta",
            'skills'               => ['Cook Chinese Cuisine', 'Communication Skills', 'Cook'],
            'cv_weight'            => null,
            'psychotest_weight'    => null,
            'technical_weight'     => null,
        ],
        [
            'slug'                 => 'crew-store',
            'name'                 => 'Crew Store',
            'department'           => 'Store Operations',
            'type'                 => 'fulltime',
            'salary'               => null,
            'benefits'             => null,
            'job_description'      => "Menawarkan produk secara langsung kepada konsumen.\nMelakukan penjualan sesuai target yang telah ditentukan.\nMemastikan barang diterima dengan baik oleh customer.\nMemperluas jaringan konsumen dan pasar.\nMenjalin hubungan baik dengan customer.\nMencatat barang masuk dan keluar.\nMenjaga masa berlaku barang atau expired date.\nMelakukan stock opname secara berkala.\nMelakukan pengecekan kualitas barang sebelum disimpan.",
            'minimum_requirements' => "Kerja di lokasi\nPengalaman kurang dari 1 tahun\nMantapp",
            'skills'               => ['Cashier', 'Store Management', 'Communicative', 'Customer Service'],
            'cv_weight'            => null,
            'psychotest_weight'    => null,
            'technical_weight'     => null,
        ],
        [
            'slug'                 => 'manager-operasional',
            'name'                 => 'Manager Operasional Restoran',
            'department'           => 'Operations',
            'type'                 => 'fulltime',
            'salary'               => null,
            'benefits'             => null,
            'job_description'      => "Memimpin dan mengelola operasional harian restoran agar berjalan efisien dan sesuai standar perusahaan.\nBertanggung jawab terhadap pencapaian target penjualan dan profit store.\nMelakukan analisis dan kontrol laporan keuangan (P&L) dan biaya bahan baku (COGS).\nMengawasi standar kebersihan, higienitas, dan sanitasi restoran.\nMemberikan pelayanan terbaik kepada pelanggan dan membangun hubungan baik dengan customer.\nMengelola stok barang, inventory, dan pemesanan kebutuhan operasional.\nBerkoordinasi dengan atasan dan departemen lain terkait kebutuhan operasional.\nMenangani komplain pelanggan secara cepat dan solutif.\nMelakukan evaluasi kinerja tim, memberikan arahan dan motivasi.\nMelakukan rekrutmen, pelatihan, dan pengembangan karyawan.",
            'minimum_requirements' => "Kerja di lokasi\nMinimal Sarjana (S1)\nPengalaman 5–10 tahun",
            'skills'               => ['Restaurant Management', 'Hospitality Management', 'Customer Relationship Management'],
            'cv_weight'            => null,
            'psychotest_weight'    => null,
            'technical_weight'     => null,
        ],
    ];

    public function run(): void
    {
        foreach ($this->positions as $pos) {
            $positionId = Str::uuid()->toString();

            DB::table('positions')->insert([
                'id'                   => $positionId,
                'slug'                 => $pos['slug'],
                'name'                 => $pos['name'],
                'department'           => $pos['department'],
                'type'                 => $pos['type'],
                'salary'               => $pos['salary'],
                'benefits'             => $pos['benefits'],
                'job_description'      => $pos['job_description'],
                'minimum_requirements' => $pos['minimum_requirements'],
                'skills'               => json_encode($pos['skills']),
                'is_active'            => true,
                'created_at'           => now(),
            ]);

            DB::table('evaluation_weights')->insert([
                'id'                       => Str::uuid()->toString(),
                'position_id'              => $positionId,
                'cv_weight'                => $pos['cv_weight'],
                'psychotest_weight'        => $pos['psychotest_weight'],
                'technical_weight'         => $pos['technical_weight'],
                'cv_min_threshold'         => null,
                'psychotest_min_threshold' => null,
                'technical_min_threshold'  => null,
                'qdrant_point_id'          => null,
                'updated_at'               => now(),
            ]);
        }
    }
}
