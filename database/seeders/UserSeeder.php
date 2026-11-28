<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $plain = config('app.seed_user_password');

        if (blank($plain)) {
            if (app()->isProduction()) {
                throw new RuntimeException('SEED_USER_PASSWORD wajib diisi di .env sebelum menjalankan seeder di production.');
            }

            $plain = 'password';
            $this->command?->warn('SEED_USER_PASSWORD kosong: akun contoh memakai password "password" (hanya untuk development).');
        }

        $password = Hash::make($plain);

        $users = [
            [
                'name'           => 'Administrator',
                'email'          => 'admin@mbs.sch.id',
                'password'       => $password,
                'role'           => 'admin',
                'jabatan_score'  => 0, // Admin tidak ikut SAW
            ],
            [
                'name'           => 'Kepala Sekolah',
                'email'          => 'kepsek@mbs.sch.id',
                'password'       => $password,
                'role'           => 'kepsek',
                'jabatan_score'  => 4,
            ],
            [
                'name'           => 'Muhammad Rizal Ibrahim',
                'email'          => 'rizal@mbs.sch.id',
                'password'       => $password,
                'role'           => 'guru',
                'jabatan_score'  => 3,
            ],
            [
                'name'           => 'Siti Rahayu',
                'email'          => 'siti@mbs.sch.id',
                'password'       => $password,
                'role'           => 'guru',
                'jabatan_score'  => 3,
            ],
            [
                'name'           => 'Arief Mahmudi',
                'email'          => 'arief@mbs.sch.id',
                'password'       => $password,
                'role'           => 'guru',
                'jabatan_score'  => 3,
            ],
            [
                'name'           => 'Dewi Lestari',
                'email'          => 'dewi@mbs.sch.id',
                'password'       => $password,
                'role'           => 'staf',
                'jabatan_score'  => 2,
            ],
            [
                'name'           => 'Rian Pratama',
                'email'          => 'rian@mbs.sch.id',
                'password'       => $password,
                'role'           => 'staf',
                'jabatan_score'  => 2,
            ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}
