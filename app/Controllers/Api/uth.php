<?php

namespace App\Controllers\Api;

use App\Libraries\JwtService;
use App\Models\AdminModel;
use CodeIgniter\RESTful\ResourceController;
use Config\Services;

class Auth extends ResourceController
{
    protected $format = 'json';

    // POST /api/auth/login
    public function login()
    {
        // Batasi percobaan login: 5 kali per menit per IP
        $throttler = Services::throttler();
        if ($throttler->check('login_' . md5($this->request->getIPAddress()), 5, MINUTE) === false) {
            return $this->failTooManyRequests('Terlalu banyak percobaan login. Coba lagi sebentar.');
        }

        $input    = $this->request->getJSON(true) ?: $this->request->getPost();
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($username === '' || $password === '') {
            return $this->failValidationErrors('Username dan password wajib diisi.');
        }

        $admin = (new AdminModel())->where('username', $username)->first();

        // Pesan sama untuk username salah maupun password salah
        if (! $admin || ! password_verify($password, $admin['password_hash'])) {
            return $this->failUnauthorized('Username atau password salah.');
        }

        $jwt = (new JwtService())->issue($admin);

        return $this->respond([
            'status' => 'success',
            'data'   => [
                'access_token' => $jwt['token'],
                'token_type'   => 'Bearer',
                'expires_in'   => $jwt['expires_in'],
            ],
        ]);
    }

    // GET /api/auth/me  (dipasangi filter jwt di Routes)
    public function me()
    {
        return $this->respond([
            'status' => 'success',
            'data'   => $this->request->admin ?? null,
        ]);
    }
}