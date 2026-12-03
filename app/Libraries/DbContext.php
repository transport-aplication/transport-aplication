<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class DbContext
{
    private static string $activeGroup = 'default';
    private static ?BaseConnection $customConnection = null;

    /**
     * Tetapkan grup koneksi database aktif (misal: 'default' atau 'admin').
     */
    public static function setGroup(string $group): void
    {
        self::$activeGroup      = $group;
        self::$customConnection = null;
    }

    /**
     * Tetapkan instance koneksi database kustom (untuk mode dinamis).
     */
    public static function setCustomConnection(BaseConnection $conn): void
    {
        self::$customConnection = $conn;
    }

    public static function getGroup(): string
    {
        return self::$activeGroup;
    }

    /**
     * Ambil koneksi database yang aktif untuk siklus request saat ini.
     */
    public static function getConnection(): BaseConnection
    {
        if (self::$customConnection !== null) {
            return self::$customConnection;
        }

        return Database::connect(self::$activeGroup);
    }

    /**
     * Reset state ke default setelah request selesai.
     */
    public static function reset(): void
    {
        self::$activeGroup      = 'default';
        self::$customConnection = null;
    }
}
