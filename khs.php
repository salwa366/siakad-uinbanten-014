<?php
require_once "auth.php";
$judul = "KHS";
$css_halaman = "khs.css";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi_post = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $baris = ambil_satu("SELECT * FROM krs WHERE id = ? AND nim = ?", "is", [$id, $nim]);

    if (!$baris) {
        set_pesan("Mata kuliah tidak ditemukan di KRS.", "gagal");
        pindah("khs.php");
    }

    if ($aksi_post === 'simpan') {
        $nilai = $_POST['nilai'] ?? '';
        if (!array_key_exists($nilai, NILAI_BOBOT)) {
            set_pesan("Nilai tidak valid.", "gagal");
            pindah("khs.php?aksi=edit&id=" . $id);
        }
        jalankan("UPDATE krs SET nilai = ? WHERE id = ? AND nim = ?", "sis", [$nilai, $id, $nim]);
        set_pesan("Nilai berhasil disimpan.");
        pindah("khs.php?semester=" . $baris['semester']);
    }

    if ($aksi_post === 'hapus') {
        jalankan("UPDATE krs SET nilai = NULL WHERE id = ? AND nim = ?", "is", [$id, $nim]);
        set_pesan("Nilai berhasil dihapus.");
        pindah("khs.php?semester=" . $baris['semester']);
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
    $data_edit = ambil_satu(
        "SELECT k.*, m.nama FROM krs k JOIN matakuliah m ON m.kode = k.kode_mk WHERE k.id = ? AND k.nim = ?",
        "is", [$id, $nim]
    );
    if (!$data_edit) {
        set_pesan("Mata kuliah tidak ditemukan di KRS.", "gagal");
        pindah("khs.php");
    }
    $semester = (int)$data_edit['semester'];
}

if (!in_array($semester, $daftar_semester)) {
    $daftar_semester[] = $semester;
    sort($daftar_semester);
}

$krs   = ambil_krs($nim, $semester);
$hasil = hitung_ip($krs);
$ipk   = hitung_ipk($nim);
$belum_ada_nilai = array_filter($krs, function ($k) { return $k['nilai'] === null || $k['nilai'] === ''; });

include "layout_atas.php";
?>

<h2>KHS (Kartu Hasil Studi)</h2>
<p class="sapaan">Nilai dan indeks prestasi (IP) kamu di tiap semester.</p>

