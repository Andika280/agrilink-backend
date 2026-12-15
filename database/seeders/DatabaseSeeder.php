<?php

namespace Database\Seeders;

use App\Models\Edukasi;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin Agrilink',
            'email' => 'admin@agrilink.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'no_wa' => '6281200000001',
            'alamat' => 'Kantor Pusat Agrilink ID, Bandung',
        ]);

        $petani1 = User::create([
            'name' => 'Pak Hendra Tani',
            'email' => 'hendra@agrilink.id',
            'password' => Hash::make('password123'),
            'role' => 'petani',
            'no_wa' => '6281234567890',
            'alamat' => 'Desa Cikajang, Kab. Garut, Jawa Barat',
        ]);

        $petani2 = User::create([
            'name' => 'Bu Sari Makmur',
            'email' => 'sari@agrilink.id',
            'password' => Hash::make('password123'),
            'role' => 'petani',
            'no_wa' => '6289876543210',
            'alamat' => 'Kec. Lembang, Kab. Bandung Barat, Jawa Barat',
        ]);

        Produk::insert([
            [
                'user_id' => $petani1->id,
                'nama_produk' => 'Cabai Rawit Merah Segar (1 Kg)',
                'kategori' => 'Sayuran',
                'harga' => 45000,
                'stok' => 50,
                'deskripsi' => 'Cabai rawit merah petik pagi langsung dari kebun Garut.',
                'foto' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $petani1->id,
                'nama_produk' => 'Beras Pandan Wangi Organik (5 Kg)',
                'kategori' => 'Beras & Palawija',
                'harga' => 75000,
                'stok' => 30,
                'deskripsi' => 'Beras pulen alami hasil panen sawah irigasi pegunungan.',
                'foto' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $petani2->id,
                'nama_produk' => 'Tomat Beef Hidroponik Grade A (1 Kg)',
                'kategori' => 'Sayuran',
                'harga' => 18000,
                'stok' => 40,
                'deskripsi' => 'Tomat segar ukuran besar hasil budidaya greenhouse Lembang.',
                'foto' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Edukasi::insert([
            [
                'user_id' => $admin->id,
                'judul' => 'Cara Mengatasi Hama Kutu Daun pada Tanaman Cabai',
                'kategori' => 'Hama',
                'ringkasan' => 'Panduan pembuatan pestisida nabati dari bawang putih dan daun mimba.',
                'konten' => 'Panduan pembuatan pestisida nabati dari bawang putih dan daun mimba untuk mengendalikan serangan kutu daun secara aman.',
                'penulis' => 'Admin Agrilink',
                'sumber' => 'Balai Penyuluhan Pertanian',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'foto' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $admin->id,
                'judul' => 'Teknik Pemupukan Berimbang untuk Tanaman Padi',
                'kategori' => 'Teknik Tanam',
                'ringkasan' => 'Langkah penjadwalan pupuk organik dan NPK sesuai fase tumbuh.',
                'konten' => 'Langkah penjadwalan pupuk organik dan NPK sesuai fase tumbuh tanaman padi agar hasil panen lebih optimal.',
                'penulis' => 'Admin Agrilink',
                'sumber' => 'Kementerian Pertanian',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'foto' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}