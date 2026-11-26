<?php
session_start();
require_once "koneksi.php";
require_once "fungsi.php";

if (isset($_POST['Login'])) {
    $user = trim($_POST['Username']);
    $pass = $_POST['Password'];
    $data = ambil_satu("SELECT nim, password FROM mahasiswa WHERE username = ?", "s", [$user]);

    if ($data && password_verify($pass, $data['password'])) {
        session_regenerate_id(true);
        $_SESSION['nim'] = $data['nim'];
        header("Location: halamanutama.php");
        exit;
    } else {
        echo "<h2>Login Gagal</h2>";
        echo "<p>Username atau password salah.</p>";
        echo "<a href='login.php'>Kembali ke halaman login</a>";
    }
} else {
    header("Location: login.php");
    exit;
}
?>
