<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ApiClient;
use CodeIgniter\HTTP\RedirectResponse;

abstract class AdminPanelController extends BaseController
{
    protected ApiClient $apiClient;

    public function __construct()
    {
        $this->apiClient = new ApiClient();
    }

    protected function writeToApi(string $method, string $path, ?array $data, string $page, string $success): RedirectResponse
    {
        $session = session();
        $result = $this->apiClient->transport($method, $path, [], $data, $session->get('admin_access_token'));
        if ($result['status'] === 401) {
            $session->remove(['admin_access_token', 'admin_username']);
            $session->regenerate(true);
            return redirect()->to(base_url('admin/login'))->withCookies()->with('error', 'Sesi admin berakhir. Silakan login kembali.');
        }

        $redirect = redirect()->to(base_url($page))->withCookies();
        if ($result['status'] >= 200 && $result['status'] < 300) {
            return $redirect->with('success', $success);
        }

        $errors = $result['body']['messages'] ?? $result['body']['message'] ?? 'Perubahan gagal disimpan.';
        $message = is_array($errors) ? implode(' ', array_filter($errors, 'is_string')) : (string) $errors;
        return $redirect->withInput()->with('error', $message);
    }
}
