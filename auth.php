<?php
session_start();
require_once "koneksi.php";
require_once "fungsi.php";

if (!isset($_SESSION['nim'])) {
    pindah("login.php");
}

$mhs = ambil_satu("SELECT * FROM mahasiswa WHERE nim = ?", "s", [$_SESSION['nim']]);
if (!$mhs) {
    session_destroy();
    pindah("login.php");
}
$nim = $mhs['nim'];
