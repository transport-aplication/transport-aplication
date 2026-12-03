<?php

namespace App\Filters;

use App\Libraries\AdminJwt;
use App\Libraries\DbContext;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiDbFilter implements FilterInterface
{
    /**
     * Tentukan grup koneksi database ('admin' vs 'default') berdasarkan kredensial yang tervalidasi.
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            return null;
        }

        // 1. Cek Bearer JWT Token dengan role admin
        $authHeader = trim($request->getHeaderLine('Authorization'));
        if (preg_match('/^Bearer +([A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+)$/iD', $authHeader, $matches)) {
            try {
                $claims = (new AdminJwt())->verify($matches[1]);
                if (($claims->role ?? null) === 'admin') {
                    DbContext::setGroup('admin');
                    return null;
                }
            } catch (\Throwable $e) {
                // Token tidak valid akan ditangani oleh AdminJwtFilter
            }
        }

        // 2. Cek X-API-KEY Secret (untuk klien admin / server internal)
        $apiKey    = trim($request->getHeaderLine('X-API-KEY'));
        $secretKey = (string) env('API_KEY_SECRET', '');
        if ($secretKey !== '' && $apiKey !== '' && hash_equals($secretKey, $apiKey)) {
            DbContext::setGroup('admin');
            return null;
        }

        // 3. Default: user_client (read-only / least privilege)
        DbContext::setGroup('default');
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        DbContext::reset();
    }
}
