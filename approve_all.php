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

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari POST
    $bulk_data = isset($_POST['bulk_data']) ? $_POST['bulk_data'] : '';
    $atasan = isset($_POST['atasan']) ? $_POST['atasan'] : '';
    
    if (empty($bulk_data) || empty($atasan)) {
        echo json_encode([
            "success" => false,
            "message" => "Parameter tidak lengkap"
        ]);
        exit;
    }
    
    // Decode JSON data
    $items = json_decode($bulk_data, true);
    if (!is_array($items)) {
        echo json_encode([
            "success" => false,
            "message" => "Format data tidak valid"
        ]);
        exit;
    }
    
    // Ambil periode aktif (fallback aman, selalu 6 digit YYYYMM)
    $periode = resolvePeriodeAktif($connSqlServer);
    
    $successCount = 0;
    $failedItems = [];
    
    // Proses setiap item
    foreach ($items as $index => $item) {
        $personnelno = isset($item['nik']) ? $item['nik'] : '';
        $startdate = isset($item['start_date']) ? $item['start_date'] : '';
        $enddate = isset($item['end_date']) ? $item['end_date'] : '';
        $tipe = isset($item['tipe']) ? $item['tipe'] : '';
        $keterangan = isset($item['keterangan']) ? $item['keterangan'] : '';
        $isapprove = isset($item['isapprove']) ? $item['isapprove'] : 1;
        
        if (empty($personnelno) || empty($startdate) || empty($enddate)) {
            $failedItems[] = "Item ke-" . ($index + 1) . ": Data tidak lengkap";
            continue;
        }

        // Normalisasi format tanggal agar tidak memicu error 241 di SQL Server
        $startdateNorm = normalizeSqlDateTime($startdate);
        $enddateNorm   = normalizeSqlDateTime($enddate);
        if ($startdateNorm === null || $enddateNorm === null) {
            $failedItems[] = "Item ke-" . ($index + 1) . " (" . $personnelno . "): format tanggal tidak valid";
            continue;
        }
        $startdate = $startdateNorm;
        $enddate   = $enddateNorm;
        
        $result = updateApproval($connSqlServer, $personnelno, $atasan, $startdate, $enddate, $periode, $isapprove, '', $tipe);
        
        if ($result) {
            $successCount++;
            // Kirim email jika approve
            if ($isapprove == 1) {
                sendApprovalEmail($personnelno, $tipe, $startdate, $enddate);
            }
        } else {
            $failedItems[] = $personnelno;
        }
    }
    
    if ($successCount > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Berhasil approve $successCount dari " . count($items) . " data",
            "data" => [
                "success_count" => $successCount,
                "total" => count($items),
                "failed_items" => $failedItems
            ]
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Gagal memproses semua data",
            "data" => [
                "failed_items" => $failedItems
            ]
        ]);
    }
} else {
    echo json_encode([
        "success" => false,
        "message" => "Method tidak diizinkan"
    ]);
}

sqlsrv_close($connSqlServer);
$connMysql->close();

