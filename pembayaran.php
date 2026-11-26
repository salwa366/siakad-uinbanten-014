<?php
require_once "auth.php";
$judul = "Pembayaran UKT";
$css_halaman = "pembayaran.css";

$daftar_metode = ['Virtual Account', 'Transfer Bank', 'Tunai'];

function cek_bayar($nim, $semester, $nominal, $status, $tgl, $metode, $id_abaikan, $daftar_metode) {
    if ($semester < 1 || $semester > 14) {
        return "Semester harus antara 1 sampai 14.";
    }
    if ($nominal < 0 || $nominal > 100000000) {
        return "Nominal tidak valid.";
    }
    if (!in_array($status, ['Lunas', 'Belum Bayar'])) {
        return "Status tidak valid.";
    }
    if ($tgl !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
        return "Format tanggal bayar tidak valid.";
    }
    if ($metode !== "" && !in_array($metode, $daftar_metode)) {
        return "Metode pembayaran tidak valid.";
    }
    $dobel = ambil_satu("SELECT id FROM pembayaran WHERE nim = ? AND semester = ? AND id <> ?", "sii", [$nim, $semester, $id_abaikan]);
    if ($dobel) {
        return "Tagihan semester $semester sudah ada. Edit saja data yang sudah ada.";
    }
    return "";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi_post = $_POST['aksi'] ?? '';

    if ($aksi_post === 'tambah' || $aksi_post === 'edit') {
        $id       = (int)($_POST['id'] ?? 0);
        $semester = (int)($_POST['semester'] ?? 0);
        $nominal  = (int)($_POST['nominal'] ?? 0);
        $status   = $_POST['status'] ?? '';
        $tgl      = trim($_POST['tgl_bayar'] ?? '');
        $metode   = trim($_POST['metode'] ?? '');

        $balik = $aksi_post === 'tambah' ? "pembayaran.php?aksi=tambah" : "pembayaran.php?aksi=edit&id=$id";

        if ($aksi_post === 'edit' && !ambil_satu("SELECT id FROM pembayaran WHERE id = ? AND nim = ?", "is", [$id, $nim])) {
            set_pesan("Data pembayaran tidak ditemukan.", "gagal");
            pindah("pembayaran.php");
        }

        $error = cek_bayar($nim, $semester, $nominal, $status, $tgl, $metode, $id, $daftar_metode);
        if ($error !== "") {
            set_pesan($error, "gagal");
            pindah($balik);
        }

        if ($status === 'Lunas') {
            if ($tgl === "") $tgl = date('Y-m-d');
        } else {
            $tgl = "";
            $metode = "";
        }
        $tgl_simpan = ($tgl === "") ? null : $tgl;

        if ($aksi_post === 'tambah') {
            jalankan("INSERT INTO pembayaran (nim, semester, nominal, status, tgl_bayar, metode) VALUES (?, ?, ?, ?, ?, ?)",
                     "siisss", [$nim, $semester, $nominal, $status, $tgl_simpan, $metode]);
            set_pesan("Tagihan UKT semester $semester berhasil ditambahkan.");
        } else {
            jalankan("UPDATE pembayaran SET semester = ?, nominal = ?, status = ?, tgl_bayar = ?, metode = ? WHERE id = ? AND nim = ?",
                     "iisssis", [$semester, $nominal, $status, $tgl_simpan, $metode, $id, $nim]);
            set_pesan("Data pembayaran semester $semester berhasil diperbarui.");
        }
        pindah("pembayaran.php");
    }

    if ($aksi_post === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        if (jalankan("DELETE FROM pembayaran WHERE id = ? AND nim = ?", "is", [$id, $nim]) > 0) {
            set_pesan("Data pembayaran berhasil dihapus.");
        } else {
            set_pesan("Data pembayaran tidak ditemukan.", "gagal");
        }
        pindah("pembayaran.php");
    }
}

$aksi = $_GET['aksi'] ?? 'daftar';

$data_edit = null;
if ($aksi === 'edit') {
    $id = (int)($_GET['id'] ?? 0);
    $data_edit = ambil_satu("SELECT * FROM pembayaran WHERE id = ? AND nim = ?", "is", [$id, $nim]);
    if (!$data_edit) {
        set_pesan("Data pembayaran tidak ditemukan.", "gagal");
        pindah("pembayaran.php");
    }
}

$bayar = ambil_semua("SELECT * FROM pembayaran WHERE nim = ? ORDER BY semester", "s", [$nim]);

$total_tagihan = 0; $total_lunas = 0; $total_belum = 0;
foreach ($bayar as $b) {
    $total_tagihan += $b['nominal'];
    if ($b['status'] === 'Lunas') $total_lunas += $b['nominal'];
    else $total_belum += $b['nominal'];
}

$semester_baru = 1;
if ($bayar) {
    $semester_baru = min(14, max(array_column($bayar, 'semester')) + 1);
}

