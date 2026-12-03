<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddConstraintsAndIndexes extends Migration
{
    public function up()
    {
        // 1. UNIQUE Constraint pada transport.jenis
        $this->addConstraintIfNotExists(
            'uq_transport_jenis',
            'ALTER TABLE transport ADD CONSTRAINT uq_transport_jenis UNIQUE (jenis)'
        );

        // 2. CHECK Constraints pada tabel lokasi
        $this->addConstraintIfNotExists(
            'chk_lokasi_tipe',
            "ALTER TABLE lokasi ADD CONSTRAINT chk_lokasi_tipe CHECK (tipe_lokasi IN ('bandara', 'stasiun', 'terminal', 'halte', 'pelabuhan'))"
        );
        $this->addConstraintIfNotExists(
            'chk_lokasi_lat',
            'ALTER TABLE lokasi ADD CONSTRAINT chk_lokasi_lat CHECK (latitude BETWEEN -90 AND 90)'
        );
        $this->addConstraintIfNotExists(
            'chk_lokasi_lng',
            'ALTER TABLE lokasi ADD CONSTRAINT chk_lokasi_lng CHECK (longitude BETWEEN -180 AND 180)'
        );

        // 3. CHECK Constraints pada tabel jadwal
        $this->addConstraintIfNotExists(
            'chk_jadwal_tarif_positif',
            'ALTER TABLE jadwal ADD CONSTRAINT chk_jadwal_tarif_positif CHECK (tarif_per_km > 0)'
        );
        $this->addConstraintIfNotExists(
            'chk_jadwal_asal_tujuan_beda',
            'ALTER TABLE jadwal ADD CONSTRAINT chk_jadwal_asal_tujuan_beda CHECK (id_lokasi_asal IS NULL OR id_lokasi_tujuan IS NULL OR id_lokasi_asal <> id_lokasi_tujuan)'
        );

        // 4. INDEX pada kolom kueri utama (JOIN & WHERE)
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_penyedia_id_transport ON penyedia (id_transport)');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_jadwal_id_penyedia ON jadwal (id_penyedia)');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_jadwal_rute ON jadwal (id_lokasi_asal, id_lokasi_tujuan)');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_lokasi_tipe ON lokasi (tipe_lokasi)');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_lokasi_nama ON lokasi (nama_lokasi)');
    }

    public function down()
    {
        $this->db->query('DROP INDEX IF EXISTS idx_lokasi_nama');
        $this->db->query('DROP INDEX IF EXISTS idx_lokasi_tipe');
        $this->db->query('DROP INDEX IF EXISTS idx_jadwal_rute');
        $this->db->query('DROP INDEX IF EXISTS idx_jadwal_id_penyedia');
        $this->db->query('DROP INDEX IF EXISTS idx_penyedia_id_transport');

        $this->db->query('ALTER TABLE jadwal DROP CONSTRAINT IF EXISTS chk_jadwal_asal_tujuan_beda');
        $this->db->query('ALTER TABLE jadwal DROP CONSTRAINT IF EXISTS chk_jadwal_tarif_positif');
        $this->db->query('ALTER TABLE lokasi DROP CONSTRAINT IF EXISTS chk_lokasi_lng');
        $this->db->query('ALTER TABLE lokasi DROP CONSTRAINT IF EXISTS chk_lokasi_lat');
        $this->db->query('ALTER TABLE lokasi DROP CONSTRAINT IF EXISTS chk_lokasi_tipe');
        $this->db->query('ALTER TABLE transport DROP CONSTRAINT IF EXISTS uq_transport_jenis');
    }

    private function addConstraintIfNotExists(string $constraintName, string $alterSql): void
    {
        $this->db->query("
            DO \$\$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = '{$constraintName}') THEN
                    {$alterSql};
                END IF;
            END
            \$\$;
        ");
    }
}
