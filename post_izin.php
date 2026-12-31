<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header('Content-Type: application/json');

// Enable error reporting untuk debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Fungsi untuk debug log
function debug_log($message, $data = null) {
    $log = date('Y-m-d H:i:s') . ' - ' . $message;
    if ($data !== null) {
        if (is_array($data) || is_object($data)) {
            $log .= ': ' . print_r($data, true);
        } else {
            $log .= ': ' . $data;
        }
    }
    file_put_contents(__DIR__ . '/debug_log.txt', $log . "\n", FILE_APPEND);
}

debug_log("=== REQUEST RECEIVED ===");
debug_log("Method", $_SERVER['REQUEST_METHOD']);

// ===== KONEKSI KE SQL SERVER =====
// $serverName = "192.168.80.236"; // LIVE
// ===== PILIH KONEKSI: organik / outsourcing =====
$input = $input ?? (json_decode(file_get_contents('php://input'), true) ?: []);
$connection = $_GET['connection'] ?? ($input['connection'] ?? ($_POST['connection'] ?? 'organik'));
$connection = (strtolower(trim((string)$connection)) === 'outsourcing') ? 'outsourcing' : 'organik';

$serverMap = [
    'organik' => [
        'host' => '192.168.80.236',
        'user' => 'sa',
        'pass' => 'aaBB0123',
    ],
    'outsourcing' => [
        'host' => '192.168.80.237',
        'user' => 'maulana',
        'pass' => 'aaBB0123',
    ],
];
$cfg = $serverMap[$connection];
$serverName = $cfg['host'];
$connectionOptions = array(
    "Database" => "dbHRDprd",
    "Uid" => $cfg['user'],
    "PWD" => $cfg['pass'],
    "CharacterSet" => "UTF-8",
    "TrustServerCertificate" => true,
    "Encrypt" => false,
    "LoginTimeout" => 30,
    "ConnectionPooling" => true
);

debug_log("Connecting to SQL Server...");
$connSqlServer = sqlsrv_connect($serverName, $connectionOptions);

if (!$connSqlServer) {
    $errors = sqlsrv_errors();
    debug_log("SQL Server Connection Failed", $errors);
    echo json_encode([
        "success" => false,
        "message" => "Koneksi ke SQL Server gagal"
    ]);
    exit;
}
debug_log("SQL Server Connected Successfully");

// ===== KONEKSI KE MYSQL (hris_kobin) =====
$host = "srv107.niagahoster.com";
$username = "";
$password = "";
$database = "";

debug_log("Connecting to MySQL...");
$connMysql = new mysqli($host, $username, $password, $database);

if ($connMysql->connect_error) {
    debug_log("MySQL Connection Failed", $connMysql->connect_error);
    echo json_encode([
        "success" => false,
        "message" => "Koneksi ke MySQL gagal: " . $connMysql->connect_error
    ]);
    sqlsrv_close($connSqlServer);
    exit;
}
debug_log("MySQL Connected Successfully");
$connMysql->set_charset("utf8");

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Cek apakah ini request untuk attendance
    $endpoint = isset($_GET['endpoint']) ? $_GET['endpoint'] : '';
    
    if ($endpoint === 'attendance') {
        // PROSES ATTENDANCE
        handlePostAttendance($connSqlServer, $connMysql);
    } else {
        // PROSES ABSENCE
        handlePostAbsence($connSqlServer, $connMysql);
    }
    
} else {
    echo json_encode([
        "success" => false,
        "message" => "Method tidak diizinkan. Gunakan POST"
    ]);
}

// ========== FUNGSI HANDLER ==========

/**
 * Handle POST untuk ABSENCE (kode Anda yang sudah ada)
 */
