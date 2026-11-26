<?php
require_once "auth.php";
$judul = "KRS";
$css_halaman = "krs.css";

function cek_krs($nim, $semester, $kode, $id_abaikan) {
    if ($semester < 1 || $semester > 14) {
        return "Semester harus antara 1 sampai 14.";
    }
    $mk = ambil_satu("SELECT * FROM matakuliah WHERE kode = ?", "s", [$kode]);
    if (!$mk) {
        return "Mata kuliah tidak ditemukan.";
    }
    $dobel = ambil_satu("SELECT id FROM krs WHERE nim = ? AND semester = ? AND kode_mk = ? AND id <> ?",
                        "sisi", [$nim, $semester, $kode, $id_abaikan]);
    if ($dobel) {
        return "Mata kuliah tersebut sudah ada di KRS semester $semester.";
    }
    if ($semester >= 2) {
        $ip_lalu = ip_semester($nim, $semester - 1);
        $batas = maks_sks($ip_lalu);
        $pakai = ambil_satu(
            "SELECT COALESCE(SUM(m.sks_teori + m.sks_praktik), 0) AS total
             FROM krs k JOIN matakuliah m ON m.kode = k.kode_mk
             WHERE k.nim = ? AND k.semester = ? AND k.id <> ?",
            "sii", [$nim, $semester, $id_abaikan]
        );
        $sks_baru = $mk['sks_teori'] + $mk['sks_praktik'];
        if ($pakai['total'] + $sks_baru > $batas) {
            return "Total SKS melebihi batas maksimal $batas SKS (IP semester lalu " . number_format($ip_lalu, 2) . ").";
        }
    }
    return "";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi_post = $_POST['aksi'] ?? '';

    if ($aksi_post === 'tambah') {
        $semester = (int)($_POST['semester'] ?? 0);
        $kode = trim($_POST['kode_mk'] ?? '');

        $error = cek_krs($nim, $semester, $kode, 0);
        if ($error !== "") {
            set_pesan($error, "gagal");
            pindah("krs.php?aksi=tambah&semester=" . $semester);
        }
        jalankan("INSERT INTO krs (nim, semester, kode_mk) VALUES (?, ?, ?)", "sis", [$nim, $semester, $kode]);
        set_pesan("Mata kuliah berhasil ditambahkan ke KRS semester $semester.");
        pindah("krs.php?semester=" . $semester);
    }

    if ($aksi_post === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $kode = trim($_POST['kode_mk'] ?? '');
        $lama = ambil_satu("SELECT * FROM krs WHERE id = ? AND nim = ?", "is", [$id, $nim]);
        if (!$lama) {
            set_pesan("Data KRS tidak ditemukan.", "gagal");
            pindah("krs.php");
        }
        $error = cek_krs($nim, (int)$lama['semester'], $kode, $id);
        if ($error !== "") {
            set_pesan($error, "gagal");
            pindah("krs.php?aksi=edit&id=" . $id);
        }

        $pesan = "KRS berhasil diperbarui.";
        $nilai = $lama['nilai'];
        if ($kode !== $lama['kode_mk']) {
            jalankan("DELETE FROM jadwal WHERE nim = ? AND semester = ? AND kode_mk = ?",
                     "sis", [$nim, $lama['semester'], $lama['kode_mk']]);
            $nilai = null;
            $pesan = "KRS berhasil diperbarui (nilai dan jadwal mata kuliah lama ikut dihapus).";
        }
        jalankan("UPDATE krs SET kode_mk = ?, nilai = ? WHERE id = ? AND nim = ?", "ssis", [$kode, $nilai, $id, $nim]);
        set_pesan($pesan);
        pindah("krs.php?semester=" . $lama['semester']);
    }

    if ($aksi_post === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $lama = ambil_satu("SELECT * FROM krs WHERE id = ? AND nim = ?", "is", [$id, $nim]);
        if (!$lama) {
            set_pesan("Data KRS tidak ditemukan.", "gagal");
            pindah("krs.php");
        }
        jalankan("DELETE FROM jadwal WHERE nim = ? AND semester = ? AND kode_mk = ?",
                 "sis", [$nim, $lama['semester'], $lama['kode_mk']]);
        jalankan("DELETE FROM krs WHERE id = ? AND nim = ?", "is", [$id, $nim]);
        set_pesan("Mata kuliah dihapus dari KRS (jadwal dan nilainya ikut terhapus).");
        pindah("krs.php?semester=" . $lama['semester']);
    }
}

$aksi = $_GET['aksi'] ?? 'daftar';

