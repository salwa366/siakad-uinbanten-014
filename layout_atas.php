<?php
$file_aktif = basename($_SERVER['PHP_SELF']);

function menu_item($file, $label) {
    global $file_aktif;
    $kelas = ($file_aktif == $file) ? "aktif" : "";
    echo '<a href="' . $file . '" class="' . $kelas . '">' . $label . '</a>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIAKAD - <?php echo h($judul ?? "Beranda"); ?></title>
    <link rel="stylesheet" href="layout.css">
    <?php if (!empty($css_halaman)) { ?>
    <link rel="stylesheet" href="<?php echo h($css_halaman); ?>">
    <?php } ?>
</head>
<body>

    <div class="header">
        <img src="logo.jpeg" alt="Logo UIN" class="logo-header">
        <h1>SIAKAD UIN Banten</h1>
        <div class="header-user">
            <span><?php echo h($mhs['nama']); ?></span>
            <a href="logout.php" class="tombol-keluar">Logout</a>
        </div>
    </div>

    <div class="container">

        <div class="sidebar">
            <?php
            menu_item("halamanutama.php", "Beranda");
            menu_item("profil.php", "Profil Mahasiswa");
            menu_item("krs.php", "KRS (Kartu Rencana Studi)");
            menu_item("khs.php", "KHS (Kartu Hasil Studi)");
            menu_item("jadwal.php", "Jadwal Kuliah");
            ?>
            <a href="#" class="nonaktif" title="Belum tersedia">Transkrip Nilai</a>
            <?php
            menu_item("pembayaran.php", "Pembayaran UKT");
            menu_item("ganti_password.php", "Ganti Password");
            ?>
            <a href="logout.php">Logout</a>
        </div>

        <div class="konten">
            <?php
            if (isset($_SESSION['pesan'])) {
                echo '<div class="pesan ' . h($_SESSION['pesan']['jenis']) . '">' . h($_SESSION['pesan']['teks']) . '</div>';
                unset($_SESSION['pesan']);
            }
            ?>