// Include functions from update_approval.php
function updateApproval($connSqlServer, $bawahan, $atasan, $startdate, $enddate, $periode, $isapprove, $reason = '', $tipe = '') {
    global $connMysql;

    // Sama dengan function di update_approval.php
    $sql = "
        SET NOCOUNT ON;
        DECLARE @bawahan VARCHAR(10), @atasan VARCHAR(10), @absence BIT, @attendance BIT, 
                @approve1 BIT, @approve2 BIT, @startdate DATETIME, @enddate DATETIME, 
                @periode VARCHAR(6), @tipe CHAR(4), @isapprove INT, @reason VARCHAR(300)
        
        SET @atasan = ?
        SET @bawahan = ?
        SET @startdate = ?
        SET @enddate = ?
        SET @periode = ?
        SET @isapprove = ?
        SET @reason = ?
        SET @tipe = ?
        
        -- Cek di PAAbsences
        SELECT @absence = COUNT(1) FROM PAAbsences 
        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate AND status = 1
        
        IF @absence = 1
        BEGIN
            SELECT @tipe = AbsenceType FROM PAAbsences 
            WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
            
            -- Cuti Tahunan
            IF @tipe = '1100'
            BEGIN
                EXEC spCheckApprovalSIK @bawahan, @atasan, @tipe, 1
                SELECT @approve1 = COUNT(1) FROM ##check_approvalsik WHERE approval_ke = 1 AND nik_approve = @atasan
                
                IF @approve1 = 1
                BEGIN
                    IF @isapprove = 1
                    BEGIN
                        UPDATE PAAbsences SET Approval = 1, ApprovalBy = @atasan, ApprovalDate = GETDATE() 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                    END
                    IF @isapprove = 0
                    BEGIN
                        UPDATE PAAbsences SET status = 0, reason_cancel = @reason, Approval = 0, 
                            ApprovalBy = NULL, ApprovalDate = NULL 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                    END
                END
                
                EXEC spCheckApprovalSIK @bawahan, @atasan, @tipe, 2
                SELECT @approve2 = COUNT(1) FROM ##check_approvalsik WHERE approval_ke = 2 AND nik_approve = @atasan
                
                IF @approve2 = 1
                BEGIN
                    IF @isapprove = 1
                    BEGIN
                        UPDATE PAAbsences SET Approval2 = 1, Approval2By = @atasan, Approval2Date = GETDATE() 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                        IF @periode LIKE '[0-9][0-9][0-9][0-9][0-9][0-9]' EXEC spTMCreatePersonnelv2 @bawahan, @periode, 'VEL', 'step6', '0', '1'
                    END
                    IF @isapprove = 0
                    BEGIN
                        UPDATE PAAbsences SET status = 0, reason_cancel = @reason, Approval2 = 0, 
                            Approval2By = NULL, Approval2Date = NULL 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                    END
                END
            END
            
            -- Sakit & Cuti Khusus
            IF @tipe IN ('1200', '1300')
            BEGIN
                EXEC spCheckApprovalSIK @bawahan, @atasan, @tipe, 1
                SELECT @approve1 = COUNT(1) FROM ##check_approvalsik WHERE approval_ke = 1 AND nik_approve = @atasan
                
                IF @approve1 = 1
                BEGIN
                    IF @isapprove = 1
                    BEGIN
                        UPDATE PAAbsences SET Approval = 1, ApprovalBy = @atasan, ApprovalDate = GETDATE() 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                    END
                    IF @isapprove = 0
                    BEGIN
                        UPDATE PAAbsences SET status = 0, reason_cancel = @reason, Approval = 0, 
                            ApprovalBy = NULL, ApprovalDate = NULL 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                    END
                END
                
                EXEC spCheckApprovalSIK @bawahan, @atasan, @tipe, 2
                SELECT @approve2 = COUNT(1) FROM ##check_approvalsik WHERE approval_ke = 2 AND nik_approve = @atasan
                
                IF @approve2 = 1
                BEGIN
                    IF @isapprove = 1
                    BEGIN
                        UPDATE PAAbsences SET Approval2 = 1, Approval2By = @atasan, Approval2Date = GETDATE() 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                        IF @periode LIKE '[0-9][0-9][0-9][0-9][0-9][0-9]' EXEC spTMCreatePersonnelv2 @bawahan, @periode, 'VEL', 'step6', '0', '1'
                    END
                    IF @isapprove = 0
                    BEGIN
                        UPDATE PAAbsences SET status = 0, reason_cancel = @reason, Approval2 = 0, 
                            Approval2By = NULL, Approval2Date = NULL 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                    END
                END
            END
            
            -- Dinas Luar
            IF @tipe = '1400' OR @tipe = '5200'
            BEGIN
                EXEC spCheckApprovalSIK @bawahan, @atasan, @tipe, 1
                SELECT @approve1 = COUNT(1) FROM ##check_approvalsik WHERE approval_ke = 1 AND nik_approve = @atasan
                
                IF @approve1 = 1
                BEGIN
                    IF @isapprove = 1
                    BEGIN
                        UPDATE PAAbsences SET Approval = 1, ApprovalBy = @atasan, ApprovalDate = GETDATE(),
                            Approval2 = 1, Approval2By = @atasan, Approval2Date = GETDATE() 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                        IF @periode LIKE '[0-9][0-9][0-9][0-9][0-9][0-9]' EXEC spTMCreatePersonnelv2 @bawahan, @periode, 'VEL', 'step6', '0', '1'
                    END
                    IF @isapprove = 0
                    BEGIN
                        UPDATE PAAbsences SET status = 0, reason_cancel = @reason, Approval = 0, 
                            ApprovalBy = NULL, ApprovalDate = NULL,
                            Approval2 = 0, Approval2By = NULL, Approval2Date = NULL 
                        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                    END
                END
            END
        END
        
        -- Cek di PAAttendances
        SELECT @attendance = COUNT(1) FROM PAAttendances 
        WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate AND status = 1
        
        IF @attendance = 1
        BEGIN
            SELECT @tipe = AbsenceType FROM PAAttendances 
            WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
            
            EXEC spCheckApprovalSIK @bawahan, @atasan, @tipe, 1
            SELECT @approve1 = COUNT(1) FROM ##check_approvalsik WHERE approval_ke = 1 AND nik_approve = @atasan
            
            IF @approve1 = 1
            BEGIN
                IF @isapprove = 1
                BEGIN
                    UPDATE PAAttendances SET Approval = 1, ApprovalBy = @atasan, ApprovalDate = GETDATE() 
                    WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                    IF @periode LIKE '[0-9][0-9][0-9][0-9][0-9][0-9]' EXEC spTMCreatePersonnelv2 @bawahan, @periode, 'VEL', 'step6', '0', '1'
                END
                IF @isapprove = 0
                BEGIN
                    UPDATE PAAttendances SET status = 0, reason_cancel = @reason, Approval = 0, 
                        ApprovalBy = NULL, ApprovalDate = NULL 
                    WHERE PersonnelNo = @bawahan AND ValidFrom = @startdate AND EndDate = @enddate
                END
            END
        END
        
        SELECT 1 as success
    ";
    
    $params = array($atasan, $bawahan, $startdate, $enddate, $periode, $isapprove, $reason, $tipe);
    $stmt = sqlsrv_query($connSqlServer, $sql, $params);
    
    if ($stmt) {
        sqlsrv_free_stmt($stmt);

        // Sinkronisasi status transaksi carryover (MySQL) untuk cuti khusus (1300)
        if ((int)$tipe === 1300) {
            $carryStatus = getCarryoverStatus($connSqlServer, $bawahan, $startdate, $enddate);
            if ($carryStatus !== null) {
                updateCarryoverStatus($connMysql, $bawahan, $startdate, $enddate, $carryStatus, $reason);
            }
        }

        // Sinkronisasi status transaksi cuti (MySQL cuti_transaksi) untuk 1100 & 1300
        if (in_array((string)$tipe, array('1100', '1300'), true)) {
            $cutiStatus = getCutiTransaksiStatus($connSqlServer, $bawahan, $startdate, $enddate);
            if ($cutiStatus !== null) {
                updateCutiTransaksiStatus($connMysql, $bawahan, $startdate, $enddate, $cutiStatus, $reason);
            }
        }

        return true;
    } else {
        error_log(print_r(sqlsrv_errors(), true));
        return false;
    }
}

