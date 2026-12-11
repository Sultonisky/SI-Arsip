<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class GuideController extends Controller
{
    public function index(): InertiaResponse
    {
        return Inertia::render('Dashboard/Guide/Index', [
            'guideSections' => $this->guideSections(),
        ]);
    }

    public function download(): Response
    {
        return Pdf::loadView('pdf.guide', [
            'logoPath' => public_path('images/kemenhan.png'),
            'guideSections' => $this->guideSections(),
        ])
            ->setPaper('a4')
            ->download('panduan-penggunaan-siarsip.pdf');
    }

    /**
     * @return array<int, array{id: string, title: string, description: string, steps: array<int, string>}>
     */
    private function guideSections(): array
    {
        return [
            [
                'id' => 'akses',
                'title' => 'Akses dan navigasi',
                'description' => 'SIARSIP digunakan oleh personel internal yang sudah memiliki akun aktif. Menu yang tersedia mengikuti hak akses akun Anda.',
                'steps' => [
                    'Masuk menggunakan akun yang telah diberikan oleh administrator.',
                    'Gunakan menu di sisi kiri untuk membuka Beranda, Arsip, Upload, atau menu lain yang tersedia bagi akun Anda.',
                    'Jika menu atau dokumen yang diperlukan tidak muncul, hubungi administrator unit untuk memeriksa hak akses.',
                ],
            ],
            [
                'id' => 'arsip',
                'title' => 'Menelusuri arsip',
                'description' => 'Direktori arsip disusun berdasarkan tahun anggaran, jenis surat, dan klasifikasi keamanan.',
                'steps' => [
                    'Buka menu Arsip, lalu pilih tahun anggaran.',
                    'Pilih Surat Masuk atau Surat Keluar, kemudian pilih klasifikasi dokumen.',
                    'Gunakan pencarian nama dokumen dan filter tipe berkas bila diperlukan.',
                    'Gunakan aksi yang tersedia untuk melihat atau mengunduh dokumen. Akses ke klasifikasi tertentu bergantung pada permission akun.',
                ],
            ],
            [
                'id' => 'pengajuan',
                'title' => 'Mengajukan arsip',
                'description' => 'Fitur pengajuan tersedia bagi akun yang memiliki izin upload.',
                'steps' => [
                    'Buka menu Upload dan pilih Upload Baru.',
                    'Isi judul dokumen, tahun anggaran, tipe surat, dan klasifikasi keamanan. Keterangan bersifat opsional.',
                    'Lampirkan berkas dengan format dan ukuran yang tercantum pada formulir, lalu pilih Upload Dokumen.',
                    'Pengajuan menunggu pemeriksaan dan persetujuan petugas yang berwenang.',
                ],
            ],
            [
                'id' => 'persetujuan',
                'title' => 'Memeriksa pengajuan',
                'description' => 'Pemeriksaan pengajuan hanya dapat dilakukan oleh akun yang memiliki izin persetujuan.',
                'steps' => [
                    'Buka menu Upload untuk melihat daftar pengajuan yang menunggu pemeriksaan.',
                    'Periksa metadata dan berkas yang diajukan sebelum mengambil tindakan.',
                    'Pilih Approve untuk menyetujui pengajuan atau Reject untuk menolaknya.',
                ],
            ],
            [
                'id' => 'akun',
                'title' => 'Profil dan keamanan akun',
                'description' => 'Jaga kerahasiaan akun dan gunakan hak akses sesuai tugas kedinasan.',
                'steps' => [
                    'Buka menu akun di kanan atas untuk mengakses Profil atau Keluar.',
                    'Jangan membagikan kata sandi atau dokumen kepada pihak yang tidak berwenang.',
                    'Akhiri sesi dengan memilih Keluar, khususnya saat menggunakan perangkat bersama.',
                    'Untuk kendala akun atau akses, hubungi administrator melalui kanal internal unit kerja.',
                ],
            ],
        ];
    }
}
