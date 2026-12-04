<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class FixAuditLogSequences extends Migration
{
    public function up()
    {
        // Ubah PK lokasi_log & jadwal_log menjadi UUID (tanpa SEQUENCE)
        // agar trigger AFTER INSERT tidak menimpa LASTVAL() pada insertID() CodeIgniter 4.
        $this->db->query('DROP TABLE IF EXISTS lokasi_log');
        $this->db->query('
            CREATE TABLE lokasi_log (
                id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
                id_lokasi INT NOT NULL,
                aksi VARCHAR(10) NOT NULL,
                nama_lama VARCHAR(100) NULL,
                nama_baru VARCHAR(100) NULL,
                tipe_lama VARCHAR(30) NULL,
                tipe_baru VARCHAR(30) NULL,
                waktu_ubah TIMESTAMP NULL
            )
        ');

        $this->db->query('DROP TABLE IF EXISTS jadwal_log');
        $this->db->query('
            CREATE TABLE jadwal_log (
                id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
                id_jadwal INT NOT NULL,
                aksi VARCHAR(10) NOT NULL,
                tarif_lama DECIMAL(12,2) NULL,
                tarif_baru DECIMAL(12,2) NULL,
                waktu_ubah TIMESTAMP NULL
            )
        ');

        // Pastikan fn_audit_jadwal juga memakai SECURITY DEFINER
        $this->db->query("
            CREATE OR REPLACE FUNCTION fn_audit_jadwal()
            RETURNS TRIGGER
            SECURITY DEFINER
            AS \$\$
            BEGIN
                IF TG_OP = 'INSERT' THEN
                    INSERT INTO jadwal_log (id_jadwal, aksi, tarif_lama, tarif_baru, waktu_ubah)
                    VALUES (NEW.id, 'INSERT', NULL, NEW.tarif_per_km, CURRENT_TIMESTAMP);
                    RETURN NEW;
                ELSIF TG_OP = 'UPDATE' THEN
                    INSERT INTO jadwal_log (id_jadwal, aksi, tarif_lama, tarif_baru, waktu_ubah)
                    VALUES (NEW.id, 'UPDATE', OLD.tarif_per_km, NEW.tarif_per_km, CURRENT_TIMESTAMP);
                    RETURN NEW;
                ELSIF TG_OP = 'DELETE' THEN
                    INSERT INTO jadwal_log (id_jadwal, aksi, tarif_lama, tarif_baru, waktu_ubah)
                    VALUES (OLD.id, 'DELETE', OLD.tarif_per_km, NULL, CURRENT_TIMESTAMP);
                    RETURN OLD;
                END IF;
                RETURN NULL;
            END;
            \$\$ LANGUAGE plpgsql;
        ");
    }

    public function down()
    {
        // Kembalikan ke struktur INT serial jika rollback
        $this->db->query('DROP TABLE IF EXISTS lokasi_log');
        $this->db->query('DROP TABLE IF EXISTS jadwal_log');
    }
}