$ada = ambil_semua("SELECT DISTINCT semester FROM krs WHERE nim = ? ORDER BY semester", "s", [$nim]);
$daftar_semester = array_map('intval', array_column($ada, 'semester'));
$terakhir = $daftar_semester ? max($daftar_semester) : 1;

$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $terakhir;
if ($semester < 1 || $semester > 14) {
    $semester = $terakhir;
}

$data_edit = null;
if ($aksi === 'edit') {
    $id = (int)($_GET['id'] ?? 0);
    $data_edit = ambil_satu("SELECT * FROM krs WHERE id = ? AND nim = ?", "is", [$id, $nim]);
    if (!$data_edit) {
        set_pesan("Data KRS tidak ditemukan.", "gagal");
        pindah("krs.php");
    }
    $semester = (int)$data_edit['semester'];
}

if (!in_array($semester, $daftar_semester)) {
    $daftar_semester[] = $semester;
    sort($daftar_semester);
}

$krs = ambil_krs($nim, $semester);
$total_teori  = array_sum(array_column($krs, 'sks_teori'));
$total_praktik = array_sum(array_column($krs, 'sks_praktik'));
$total_sks    = array_sum(array_column($krs, 'sks'));
$ip_lalu      = $semester > 1 ? ip_semester($nim, $semester - 1) : 0;
$batas_sks    = $semester >= 2 ? maks_sks($ip_lalu) : null;

$semua_mk = ambil_semua("SELECT * FROM matakuliah ORDER BY kode");
$sudah_diambil = array_column($krs, 'kode_mk');

include "layout_atas.php";
?>

<h2>KRS (Kartu Rencana Studi)</h2>
<p class="sapaan">Mata kuliah yang kamu ambil di tiap semester.</p>

