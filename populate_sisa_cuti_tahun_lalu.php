<?php
/**
 * populate_sisa_cuti_tahun_lalu.php
 * ====================================
 * Populasi tabel MySQL `sisa_cuti_tahun_lalu` dengan saldo carryover cuti.
 *
 * Logika mengikuti spPAValidasiCuti20 (SP asli):
 *   - Jatah penuh (@All) diambil dari PACuti10 per Comp + tahun (bukan hardcoded 12).
 *   - JmlCuti prorata:
 *       KRYW -> pakai MarFrom
 *       KTRK -> pakai AwalKontrakKe1 (dari fcGetJumlahCutiKontrak)
 *       tahun masuk = tahun sumber  -> 0
 *       tahun masuk = tahun sumber-1 -> @All - Month(tanggalDasar) + 1
 *       selain                        -> @All
 *   - CutiPakai = Qty dari fcGetJumlahCuti (hari cuti 1100 approved sudah dipakai)
 *   - SisaCuti  = JmlCuti - JmlCutiBersama - CutiPakai (min 0)
 *
 * Cara jalan:
 *   php populate_sisa_cuti_tahun_lalu.php [--tahun=YYYY] [--nik=xxxx]
 *
 * - Tanpa --tahun  : pakai tahun kemarin (tahunBerjalan - 1)
 * - Tanpa --nik    : proses semua karyawan aktif (PAPersonalData, Status=1, bukan 'A%')
 *
 * Jadwal (Task Scheduler / cron) di server, tiap 1 Januari pukul 00:30:
 *   30 0 1 1 * php /path/ke/populate_sisa_cuti_tahun_lalu.php
 */

// ===================== KONFIGURASI =====================
// --- Koneksi SQL SERVER (dbHRDprd) ---
$srvHost = '192.168.80.236';          // organik (LIVE)
$srvDb   = 'dbHRDprd';
$srvUser = '';                       // isi sesuai environment
$srvPass = '';                       // isi sesuai environment

// --- Koneksi MYSQL (hris_kobin / staging) ---
$mysqlHost = 'srv107.niagahoster.com';
$mysqlUser = 'u1731473_taufiq';
$mysqlPass = '@Taufiq123';
$mysqlDb   = 'u1731473_hris_kobin_stg';

// ===================== PARSE ARGUMEN =====================
$tahun = null;
$nikFilter = null;

// Saat dijalankan via CLI
if (isset($argv) && is_array($argv)) {
    foreach ($argv as $i => $arg) {
        if ($i === 0) continue;
        if (preg_match('/^--tahun=(\d{4})$/', $arg, $m)) $tahun = (int)$m[1];
        if (preg_match('/^--nik=(.+)$/', $arg, $m)) $nikFilter = trim($m[1]);
    }
}

// Fallback: saat dijalankan via web request (testing via browser)
if (!$tahun && isset($_GET['tahun']) && preg_match('/^\d{4}$/', $_GET['tahun'])) {
    $tahun = (int)$_GET['tahun'];
}
if (!$nikFilter && isset($_GET['nik']) && $_GET['nik'] !== '') {
    $nikFilter = trim($_GET['nik']);
}

$tahunBerjalan = (int)date('Y');
if (!$tahun) $tahun = $tahunBerjalan - 1;   // tahun sumber = kemarin
$startDate = sprintf('%04d-01-01', $tahunBerjalan);
$endDate   = sprintf('%04d-06-30', $tahunBerjalan);

echo "Tahun sumber: $tahun | Periode pakai: $startDate s/d $endDate\n";

// ===================== KONEKSI =====================
// SQL Server
$srvConn = sqlsrv_connect($srvHost, [
    'Database' => $srvDb,
    'Uid' => $srvUser,
    'PWD' => $srvPass,
    'CharacterSet' => 'UTF-8',
    'TrustServerCertificate' => true,
    'Encrypt' => false,
]);
if (!$srvConn) {
    echo "GAGAL koneksi SQL Server: " . print_r(sqlsrv_errors(), true) . "\n";
    exit(1);
}

// MySQL
$mysqlConn = new mysqli($mysqlHost, $mysqlUser, $mysqlPass, $mysqlDb);
if ($mysqlConn->connect_error) {
    echo "GAGAL koneksi MySQL: " . $mysqlConn->connect_error . "\n";
    sqlsrv_close($srvConn);
    exit(1);
}
$mysqlConn->set_charset('utf8mb4');

// ===================== AMBIL KARYAWAN =====================
$sqlKaryawan = "
    SELECT p.PersonnelNo, p.FirstName, p.MarFrom, p.EEGroup, p.Comp,
           isnull(f2.AwalKontrakKe1, null) AS AwalKontrakKe1
    FROM PAPersonalData p
    OUTER APPLY fcGetJumlahCutiKontrak(p.PersonnelNo) f2
    WHERE p.Status = 1 AND p.PersonnelNo NOT LIKE 'A%'
      AND p.PersonnelStatus NOT IN ('Leaving','Retired')
";
if ($nikFilter) {
    $sqlKaryawan .= " AND p.PersonnelNo = ?";
}

