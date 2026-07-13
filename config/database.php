<?php
/**
 * Konfigurasi Database
 * SPK Kepuasan Pelayanan Perpustakaan - Metode SAW
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'spk_user');
define('DB_PASS', 'spk_pass123');
define('DB_NAME', 'spk_perpustakaan');

function getConnection(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('Koneksi database gagal: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
