<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ApiClient;

class AuthController extends BaseController
{
    public function login()
    {
        $session = session();
        if ($session->get('admin_access_token')) {
            return redirect()->to(base_url('admin/lokasi'));
        }

        return view('admin/login');
    }

    public function loginProcess()
    {
        $username = trim((string) $this->request->getPost('username'));
        $result = (new ApiClient())->transport('POST', '/auth/login', [], [
            'username' => $username,
            'password' => (string) $this->request->getPost('password'),
        ]);
        $token = $result['body']['access_token'] ?? null;
        if ($result['status'] !== 200 || !is_string($token) || $token === '') {
            $message = $result['status'] === 401 ? 'Username atau password admin salah.' : 'Login admin belum tersedia. Periksa koneksi dan konfigurasi API.';
            return redirect()->to(base_url('admin/login'))->withCookies()->with('error', $message);
        }

        $session = session();
        $session->regenerate(true);
        $session->set(['admin_access_token' => $token, 'admin_username' => $username]);
        return redirect()->to(base_url('admin/lokasi'))->withCookies()->with('success', 'Selamat datang di Panel Manajemen Lokasi Transportasi!');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to(base_url('admin/login'))->with('success', 'Anda telah berhasil logout.');
    }
}