function handlePostAbsence($connSqlServer, $connMysql) {
    debug_log("=== HANDLE POST ABSENCE ===");
    
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    
    $nik = null;
    $plant = 'DEFAULT';
    $startdate = null;
    $enddate = null;
    $absencestype = null;
    $jenisdispen = null;
    $keterangan = null;
    $sisacuti = 0;
    $laravel_file_path = '';
    $tanggal_masuk_kembali = null;
    $pengganti_tugas = null;
    
    if (strpos($contentType, 'application/json') !== false) {
        $inputRaw = file_get_contents('php://input');
        $input = json_decode($inputRaw, true);
        
        if ($input) {
            $nik = $input['nik'] ?? null;
            $plant = $input['plant'] ?? 'DEFAULT';
            $startdate = $input['startdate'] ?? null;
            $enddate = $input['enddate'] ?? null;
            $absencestype = $input['absencestype'] ?? null;
            $jenisdispen = $input['jenisdispen'] ?? null;
            $keterangan = $input['keterangan'] ?? null;
            $sisacuti = $input['sisacuti'] ?? 0;
            $laravel_file_path = $input['laravel_file_path'] ?? '';
            $tanggal_masuk_kembali = $input['tanggal_masuk_kembali'] ?? null;
            $pengganti_tugas = $input['pengganti_tugas'] ?? null;
        }
    } else {
        $nik = $_POST['nik'] ?? null;
        $plant = $_POST['plant'] ?? 'DEFAULT';
        $startdate = $_POST['startdate'] ?? null;
        $enddate = $_POST['enddate'] ?? null;
        $absencestype = $_POST['absencestype'] ?? null;
        $jenisdispen = $_POST['jenisdispen'] ?? null;
        $keterangan = $_POST['keterangan'] ?? null;
        $sisacuti = $_POST['sisacuti'] ?? 0;
        $laravel_file_path = $_POST['laravel_file_path'] ?? '';
        $tanggal_masuk_kembali = $_POST['tanggal_masuk_kembali'] ?? null;
        $pengganti_tugas = $_POST['pengganti_tugas'] ?? null;
    }
    
    debug_log("Absence data", [
        'nik' => $nik,
        'plant' => $plant,
        'startdate' => $startdate,
        'enddate' => $enddate,
        'absencestype' => $absencestype,
        'jenisdispen' => $jenisdispen,
        'keterangan' => $keterangan,
        'sisacuti' => $sisacuti,
        'laravel_file_path' => $laravel_file_path,
        'tanggal_masuk_kembali' => $tanggal_masuk_kembali,
        'pengganti_tugas' => $pengganti_tugas
    ]);
    
    // Validasi required fields
    if (!$nik || !$startdate || !$enddate || !$absencestype || !$keterangan) {
        echo json_encode([
            "success" => false,
            "message" => "Semua field harus diisi"
        ]);
        return;
    }
    
    // Convert date
    $startdate = convertDateToSql($startdate);
    $enddate = convertDateToSql($enddate);
    
    // Process based on absence type
    $inputValid = '';
    $fileName = '';
    
    // CUTI PRIBADI (1100) & CUTI KHUSUS (1300) wajib isi tanggal masuk kembali + pengganti tugas
    $isCutiTransaksi = in_array($absencestype, array('1100', '1300'), true);
    if ($isCutiTransaksi) {
        $tanggal_masuk_kembali = trim((string)$tanggal_masuk_kembali);
        $pengganti_tugas = trim((string)$pengganti_tugas);

        if ($tanggal_masuk_kembali === '' || $pengganti_tugas === '') {
            echo json_encode([
                "success" => false,
                "message" => "Tanggal masuk kembali dan pengganti tugas wajib diisi"
            ]);
            return;
        }

        // Normalisasi tanggal masuk kembali -> Y-m-d
        $tanggal_masuk_kembali = convertDateToSql($tanggal_masuk_kembali);
    }
    
    // Handle DISPENSASI (1300)
    if ($absencestype == '1300') {
        if (!$jenisdispen) {
            echo json_encode([
                "success" => false,
                "message" => "Jenis dispensasi harus dipilih"
            ]);
            return;
        }

        $start = strtotime($startdate);
        $end = strtotime($enddate);

        // Carryover (9999): validasi ke saldo MySQL, bukan ke wDispensasiType
        $isCarryover = ($jenisdispen === '9999');

        if ($isCarryover) {
            $tahunSumber = (int)date('Y') - 1;
            $jumlahHari = (int)round(($end - $start) / 86400) + 1;

            $saldoCarryover = getSaldoCarryover($connMysql, $nik, $tahunSumber);

            if (!$saldoCarryover) {
                echo json_encode([
                    "success" => false,
                    "message" => "Sisa cuti tahun kemarin tidak tersedia atau sudah habis"
                ]);
                return;
            }

            if ($jumlahHari > (int)$saldoCarryover['sisa_efektif']) {
                echo json_encode([
                    "success" => false,
                    "message" => "Jumlah hari melebihi sisa cuti tahun kemarin! Maksimal " . $saldoCarryover['sisa_efektif'] . " hari"
                ]);
                return;
            }

            $tahunLabel = $saldoCarryover['tahun'] ?? ($tahunSumber ?: (int)date('Y') - 1);
            $keterangan = "AMBIL SISA CUTI TAHUN KEMARIN (" . $tahunLabel . ")";
        } else {
            $tipeDispenData = getTipeDispenById($connSqlServer, $jenisdispen);

            if (empty($tipeDispenData)) {
                echo json_encode([
                    "success" => false,
                    "message" => "Jenis dispensasi tidak ditemukan"
                ]);
                return;
            }

            $tipeDispen = $tipeDispenData[0]['Keterangan'] ?? $tipeDispenData[0]['Nama'];
            $hari = $tipeDispenData[0]['Hari'] ?? 0;
            $keterangan = $tipeDispen . " => " . $keterangan;

            $dayDiff = ($end - $start) / 86400;

            if ($dayDiff > (int)$hari) {
                echo json_encode([
                    "success" => false,
                    "message" => "Jumlah hari melebihi hari dispensasi! Maksimal $hari hari"
                ]);
                return;
            }
        }
    }
    
    // Handle CUTI (1100)
    if ($absencestype == '1100' && $sisacuti == 0) {
        echo json_encode([
            "success" => false,
            "message" => "Sisa Cuti Anda Sudah Habis!"
        ]);
        return;
    }
    
    // Handle file untuk SAKIT (1200) dan DISPENSASI (1300)
    if ($absencestype == '1200' || $absencestype == '1300') {
        if (empty($laravel_file_path)) {
            echo json_encode([
                "success" => false,
                "message" => "File bukti harus diupload!"
            ]);
            return;
        }
        $fileName = $laravel_file_path;
    }
    
    // ===== Snapshot sisa cuti & nama SEBELUM insert =====
    // spPAValidasiCuti40 menghitung CutiPakai dari PAAbsences (status=1) lewat fcGetJumlahCuti
    // TANPA melihat flag approval. Jadi jika dipanggil setelah insert, cuti pending sudah
    // ikut terpotong dan sisa_cuti_awal jadi salah (berkurang dua kali).
    $sisaCutiAwalSnapshot = null;
    $namaKaryawan = '';

    if ($isCutiTransaksi) {
        if ($absencestype === '1300' && $jenisdispen === '9999') {
            // Carryover: saldo dari MySQL sisa_cuti_tahun_lalu (sudah diambil di atas)
            if (isset($saldoCarryover['sisa_efektif'])) {
                $sisaCutiAwalSnapshot = (int)$saldoCarryover['sisa_efektif'];
            }
            if (isset($saldoCarryover['nama']) && trim((string)$saldoCarryover['nama']) !== '') {
                $namaKaryawan = trim((string)$saldoCarryover['nama']);
            }
        } else {
            // Cuti pribadi / cuti khusus lain: sisa awal dari SQL Server (sebelum insert)
            $sisaServerSebelum = getSisaCutiServer($connSqlServer, $nik, $plant, date('Y', strtotime($startdate)));
            if (isset($sisaServerSebelum[0]['SisaCuti']) && $sisaServerSebelum[0]['SisaCuti'] !== null) {
                $sisaCutiAwalSnapshot = (int)$sisaServerSebelum[0]['SisaCuti'];
            }
            if (isset($sisaServerSebelum[0]['FirstName'])) {
                $namaKaryawan = trim((string)$sisaServerSebelum[0]['FirstName']);
            }
        }

        // Fallback nama dari PAPersonalData
        if ($namaKaryawan === '') {
            $namaKaryawan = getNamaKaryawan($connSqlServer, $nik);
        }
    }

    // Insert ke SQL Server
    $inputValid = inputValidasiAbsence($connSqlServer, $nik, $startdate, $enddate, $absencestype, $plant, $keterangan);
    
    if ($inputValid == 'ok' && !empty($fileName)) {
        updateUpload($connSqlServer, $nik, $startdate, $enddate, $fileName);
    }
    
    // Response
    if ($inputValid == 'ok') {
        // Jika carryover, catat pemakaian ke tabel transaksi (mengurangi saldo)
        if ($absencestype == '1300' && $jenisdispen === '9999') {
            $tahunSumberInsert = isset($saldoCarryover['tahun']) ? (int)$saldoCarryover['tahun'] : ((int)date('Y') - 1);
            $jumlahHari = (int)round((strtotime($enddate) - strtotime($startdate)) / 86400) + 1;
            $insTrans = insertCarryoverTransaksi($connMysql, $nik, $tahunSumberInsert, $startdate, $enddate, $jumlahHari);
            if (!$insTrans) {
                debug_log("Gagal insert transaksi carryover");
            }
        }

        // Simpan detail transaksi cuti ke MySQL (khusus CUTI PRIBADI 1100 & CUTI KHUSUS 1300)
        if ($isCutiTransaksi) {
            $jumlahHariCuti = (int)round((strtotime($enddate) - strtotime($startdate)) / 86400) + 1;

            // Sisa awal memakai snapshot yang diambil SEBELUM insert (lihat di atas)
            $sisaCutiAwal = $sisaCutiAwalSnapshot;

            if ($sisaCutiAwal === null) {
                $sisaCutiAwal = (int)$sisacuti;
            }

            $tahunSumberCuti = null;
            if ($absencestype === '1300' && $jenisdispen === '9999') {
                $tahunSumberCuti = isset($saldoCarryover['tahun'])
                    ? (int)$saldoCarryover['tahun']
                    : ((int)date('Y') - 1);
            }

            $sisaSetelahPengajuan = max(0, $sisaCutiAwal - $jumlahHariCuti);

            $insCuti = insertCutiTransaksi($connMysql, array(
                'nik' => $nik,
                'nama' => ($namaKaryawan !== '' ? $namaKaryawan : null),
                'absencetype' => $absencestype,
                'jenisdispen' => $jenisdispen,
                'tahun_sumber' => $tahunSumberCuti,
                'tgl_mulai' => $startdate,
                'tgl_selesai' => $enddate,
                'jumlah_hari' => $jumlahHariCuti,
                'sisa_cuti_awal' => $sisaCutiAwal,
                'sisa_cuti_setelah_pengajuan' => $sisaSetelahPengajuan,
                'tanggal_masuk_kembali' => $tanggal_masuk_kembali,
                'pengganti_tugas' => $pengganti_tugas,
                'keterangan' => $keterangan,
                'status' => 0
            ));
            if (!$insCuti) {
                debug_log("Gagal insert cuti_transaksi");
            }
        }

        echo json_encode([
            "success" => true,
            "message" => "Data absence berhasil disimpan!"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => $inputValid ?: "Gagal menyimpan data absence"
        ]);
    }
}