include "layout_atas.php";
?>

<h2>Pembayaran UKT</h2>
<p class="sapaan">Tagihan dan riwayat pembayaran UKT per semester.</p>

<?php if ($aksi === 'tambah' || $aksi === 'edit') { ?>

<div class="box">
    <h3><?php echo $aksi === 'tambah' ? 'Tambah Tagihan UKT' : 'Edit Data Pembayaran'; ?></h3>
    <form method="post" action="pembayaran.php">
        <input type="hidden" name="aksi" value="<?php echo $aksi; ?>">
        <?php if ($aksi === 'edit') { ?>
            <input type="hidden" name="id" value="<?php echo (int)$data_edit['id']; ?>">
        <?php } ?>

        <div class="form-grid">
            <div>
                <label for="semester">Semester</label>
                <input type="number" id="semester" name="semester" min="1" max="14"
                       value="<?php echo $data_edit ? (int)$data_edit['semester'] : $semester_baru; ?>" required>
            </div>
            <div>
                <label for="nominal">Nominal (Rp)</label>
                <input type="number" id="nominal" name="nominal" min="0" step="1000"
                       value="<?php echo $data_edit ? (int)$data_edit['nominal'] : ''; ?>" required>
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <?php foreach (['Belum Bayar', 'Lunas'] as $st) { ?>
                        <option value="<?php echo $st; ?>" <?php echo ($data_edit && $data_edit['status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label for="metode">Metode Pembayaran</label>
                <select id="metode" name="metode">
                    <option value="">-</option>
                    <?php foreach ($daftar_metode as $m) { ?>
                        <option value="<?php echo h($m); ?>" <?php echo ($data_edit && $data_edit['metode'] === $m) ? 'selected' : ''; ?>><?php echo h($m); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label for="tgl_bayar">Tanggal Bayar</label>
                <input type="date" id="tgl_bayar" name="tgl_bayar" value="<?php echo h($data_edit['tgl_bayar'] ?? ''); ?>">
                <div class="catatan-form">Kalau status Lunas dan tanggal dikosongkan, otomatis diisi hari ini.</div>
            </div>
        </div>

        <div class="form-aksi">
            <button type="submit" class="btn btn-simpan">Simpan</button>
            <a href="pembayaran.php" class="btn btn-batal">Batal</a>
        </div>
    </form>
</div>

<?php } else { ?>

<div class="kartu-wrap">
    <div class="kartu"><div class="angka" style="font-size:22px;"><?php echo format_rupiah($total_tagihan); ?></div><div class="label">Total Tagihan</div></div>
    <div class="kartu"><div class="angka" style="font-size:22px; color:var(--hijau);"><?php echo format_rupiah($total_lunas); ?></div><div class="label">Sudah Dibayar</div></div>
    <div class="kartu"><div class="angka" style="font-size:22px; color:var(--merah);"><?php echo format_rupiah($total_belum); ?></div><div class="label">Belum Dibayar</div></div>
</div>

<div class="toolbar">
    <span class="spasi"></span>
    <a href="pembayaran.php?aksi=tambah" class="btn btn-tambah">+ Tambah Tagihan</a>
</div>

<div class="box">
    <div class="tabel-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Semester</th><th>TH Akademik</th><th>Nominal</th><th>Status</th>
                    <th>Tgl Bayar</th><th>Metode</th><th class="tengah">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$bayar) { ?>
                <tr><td colspan="7" class="kosong">Belum ada data tagihan. Klik "Tambah Tagihan".</td></tr>
            <?php } ?>
            <?php foreach ($bayar as $b) { ?>
                <tr>
                    <td><?php echo (int)$b['semester']; ?></td>
                    <td><?php echo th_akademik((int)$b['semester'], $mhs['angkatan']); ?></td>
                    <td><?php echo format_rupiah($b['nominal']); ?></td>
                    <td><span class="badge <?php echo $b['status'] === 'Lunas' ? 'badge-lunas' : 'badge-belum'; ?>"><?php echo h($b['status']); ?></span></td>
                    <td><?php echo $b['tgl_bayar'] ? tanggal_indonesia($b['tgl_bayar']) : '-'; ?></td>
                    <td><?php echo $b['metode'] !== '' ? h($b['metode']) : '-'; ?></td>
                    <td class="tengah">
                        <a href="pembayaran.php?aksi=edit&id=<?php echo (int)$b['id']; ?>" class="btn btn-kecil btn-edit">Edit</a>
                        <form method="post" action="pembayaran.php" class="form-hapus"
                              onsubmit="return confirm('Hapus data pembayaran semester <?php echo (int)$b['semester']; ?>?');">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>">
                            <button type="submit" class="btn btn-kecil btn-hapus">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <p class="catatan-kecil">Nominal pada data awal hanyalah contoh. Ubah lewat tombol Edit sesuai UKT kamu.</p>
</div>

<?php } ?>

<?php include "layout_bawah.php"; ?>
