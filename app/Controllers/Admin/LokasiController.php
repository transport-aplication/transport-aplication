<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\LokasiModel;
use App\Libraries\ApiClient;

class LokasiController extends BaseController
{
    protected LokasiModel $lokasiModel;

    public function __construct()
    {
        $this->lokasiModel = new LokasiModel();
    }

    public function index()
    {
        $q    = trim((string) $this->request->getGet('q'));
        $tipe = trim((string) $this->request->getGet('tipe'));

        $builder = $this->lokasiModel->orderBy('id', 'DESC');

        if (!empty($q)) {
            $builder->like('nama_lokasi', $q);
        }

        if (!empty($tipe)) {
            // Periksa jika tabel sudah ada tipe_lokasi
            if ($this->lokasiModel->db->fieldExists('tipe_lokasi', 'lokasi')) {
                $builder->where('tipe_lokasi', $tipe);
            }
        }

        $lokasiList = $builder->findAll();

        // Auto-assign tipe_lokasi untuk tampilan jika belum terisi di database
        foreach ($lokasiList as &$item) {
            if (empty($item['tipe_lokasi'])) {
                $nama = strtolower($item['nama_lokasi']);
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

        // Hitung statistik
        $semua = $this->lokasiModel->findAll();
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
                $nama = strtolower($s['nama_lokasi']);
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
        $session = session();
        $data = null;
        if ($method !== 'DELETE') {
            $data = $this->request->getPost(['nama_lokasi', 'tipe_lokasi', 'latitude', 'longitude']);
            $data['tipe_lokasi'] = trim((string) $data['tipe_lokasi']) ?: 'terminal';
        }

        $result = (new ApiClient())->transport($method, $path, [], $data, $session->get('admin_access_token'));
        if ($result['status'] === 401) {
            $session->remove(['admin_access_token', 'admin_username']);
            $session->regenerate(true);
            return redirect()->to(base_url('admin/login'))->withCookies()->with('error', 'Sesi admin berakhir. Silakan login kembali.');
        }

        $redirect = redirect()->to(base_url('admin/lokasi'))->withCookies();
        if ($result['status'] >= 200 && $result['status'] < 300) {
            return $redirect->with('success', $success);
        }

        $errors = $result['body']['messages'] ?? $result['body']['message'] ?? 'Perubahan lokasi gagal disimpan.';
        $message = is_array($errors) ? implode(' ', array_filter($errors, 'is_string')) : (string) $errors;
        return $redirect->withInput()->with('error', $message);
    }
}