$stmtK = sqlsrv_prepare($srvConn, $sqlKaryawan, $nikFilter ? array($nikFilter) : array());
if (!sqlsrv_execute($stmtK)) {
    echo "GAGAL query karyawan: " . print_r(sqlsrv_errors(), true) . "\n";
    exit(1);
}

$total = 0;
$updated = 0;
$skipped = 0;

// ===================== PROSES PER KARYAWAN =====================
while ($row = sqlsrv_fetch_array($stmtK, SQLSRV_FETCH_ASSOC)) {
    $nik = trim($row['PersonnelNo']);
    $nama = isset($row['FirstName']) ? trim($row['FirstName']) : '';
    $comp = trim((string)$row['Comp']);
    $eegroup = trim((string)$row['EEGroup']);
    $total++;

    // --- Ambil jatah @All + @Pub dari PACuti10 ---
    $all = 12;   // fallback jika tidak ketemu baris
    $bersama = 0;
    $rsJ = sqlsrv_query($srvConn, "
        SELECT JmlCuti AS jatah, JmlCutiBersama AS bersama
        FROM PACuti10 WITH(NOLOCK)
        WHERE Comp = ? AND Convert(varchar(4), ValidFrom, 112) = ?
    ", array($comp, (string)$tahun));
    if ($rsJ) {
        $rJ = sqlsrv_fetch_array($rsJ, SQLSRV_FETCH_ASSOC);
        if ($rJ) {
            if (isset($rJ['jatah']) && $rJ['jatah'] !== null) $all = (int)$rJ['jatah'];
            if (isset($rJ['bersama']) && $rJ['bersama'] !== null) $bersama = (int)$rJ['bersama'];
        }
        sqlsrv_free_stmt($rsJ);
    }

    // --- Ambil CutiPakai (Qty) dari fcGetJumlahCuti ---
    $qty = 0;
    $rsQ = sqlsrv_query($srvConn, "
        SELECT Qty FROM fcGetJumlahCuti(?, ?)
    ", array($nik, (string)$tahun));
    if ($rsQ) {
        $rQ = sqlsrv_fetch_array($rsQ, SQLSRV_FETCH_ASSOC);
        if ($rQ && isset($rQ['Qty']) && $rQ['Qty'] !== null) {
            $qty = (int)$rQ['Qty'];
        }
        sqlsrv_free_stmt($rsQ);
    }

    // --- Hitung JmlCuti prorata (cermin spPAValidasiCuti20) ---
    // Tanggal dasar: KRYW -> MarFrom; KTRK -> AwalKontrakKe1
    $tanggalDasar = null;
    if ($eegroup === 'KTRK') {
        $tanggalDasar = isset($row['AwalKontrakKe1']) ? $row['AwalKontrakKe1'] : null;
    }
    if (!$tanggalDasar) {
        $tanggalDasar = $row['MarFrom'];
    }

    // Format DateTime dari sqlsrv menjadi string Y-m-d
    if ($tanggalDasar instanceof DateTime) {
        $tanggalDasar = $tanggalDasar->format('Y-m-d');
    } elseif (is_object($tanggalDasar) && method_exists($tanggalDasar, 'format')) {
        $tanggalDasar = $tanggalDasar->format('Y-m-d');
    }

    $jatah = $all;
    if ($tanggalDasar) {
        $ts = strtotime((string)$tanggalDasar);
        if ($ts !== false) {
            $tahunMasuk = (int)date('Y', $ts);
            $bulanMasuk = (int)date('n', $ts);
            if ($tahunMasuk == $tahun) {
                $jatah = 0;
            } elseif ($tahunMasuk == $tahun - 1) {
                $jatah = $all - $bulanMasuk + 1;
            } else {
                $jatah = $all;
            }
        }
    }
    if ($jatah < 0) $jatah = 0;

    // --- Sisa = jatah - bersama - qty (min 0) ---
    $sisa = max(0, $jatah - $bersama - $qty);

    // UPSERT ke MySQL
    $sqlUpsert = "
        INSERT INTO sisa_cuti_tahun_lalu (nik, nama, tahun, sisa_cuti, start_date, end_date)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            nama = VALUES(nama),
            sisa_cuti = VALUES(sisa_cuti),
            start_date = VALUES(start_date),
            end_date = VALUES(end_date)
    ";
    $stmtU = $mysqlConn->prepare($sqlUpsert);
    $stmtU->bind_param('ssiiss', $nik, $nama, $tahun, $sisa, $startDate, $endDate);
    if ($stmtU->execute()) {
        $updated++;
        echo "OK $nik ($nama): jatah=$jatah bersama=$bersama dipakai=$qty sisa=$sisa (tahun $tahun)\n";
    } else {
        echo "GAGAL $nik: " . $mysqlConn->error . "\n";
    }
    $stmtU->close();
}

// ===================== PENUTUP =====================
sqlsrv_free_stmt($stmtK);
sqlsrv_close($srvConn);
$mysqlConn->close();

echo "\nSelesai. Total karyawan: $total | Di-update: $updated | Di-skip: $skipped\n";