/**
 * Ambil status carryover dari state aktual PAAbsences (SQL Server).
 * - status=0 (reject)                          -> -1
 * - Approval=1 dan Approval2=1 (approve penuh) -> 1
 * - selain itu (masih pending apv2)            -> null (jangan ubah)
 */
function getCarryoverStatus($connSqlServer, $nik, $startdate, $enddate) {
    $sql = "
        SELECT status, Approval, Approval2 FROM PAAbsences WITH(NOLOCK)
        WHERE PersonnelNo = ? AND ValidFrom = ? AND EndDate = ?
    ";
    $stmt = sqlsrv_query($connSqlServer, $sql, array($nik, $startdate, $enddate));
    if (!$stmt) return null;

    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);

    if (!$row) return null;

    if ((int)$row['status'] === 0) return -1;
    if ((int)$row['Approval'] === 1 && (int)$row['Approval2'] === 1) return 1;
    return null;
}

/**
 * Konversi tanggal dd/mm/yyyy atau Y-m-d jadi YYYY-MM-DD
 */
function convertDateToSql($date) {
    if (!$date) return '';
    $parts = explode('/', trim($date));
    if (count($parts) == 3) {
        return $parts[2] . '-' . $parts[1] . '-' . $parts[0];
    }
    return date('Y-m-d', strtotime($date));
}

