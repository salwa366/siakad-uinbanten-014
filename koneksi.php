<?php
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_nama = "siakad_uinbanten";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($db_host, $db_user, $db_pass, $db_nama);
    $koneksi->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Koneksi database gagal. Pastikan MySQL di XAMPP sudah menyala dan file database.sql sudah di-import lewat phpMyAdmin.<br>Detail: "
        . htmlspecialchars($e->getMessage()));
}

function ambil_semua($sql, $tipe = "", $param = []) {
    global $koneksi;
    $stmt = $koneksi->prepare($sql);
    if ($tipe !== "") {
        $stmt->bind_param($tipe, ...$param);
    }
    $stmt->execute();
    $hasil = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $hasil;
}

function ambil_satu($sql, $tipe = "", $param = []) {
    $baris = ambil_semua($sql, $tipe, $param);
    return $baris ? $baris[0] : null;
}

function jalankan($sql, $tipe = "", $param = []) {
    global $koneksi;
    $stmt = $koneksi->prepare($sql);
    if ($tipe !== "") {
        $stmt->bind_param($tipe, ...$param);
    }
    $stmt->execute();
    $jumlah = $stmt->affected_rows;
    $stmt->close();
    return $jumlah;
}