/**
 * Handle POST untuk ATTENDANCE (BARU)
 */
function handlePostAttendance($connSqlServer, $connMysql) {
    debug_log("=== HANDLE POST ATTENDANCE ===");
    
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    
    $nik = null;
    $plant = 'DEFAULT';
    $startdate = null;
    $absencestype = null;
    $keterangan = null;
    
    if (strpos($contentType, 'application/json') !== false) {
        $inputRaw = file_get_contents('php://input');
        $input = json_decode($inputRaw, true);
        
        if ($input) {
            $nik = $input['nik'] ?? null;
            $plant = $input['plant'] ?? 'DEFAULT';
            $startdate = $input['startdate'] ?? null;
            $absencestype = $input['absencestype'] ?? null;
            $keterangan = $input['keterangan'] ?? null;
        }
    } else {
        $nik = $_POST['nik'] ?? null;
        $plant = $_POST['plant'] ?? 'DEFAULT';
        $startdate = $_POST['startdate'] ?? null;
        $absencestype = $_POST['absencestype'] ?? null;
        $keterangan = $_POST['keterangan'] ?? null;
    }
    
    debug_log("Attendance data", [
        'nik' => $nik,
        'plant' => $plant,
        'startdate' => $startdate,
        'absencestype' => $absencestype,
        'keterangan' => $keterangan
    ]);
    
    // Validasi
    if (!$nik || !$startdate || !$absencestype || !$keterangan) {
        echo json_encode([
            "success" => false,
            "message" => "Semua field harus diisi"
        ]);
        return;
    }
    
    // Convert date
    $startdate = convertDateToSql($startdate);
    
    // Proses validasi dan insert
    $inputValid = inputValidasiAttendance($connSqlServer, $nik, $startdate, $absencestype, $plant, $keterangan);
    
    if ($inputValid == 'ok') {
        echo json_encode([
            "success" => true,
            "message" => "Data attendance berhasil disimpan!"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => $inputValid ?: "Gagal menyimpan data attendance"
        ]);
    }
}