/**
 * Update status transaksi carryover di MySQL.
 * $status: 1 (approve penuh), -1 (reject)
 */
function updateCarryoverStatus($connMysql, $nik, $startdate, $enddate, $status, $reason = '') {
    if (!$connMysql) return false;

    $tglMulai   = convertDateToSql($startdate);
    $tglSelesai = convertDateToSql($enddate);
    $status     = (int)$status;

    $sql = "
        UPDATE cuti_carryover_transaksi
        SET status = ?, alasan_ditolak = ?
        WHERE nik = ? AND tgl_mulai = ? AND tgl_selesai = ? AND status = 0
        ORDER BY id DESC LIMIT 1
    ";
    $stmt = $connMysql->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('issss', $status, $reason, $nik, $tglMulai, $tglSelesai);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

/**
 * Ambil status aktual PAAbsences untuk transaksi cuti (MySQL cuti_transaksi).
 * - status=0 (reject)                         -> -1
 * - Approval=1 dan Approval2=1 (approve penuh) -> 1
 * - selain itu                                 -> null (jangan ubah)
 */
function getCutiTransaksiStatus($connSqlServer, $nik, $startdate, $enddate) {
    $sql = "
        SELECT status, Approval, Approval2 FROM PAAbsences WITH(NOLOCK)
        WHERE PersonnelNo = ? AND ValidFrom = ? AND EndDate = ?
    ";
    $stmt = sqlsrv_query($connSqlServer, $sql, array($nik, $startdate, $enddate));
    if (!$stmt) return null;

    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);

    if (!$row) return null;

    if ((int)$row['status'] === 0) return -1;
    if ((int)$row['Approval'] === 1 && (int)$row['Approval2'] === 1) return 1;
    return null;
}

/**
 * Update status transaksi cuti di MySQL cuti_transaksi.
 */
function updateCutiTransaksiStatus($connMysql, $nik, $startdate, $enddate, $status, $reason = '') {
    if (!$connMysql) return false;

    $tglMulai   = convertDateToSql($startdate);
    $tglSelesai = convertDateToSql($enddate);
    $status     = (int)$status;

    $sql = "
        UPDATE cuti_transaksi
        SET status = ?, alasan_ditolak = ?
        WHERE nik = ? AND tgl_mulai = ? AND tgl_selesai = ? AND status = 0
        ORDER BY id DESC LIMIT 1
    ";
    $stmt = $connMysql->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('issss', $status, $reason, $nik, $tglMulai, $tglSelesai);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

/**
 * Normalisasi input tanggal menjadi format SQL Server 'Y-m-d H:i:s'.
 * Menerima: 'Y-m-d H:i:s', 'Y-m-d', 'd/m/Y', 'd/m/Y H:i:s', atau DateTime.
 * Mengembalikan null jika format tidak valid.
 */
function normalizeSqlDateTime($value) {
    if ($value === null || $value === '') return null;
    if ($value instanceof DateTimeInterface) return $value->format('Y-m-d H:i:s');

    $value = trim((string)$value);
    if ($value === '') return null;

    // Format ISO: YYYY-MM-DD atau YYYY-MM-DD HH:MM[:SS]
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?(?:\.\d+)?)?$/', $value, $m)) {
        $y = (int)$m[1]; $mo = (int)$m[2]; $d = (int)$m[3];
        if (!checkdate($mo, $d, $y)) return null;
        $h  = (isset($m[4]) && $m[4] !== '') ? (int)$m[4] : 0;
        $mi = (isset($m[5]) && $m[5] !== '') ? (int)$m[5] : 0;
        $s  = (isset($m[6]) && $m[6] !== '') ? (int)$m[6] : 0;
        if ($h > 23 || $mi > 59 || $s > 59) return null;
        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $y, $mo, $d, $h, $mi, $s);
    }

    // Format lokal: DD/MM/YYYY atau DD/MM/YYYY HH:MM[:SS]
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?)?$/', $value, $m)) {
        $d = (int)$m[1]; $mo = (int)$m[2]; $y = (int)$m[3];
        if (!checkdate($mo, $d, $y)) return null;
        $h  = (isset($m[4]) && $m[4] !== '') ? (int)$m[4] : 0;
        $mi = (isset($m[5]) && $m[5] !== '') ? (int)$m[5] : 0;
        $s  = (isset($m[6]) && $m[6] !== '') ? (int)$m[6] : 0;
        if ($h > 23 || $mi > 59 || $s > 59) return null;
        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $y, $mo, $d, $h, $mi, $s);
    }

    $ts = strtotime($value);
    if ($ts === false) return null;
    return date('Y-m-d H:i:s', $ts);
}

