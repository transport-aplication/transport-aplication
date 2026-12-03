<?php

namespace App\Filters;

use App\Libraries\JwtService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class JwtAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $method = strtoupper($request->getMethod());
        $strict = is_array($arguments) && in_array('strict', $arguments, true);

        // Preflight CORS selalu lolos; GET lolos kecuali route ditandai strict
        if ($method === 'OPTIONS' || ($method === 'GET' && ! $strict)) {
            return null;
        }

        $header = $request->getHeaderLine('Authorization');
        if (! preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
            return $this->deny(401, 'Unauthorized', 'Header Authorization: Bearer <token> wajib disertakan.');
        }

        try {
            $claims = (new JwtService())->verify($m[1]);
        } catch (\Throwable $e) {
            return $this->deny(401, 'Unauthorized', 'Token tidak valid atau sudah kedaluwarsa.');
        }

        if (($claims->role ?? '') !== 'admin') {
            return $this->deny(403, 'Forbidden', 'Hanya admin yang boleh mengakses.');
        }

        // Simpan data admin untuk dipakai controller
        $request->admin = ['id' => $claims->sub, 'username' => $claims->usr];

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function deny(int $code, string $error, string $message)
    {
        return Services::response()->setStatusCode($code)->setJSON([
            'status'  => $code,
            'error'   => $error,
            'message' => $message,
        ]);
    }
}