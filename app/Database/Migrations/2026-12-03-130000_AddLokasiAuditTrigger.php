<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLokasiAuditTrigger extends Migration
{
    public function up()
    {
        // 1. Tabel audit log untuk mencatat histori perubahan tabel lokasi
        if (!$this->db->tableExists('lokasi_log')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'auto_increment' => true,
                ],
                'id_lokasi' => [
                    'type' => 'INT',
                ],
                'aksi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                ],
                'nama_lama' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'nama_baru' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'tipe_lama' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'tipe_baru' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'waktu_ubah' => [
                    'type' => 'TIMESTAMP',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('lokasi_log', true);
        }

        // 2. Trigger function (SECURITY DEFINER agar tetap berjalan aman meski user_admin tidak punya akses langsung ke lokasi_log)
        $this->db->query("
            CREATE OR REPLACE FUNCTION fn_audit_lokasi()
            RETURNS TRIGGER
            SECURITY DEFINER
            AS \$\$
            BEGIN
                IF TG_OP = 'INSERT' THEN
                    INSERT INTO lokasi_log (id_lokasi, aksi, nama_lama, nama_baru, tipe_lama, tipe_baru, waktu_ubah)
                    VALUES (NEW.id, 'INSERT', NULL, NEW.nama_lokasi, NULL, NEW.tipe_lokasi, CURRENT_TIMESTAMP);
                    RETURN NEW;
                ELSIF TG_OP = 'UPDATE' THEN
                    INSERT INTO lokasi_log (id_lokasi, aksi, nama_lama, nama_baru, tipe_lama, tipe_baru, waktu_ubah)
                    VALUES (NEW.id, 'UPDATE', OLD.nama_lokasi, NEW.nama_lokasi, OLD.tipe_lokasi, NEW.tipe_lokasi, CURRENT_TIMESTAMP);
                    RETURN NEW;
                ELSIF TG_OP = 'DELETE' THEN
                    INSERT INTO lokasi_log (id_lokasi, aksi, nama_lama, nama_baru, tipe_lama, tipe_baru, waktu_ubah)
                    VALUES (OLD.id, 'DELETE', OLD.nama_lokasi, NULL, OLD.tipe_lokasi, NULL, CURRENT_TIMESTAMP);
                    RETURN OLD;
                END IF;
                RETURN NULL;
            END;
            \$\$ LANGUAGE plpgsql;
        ");

        $this->db->query('DROP TRIGGER IF EXISTS trg_audit_lokasi ON lokasi');
        $this->db->query('
            CREATE TRIGGER trg_audit_lokasi
            AFTER INSERT OR UPDATE OR DELETE ON lokasi
            FOR EACH ROW
            EXECUTE FUNCTION fn_audit_lokasi();
        ');
    }

    public function down()
    {
        $this->db->query('DROP TRIGGER IF EXISTS trg_audit_lokasi ON lokasi');
        $this->db->query('DROP FUNCTION IF EXISTS fn_audit_lokasi()');
        $this->forge->dropTable('lokasi_log', true);
    }
}