<?php if ($aksi === 'tambah' || $aksi === 'edit') { ?>

<div class="box">
    <h3><?php echo $aksi === 'tambah' ? 'Tambah Mata Kuliah ke KRS' : 'Edit Mata Kuliah di KRS'; ?></h3>
    <form method="post" action="krs.php">
        <input type="hidden" name="aksi" value="<?php echo $aksi; ?>">
        <?php if ($aksi === 'edit') { ?>
            <input type="hidden" name="id" value="<?php echo (int)$data_edit['id']; ?>">
        <?php } ?>

        <div class="form-grid">
            <div>
                <label for="semester">Semester</label>
                <?php if ($aksi === 'tambah') { ?>
                    <input type="number" id="semester" name="semester" min="1" max="14" value="<?php echo $semester; ?>" required>
                <?php } else { ?>
                    <input type="text" value="<?php echo $semester; ?> (<?php echo th_akademik($semester, $mhs['angkatan']); ?>)" readonly>
                <?php } ?>
            </div>
            <div>
                <label>Info SKS Semester <?php echo $semester; ?></label>
                <input type="text" readonly value="Terpakai <?php echo $total_sks; ?> SKS<?php echo $batas_sks ? ' dari batas ' . $batas_sks . ' SKS' : ''; ?>">
            </div>
            <div class="penuh">
                <label for="kode_mk">Mata Kuliah</label>
                <select id="kode_mk" name="kode_mk" required>
                    <option value="">-- pilih mata kuliah --</option>
                    <?php foreach ($semua_mk as $mk) {
                        $pilih = $data_edit ? $data_edit['kode_mk'] : '';
                        if (in_array($mk['kode'], $sudah_diambil) && $mk['kode'] !== $pilih) continue; ?>
                        <option value="<?php echo h($mk['kode']); ?>" <?php echo $mk['kode'] === $pilih ? 'selected' : ''; ?>>
                            <?php echo h($mk['kode'] . ' - ' . $mk['nama'] . ' (' . ($mk['sks_teori'] + $mk['sks_praktik']) . ' SKS)'); ?>
                        </option>
                    <?php } ?>
                </select>
                <?php if ($aksi === 'edit') { ?>
                    <div class="catatan-form">Kalau mata kuliah diganti, nilai dan jadwal mata kuliah lama akan dihapus.</div>
                <?php } ?>
            </div>
        </div>

        <div class="form-aksi">
            <button type="submit" class="btn btn-simpan">Simpan</button>
            <a href="krs.php?semester=<?php echo $semester; ?>" class="btn btn-batal">Batal</a>
        </div>
    </form>
</div>

<?php } else { ?>

<div class="toolbar no-print">
    <form method="get" action="krs.php" style="display:flex; gap:10px; align-items:center;">
        <label for="semester">Semester</label>
        <select id="semester" name="semester" onchange="this.form.submit()">
            <?php foreach ($daftar_semester as $s) { ?>
                <option value="<?php echo $s; ?>" <?php echo $s == $semester ? 'selected' : ''; ?>>
                    Semester <?php echo $s; ?> - <?php echo th_akademik($s, $mhs['angkatan']); ?>
                </option>
            <?php } ?>
        </select>
    </form>
    <span class="spasi"></span>
    <a href="krs.php?aksi=tambah&semester=<?php echo $semester; ?>" class="btn btn-tambah">+ Tambah Mata Kuliah</a>
    <button type="button" class="btn btn-cetak" onclick="window.print()">Cetak</button>
</div>

<div class="box">
    <div class="kop-cetak">
        <h2>SIAKAD UIN Banten (Aplikasi Latihan)</h2>
        <p>Kartu Rencana Studi (KRS) Mahasiswa</p>
    </div>

    <div class="info-dua">
        <table class="info-tabel">
            <tr><td>Nama</td><td>: <?php echo h($mhs['nama']); ?></td></tr>
            <tr><td>NIM</td><td>: <?php echo h($mhs['nim']); ?></td></tr>
            <tr><td>Semester</td><td>: <?php echo $semester; ?></td></tr>
            <tr><td>TH Akademik</td><td>: <?php echo th_akademik($semester, $mhs['angkatan']); ?></td></tr>
        </table>
        <table class="info-tabel">
            <tr><td>Fakultas</td><td>: <?php echo h($mhs['fakultas']); ?></td></tr>
            <tr><td>Prodi/Jenjang</td><td>: <?php echo h($mhs['prodi']); ?> / <?php echo h($mhs['jenjang']); ?></td></tr>
            <tr><td>Jumlah SKS</td><td>: <?php echo $total_sks; ?> SKS<?php echo $batas_sks ? ' (batas ' . $batas_sks . ' SKS)' : ''; ?></td></tr>
            <tr><td>IP Smt Lalu</td><td>: <?php echo number_format($ip_lalu, 2); ?></td></tr>
        </table>
    </div>

    <div class="tabel-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>No</th><th>Kode MK</th><th>Mata Kuliah</th>
                    <th class="tengah">Teori</th><th class="tengah">Praktik</th><th class="tengah">Total SKS</th>
                    <th class="aksi tengah">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$krs) { ?>
                <tr><td colspan="7" class="kosong">Belum ada mata kuliah di KRS semester ini. Klik "Tambah Mata Kuliah".</td></tr>
            <?php } ?>
            <?php $no = 1; foreach ($krs as $k) { ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo h($k['kode_mk']); ?></td>
                    <td><?php echo h($k['nama']); ?></td>
                    <td class="tengah"><?php echo $k['sks_teori']; ?></td>
                    <td class="tengah"><?php echo $k['sks_praktik']; ?></td>
                    <td class="tengah"><?php echo $k['sks']; ?></td>
                    <td class="aksi tengah">
                        <a href="krs.php?aksi=edit&id=<?php echo (int)$k['id']; ?>" class="btn btn-kecil btn-edit">Edit</a>
                        <form method="post" action="krs.php" class="form-hapus"
                              onsubmit="return confirm('Hapus <?php echo h(addslashes($k['nama'])); ?> dari KRS? Jadwal dan nilainya ikut terhapus.');">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?php echo (int)$k['id']; ?>">
                            <button type="submit" class="btn btn-kecil btn-hapus">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
            <?php if ($krs) { ?>
            <tfoot>
                <tr>
                    <td colspan="3" class="kanan">JUMLAH SKS</td>
                    <td class="tengah"><?php echo $total_teori; ?></td>
                    <td class="tengah"><?php echo $total_praktik; ?></td>
                    <td class="tengah"><?php echo $total_sks; ?></td>
                    <td class="aksi"></td>
                </tr>
            </tfoot>
            <?php } ?>
        </table>
    </div>

    <div class="ttd-cetak">
        <div>Menyetujui<br>Dosen Pembimbing,<br><br><br><br>______________________</div>
        <div>Serang, <?php echo tanggal_indonesia(date('Y-m-d')); ?><br>Mahasiswa,<br><br><br><br><?php echo h($mhs['nama']); ?><br>NIM: <?php echo h($mhs['nim']); ?></div>
    </div>
    <p class="catatan-kecil">Dokumen ini hanya untuk latihan pemrograman web dan bukan dokumen akademik resmi.</p>
</div>

<?php } ?>

<?php include "layout_bawah.php"; ?>
