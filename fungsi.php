<?php

const HARI_KULIAH = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const NILAI_BOBOT = [
    'A' => 4.00, 'A-' => 3.75,
    'B+' => 3.50, 'B' => 3.00, 'B-' => 2.75,
    'C+' => 2.50, 'C' => 2.00,
    'D' => 1.00, 'E' => 0.00,
];

function h($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function pindah($url) {
    header("Location: " . $url);
    exit;
}

function set_pesan($teks, $jenis = "sukses") {
    $_SESSION['pesan'] = ['teks' => $teks, 'jenis' => $jenis];
}

function th_akademik($semester, $angkatan) {
    $tahun = $angkatan + intdiv($semester - 1, 2);
    $jenis = ($semester % 2 == 1) ? "Ganjil" : "Genap";
    return $jenis . " " . $tahun . "/" . ($tahun + 1);
}

function ambil_krs($nim, $semester) {
    return ambil_semua(
        "SELECT k.id, k.semester, k.kode_mk, k.nilai, m.nama, m.sks_teori, m.sks_praktik,
                (m.sks_teori + m.sks_praktik) AS sks
         FROM krs k JOIN matakuliah m ON m.kode = k.kode_mk
         WHERE k.nim = ? AND k.semester = ?
         ORDER BY k.kode_mk",
        "si", [$nim, $semester]
    );
}

function hitung_ip($baris) {
    $sks = 0;
    $nb = 0;
    foreach ($baris as $b) {
        if ($b['nilai'] !== null && $b['nilai'] !== '') {
            $sks += $b['sks'];
            $nb += $b['sks'] * NILAI_BOBOT[$b['nilai']];
        }
    }
    return ['sks' => $sks, 'nb' => $nb, 'ip' => $sks > 0 ? $nb / $sks : 0];
}

function ip_semester($nim, $semester) {
    return hitung_ip(ambil_krs($nim, $semester))['ip'];
}

function hitung_ipk($nim) {
    $baris = ambil_semua(
        "SELECT k.nilai, (m.sks_teori + m.sks_praktik) AS sks
         FROM krs k JOIN matakuliah m ON m.kode = k.kode_mk
         WHERE k.nim = ? AND k.nilai IS NOT NULL",
        "s", [$nim]
    );
    return hitung_ip($baris);
}

function maks_sks($ip) {
    $ip = round($ip, 2);
    if ($ip >= 3.51) return 24;
    if ($ip >= 3.00) return 23;
    if ($ip >= 2.51) return 20;
    if ($ip >= 2.01) return 17;
    return 14;
}

function format_rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

function tanggal_indonesia($tanggal) {
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
              'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($tanggal);
    return date('d', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function nama_hari_ini() {
    $nama = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    return $nama[(int)date('N')];
}

function format_jam($jam) {
    return str_replace(':', '.', substr($jam, 0, 5));
}
