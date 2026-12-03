<?php

namespace App\Libraries;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    private string $secret;
    private int $ttl;

    public function __construct()
    {
        $this->secret = (string) env('JWT_SECRET', '');
        $this->ttl    = (int) env('JWT_TTL', 3600);

        if (strlen($this->secret) < 32) {
            throw new \RuntimeException('JWT_SECRET belum diisi atau kurang dari 32 karakter.');
        }
    }

    public function issue(array $admin): array
    {
        $now = time();
        $payload = [
            'iss'  => base_url(),
            'iat'  => $now,
            'exp'  => $now + $this->ttl,
            'sub'  => (string) $admin['id'],
            'usr'  => $admin['username'],
            'role' => 'admin',
        ];

        return [
            'token'      => JWT::encode($payload, $this->secret, 'HS256'),
            'expires_in' => $this->ttl,
        ];
    }

    public function verify(string $token): object
    {
        // Melempar exception kalau token palsu, rusak, atau kedaluwarsa
        return JWT::decode($token, new Key($this->secret, 'HS256'));
    }
}