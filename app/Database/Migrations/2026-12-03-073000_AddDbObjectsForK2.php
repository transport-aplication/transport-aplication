<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDbObjectsForK2 extends Migration
{
    public function up()
    {
        // 1. Tabel audit log untuk menampung histori perubahan dari TRIGGER
        if (!$this->db->tableExists('jadwal_log')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'auto_increment' => true,
                ],
                'id_jadwal' => [
                    'type' => 'INT',
                ],
                'aksi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                ],
                'tarif_lama' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'null'       => true,
                ],
                'tarif_baru' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'null'       => true,
                ],
                'waktu_ubah' => [
                    'type' => 'TIMESTAMP',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('jadwal_log', true);
        }

        // 2. FUNCTION: Menghitung jarak Haversine (km) langsung di PostgreSQL
        $this->db->query("
            CREATE OR REPLACE FUNCTION fn_hitung_jarak_km(
                lat1 NUMERIC,
                lon1 NUMERIC,
                lat2 NUMERIC,
                lon2 NUMERIC
            ) RETURNS NUMERIC AS \$\$
            DECLARE
                earth_radius CONSTANT DOUBLE PRECISION := 6371.0;
                lat_from DOUBLE PRECISION;
                lon_from DOUBLE PRECISION;
                lat_to DOUBLE PRECISION;
                lon_to DOUBLE PRECISION;
                lat_delta DOUBLE PRECISION;
                lon_delta DOUBLE PRECISION;
                a DOUBLE PRECISION;
                angle DOUBLE PRECISION;
            BEGIN
                IF lat1 IS NULL OR lon1 IS NULL OR lat2 IS NULL OR lon2 IS NULL THEN
                    RETURN NULL;
                END IF;

                lat_from := RADIANS(lat1::DOUBLE PRECISION);
                lon_from := RADIANS(lon1::DOUBLE PRECISION);
                lat_to   := RADIANS(lat2::DOUBLE PRECISION);
                lon_to   := RADIANS(lon2::DOUBLE PRECISION);

                lat_delta := lat_to - lat_from;
                lon_delta := lon_to - lon_from;

                a := POWER(SIN(lat_delta / 2.0), 2) +
                     COS(lat_from) * COS(lat_to) * POWER(SIN(lon_delta / 2.0), 2);
                a := LEAST(1.0, GREATEST(0.0, a));
                angle := 2.0 * ASIN(SQRT(a));

                RETURN ROUND((angle * earth_radius)::NUMERIC, 2);
            END;
            \$\$ LANGUAGE plpgsql IMMUTABLE;
        ");

        // 3. VIEW: Menggabungkan jadwal, penyedia, transport, lokasi asal & tujuan + jarak_km
        $this->db->query("
            CREATE OR REPLACE VIEW v_jadwal_detail AS
            SELECT
                jadwal.*,
                penyedia.nama_penyedia,
                transport.id AS id_transport,
                transport.jenis AS jenis_transport,
                lokasi_asal.nama_lokasi AS nama_lokasi_asal,
                lokasi_asal.latitude AS lat_lokasi_asal,
                lokasi_asal.longitude AS lng_lokasi_asal,
                lokasi_tujuan.nama_lokasi AS nama_lokasi_tujuan,
                lokasi_tujuan.latitude AS lat_lokasi_tujuan,
                lokasi_tujuan.longitude AS lng_lokasi_tujuan,
                fn_hitung_jarak_km(
                    lokasi_asal.latitude,
                    lokasi_asal.longitude,
                    lokasi_tujuan.latitude,
                    lokasi_tujuan.longitude
                ) AS jarak_km
            FROM jadwal
            LEFT JOIN penyedia ON penyedia.id = jadwal.id_penyedia
            LEFT JOIN transport ON transport.id = penyedia.id_transport
            LEFT JOIN lokasi AS lokasi_asal ON lokasi_asal.id = jadwal.id_lokasi_asal
            LEFT JOIN lokasi AS lokasi_tujuan ON lokasi_tujuan.id = jadwal.id_lokasi_tujuan;
        ");

        // 4. TRIGGER: Mencatat otomatis INSERT / UPDATE / DELETE pada tabel jadwal ke jadwal_log
        $this->db->query("
            CREATE OR REPLACE FUNCTION fn_audit_jadwal()
            RETURNS TRIGGER AS \$\$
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

        $this->db->query('DROP TRIGGER IF EXISTS trg_audit_jadwal ON jadwal');
        $this->db->query('
            CREATE TRIGGER trg_audit_jadwal
            AFTER INSERT OR UPDATE OR DELETE ON jadwal
            FOR EACH ROW
            EXECUTE FUNCTION fn_audit_jadwal();
        ');
    }

    public function down()
    {
        $this->db->query('DROP TRIGGER IF EXISTS trg_audit_jadwal ON jadwal');
        $this->db->query('DROP FUNCTION IF EXISTS fn_audit_jadwal()');
        $this->db->query('DROP VIEW IF EXISTS v_jadwal_detail');
        $this->db->query('DROP FUNCTION IF EXISTS fn_hitung_jarak_km(NUMERIC, NUMERIC, NUMERIC, NUMERIC)');
        $this->forge->dropTable('jadwal_log', true);
    }
}