/**
 * Function untuk validasi dan insert attendance
 */
function inputValidasiAttendance($connSqlServer, $nik, $startdate, $absencestype, $plant, $keterangan) {
    debug_log("=== START inputValidasiAttendance ===");
    
    sqlsrv_configure('WarningsReturnAsErrors', 0);
    
    // VALIDASI - TM50popupvalidasi
    $validSql = "{call spPAUploadAttendances (?, ?, ?, ?, ?, ?, ?, 'ADIT', 'SPV1', '0001', ?, '1', 'TM50popupvalidasi', '1')}";
    $validParams = array($nik, $startdate, $startdate, $absencestype, $keterangan, null, null, $plant);
    
    debug_log("Validation SP Query", $validSql);
    debug_log("Validation SP Params", $validParams);
    
    $validStmt = sqlsrv_prepare($connSqlServer, $validSql, $validParams);
    
    if ($validStmt === false) {
        $errors = sqlsrv_errors();
        debug_log("Validation SP Prepare Error", $errors);
        return "Error prepare validasi: " . print_r($errors, true);
    }
    
    $execResult = sqlsrv_execute($validStmt);
    
    if ($execResult === false) {
        $errors = sqlsrv_errors();
        debug_log("Validation SP Execute Error", $errors);
        return "Error execute validasi: " . print_r($errors, true);
    }
    
    // Baca hasil validasi
    $validResult = array();
    do {
        while ($row = sqlsrv_fetch_array($validStmt, SQLSRV_FETCH_ASSOC)) {
            $validResult[] = $row;
        }
    } while (sqlsrv_next_result($validStmt));
    
    sqlsrv_free_stmt($validStmt);
    debug_log("Validation SP Result", $validResult);
    
    // Jika validasi mengembalikan pesan error
    if (!empty($validResult)) {
        foreach ($validResult as $row) {
            if (isset($row['msg']) && !empty($row['msg']) && 
                $row['msg'] != 'Save Berhasil' && $row['msg'] != 'Update Berhasil') {
                debug_log("Validation returned error", $row['msg']);
                return $row['msg'];
            }
        }
    }
    
    // INSERT - InsertUpdateWeb
    $insertSql = "{call spPAUploadAttendances (?, ?, ?, ?, ?, ?, ?, 'WEB', 'SPV1', '0001', ?, '0', 'InsertUpdateWeb', '1')}";
    $insertParams = array($nik, $startdate, $startdate, $absencestype, $keterangan, null, null, $plant);
    
    debug_log("Insert SP Query", $insertSql);
    debug_log("Insert SP Params", $insertParams);
    
    $insertStmt = sqlsrv_prepare($connSqlServer, $insertSql, $insertParams);
    
    if ($insertStmt === false) {
        $errors = sqlsrv_errors();
        debug_log("Insert SP Prepare Error", $errors);
        return "Error prepare insert: " . print_r($errors, true);
    }
    
    $execResult = sqlsrv_execute($insertStmt);
    
    if ($execResult === false) {
        $errors = sqlsrv_errors();
        debug_log("Insert SP Execute Error", $errors);
        return "Error execute insert: " . print_r($errors, true);
    }
    
    // Baca hasil insert
    $insertResult = array();
    do {
        while ($row = sqlsrv_fetch_array($insertStmt, SQLSRV_FETCH_ASSOC)) {
            $insertResult[] = $row;
        }
    } while (sqlsrv_next_result($insertStmt));
    
    sqlsrv_free_stmt($insertStmt);
    debug_log("Insert SP Result", $insertResult);
    
    // Cek hasil
    if (!empty($insertResult)) {
        foreach ($insertResult as $row) {
            if (isset($row['msg'])) {
                $msg = $row['msg'];
                debug_log("Insert SP Message", $msg);
                
                if ($msg == 'Save Berhasil' || $msg == 'Update Berhasil') {
                    debug_log("Insert SUCCESS");
                    return 'ok';
                } else {
                    debug_log("Insert FAILED with message", $msg);
                    return $msg;
                }
            }
        }
    }
    
    sqlsrv_configure('WarningsReturnAsErrors', 1);
    debug_log("No result but no errors - assuming success");
    return 'ok';
}

