<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header('Content-Type: application/json');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ===== KONEKSI KE SQL SERVER (dbHRDprd) =====
// $serverName = "192.168.80.236"; // LIVE
// ===== PILIH KONEKSI: organik / outsourcing =====
$input = $input ?? (json_decode(file_get_contents('php://input'), true) ?: []);
$connection = $_GET['connection'] ?? ($input['connection'] ?? ($_POST['connection'] ?? 'organik'));
$connection = (strtolower(trim((string)$connection)) === 'outsourcing') ? 'outsourcing' : 'organik';

$serverMap = [
    'organik' => [
        'host' => '192.168.80.236',
        'user' => '',
        'pass' => '',
    ],
    'outsourcing' => [
        'host' => '192.168.80.237',
        'user' => '',
        'pass' => '',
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
    "MultipleActiveResultSets" => true
);

$connSqlServer = sqlsrv_connect($serverName, $connectionOptions);

if (!$connSqlServer) {
    echo json_encode([
        "success" => false,
        "message" => "Koneksi ke SQL Server gagal",
        "error" => sqlsrv_errors()
    ]);
    exit;
}

// ===== KONEKSI KE MYSQL (hris_kobin) =====
$host = "srv107.niagahoster.com";
$username = "";
$password = "";
$database = "";

$connMysql = new mysqli($host, $username, $password, $database);

if ($connMysql->connect_error) {
    echo json_encode([
        "success" => false,
        "message" => "Koneksi ke MySQL gagal: " . $connMysql->connect_error
    ]);
    sqlsrv_close($connSqlServer);
    exit;
}

$connMysql->set_charset("utf8");

// Handle POST request untuk cancel
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleCancel($connSqlServer, $connMysql);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Method tidak diizinkan"
    ]);
}

sqlsrv_close($connSqlServer);
$connMysql->close();

/**
 * Handle cancel request
 */
function handleCancel($connSqlServer, $connMysql = null) {
    // Ambil data dari POST
    $nik = isset($_POST['nik']) ? $_POST['nik'] : null;
    $startdate = isset($_POST['startdate']) ? $_POST['startdate'] : null;
    $enddate = isset($_POST['enddate']) ? $_POST['enddate'] : null;
    $reason = isset($_POST['reason']) ? $_POST['reason'] : '';
    
    // Validasi input
    if (!$nik || !$startdate || !$enddate) {
        echo json_encode([
            "success" => false,
            "message" => "Parameter tidak lengkap"
        ]);
        return;
    }
    
    // Konversi format tanggal dari dd/mm/yyyy ke format yang bisa diproses SQL Server
    $sd = convertDateToSQL($startdate);
    $ed = convertDateToSQL($enddate);
    
    if (!$sd || !$ed) {
        echo json_encode([
            "success" => false,
            "message" => "Format tanggal tidak valid"
        ]);
        return;
    }
    
    // Eksekusi cancel
    $result = cancelRecord($connSqlServer, $nik, $sd, $ed, $reason);

    // Sinkronisasi status transaksi cuti (MySQL) bila cancel berhasil
    if (!empty($result['success']) && $connMysql) {
        markCutiTransaksiCancel($connMysql, $nik, $sd, $ed, $reason);
    }
    
    echo json_encode($result);
}

/**
 * Tandai transaksi cuti di MySQL sebagai cancel (status = -2).
 */
