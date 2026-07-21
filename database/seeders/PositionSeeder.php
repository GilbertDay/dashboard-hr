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
            'slug'                 => 'fullstack-web-developer',
            'name'                 => 'Fullstack Web Developer',
            'department'           => 'Technology',
            'type'                 => 'fulltime',
            'salary'               => null,
            'benefits'             => "BPJS Ketenagakerjaan\nBPJS Kesehatan\nTunjangan transport\nRemote/hybrid work\nPengembangan skill & sertifikasi",
            'job_description'      => "Merancang, mengembangkan, dan memelihara aplikasi web (frontend & backend).\nMembangun RESTful API dan mengintegrasikan layanan pihak ketiga.\nMenulis kode yang bersih, efisien, dan dapat di-maintain.\nBerkolaborasi dengan tim desain dan produk dalam siklus pengembangan.\nMelakukan code review dan memastikan standar kualitas kode.\nMengoptimalkan performa aplikasi dan memastikan skalabilitas sistem.\nMengelola deployment dan CI/CD pipeline.",
            'minimum_requirements' => "Remote/hybrid\nMinimal Diploma (D3) atau Sarjana (S1) Ilmu Komputer / Teknik Informatika\nPengalaman 2–4 tahun\nMenguasai minimal satu framework frontend (React, Vue, atau Next.js)\nMenguasai minimal satu framework backend (Laravel, Express, atau Django)\nFamiliar dengan database relasional dan/atau NoSQL\nMemahami konsep Git, REST API, dan deployment (Docker/cloud)\nMampu bekerja mandiri dan dalam tim lintas fungsi",
            'skills'               => ['React', 'Laravel', 'REST API', 'PostgreSQL', 'Git', 'Docker'],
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
