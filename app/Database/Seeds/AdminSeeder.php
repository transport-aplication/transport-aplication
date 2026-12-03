<?php

namespace App\Database\Seeds;

use App\Models\AdminModel;
use CodeIgniter\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run()
    {
        $username = (string) env('ADMIN_USERNAME', '');
        $password = (string) env('ADMIN_PASSWORD', '');

        if ($username === '' || $password === '') {
            echo "ADMIN_USERNAME dan ADMIN_PASSWORD belum diisi di .env\n";
            return;
        }

        $model = new AdminModel();
        if ($model->where('username', $username)->first()) {
            echo "Admin '{$username}' sudah ada.\n";
            return;
        }

        $model->insert([
            'username'      => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        echo "Admin '{$username}' dibuat.\n";
    }
}