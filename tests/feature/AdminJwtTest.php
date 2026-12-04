<?php

use App\Libraries\AdminJwt;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\DataProvider;

final class AdminJwtTest extends CIUnitTestCase
{
    use DatabaseTestTrait {
        migrateDatabase as private migrateFullSchema;
    }
    use FeatureTestTrait;

    protected $namespace = 'App';
    private array $previousEnv;

    protected function setUp(): void
    {
        $this->previousEnv = $_ENV;
        parent::setUp();
        $_ENV['JWT_SECRET'] = bin2hex(random_bytes(32));
        $_ENV['API_KEY_PUBLIC'] = 'test-read-key';
        $_ENV['API_KEY_SECRET'] = 'test-legacy-key';
        $_ENV['ADMIN_USERNAME'] = 'test-admin';
        $_ENV['ADMIN_PASSWORD_HASH'] = password_hash('local-test-password', PASSWORD_BCRYPT, ['cost' => 4]);
        $this->withBodyFormat('json');
    }

    protected function tearDown(): void
    {
        $_ENV = $this->previousEnv;
        parent::tearDown();
    }

    protected function migrateDatabase(): void
    {
        if ($this->db->DBDriver !== 'SQLite3') {
            $this->migrateFullSchema();
            return;
        }

        // SQLite exercises the JWT and CRUD contracts using the application's table migrations.
        // The additional PostgreSQL migrations install PL/pgSQL functions, constraints and triggers.
        $tables = [
            '2026-11-12-170228_Transport',
            '2026-11-12-170252_Lokasi',
            '2026-11-12-170304_Penyedia',
            '2026-11-12-170318_Jadwal',
            '2026-11-26-200000_AddTipeLokasiToLokasi',
        ];
        foreach ($tables as $table) {
            $this->migrations->force(APPPATH . "Database/Migrations/{$table}.php", 'App', 'tests');
        }
    }

    public function testLoginAndWriteLocation(): void
    {
        $login = $this->post('api/auth/login', ['username' => 'test-admin', 'password' => 'local-test-password']);
        $login->assertStatus(200);
        $login->assertJSONFragment(['token_type' => 'Bearer', 'expires_in' => 1800]);
        $token = json_decode($login->getJSON(), true)['access_token'];
        $this->withHeaders(['Authorization' => 'Bearer ' . $token]);

        $result = $this->post('api/lokasi', [
            'nama_lokasi' => 'Stasiun Uji', 'latitude' => '3.0', 'longitude' => '98.0', 'tipe_lokasi' => 'stasiun',
        ]);
        $result->assertStatus(201);
        $location = json_decode($result->getJSON(), true)['data'];
        $this->assertSame('stasiun', $location['tipe_lokasi']);
        $id = $location['id'];
        $this->patch('api/lokasi/' . $id, ['tipe_lokasi' => 'halte'])->assertStatus(200);
        $this->seeInDatabase('lokasi', ['id' => $id, 'tipe_lokasi' => 'halte']);
        $this->delete('api/lokasi/' . $id)->assertStatus(200);
        $this->dontSeeInDatabase('lokasi', ['id' => $id]);
    }

    public function testIncorrectPassword(): void
    {
        $this->post('api/auth/login', ['username' => 'test-admin', 'password' => 'wrong'])->assertStatus(401);
    }

    public function testAnonymousRequestCannotWrite(): void
    {
        $this->post('api/moda', ['jenis' => 'Bus'])->assertStatus(401);
        $this->dontSeeInDatabase('transport', ['jenis' => 'Bus']);
    }

    public function testLoginRequiresSigningKey(): void
    {
        $_ENV['JWT_SECRET'] = '';
        $result = $this->post('api/auth/login', ['username' => 'test-admin', 'password' => 'local-test-password']);
        $result->assertStatus(503);
        $this->assertArrayNotHasKey('access_token', json_decode($result->getJSON(), true));
    }

    public static function writes(): iterable
    {
        foreach (['moda', 'lokasi', 'penyedia', 'jadwal'] as $resource) {
            foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
                yield "$method $resource" => [$method, "api/$resource" . ($method === 'POST' ? '' : '/1')];
            }
        }
    }

    #[DataProvider('writes')]
    public function testLegacyKeyCannotWrite(string $method, string $route): void
    {
        $this->withHeaders(['X-API-KEY' => 'test-legacy-key'])->call($method, $route)->assertStatus(401);
    }

    public function testPublicReadAndRecommendation(): void
    {
        $_ENV['API_KEY_SECRET'] = '';
        $this->withHeaders(['X-API-KEY' => 'test-read-key']);
        $this->get('api/moda')->assertStatus(200);
        // Body kosong mencapai validasi koordinat di controller.
        $result = $this->post('api/transport/rekomendasi-wisata', []);
        $result->assertStatus(400);
        $this->assertStringContainsString('user_lat', $result->getJSON());
    }

    public static function invalidTokens(): iterable
    {
        yield 'wrong role' => [['role' => 'reader'], 403];
        yield 'expired' => [['iat' => 1, 'exp' => 1801], 401];
        yield 'missing expiration' => [['exp' => null], 401];
        yield 'wrong audience' => [['aud' => 'another-api'], 401];
        yield 'wrong issuer' => [['iss' => 'another-issuer'], 401];
        yield 'wrong signature' => [[], 401, true];
    }

    #[DataProvider('invalidTokens')]
    public function testRejectedBearer(array $overrides, int $expected, bool $wrongKey = false): void
    {
        $jwt = new AdminJwt();
        $claims = (array) $jwt->verify($jwt->issue('test-admin'));
        $key = $wrongKey ? bin2hex(random_bytes(32)) : $_ENV['JWT_SECRET'];
        $token = JWT::encode(array_replace($claims, $overrides), $key, 'HS256');
        $this->withHeaders(['Authorization' => 'Bearer ' . $token])->post('api/moda', ['jenis' => 'Bus'])->assertStatus($expected);
        $this->dontSeeInDatabase('transport', ['jenis' => 'Bus']);
    }
}
