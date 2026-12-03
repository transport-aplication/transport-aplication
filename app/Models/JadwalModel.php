<?php

namespace App\Models;

use CodeIgniter\Model;

class JadwalModel extends Model
{
    protected $table            = 'jadwal';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_penyedia',
        'id_lokasi_asal',
        'id_lokasi_tujuan',
        'start_hours',
        'ended_hours',
        'tarif_per_km',
        'created_at',
        'updated_at',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'id_penyedia'    => 'required|is_natural_no_zero',
        'id_lokasi_asal'   => 'permit_empty|is_natural_no_zero',
        'id_lokasi_tujuan' => 'permit_empty|is_natural_no_zero',
        'start_hours'    => 'required',
        'ended_hours'    => 'required',
        'tarif_per_km'   => 'required|numeric',
    ];
    protected $validationMessages   = [
        'id_penyedia' => [
            'required'           => 'ID Penyedia wajib dipilih.',
            'is_natural_no_zero' => 'ID Penyedia harus berupa angka positif.',
        ],
        'start_hours' => [
            'required' => 'Jam berangkat (start_hours) wajib diisi.',
        ],
        'ended_hours' => [
            'required' => 'Jam tiba (ended_hours) wajib diisi.',
        ],
        'tarif_per_km' => [
            'required' => 'Tarif per km wajib diisi.',
            'numeric'  => 'Tarif per km harus berupa angka.',
        ],
    ];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    /**
     * Ambil data jadwal lengkap melalui VIEW v_jadwal_detail (dengan fn_hitung_jarak_km)
     */
    public function getJadwalDetail(?int $id = null)
    {
        $builder = $this->db->table('v_jadwal_detail');

        if ($id !== null) {
            return $builder->where('id', $id)->get()->getRowArray();
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Cari jadwal berdasarkan lokasi asal dan tujuan melalui VIEW v_jadwal_detail
     */
    public function cariJadwal(?int $idLokasiAsal = null, ?int $idLokasiTujuan = null)
    {
        $builder = $this->db->table('v_jadwal_detail');

        if ($idLokasiAsal !== null) {
            $builder->where('id_lokasi_asal', $idLokasiAsal);
        }

        if ($idLokasiTujuan !== null) {
            $builder->where('id_lokasi_tujuan', $idLokasiTujuan);
        }

        return $builder->get()->getResultArray();
    }
}