function markCutiTransaksiCancel($connMysql, $nik, $startdate, $enddate, $reason = '') {
    $tglMulai   = substr((string)$startdate, 0, 10);
    $tglSelesai = substr((string)$enddate, 0, 10);

    $sql = "
        UPDATE cuti_transaksi
        SET status = -2, alasan_ditolak = ?
        WHERE nik = ? AND tgl_mulai = ? AND tgl_selesai = ? AND status = 0
        ORDER BY id DESC LIMIT 1
    ";
    $stmt = $connMysql->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('ssss', $reason, $nik, $tglMulai, $tglSelesai);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

/**
 * Konversi tanggal dari dd/mm/yyyy ke format Y-m-d
 */
function convertDateToSQL($dateStr) {
    // Jika kosong
    if (empty($dateStr)) return null;
    
    // Hapus spasi berlebih
    $dateStr = trim($dateStr);
    
    // Coba parse dengan strtotime untuk berbagai format
    $timestamp = strtotime($dateStr);
    if ($timestamp !== false) {
        return date('Y-m-d H:i:s', $timestamp);
    }
    
    // Handle format "18 Mar 2026" manual
    $months = [
        'Jan' => '01', 'Feb' => '02', 'Mar' => '03', 'Apr' => '04',
        'May' => '05', 'Jun' => '06', 'Jul' => '07', 'Aug' => '08',
        'Sep' => '09', 'Oct' => '10', 'Nov' => '11', 'Dec' => '12'
    ];
    
    $parts = explode(' ', $dateStr);
    if (count($parts) === 3) {
        $day = str_pad($parts[0], 2, '0', STR_PAD_LEFT);
        $month = isset($months[$parts[1]]) ? $months[$parts[1]] : '';
        $year = $parts[2];
        
        if (!empty($month)) {
            return $year . '-' . $month . '-' . $day . ' 00:00:00.000';
        }
    }
    
    // Jika sudah format YYYY-MM-DD
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
        return $dateStr . ' 00:00:00.000';
    }
    
    // Return as is jika tidak bisa diparse
    return $dateStr;
}

function cancelRecord($connSqlServer, $nik, $sd, $ed, $reason) {
    // Escape string
    $nik = str_replace("'", "''", $nik);
    $reason = str_replace("'", "''", $reason);
    
    // Pastikan format tanggal lengkap
    $sd = convertDateToSQL($sd);
    $ed = convertDateToSQL($ed);
    
    // Log untuk debug
    error_log("Cancel - NIK: $nik, Start: $sd, End: $ed, Reason: $reason");
    
    // QUERY UPDATE SEDERHANA - LANGSUNG UPDATE TANPA DECLARE
    $sql = "
        UPDATE PAAbsences 
        SET status = NULL, reason_cancel = '$reason'
        WHERE personnelno = '$nik' 
        AND validfrom = '$sd'
        AND enddate = '$ed'
    ";
    
    error_log("Update Query: " . $sql);
    
    $stmt = sqlsrv_query($connSqlServer, $sql);
    
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        error_log("SQL Error: " . print_r($errors, true));
        return [
            "success" => false,
            "message" => "Gagal cancel data",
            "error" => $errors
        ];
    }
    
    $rowsAffected = sqlsrv_rows_affected($stmt);
    sqlsrv_free_stmt($stmt);
    
    error_log("Rows affected: " . $rowsAffected);
    
    if ($rowsAffected > 0) {
        return [
            "success" => true,
            "message" => "Pengajuan berhasil di Cancel",
            "rows_affected" => $rowsAffected
        ];
    } else {
        // Coba di PAAttendances
        $sql2 = "
            UPDATE PAAttendances 
            SET status = NULL, reason_cancel = '$reason'
            WHERE personnelno = '$nik' 
            AND validfrom = '$sd'
            AND enddate = '$ed'
        ";
        
        $stmt2 = sqlsrv_query($connSqlServer, $sql2);
        
        if ($stmt2 === false) {
            $errors = sqlsrv_errors();
            error_log("SQL Error Attendances: " . print_r($errors, true));
            return [
                "success" => false,
                "message" => "Gagal cancel data di attendances",
                "error" => $errors
            ];
        }
        
        $rowsAffected2 = sqlsrv_rows_affected($stmt2);
        sqlsrv_free_stmt($stmt2);
        
        error_log("Rows affected attendances: " . $rowsAffected2);
        
        if ($rowsAffected2 > 0) {
            return [
                "success" => true,
                "message" => "Pengajuan berhasil di Cancel (dari attendances)",
                "rows_affected" => $rowsAffected2
            ];
        }
        
        return [
            "success" => false,
            "message" => "Data tidak ditemukan atau sudah di-cancel sebelumnya"
        ];
    }
}
?>