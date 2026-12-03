<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiKeyFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $key = trim($request->getHeaderLine('X-API-KEY'));
        $public = (string) env('API_KEY_PUBLIC', '');
        $legacy = (string) env('API_KEY_SECRET', '');

        // Klien lama tetap dapat membaca data dengan key sebelumnya.
        if (($public !== '' && hash_equals($public, $key)) || ($legacy !== '' && hash_equals($legacy, $key))) {
            return null;
        }

        return service('response')->setStatusCode(401)->setJSON([
            'status' => 401,
            'error' => 'Unauthorized',
            'message' => $key === '' ? 'Header X-API-KEY wajib disertakan.' : 'API Key tidak valid.',
        ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
