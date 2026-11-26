<?php
require_once "auth.php";
$judul = "Ganti Password";
$css_halaman = "ganti_password.css";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lama       = $_POST['password_lama'] ?? '';
    $baru       = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (!password_verify($lama, $mhs['password'])) {
        set_pesan("Password lama salah.", "gagal");
    } elseif (strlen($baru) < 6) {
        set_pesan("Password baru minimal 6 karakter.", "gagal");
    } elseif ($baru !== $konfirmasi) {
        set_pesan("Konfirmasi password tidak sama dengan password baru.", "gagal");
    } elseif ($baru === $lama) {
        set_pesan("Password baru tidak boleh sama dengan password lama.", "gagal");
    } else {
        jalankan("UPDATE mahasiswa SET password = ? WHERE nim = ?", "ss", [password_hash($baru, PASSWORD_DEFAULT), $nim]);
        set_pesan("Password berhasil diganti. Gunakan password baru saat login berikutnya.");
    }
    pindah("ganti_password.php");
}

include "layout_atas.php";
?>

<h2>Ganti Password</h2>
<p class="sapaan">Gunakan password yang mudah kamu ingat tapi sulit ditebak orang lain.</p>

<div class="box" style="max-width:520px;">
    <form method="post" action="ganti_password.php">
        <div style="margin-bottom:18px;">
            <label for="password_lama">Password Lama</label>
            <input type="password" id="password_lama" name="password_lama" required>
        </div>
        <div style="margin-bottom:18px;">
            <label for="password_baru">Password Baru</label>
            <input type="password" id="password_baru" name="password_baru" minlength="6" required>
            <div class="catatan-form">Minimal 6 karakter.</div>
        </div>
        <div>
            <label for="konfirmasi">Ulangi Password Baru</label>
            <input type="password" id="konfirmasi" name="konfirmasi" minlength="6" required>
        </div>
        <div class="form-aksi">
            <button type="submit" class="btn btn-simpan">Simpan Password</button>
            <a href="halamanutama.php" class="btn btn-batal">Batal</a>
        </div>
    </form>
</div>

<?php include "layout_bawah.php"; ?>
