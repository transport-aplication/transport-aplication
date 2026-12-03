<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\AdminJwt;
use CodeIgniter\HTTP\ResponseInterface;

class Auth extends BaseController
{
    public function login(): ResponseInterface
    {
        $response = $this->response->setHeader('Cache-Control', 'no-store');
        $input = json_decode($this->request->getBody() ?? '', true);
        if (!is_string($input['username'] ?? null) || !is_string($input['password'] ?? null)) {
            return $response->setStatusCode(400)->setJSON(['message' => 'Kirim username dan password dalam format JSON.']);
        }

        $username = (string) env('ADMIN_USERNAME', '');
        $hash = (string) env('ADMIN_PASSWORD_HASH', '');
        if ($username === '' || password_get_info($hash)['algo'] === null) {
            return $response->setStatusCode(503)->setJSON(['message' => 'Konfigurasi akun admin belum siap.']);
        }

        if (!password_verify($input['password'], $hash) || !hash_equals($username, trim($input['username']))) {
            return $response->setStatusCode(401)->setJSON(['message' => 'Username atau password admin salah.']);
        }

        try {
            $token = (new AdminJwt())->issue($username);
        } catch (\RuntimeException $e) {
            return $response->setStatusCode(503)->setJSON(['message' => $e->getMessage()]);
        }

        return $response->setJSON([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => AdminJwt::LIFETIME,
        ]);
    }
}
