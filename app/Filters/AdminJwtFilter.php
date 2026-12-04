<?php

namespace App\Filters;

use App\Libraries\AdminJwt;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminJwtFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $response = service('response');
        $header = trim($request->getHeaderLine('Authorization'));
        if (!preg_match('/^Bearer +([A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+)$/iD', $header, $matches)) {
            return $this->unauthorized();
        }

        try {
            $claims = (new AdminJwt())->verify($matches[1]);
        } catch (\UnexpectedValueException | \DomainException | \TypeError $e) {
            return $this->unauthorized();
        } catch (\RuntimeException $e) {
            return $response->setStatusCode(503)->setJSON(['message' => 'Konfigurasi JWT belum siap.']);
        }

        if (($claims->role ?? null) !== 'admin') {
            return $response->setStatusCode(403)->setJSON(['message' => 'Akses memerlukan role admin.']);
        }

        return null;
    }

    private function unauthorized(): ResponseInterface
    {
        return service('response')->setStatusCode(401)->setHeader('WWW-Authenticate', 'Bearer')
            ->setJSON(['message' => 'Token admin tidak valid atau sudah kedaluwarsa.']);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
