<?php

namespace App\Libraries;

use Throwable;

class ApiClient
{
    private string $transportBaseUrl;
    private string $wisataBaseUrl;
    private string $publicKey;

    public function __construct()
    {
        $envUrl = env('TRANSPORT_API_URL');
        $this->transportBaseUrl = !empty($envUrl)
            ? rtrim($envUrl, '/')
            : rtrim(base_url('api'), '/');

        $this->wisataBaseUrl = rtrim(
            env('JEJAKSUMUT_API_URL', 'https://api-jejaksumut.vulnera.web.id/api/v1'),
            '/'
        );
        $this->publicKey = (string) env('API_KEY_PUBLIC', '');
    }

    public function transport(
        string $method,
        string $path,
        array $query = [],
        ?array $jsonBody = null,
        ?string $bearerToken = null
    ): array {
        $url     = $this->transportBaseUrl . '/' . ltrim($path, '/');
        $headers = ['Accept' => 'application/json'];
        $isLogin = $path === '/auth/login';
        if ($isLogin || $bearerToken !== null) {
            $scheme = parse_url($url, PHP_URL_SCHEME);
            $host = parse_url($url, PHP_URL_HOST);
            if ($scheme !== 'https' && !($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true))) {
                return ['status' => 503, 'body' => ['message' => 'Koneksi ke API admin memerlukan HTTPS atau alamat loopback lokal.']];
            }
        }
        if ($bearerToken !== null) {
            $headers['Authorization'] = 'Bearer ' . $bearerToken;
        } elseif (!$isLogin) {
            $headers['X-API-KEY'] = $this->publicKey;
        }

        return $this->send(
            strtoupper($method),
            $url,
            $headers,
            $query,
            $jsonBody,
            'Gagal terhubung ke API Transportasi. Pastikan server API jalan di ' . $this->transportBaseUrl
        );
    }

    /**
     * Request HTTP GET ke REST API JejakSumut.
     */
    public function wisataGet(string $path, array $query = []): array
    {
        $url = $this->wisataBaseUrl . '/' . ltrim($path, '/');

        return $this->send(
            'GET',
            $url,
            ['Accept' => 'application/json'],
            $query,
            null,
            'Gagal terhubung ke server API JejakSumut.'
        );
    }

    private function send(
        string $method,
        string $url,
        array $headers,
        array $query,
        ?array $jsonBody,
        string $connectionErrorMsg
    ): array {
        $client = \Config\Services::curlrequest([
            'timeout'     => 5,
            'http_errors' => false,
            'allow_redirects' => false,
        ], null, null, false);

        $options = [
            'headers' => $headers,
        ];

        if (! empty($query)) {
            $options['query'] = $query;
        }

        if ($jsonBody !== null) {
            $options['json'] = $jsonBody;
        }

        try {
            $response = $client->request($method, $url, $options);
            $decoded  = json_decode((string) $response->getBody(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'status' => 502,
                    'body'   => [
                        'status'  => 'error',
                        'message' => 'Respons API bukan JSON yang valid.',
                    ],
                ];
            }

            return [
                'status' => $response->getStatusCode(),
                'body'   => $decoded,
            ];
        } catch (Throwable $e) {
            return [
                'status' => 502,
                'body'   => [
                    'status'  => 'error',
                    'message' => $connectionErrorMsg,
                    'detail'  => ENVIRONMENT === 'development' ? $e->getMessage() : null,
                ],
            ];
        }
    }
}