// ========== FUNGSI-FUNGSI UMUM ==========

function convertDateToSql($date) {
    $parts = explode('/', $date);
    if (count($parts) == 3) {
        return $parts[2] . '-' . $parts[1] . '-' . $parts[0];
    }
    return date('Y-m-d', strtotime($date));
}

function getTipeDispenById($connSqlServer, $id) {
    $sql = "SELECT * FROM wDispensasiType WITH(NOLOCK) WHERE code = ?";
    $params = array($id);
    $stmt = sqlsrv_query($connSqlServer, $sql, $params);
    
    if (!$stmt) {
        debug_log("getTipeDispenById SQL Error", sqlsrv_errors());
        return array();
    }
    
    $data = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $data[] = $row;
    }
    sqlsrv_free_stmt($stmt);
    
    return $data;
}

/**
 * Ambil saldo carryover efektif dari MySQL (sisa - transaksi != -1)
 */
function getSaldoCarryover($connMysql, $nik, $tahunSumber) {
    if (!$connMysql) return null;

    $sql = "
        SELECT s.id, s.nama, s.tahun,
               (s.sisa_cuti - COALESCE(SUM(t.jumlah_hari), 0)) AS sisa_efektif
        FROM sisa_cuti_tahun_lalu s
        LEFT JOIN cuti_carryover_transaksi t
          ON t.nik = s.nik AND t.tahun_sumber = s.tahun AND t.status != -1
        WHERE s.nik = ? AND s.tahun = ? AND CURDATE() BETWEEN s.start_date AND s.end_date
        GROUP BY s.id
        HAVING sisa_efektif > 0
    ";

    $stmt = $connMysql->prepare($sql);
    if (!$stmt) return null;
    $stmt->bind_param('si', $nik, $tahunSumber);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Insert transaksi carryover (status=0 menunggu approve), mengurangi saldo efektif
 */
function insertCarryoverTransaksi($connMysql, $nik, $tahunSumber, $tglMulai, $tglSelesai, $jumlahHari) {
    if (!$connMysql) return false;

    $saldo = getSaldoCarryover($connMysql, $nik, $tahunSumber);
    if (!$saldo) return false;
    $nama = $saldo['nama'] ?? '';

    $sql = "
        INSERT INTO cuti_carryover_transaksi (nik, nama, tahun_sumber, tgl_mulai, tgl_selesai, jumlah_hari, status)
        VALUES (?, ?, ?, ?, ?, ?, 0)
    ";
    $stmt = $connMysql->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('ssissi', $nik, $nama, $tahunSumber, $tglMulai, $tglSelesai, $jumlahHari);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

/**
 * Ambil sisa cuti dari SQL Server (spPAValidasiCuti40).
 * Mengembalikan array result set dengan kolom PersonnelNo / SisaCuti.
 */
function getSisaCutiServer($connSqlServer, $nik, $plant, $tahun) {
    sqlsrv_configure("WarningsReturnAsErrors", 0);

    $sql = "exec spPAValidasiCuti40 ?, ?, ?, ?";
    $params = array('0001', $plant, $tahun, $nik);
    $stmt = sqlsrv_query($connSqlServer, $sql, $params);

    if ($stmt === false) {
        sqlsrv_configure("WarningsReturnAsErrors", 1);
        debug_log("getSisaCutiServer Error", sqlsrv_errors());
        return array();
    }

    $lastResultSet = array();
    do {
        $rows = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $rows[] = $row;
        }
        if (!empty($rows) && isset($rows[0]['PersonnelNo'])) {
            $lastResultSet = $rows;
        }
    } while (sqlsrv_next_result($stmt));

    sqlsrv_free_stmt($stmt);
    sqlsrv_configure("WarningsReturnAsErrors", 1);

    return $lastResultSet;
}

/**
 * Ambil nama karyawan dari PAPersonalData (SQL Server).
 * Dipakai sebagai fallback saat nama tidak tersedia dari SP / saldo carryover.
 */
function getNamaKaryawan($connSqlServer, $nik) {
    $sql = "SELECT TOP 1 FirstName FROM PAPersonalData WITH(NOLOCK) WHERE PersonnelNo = ? AND Status = 1";
    $stmt = sqlsrv_query($connSqlServer, $sql, array($nik));

    if ($stmt === false) {
        debug_log("getNamaKaryawan error", sqlsrv_errors());
        return '';
    }

    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);

    return ($row && isset($row['FirstName'])) ? trim((string)$row['FirstName']) : '';
}

