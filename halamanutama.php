<?php
require_once "auth.php";
$judul = "Beranda";
$css_halaman = "halamanutama.css";

$data = ambil_satu("SELECT MAX(semester) AS s FROM krs WHERE nim = ?", "s", [$nim]);
$semester_aktif = (int)($data['s'] ?? 1);

$krs_aktif = ambil_krs($nim, $semester_aktif);
$sks_krs   = array_sum(array_column($krs_aktif, 'sks'));
$ipk       = hitung_ipk($nim);

$ukt = ambil_satu("SELECT status FROM pembayaran WHERE nim = ? AND semester = ?", "si", [$nim, $semester_aktif]);
$status_ukt = $ukt['status'] ?? "Belum ada tagihan";

$hari_ini = nama_hari_ini();
$jadwal_hari_ini = ambil_semua(
    "SELECT j.jam_mulai, j.jam_selesai, j.ruang, j.dosen, m.nama
     FROM jadwal j JOIN matakuliah m ON m.kode = j.kode_mk
     WHERE j.nim = ? AND j.semester = ? AND j.hari = ?
     ORDER BY j.jam_mulai",
    "sis", [$nim, $semester_aktif, $hari_ini]
);

$pengumuman = [
    ["24 November 2026", "Pengisian KRS semester genap dibuka mulai 1 Desember 2026."],
    ["22 November 2026", "Batas pembayaran UKT semester ini diperpanjang sampai 30 November."],
    ["20 November 2026", "Jadwal UAS sudah bisa dilihat di menu Jadwal Kuliah."],
];

include "layout_atas.php";
?>

<h2>Selamat Datang, <?php echo h($mhs['nama']); ?>!</h2>
<p class="sapaan"><?php echo tanggal_indonesia(date('Y-m-d')); ?> &bull; Semester <?php echo $semester_aktif; ?> (<?php echo th_akademik($semester_aktif, $mhs['angkatan']); ?>)</p>

<div class="box">
    <table class="info-tabel">
        <tr><td>Nama</td><td>: <?php echo h($mhs['nama']); ?></td></tr>
        <tr><td>NIM</td><td>: <?php echo h($mhs['nim']); ?></td></tr>
        <tr><td>Program Studi</td><td>: <?php echo h($mhs['prodi']); ?> / <?php echo h($mhs['jenjang']); ?></td></tr>
        <tr><td>Fakultas</td><td>: <?php echo h($mhs['fakultas']); ?></td></tr>
        <tr><td>Status</td><td>: <?php echo h($mhs['status']); ?></td></tr>
    </table>
</div>

<div class="kartu-wrap">
    <div class="kartu"><div class="angka"><?php echo $semester_aktif; ?></div><div class="label">Semester</div></div>
    <div class="kartu"><div class="angka"><?php echo $ipk['sks']; ?></div><div class="label">SKS Ditempuh</div></div>
    <div class="kartu"><div class="angka"><?php echo number_format($ipk['ip'], 2); ?></div><div class="label">IPK</div></div>
    <div class="kartu"><div class="angka"><?php echo $sks_krs; ?></div><div class="label">SKS di KRS Semester Ini</div></div>
    <div class="kartu">
        <div class="angka" style="font-size:20px; padding-top:8px;">
            <span class="badge <?php echo $status_ukt == 'Lunas' ? 'badge-lunas' : 'badge-belum'; ?>"><?php echo h($status_ukt); ?></span>
        </div>
        <div class="label" style="margin-top:14px;">Status UKT</div>
    </div>
</div>

<div class="box">
    <h3>Jadwal Kuliah Hari Ini (<?php echo $hari_ini; ?>)</h3>
    <div class="tabel-wrap">
        <table class="data">
            <thead><tr><th>Mata Kuliah</th><th>Jam</th><th>Ruang</th><th>Dosen</th></tr></thead>
            <tbody>
            <?php if (!$jadwal_hari_ini) { ?>
                <tr><td colspan="4" class="kosong">Tidak ada jadwal kuliah hari ini.</td></tr>
            <?php } ?>
            <?php foreach ($jadwal_hari_ini as $j) { ?>
                <tr>
                    <td><?php echo h($j['nama']); ?></td>
                    <td><?php echo format_jam($j['jam_mulai']); ?> - <?php echo format_jam($j['jam_selesai']); ?></td>
                    <td><?php echo $j['ruang'] !== '' ? h($j['ruang']) : '-'; ?></td>
                    <td><?php echo $j['dosen'] !== '' ? h($j['dosen']) : '-'; ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="box">
    <h3>Pengumuman</h3>
    <?php foreach ($pengumuman as $p) { ?>
    <div class="info">
        <small><?php echo h($p[0]); ?></small>
        <?php echo h($p[1]); ?>
    </div>
    <?php } ?>
</div>

<?php include "layout_bawah.php"; ?>