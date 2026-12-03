<?php

namespace App\Libraries;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use stdClass;
use UnexpectedValueException;

final class AdminJwt
{
    public const LIFETIME = 1800;
    private const ISSUER = 'transport-api';
    private const AUDIENCE = 'transport-admin-api';
    private const ALGORITHM = 'HS256';
    private string $key;

    public function __construct()
    {
        $this->key = (string) env('JWT_SECRET', '');
        if (strlen($this->key) < 32) {
            throw new RuntimeException('Konfigurasi kunci JWT belum siap.');
        }
    }

    public function issue(string $username): string
    {
        $now = time();
        return JWT::encode([
            'iss' => self::ISSUER,
            'aud' => self::AUDIENCE,
            'sub' => $username,
            'role' => 'admin',
            'iat' => $now,
            'exp' => $now + self::LIFETIME,
        ], $this->key, self::ALGORITHM);
    }

    public function verify(string $token): stdClass
    {
        $claims = JWT::decode($token, new Key($this->key, self::ALGORITHM));
        if (($claims->iss ?? null) !== self::ISSUER || ($claims->aud ?? null) !== self::AUDIENCE
            || !is_string($claims->sub ?? null) || $claims->sub === ''
            || !is_int($claims->iat ?? null) || !is_int($claims->exp ?? null)
            || $claims->iat > time() || $claims->exp <= $claims->iat
            || $claims->exp - $claims->iat > self::LIFETIME) {
            throw new UnexpectedValueException('Klaim JWT tidak valid.');
        }

        return $claims;
    }
}