/**
 * Simpan detail transaksi cuti ke MySQL (cuti_transaksi).
 * Dipakai untuk CUTI PRIBADI (1100) & CUTI KHUSUS (1300).
 */
function insertCutiTransaksi($connMysql, $data) {
    if (!$connMysql) return false;

    $sql = "
        INSERT INTO cuti_transaksi
            (nik, nama, absencetype, jenisdispen, tahun_sumber, tgl_mulai, tgl_selesai,
             jumlah_hari, sisa_cuti_awal, sisa_cuti_setelah_pengajuan,
             tanggal_masuk_kembali, pengganti_tugas, keterangan, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = $connMysql->prepare($sql);
    if (!$stmt) {
        debug_log("insertCutiTransaksi prepare error", $connMysql->error);
        return false;
    }

    $nik = $data['nik'];
    $nama = isset($data['nama']) ? $data['nama'] : null;
    $absencetype = $data['absencetype'];
    $jenisdispen = $data['jenisdispen'];
    $tahunSumber = $data['tahun_sumber'];
    $tglMulai = $data['tgl_mulai'];
    $tglSelesai = $data['tgl_selesai'];
    $jumlahHari = (int)$data['jumlah_hari'];
    $sisaAwal = (int)$data['sisa_cuti_awal'];
    $sisaSetelah = (int)$data['sisa_cuti_setelah_pengajuan'];
    $tglMasuk = $data['tanggal_masuk_kembali'];
    $pengganti = $data['pengganti_tugas'];
    $keterangan = $data['keterangan'];
    $status = (int)$data['status'];

    $stmt->bind_param(
        'ssssissiiisssi',
        $nik, $nama, $absencetype, $jenisdispen, $tahunSumber,
        $tglMulai, $tglSelesai, $jumlahHari, $sisaAwal, $sisaSetelah,
        $tglMasuk, $pengganti, $keterangan, $status
    );

    $ok = $stmt->execute();
    if (!$ok) {
        debug_log("insertCutiTransaksi execute error", $stmt->error);
    }
    $stmt->close();

    return $ok;
}

function inputValidasiAbsence($connSqlServer, $nik, $startdate, $enddate, $absencestype, $plant, $keterangan) {
    debug_log("=== START inputValidasiAbsence ===");
    
    sqlsrv_configure('WarningsReturnAsErrors', 0);
    
    $validSql = "{call spPAUploadAbsences (?, ?, ?, ?, ?, 'WEB', 'SPV1', '0001', ?, '1', 'TM50popupvalidasi', '1')}";
    $validParams = array($nik, $startdate, $enddate, $absencestype, $keterangan, $plant);
    
    $validStmt = sqlsrv_prepare($connSqlServer, $validSql, $validParams);
    
    if ($validStmt === false) {
        $errors = sqlsrv_errors();
        debug_log("Validation SP Prepare Error", $errors);
        return "Error prepare validasi: " . print_r($errors, true);
    }
    
    $execResult = sqlsrv_execute($validStmt);
    
    if ($execResult === false) {
        $errors = sqlsrv_errors();
        debug_log("Validation SP Execute Error", $errors);
        return "Error execute validasi: " . print_r($errors, true);
    }
    
    $validResult = array();
    do {
        while ($row = sqlsrv_fetch_array($validStmt, SQLSRV_FETCH_ASSOC)) {
            $validResult[] = $row;
        }
    } while (sqlsrv_next_result($validStmt));
    
    sqlsrv_free_stmt($validStmt);
    debug_log("Validation SP Result", $validResult);
    
    foreach ($validResult as $row) {
        if (isset($row['msg']) && !empty($row['msg']) && 
            $row['msg'] != 'Save Berhasil' && $row['msg'] != 'Update Berhasil') {
            debug_log("Validation returned error", $row['msg']);
            return $row['msg'];
        }
    }
    
    // Reset state lama (approval/reject/cancel) sebelum insert/update ulang,
    // agar pengajuan ulang pada tanggal yang sama dianggap baru (perlu approve ulang).
    $resetSql = "
        UPDATE PAAbsences
        SET approval = 0, approval2 = 0, approvalby = NULL, approval2by = NULL,
            approvaldate = NULL, approval2date = NULL, reason_cancel = NULL
        WHERE personnelno = ? AND validfrom = ?
    ";
    $resetStmt = sqlsrv_prepare($connSqlServer, $resetSql, array($nik, $startdate));
    if ($resetStmt !== false) {
        sqlsrv_execute($resetStmt);
        sqlsrv_free_stmt($resetStmt);
    }

    $insertSql = "{call spPAUploadAbsences (?, ?, ?, ?, ?, 'WEB', 'SPV1', '0001', ?, '0', 'InsertUpdateWeb', '1')}";
    $insertParams = array($nik, $startdate, $enddate, $absencestype, $keterangan, $plant);
    
    $insertStmt = sqlsrv_prepare($connSqlServer, $insertSql, $insertParams);
    
    if ($insertStmt === false) {
        $errors = sqlsrv_errors();
        debug_log("Insert SP Prepare Error", $errors);
        return "Error prepare insert: " . print_r($errors, true);
    }
    
    $execResult = sqlsrv_execute($insertStmt);
    
    if ($execResult === false) {
        $errors = sqlsrv_errors();
        debug_log("Insert SP Execute Error", $errors);
        return "Error execute insert: " . print_r($errors, true);
    }
    
    $insertResult = array();
    do {
        while ($row = sqlsrv_fetch_array($insertStmt, SQLSRV_FETCH_ASSOC)) {
            $insertResult[] = $row;
        }
    } while (sqlsrv_next_result($insertStmt));
    
    sqlsrv_free_stmt($insertStmt);
    debug_log("Insert SP Result", $insertResult);
    
    foreach ($insertResult as $row) {
        if (isset($row['msg'])) {
            $msg = $row['msg'];
            debug_log("Insert SP Message", $msg);
            
            if ($msg == 'Save Berhasil' || $msg == 'Update Berhasil') {
                debug_log("Insert SUCCESS");
                return 'ok';
            } else {
                debug_log("Insert FAILED with message", $msg);
                return $msg;
            }
        }
    }
    
    sqlsrv_configure('WarningsReturnAsErrors', 1);
    return 'ok';
}

function updateUpload($connSqlServer, $nik, $startdate, $enddate, $filename) {
    debug_log("updateUpload called with", [
        'nik' => $nik,
        'startdate' => $startdate,
        'enddate' => $enddate,
        'filename' => $filename
    ]);
    
    $sql = "UPDATE paabsences SET fileupload = ? 
            WHERE personnelno = ? AND convert(varchar(10), validfrom, 121) = ? AND convert(varchar(10), enddate, 121) = ?";
    
    $params = array($filename, $nik, $startdate, $enddate);
    $stmt = sqlsrv_query($connSqlServer, $sql, $params);
    
    if (!$stmt) {
        $errors = sqlsrv_errors();
        debug_log("updateUpload Error", $errors);
        return false;
    }
    
    $rowsAffected = sqlsrv_rows_affected($stmt);
    debug_log("updateUpload rows affected", $rowsAffected);
    
    sqlsrv_free_stmt($stmt);
    return true;
}

// Tutup koneksi
sqlsrv_close($connSqlServer);
$connMysql->close();
?>