/**
 * Normalisasi nilai periode (DateTime / 'YYYYMM' / tanggal) menjadi 'YYYYMM'.
 * Mengembalikan null jika tidak bisa dibaca.
 */
function normalizePeriodeValue($value) {
    if ($value === null) return null;
    if ($value instanceof DateTimeInterface) return $value->format('Ym');

    $value = trim((string)$value);
    if ($value === '') return null;
    if (preg_match('/^\d{6}$/', $value)) return $value;

    $ts = strtotime($value);
    if ($ts === false) return null;
    return date('Ym', $ts);
}

/**
 * Ambil periode aktif untuk dipakai spTMCreatePersonnelv2 (wajib 6 digit YYYYMM).
 * Urutan: cutoff aktif -> field Periode -> field ed -> field vf -> cutoff terakhir -> bulan berjalan.
 */
function resolvePeriodeAktif($connSqlServer, $comp = '0001') {
    $rows = getPeriodeNow($connSqlServer, $comp);

    if (empty($rows)) {
        // Fallback: cutoff terakhir yang sudah mulai (vf <= hari ini)
        $sql = "
            SELECT TOP 1 a.*, b.Comp, b.vf, b.ed
            FROM TMCutoffmst a
            LEFT JOIN TMCutoffdtl b ON a.CGroup = b.CGroup
            WHERE b.Comp = ? AND CONVERT(VARCHAR(8), vf, 112) <= CONVERT(VARCHAR(8), GETDATE(), 112)
            ORDER BY b.vf DESC
        ";
        $stmt = sqlsrv_query($connSqlServer, $sql, array($comp));
        if ($stmt) {
            $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
            sqlsrv_free_stmt($stmt);
            if ($row) {
                $rows = array($row);
            }
        }
    }

    foreach ($rows as $row) {
        $periode = normalizePeriodeValue(isset($row['Periode']) ? $row['Periode'] : null);
        if ($periode !== null) return $periode;

        foreach (array('ed', 'ED', 'vf', 'VF') as $key) {
            if (isset($row[$key]) && $row[$key] !== null && $row[$key] !== '') {
                $periode = normalizePeriodeValue($row[$key]);
                if ($periode !== null) return $periode;
            }
        }
    }

    return date('Ym');
}

function getPeriodeNow($connSqlServer, $comp = '0001') {
    $sql = "
        SELECT * FROM TMCutoffmst a
        LEFT JOIN TMCutoffdtl b ON a.CGroup = b.CGroup
        WHERE b.Comp = ? AND CONVERT(VARCHAR(8), vf, 112) <= CONVERT(VARCHAR(8), GETDATE(), 112)
        AND CONVERT(VARCHAR(8), ed, 112) >= CONVERT(VARCHAR(8), GETDATE(), 112)
    ";
    
    $stmt = sqlsrv_query($connSqlServer, $sql, array($comp));
    
    $data = array();
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $formattedRow = [];
            foreach ($row as $key => $value) {
                if ($value instanceof DateTime) {
                    $formattedRow[$key] = $value->format('Y-m-d H:i:s');
                    if ($key == 'Periode') {
                        $formattedRow['Periode'] = $value->format('Ym');
                    }
                } else {
                    $formattedRow[$key] = $value;
                }
            }
            $data[] = $formattedRow;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    return $data;
}
function sendApprovalEmail($nik, $tipe, $startdate, $enddate) {
    // Implementasi kirim email sesuai kebutuhan
    return true;
}
?>