<?php if ($aksi === 'tambah' || $aksi === 'edit') { ?>

<div class="box">
    <h3><?php echo $aksi === 'tambah' ? 'Tambah Nilai' : 'Edit Nilai'; ?></h3>

    <?php if ($aksi === 'tambah' && !$belum_ada_nilai) { ?>
        <p>Semua mata kuliah di semester <?php echo $semester; ?> sudah punya nilai. Untuk mengubahnya, pakai tombol Edit di tabel.</p>
        <div class="form-aksi"><a href="khs.php?semester=<?php echo $semester; ?>" class="btn btn-batal">Kembali</a></div>
    <?php } else { ?>
    <form method="post" action="khs.php">
        <input type="hidden" name="aksi" value="simpan">
        <div class="form-grid">
            <div class="penuh">
                <label for="id">Mata Kuliah (Semester <?php echo $semester; ?>)</label>
                <?php if ($aksi === 'edit') { ?>
                    <input type="hidden" name="id" value="<?php echo (int)$data_edit['id']; ?>">
                    <input type="text" readonly value="<?php echo h($data_edit['kode_mk'] . ' - ' . $data_edit['nama']); ?>">
                <?php } else { ?>
                    <select id="id" name="id" required>
                        <option value="">-- pilih mata kuliah --</option>
                        <?php foreach ($belum_ada_nilai as $k) { ?>
                            <option value="<?php echo (int)$k['id']; ?>"><?php echo h($k['kode_mk'] . ' - ' . $k['nama'] . ' (' . $k['sks'] . ' SKS)'); ?></option>
                        <?php } ?>
                    </select>
                    <div class="catatan-form">Yang tampil hanya mata kuliah di KRS yang belum punya nilai.</div>
                <?php } ?>
            </div>
            <div>
                <label for="nilai">Nilai</label>
                <select id="nilai" name="nilai" required>
                    <option value="">-- pilih nilai --</option>
                    <?php foreach (NILAI_BOBOT as $huruf => $bobot) {
                        $dipilih = ($data_edit && $data_edit['nilai'] === $huruf) ? 'selected' : ''; ?>
                        <option value="<?php echo h($huruf); ?>" <?php echo $dipilih; ?>><?php echo h($huruf); ?> (bobot <?php echo number_format($bobot, 2); ?>)</option>
                    <?php } ?>
                </select>
            </div>
        </div>
        <div class="form-aksi">
            <button type="submit" class="btn btn-simpan">Simpan</button>
            <a href="khs.php?semester=<?php echo $semester; ?>" class="btn btn-batal">Batal</a>
        </div>
    </form>
    <?php } ?>
</div>

<?php } else { ?>

<div class="toolbar no-print">
    <form method="get" action="khs.php" style="display:flex; gap:10px; align-items:center;">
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
    <a href="khs.php?aksi=tambah&semester=<?php echo $semester; ?>" class="btn btn-tambah">+ Tambah Nilai</a>
    <button type="button" class="btn btn-cetak" onclick="window.print()">Cetak</button>
</div>

<div class="box">
    <div class="kop-cetak">
        <h2>SIAKAD UIN Banten (Aplikasi Latihan)</h2>
        <p>Kartu Hasil Studi (KHS)</p>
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
            <tr><td>Jumlah SKS</td><td>: <?php echo $hasil['sks']; ?> SKS</td></tr>
            <tr><td>IP</td><td>: <?php echo number_format($hasil['ip'], 2); ?></td></tr>
            <tr><td>IPK</td><td>: <?php echo number_format($ipk['ip'], 2); ?></td></tr>
        </table>
    </div>

    <div class="tabel-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>No</th><th>Kode</th><th>Mata Kuliah</th>
                    <th class="tengah">SKS</th><th class="tengah">Nilai</th><th class="tengah">Bobot</th><th class="tengah">N*B</th>
                    <th class="aksi tengah">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$krs) { ?>
                <tr><td colspan="8" class="kosong">Belum ada mata kuliah di KRS semester ini. Isi dulu di menu KRS.</td></tr>
            <?php } ?>
            <?php $no = 1; foreach ($krs as $k) {
                $ada_nilai = ($k['nilai'] !== null && $k['nilai'] !== '');
                $bobot = $ada_nilai ? NILAI_BOBOT[$k['nilai']] : 0; ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo h($k['kode_mk']); ?></td>
                    <td><?php echo h($k['nama']); ?></td>
                    <td class="tengah"><?php echo $k['sks']; ?></td>
                    <td class="tengah"><?php echo $ada_nilai ? h($k['nilai']) : '-'; ?></td>
                    <td class="tengah"><?php echo number_format($bobot, 2); ?></td>
                    <td class="tengah"><?php echo number_format($bobot * $k['sks'], 2); ?></td>
                    <td class="aksi tengah">
                        <a href="khs.php?aksi=edit&id=<?php echo (int)$k['id']; ?>" class="btn btn-kecil btn-edit"><?php echo $ada_nilai ? 'Edit' : 'Isi Nilai'; ?></a>
                        <?php if ($ada_nilai) { ?>
                        <form method="post" action="khs.php" class="form-hapus"
                              onsubmit="return confirm('Hapus nilai <?php echo h(addslashes($k['nama'])); ?>?');">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?php echo (int)$k['id']; ?>">
                            <button type="submit" class="btn btn-kecil btn-hapus">Hapus</button>
                        </form>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
            <?php if ($krs) { ?>
            <tfoot>
                <tr>
                    <td colspan="3" class="kanan">JUMLAH</td>
                    <td class="tengah"><?php echo $hasil['sks']; ?></td>
                    <td colspan="2"></td>
                    <td class="tengah"><?php echo number_format($hasil['nb'], 2); ?></td>
                    <td class="aksi"></td>
                </tr>
                <tr>
                    <td colspan="3" class="kanan">Indeks Prestasi (IP)</td>
                    <td colspan="4" class="tengah"><?php echo number_format($hasil['ip'], 2); ?></td>
                    <td class="aksi"></td>
                </tr>
            </tfoot>
            <?php } ?>
        </table>
    </div>

    <p class="catatan-kecil">
        <strong>Catatan:</strong> jumlah maksimum SKS semester berikutnya berdasarkan IP:
        3,51 - 4,00 = 24 SKS &bull; 3,00 - 3,50 = 23 SKS &bull; 2,51 - 2,99 = 20 SKS &bull;
        2,01 - 2,50 = 17 SKS &bull; 0,00 - 2,00 = 14 SKS.<br>
        Mata kuliah yang belum punya nilai tidak dihitung dalam SKS dan IP.
    </p>

    <div class="ttd-cetak">
        <div></div>
        <div>Serang, <?php echo tanggal_indonesia(date('Y-m-d')); ?><br>Ketua Program Studi,<br><br><br><br>______________________</div>
    </div>
    <p class="catatan-kecil">Dokumen ini hanya untuk latihan pemrograman web dan bukan dokumen akademik resmi.</p>
</div>

<?php } ?>

<?php include "layout_bawah.php"; ?>
