<?php

namespace App\Controllers\Admin;

class LokasiController extends AdminPanelController
{
    /**
     * GET /admin/lokasi
     * Mengambil daftar lokasi melalui REST API (/api/lokasi)
     */
    public function index()
    {
        $q    = trim((string) $this->request->getGet('q'));
        $tipe = trim((string) $this->request->getGet('tipe'));

        $query = [];
        if (!empty($q)) {
            $query['q'] = $q;
        }
        if (!empty($tipe)) {
            $query['tipe'] = $tipe;
        }

        // 1. Panggil REST API: GET /api/lokasi (dengan parameter pencarian & filter)
        $res = $this->apiClient->transport('GET', '/lokasi', $query);
        $lokasiList = [];

        if (isset($res['body']['data']) && is_array($res['body']['data'])) {
            $lokasiList = $res['body']['data'];
        }

        // Auto-assign tipe_lokasi untuk tampilan jika belum terisi di database
        foreach ($lokasiList as &$item) {
            if (empty($item['tipe_lokasi'])) {
                $nama = strtolower($item['nama_lokasi'] ?? '');
                if (str_contains($nama, 'bandara') || str_contains($nama, 'airport')) {
                    $item['tipe_lokasi'] = 'bandara';
                } elseif (str_contains($nama, 'stasiun')) {
                    $item['tipe_lokasi'] = 'stasiun';
                } elseif (str_contains($nama, 'terminal')) {
                    $item['tipe_lokasi'] = 'terminal';
                } elseif (str_contains($nama, 'pelabuhan') || str_contains($nama, 'dermaga')) {
                    $item['tipe_lokasi'] = 'pelabuhan';
                } elseif (str_contains($nama, 'halte')) {
                    $item['tipe_lokasi'] = 'halte';
                } else {
                    $item['tipe_lokasi'] = 'terminal';
                }
            }
        }
        unset($item);

        // 2. Ambil seluruh data lokasi via API untuk statistik lengkap
        $allRes = $this->apiClient->transport('GET', '/lokasi');
        $semua = (isset($allRes['body']['data']) && is_array($allRes['body']['data']))
            ? $allRes['body']['data']
            : $lokasiList;

        $stats = [
            'total'     => count($semua),
            'bandara'   => 0,
            'stasiun'   => 0,
            'terminal'  => 0,
            'halte'     => 0,
            'pelabuhan' => 0,
        ];

        foreach ($semua as $s) {
            $t = $s['tipe_lokasi'] ?? '';
            if (empty($t)) {
                $nama = strtolower($s['nama_lokasi'] ?? '');
                if (str_contains($nama, 'bandara')) $t = 'bandara';
                elseif (str_contains($nama, 'stasiun')) $t = 'stasiun';
                elseif (str_contains($nama, 'terminal')) $t = 'terminal';
                elseif (str_contains($nama, 'halte')) $t = 'halte';
                elseif (str_contains($nama, 'pelabuhan') || str_contains($nama, 'dermaga')) $t = 'pelabuhan';
                else $t = 'terminal';
            }
            if (isset($stats[$t])) {
                $stats[$t]++;
            } else {
                $stats['terminal']++;
            }
        }

        return view('admin/lokasi/index', [
            'lokasiList' => $lokasiList,
            'stats'      => $stats,
            'q'          => $q,
            'tipe'       => $tipe,
        ]);
    }

    /**
     * POST /admin/lokasi/simpan
     * Menambahkan lokasi baru melalui REST API: POST /api/lokasi
     */
    public function simpan()
    {
        return $this->writeLocation('POST', '/lokasi', 'Titik lokasi berhasil ditambahkan.');
    }

    public function update($id = null)
    {
        return $this->writeLocation('PUT', '/lokasi/' . (int) $id, 'Titik lokasi berhasil diperbarui.');
    }

    public function hapus($id = null)
    {
        return $this->writeLocation('DELETE', '/lokasi/' . (int) $id, 'Titik lokasi berhasil dihapus.');
    }

    private function writeLocation(string $method, string $path, string $success)
    {
        $data = null;
        if ($method !== 'DELETE') {
            $data = $this->request->getPost(['nama_lokasi', 'tipe_lokasi', 'latitude', 'longitude']);
            $data['nama_lokasi'] = trim((string) $data['nama_lokasi']);
            $data['tipe_lokasi'] = trim((string) $data['tipe_lokasi']) ?: 'terminal';
        }

        return $this->writeToApi($method, $path, $data, 'admin/lokasi', $success);
    }
}
