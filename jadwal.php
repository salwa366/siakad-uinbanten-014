<?php
require_once "auth.php";
$judul = "Jadwal Kuliah";
$css_halaman = "jadwal.css";

function cek_jadwal($nim, $semester, $kode, $hari, $mulai, $selesai, $ruang, $dosen) {
    if (!in_array($hari, HARI_KULIAH)) {
        return "Hari tidak valid.";
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $mulai) || !preg_match('/^\d{2}:\d{2}$/', $selesai)) {
        return "Jam mulai dan jam selesai wajib diisi.";
    }
    if ($selesai <= $mulai) {
        return "Jam selesai harus lebih besar dari jam mulai.";
    }
    $di_krs = ambil_satu("SELECT id FROM krs WHERE nim = ? AND semester = ? AND kode_mk = ?", "sis", [$nim, $semester, $kode]);
    if (!$di_krs) {
        return "Mata kuliah harus ada di KRS semester $semester.";
    }
    if (mb_strlen($ruang) > 50 || mb_strlen($dosen) > 100) {
        return "Ruang maksimal 50 karakter, nama dosen maksimal 100 karakter.";
    }
    return "";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi_post = $_POST['aksi'] ?? '';

    if ($aksi_post === 'tambah' || $aksi_post === 'edit') {
        $id       = (int)($_POST['id'] ?? 0);
        $semester = (int)($_POST['semester'] ?? 0);
        $kode     = trim($_POST['kode_mk'] ?? '');
        $hari     = $_POST['hari'] ?? '';
        $mulai    = substr(trim($_POST['jam_mulai'] ?? ''), 0, 5);
        $selesai  = substr(trim($_POST['jam_selesai'] ?? ''), 0, 5);
        $ruang    = trim($_POST['ruang'] ?? '');
        $dosen    = trim($_POST['dosen'] ?? '');

        $balik = $aksi_post === 'tambah' ? "jadwal.php?aksi=tambah&semester=$semester" : "jadwal.php?aksi=edit&id=$id";

        if ($aksi_post === 'edit') {
            $lama = ambil_satu("SELECT id FROM jadwal WHERE id = ? AND nim = ?", "is", [$id, $nim]);
            if (!$lama) {
                set_pesan("Data jadwal tidak ditemukan.", "gagal");
                pindah("jadwal.php?semester=$semester");
            }
        }

        $error = cek_jadwal($nim, $semester, $kode, $hari, $mulai, $selesai, $ruang, $dosen);
        if ($error !== "") {
            set_pesan($error, "gagal");
            pindah($balik);
        }

        if ($aksi_post === 'tambah') {
            jalankan("INSERT INTO jadwal (nim, semester, kode_mk, hari, jam_mulai, jam_selesai, ruang, dosen)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                     "sissssss", [$nim, $semester, $kode, $hari, $mulai, $selesai, $ruang, $dosen]);
            set_pesan("Jadwal berhasil ditambahkan.");
        } else {
            jalankan("UPDATE jadwal SET kode_mk = ?, hari = ?, jam_mulai = ?, jam_selesai = ?, ruang = ?, dosen = ?
                      WHERE id = ? AND nim = ?",
                     "ssssssis", [$kode, $hari, $mulai, $selesai, $ruang, $dosen, $id, $nim]);
            set_pesan("Jadwal berhasil diperbarui.");
        }
        pindah("jadwal.php?semester=" . $semester);
    }

    if ($aksi_post === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $lama = ambil_satu("SELECT semester FROM jadwal WHERE id = ? AND nim = ?", "is", [$id, $nim]);
        if (!$lama) {
            set_pesan("Data jadwal tidak ditemukan.", "gagal");
            pindah("jadwal.php");
        }
        jalankan("DELETE FROM jadwal WHERE id = ? AND nim = ?", "is", [$id, $nim]);
        set_pesan("Jadwal berhasil dihapus.");
        pindah("jadwal.php?semester=" . $lama['semester']);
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
    $data_edit = ambil_satu("SELECT * FROM jadwal WHERE id = ? AND nim = ?", "is", [$id, $nim]);
    if (!$data_edit) {
        set_pesan("Data jadwal tidak ditemukan.", "gagal");
        pindah("jadwal.php");
    }
    $semester = (int)$data_edit['semester'];
}

if (!in_array($semester, $daftar_semester)) {
    $daftar_semester[] = $semester;
    sort($daftar_semester);
}

$jadwal = ambil_semua(
    "SELECT j.*, m.nama
     FROM jadwal j JOIN matakuliah m ON m.kode = j.kode_mk
     WHERE j.nim = ? AND j.semester = ?
     ORDER BY FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'), j.jam_mulai",
    "si", [$nim, $semester]
);

$krs_semester = ambil_krs($nim, $semester);

include "layout_atas.php";
?>

<h2>Jadwal Kuliah</h2>
<p class="sapaan">Jadwal kuliah mingguan, diurutkan per hari.</p>

<?php if ($aksi === 'tambah' || $aksi === 'edit') { ?>

<div class="box">
    <h3><?php echo $aksi === 'tambah' ? 'Tambah Jadwal' : 'Edit Jadwal'; ?> - Semester <?php echo $semester; ?></h3>

    <?php if (!$krs_semester) { ?>
        <p>KRS semester <?php echo $semester; ?> masih kosong. Isi dulu mata kuliahnya di menu KRS.</p>
        <div class="form-aksi">
            <a href="krs.php?semester=<?php echo $semester; ?>" class="btn btn-tambah">Ke Menu KRS</a>
            <a href="jadwal.php?semester=<?php echo $semester; ?>" class="btn btn-batal">Kembali</a>
        </div>
    <?php } else { ?>
    <form method="post" action="jadwal.php">
        <input type="hidden" name="aksi" value="<?php echo $aksi; ?>">
        <input type="hidden" name="semester" value="<?php echo $semester; ?>">
        <?php if ($aksi === 'edit') { ?>
            <input type="hidden" name="id" value="<?php echo (int)$data_edit['id']; ?>">
        <?php } ?>

        <div class="form-grid">
            <div class="penuh">
                <label for="kode_mk">Mata Kuliah</label>
                <select id="kode_mk" name="kode_mk" required>
                    <option value="">-- pilih mata kuliah --</option>
                    <?php foreach ($krs_semester as $k) { ?>
                        <option value="<?php echo h($k['kode_mk']); ?>" <?php echo ($data_edit && $data_edit['kode_mk'] === $k['kode_mk']) ? 'selected' : ''; ?>>
                            <?php echo h($k['kode_mk'] . ' - ' . $k['nama']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label for="hari">Hari</label>
                <select id="hari" name="hari" required>
                    <option value="">-- pilih hari --</option>
                    <?php foreach (HARI_KULIAH as $hr) { ?>
                        <option value="<?php echo $hr; ?>" <?php echo ($data_edit && $data_edit['hari'] === $hr) ? 'selected' : ''; ?>><?php echo $hr; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label for="ruang">Ruang</label>
                <input type="text" id="ruang" name="ruang" maxlength="50" value="<?php echo h($data_edit['ruang'] ?? ''); ?>" placeholder="Contoh: Lab Pendidikan 7">
            </div>
            <div>
                <label for="jam_mulai">Jam Mulai</label>
                <input type="time" id="jam_mulai" name="jam_mulai" value="<?php echo $data_edit ? substr($data_edit['jam_mulai'], 0, 5) : ''; ?>" required>
            </div>
            <div>
                <label for="jam_selesai">Jam Selesai</label>
                <input type="time" id="jam_selesai" name="jam_selesai" value="<?php echo $data_edit ? substr($data_edit['jam_selesai'], 0, 5) : ''; ?>" required>
            </div>
            <div class="penuh">
                <label for="dosen">Dosen Pengampu</label>
                <input type="text" id="dosen" name="dosen" maxlength="100" value="<?php echo h($data_edit['dosen'] ?? ''); ?>" placeholder="Boleh dikosongkan">
            </div>
        </div>

        <div class="form-aksi">
            <button type="submit" class="btn btn-simpan">Simpan</button>
            <a href="jadwal.php?semester=<?php echo $semester; ?>" class="btn btn-batal">Batal</a>
        </div>
    </form>
    <?php } ?>
</div>

<?php } else { ?>

<div class="toolbar">
    <form method="get" action="jadwal.php" style="display:flex; gap:10px; align-items:center;">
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
    <a href="jadwal.php?aksi=tambah&semester=<?php echo $semester; ?>" class="btn btn-tambah">+ Tambah Jadwal</a>
</div>

<div class="box">
    <div class="tabel-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Hari</th><th>Jam</th><th>Mata Kuliah</th><th>Ruang</th><th>Dosen</th>
                    <th class="tengah">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$jadwal) { ?>
                <tr><td colspan="6" class="kosong">Belum ada jadwal di semester ini. Klik "Tambah Jadwal".</td></tr>
            <?php } ?>
            <?php $hari_sebelumnya = ""; foreach ($jadwal as $j) {
                $awal_hari = ($j['hari'] !== $hari_sebelumnya);
                $hari_sebelumnya = $j['hari']; ?>
                <tr class="<?php echo $awal_hari ? 'hari-awal' : ''; ?>">
                    <td><strong><?php echo $awal_hari ? h($j['hari']) : ''; ?></strong></td>
                    <td><?php echo format_jam($j['jam_mulai']); ?> - <?php echo format_jam($j['jam_selesai']); ?></td>
                    <td><?php echo h($j['nama']); ?></td>
                    <td><?php echo $j['ruang'] !== '' ? h($j['ruang']) : '-'; ?></td>
                    <td><?php echo $j['dosen'] !== '' ? h($j['dosen']) : '-'; ?></td>
                    <td class="tengah">
                        <a href="jadwal.php?aksi=edit&id=<?php echo (int)$j['id']; ?>" class="btn btn-kecil btn-edit">Edit</a>
                        <form method="post" action="jadwal.php" class="form-hapus"
                              onsubmit="return confirm('Hapus jadwal <?php echo h(addslashes($j['nama'])); ?> hari <?php echo h($j['hari']); ?>?');">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?php echo (int)$j['id']; ?>">
                            <button type="submit" class="btn btn-kecil btn-hapus">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php } ?>

<?php include "layout_bawah.php"; ?>
