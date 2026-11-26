<?php
require_once "auth.php";
$judul = "Profil Mahasiswa";
$css_halaman = "profil.css";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'edit') {
    $nama   = trim($_POST['nama'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $no_hp  = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    $error = "";
    if ($nama === "" || mb_strlen($nama) > 100) {
        $error = "Nama wajib diisi (maksimal 100 karakter).";
    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif ($no_hp !== "" && !preg_match('/^[0-9+\- ]{6,20}$/', $no_hp)) {
        $error = "No. HP hanya boleh berisi angka, spasi, + dan - (6-20 karakter).";
    } elseif (mb_strlen($alamat) > 255) {
        $error = "Alamat maksimal 255 karakter.";
    }

    if ($error !== "") {
        set_pesan($error, "gagal");
        pindah("profil.php?aksi=edit");
    }

    jalankan("UPDATE mahasiswa SET nama = ?, email = ?, no_hp = ?, alamat = ? WHERE nim = ?",
             "sssss", [$nama, $email, $no_hp, $alamat, $nim]);
    set_pesan("Profil berhasil diperbarui.");
    pindah("profil.php");
}

$mode_edit = (($_GET['aksi'] ?? '') === 'edit');
$ipk = hitung_ipk($nim);

include "layout_atas.php";
?>

<h2>Profil Mahasiswa</h2>
<p class="sapaan">Data diri dan informasi akademik kamu.</p>

<?php if (!$mode_edit) { ?>

<div class="box">
    <div class="toolbar">
        <h3 style="margin:0;">Data Diri</h3>
        <span class="spasi"></span>
        <a href="profil.php?aksi=edit" class="btn btn-edit">Edit Profil</a>
    </div>
    <table class="info-tabel">
        <tr><td>Nama Lengkap</td><td>: <?php echo h($mhs['nama']); ?></td></tr>
        <tr><td>NIM</td><td>: <?php echo h($mhs['nim']); ?></td></tr>
        <tr><td>Fakultas</td><td>: <?php echo h($mhs['fakultas']); ?></td></tr>
        <tr><td>Program Studi</td><td>: <?php echo h($mhs['prodi']); ?> / <?php echo h($mhs['jenjang']); ?></td></tr>
        <tr><td>Angkatan</td><td>: <?php echo h($mhs['angkatan']); ?></td></tr>
        <tr><td>Status</td><td>: <?php echo h($mhs['status']); ?></td></tr>
        <tr><td>Email</td><td>: <?php echo $mhs['email'] !== '' ? h($mhs['email']) : '-'; ?></td></tr>
        <tr><td>No. HP</td><td>: <?php echo $mhs['no_hp'] !== '' ? h($mhs['no_hp']) : '-'; ?></td></tr>
        <tr><td>Alamat</td><td>: <?php echo $mhs['alamat'] !== '' ? h($mhs['alamat']) : '-'; ?></td></tr>
    </table>
</div>

<div class="box">
    <h3>Ringkasan Akademik</h3>
    <table class="info-tabel">
        <tr><td>SKS Ditempuh</td><td>: <?php echo $ipk['sks']; ?> SKS</td></tr>
        <tr><td>IPK</td><td>: <?php echo number_format($ipk['ip'], 2); ?></td></tr>
    </table>
</div>

<?php } else { ?>

<div class="box">
    <h3>Edit Profil</h3>
    <form method="post" action="profil.php">
        <input type="hidden" name="aksi" value="edit">
        <div class="form-grid">
            <div class="penuh">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" maxlength="100" value="<?php echo h($mhs['nama']); ?>" required>
            </div>
            <div>
                <label>NIM</label>
                <input type="text" value="<?php echo h($mhs['nim']); ?>" readonly>
            </div>
            <div>
                <label>Program Studi</label>
                <input type="text" value="<?php echo h($mhs['prodi'] . ' / ' . $mhs['jenjang']); ?>" readonly>
            </div>
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="100" value="<?php echo h($mhs['email']); ?>">
            </div>
            <div>
                <label for="no_hp">No. HP</label>
                <input type="text" id="no_hp" name="no_hp" maxlength="20" value="<?php echo h($mhs['no_hp']); ?>">
            </div>
            <div class="penuh">
                <label for="alamat">Alamat</label>
                <textarea id="alamat" name="alamat" maxlength="255"><?php echo h($mhs['alamat']); ?></textarea>
            </div>
        </div>
        <div class="form-aksi">
            <button type="submit" class="btn btn-simpan">Simpan</button>
            <a href="profil.php" class="btn btn-batal">Batal</a>
        </div>
    </form>
</div>

<?php } ?>

<?php include "layout_bawah.php"; ?>
