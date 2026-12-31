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

// Ambil parameter dari request
$method = $_SERVER['REQUEST_METHOD'];
$nik = isset($_GET['nik']) ? $_GET['nik'] : '';
$plant = isset($_GET['plant']) ? $_GET['plant'] : 'DEFAULT';

if (empty($nik)) {
    echo json_encode([
        "success" => false,
        "message" => "Parameter NIK diperlukan"
    ]);
    exit;
}

// Ambil data approval dengan debug
$result = getApprovalDataWithDebug($connSqlServer, $nik);

echo json_encode($result);

sqlsrv_close($connSqlServer);
$connMysql->close();

/**
 * Function to get approval data with debug info
 */
function getApprovalDataWithDebug($connSqlServer, $nik) {
    global $connMysql;

    $debug = [];
    
    // 1. Cek data di PAAbsences untuk NIK tertentu
    $sqlCheckData = "
        SELECT 
            a.PersonnelNo,
            a.AbsenceType,
            CASE 
                WHEN a.AbsenceType='1200' THEN 'SAKIT'
                WHEN a.AbsenceType='1300' THEN 'CUTI KHUSUS'
                ELSE t.nama
            END as tipe,
            a.ValidFrom,
            a.EndDate,
            a.approval,
            a.approval2,
            a.status,
            a.Crtd,
            a.ShortText
        FROM PAAbsences a
        LEFT JOIN PAAbsencesType t ON a.AbsenceType = t.Code
        WHERE a.PersonnelNo = ?
        ORDER BY a.Crtd DESC
    ";
    
    $params = array($nik);
    $stmt = sqlsrv_query($connSqlServer, $sqlCheckData, $params);
    
    $dataBawahan = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $dataBawahan[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    $debug['data_bawahan'] = [
        'nik' => $nik,
        'total' => count($dataBawahan),
        'records' => $dataBawahan
    ];
    
    // 2. Cek struktur organisasi approver
    $sqlApprover = "
        SELECT 
            PersonnelNo,
            Plant,
            Division,
            Section,
            SubSection,
            Position,
            Status
        FROM PAOrgAssignment10 
        WHERE PersonnelNo = ? AND Status = 1
    ";
    
    $stmt = sqlsrv_query($connSqlServer, $sqlApprover, array($nik));
    
    $orgApprover = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $orgApprover[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    $debug['struktur_approver'] = $orgApprover;
    
    // 3. Test fungsi fcCheckApprovalSIK untuk data yang ada
    $testResults = [];
    foreach ($dataBawahan as $record) {
        if ($record['status'] == 1) { // Hanya yang status aktif
            $testApproval1 = testCheckApprovalSIK($connSqlServer, $record['PersonnelNo'], $nik, $record['AbsenceType'], 1);
            $testApproval2 = testCheckApprovalSIK($connSqlServer, $record['PersonnelNo'], $nik, $record['AbsenceType'], 2);
            
            $testResults[] = [
                'bawahan' => $record['PersonnelNo'],
                'tipe' => $record['tipe'],
                'approval_1' => $testApproval1,
                'approval_2' => $testApproval2,
                'current_approval' => $record['approval'],
                'current_approval2' => $record['approval2']
            ];
        }
    }
    
    $debug['test_check_approval_sik'] = $testResults;
    
    // 4. Jalankan query utama dengan parameter yang sama
    $sqlMain = "
        SET NOCOUNT ON;
        DECLARE @nik VARCHAR(10) = ?;
        
        -- Ambil data dari PAAbsences
        SELECT 
            d.firstname,
            b.personnelno,
            sd = b.validfrom,
            ed = b.enddate,
            tipe = CASE 
                WHEN b.AbsenceType = '1200' THEN 'SAKIT' 
                WHEN b.AbsenceType = '1300' THEN 'CUTI KHUSUS' 
                ELSE c.nama 
            END,
            crtd = CONVERT(VARCHAR(11), b.crtd, 106),
            validfrom = CONVERT(VARCHAR(11), b.validfrom, 106),
            enddate = CONVERT(VARCHAR(11), b.EndDate, 106),
            timeoff = DATEDIFF(DAY, b.ValidFrom, b.EndDate) + 1,
            fileupload = ISNULL(b.fileupload, ''),
            b.status,
            approval = ISNULL(b.approval, 0),
            approval2 = ISNULL(b.approval2, 0),
            b.ShortText as keterangan,
            b.AbsenceType as kode_tipe,
            'ABSENCE' as sumber_data,
            b.Crtd as created_date,
            -- Tambahkan info section untuk debug
            jbt_apv.section as approver_section,
            dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 1) as check_approval_1,
            dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 2) as check_approval_2
        FROM PAAbsences b
        LEFT JOIN PAPersonalData d ON b.PersonnelNo = d.PersonnelNo AND d.Status = 1
        LEFT JOIN PAOrgAssignment10 jbt ON jbt.PersonnelNo = d.PersonnelNo AND jbt.Status = 1
        LEFT JOIN PAAbsencesType c ON b.AbsenceType = c.Code
        LEFT JOIN PAOrgAssignment10 jbt_apv ON jbt_apv.PersonnelNo = @nik AND jbt_apv.Status = 1
        WHERE 1=1
        AND CONVERT(VARCHAR(8), b.crtd, 112) >= '20220317'
        ORDER BY b.crtd DESC
    ";
    
    $stmt = sqlsrv_query($connSqlServer, $sqlMain, array($nik));
    
    $mainData = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            // Format datetime objects
            foreach ($row as $key => $value) {
                if ($value instanceof DateTime) {
                    $row[$key] = $value->format('Y-m-d H:i:s');
                }
            }
            $mainData[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    $debug['main_query_result_count'] = count($mainData);
    $debug['main_query_sample'] = array_slice($mainData, 0, 5);
    
    // 5. Query yang sebenarnya dengan kondisi approval
    $sqlApproval = "
        SET NOCOUNT ON;
        DECLARE @nik VARCHAR(10) = ?;
        
        -- Ambil data dari PAAbsences dengan kondisi approval
        SELECT 
            d.firstname,
            b.personnelno,
            sd = b.validfrom,
            ed = b.enddate,
            tipe = CASE 
                WHEN b.AbsenceType = '1200' THEN 'SAKIT' 
                WHEN b.AbsenceType = '1300' THEN 'CUTI KHUSUS' 
                ELSE c.nama 
            END,
            crtd = CONVERT(VARCHAR(11), b.crtd, 106),
            validfrom = CONVERT(VARCHAR(11), b.validfrom, 106),
            enddate = CONVERT(VARCHAR(11), b.EndDate, 106),
            timeoff = DATEDIFF(DAY, b.ValidFrom, b.EndDate) + 1,
            fileupload = ISNULL(b.fileupload, ''),
            b.status,
            approval = ISNULL(b.approval, 0),
            approval2 = ISNULL(b.approval2, 0),
            b.ShortText as keterangan,
            b.AbsenceType as kode_tipe,
            'ABSENCE' as sumber_data,
            b.Crtd as created_date,
            jabatan = jbt.JobDesc,
            departemen = jbt.DeptDesc,
            approval1by = e.firstname,
            approval2by = f.firstname,
            approval_date = b.ApprovalDate,
            approval2_date = b.Approval2Date
        FROM PAAbsences b
        LEFT JOIN PAPersonalData d ON b.PersonnelNo = d.PersonnelNo AND d.Status = 1
        LEFT JOIN PAOrgAssignment10 jbt ON jbt.PersonnelNo = d.PersonnelNo AND jbt.Status = 1
        LEFT JOIN PAAbsencesType c ON b.AbsenceType = c.Code
        LEFT JOIN PAPersonalData e ON b.ApprovalBy = e.PersonnelNo AND e.Status = 1
        LEFT JOIN PAPersonalData f ON b.Approval2By = f.PersonnelNo AND f.Status = 1
        LEFT JOIN PAOrgAssignment10 jbt_apv ON jbt_apv.PersonnelNo = @nik AND jbt_apv.Status = 1
        WHERE
        (
            (jbt_apv.section = dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 1) AND b.approval = 0 AND b.approval2 = 0 AND b.status = 1)
            OR (jbt_apv.section = dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 2) AND b.approval = 1 AND b.approval2 = 0 AND b.status = 1)
        )
        AND CONVERT(VARCHAR(8), b.crtd, 112) >= '20220317'
        
        UNION ALL
        
        -- Ambil data dari PAAttendances dengan kondisi approval
        SELECT 
            d.firstname,
            b.personnelno,
            sd = b.validfrom,
            ed = b.enddate,
            tipe = CASE 
                WHEN b.AbsenceType = '1200' THEN 'SAKIT' 
                WHEN b.AbsenceType = '1300' THEN 'CUTI KHUSUS' 
                ELSE c.nama 
            END,
            crtd = CONVERT(VARCHAR(11), b.crtd, 106),
            validfrom = CONVERT(VARCHAR(11), b.validfrom, 106),
            enddate = CONVERT(VARCHAR(11), b.validfrom, 106),
            timeoff = 1,
            fileupload = NULL,
            b.status,
            approval = ISNULL(b.approval, 0),
            approval2 = NULL,
            b.ShortText as keterangan,
            b.AbsenceType as kode_tipe,
            'ATTENDANCE' as sumber_data,
            b.Crtd as created_date,
            jabatan = jbt.JobDesc,
            departemen = jbt.DeptDesc,
            approval1by = e.firstname,
            approval2by = CAST(NULL AS VARCHAR(100)),
            approval_date = b.ApprovalDate,
            approval2_date = CAST(NULL AS DATETIME)
        FROM PAAttendances b
        LEFT JOIN PAAttendancesType c ON b.AbsenceType = c.Code
        LEFT JOIN PAPersonalData d ON b.PersonnelNo = d.PersonnelNo AND d.Status = 1
        LEFT JOIN PAOrgAssignment10 jbt ON jbt.PersonnelNo = d.PersonnelNo AND jbt.Status = 1
        LEFT JOIN PAPersonalData e ON b.ApprovalBy = e.PersonnelNo AND e.Status = 1
        LEFT JOIN PAOrgAssignment10 jbt_apv ON jbt_apv.PersonnelNo = @nik AND jbt_apv.Status = 1
        WHERE
        (
            (jbt_apv.section = dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 1) AND b.approval = 0 AND b.status = 1)
        )
        AND CONVERT(VARCHAR(8), b.crtd, 112) >= '20220317'
        
        ORDER BY created_date DESC
    ";

    // dimatikan sementara//
    // WHERE
    //     (
    //         (jbt_apv.section = dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 1) AND b.approval = 0 AND b.approval2 = 0 AND b.status = 1)
    //         OR (jbt_apv.section = dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 2) AND b.approval = 1 AND b.approval2 = 0 AND b.status = 1)
    //     )
    
    $stmt = sqlsrv_query($connSqlServer, $sqlApproval, array($nik));
    
    // Prepared statement untuk cek apakah 1300 ini carryover (ada di tabel transaksi MySQL)
    $stmtCarryover = $connMysql ? $connMysql->prepare(
        "SELECT tahun_sumber FROM cuti_carryover_transaksi WHERE nik = ? AND tgl_mulai = ? AND tgl_selesai = ? LIMIT 1"
    ) : null;

    // Prepared statement untuk ambil detail transaksi cuti (MySQL cuti_transaksi)
    $stmtCutiTransaksi = $connMysql ? $connMysql->prepare(
        "SELECT tanggal_masuk_kembali, pengganti_tugas, jumlah_hari, sisa_cuti_awal, sisa_cuti_setelah_pengajuan
         FROM cuti_transaksi
         WHERE nik = ? AND tgl_mulai = ? AND tgl_selesai = ?
         ORDER BY id DESC LIMIT 1"
    ) : null;
    
    $approvalData = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            // Format datetime objects
            foreach ($row as $key => $value) {
                if ($value instanceof DateTime) {
                    $row[$key] = $value->format('Y-m-d H:i:s');
                }
            }
            
            // Tandai cuti khusus yang berasal dari carryover sisa cuti tahun kemarin
            if ($row['kode_tipe'] === '1300' && $stmtCarryover) {
                $tglMulai   = substr((string)$row['sd'], 0, 10);
                $tglSelesai = substr((string)$row['ed'], 0, 10);
                $stmtCarryover->bind_param('sss', $row['personnelno'], $tglMulai, $tglSelesai);
                $stmtCarryover->execute();
                $cntRow = $stmtCarryover->get_result()->fetch_assoc();
                if ($cntRow && !empty($cntRow['tahun_sumber'])) {
                    $row['tipe'] = 'AMBIL SISA CUTI TAHUN KEMARIN (' . $cntRow['tahun_sumber'] . ')';
                }
            }

            // Detail transaksi cuti dari MySQL (tanggal masuk kembali, pengganti tugas, sisa cuti)
            $row['tanggal_masuk_kembali'] = null;
            $row['pengganti_tugas'] = null;
            $row['jumlah_hari'] = null;
            $row['sisa_cuti_awal'] = null;
            $row['sisa_cuti_setelah_pengajuan'] = null;

            if ($stmtCutiTransaksi && $row['sumber_data'] === 'ABSENCE' && in_array((string)$row['kode_tipe'], array('1100', '1300'), true)) {
                $tglMulaiCuti   = substr((string)$row['sd'], 0, 10);
                $tglSelesaiCuti = substr((string)$row['ed'], 0, 10);
                $stmtCutiTransaksi->bind_param('sss', $row['personnelno'], $tglMulaiCuti, $tglSelesaiCuti);
                $stmtCutiTransaksi->execute();
                $cutiRow = $stmtCutiTransaksi->get_result()->fetch_assoc();
                if ($cutiRow) {
                    $row['tanggal_masuk_kembali'] = $cutiRow['tanggal_masuk_kembali'];
                    $row['pengganti_tugas'] = $cutiRow['pengganti_tugas'];
                    $row['jumlah_hari'] = $cutiRow['jumlah_hari'];
                    $row['sisa_cuti_awal'] = $cutiRow['sisa_cuti_awal'];
                    $row['sisa_cuti_setelah_pengajuan'] = $cutiRow['sisa_cuti_setelah_pengajuan'];
                }
            }
            
            $approvalData[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    if ($stmtCarryover) {
        $stmtCarryover->close();
    }

    if ($stmtCutiTransaksi) {
        $stmtCutiTransaksi->close();
    }
    
    $debug['approval_query_result_count'] = count($approvalData);
    
    return [
        "success" => true,
        "message" => "Data approval berhasil diambil",
        "data" => $approvalData,
        "total" => count($approvalData),
        "debug" => $debug,
        "nik_login" => $nik
    ];
}

/**
 * Test function fcCheckApprovalSIK
 */
function testCheckApprovalSIK($connSqlServer, $bawahan, $atasan, $tipe, $approval_ke) {
    $sql = "
        SELECT dbo.fcCheckApprovalSIK(?, ?, ?, ?) as result
    ";
    
    $params = array($bawahan, $atasan, $tipe, $approval_ke);
    $stmt = sqlsrv_query($connSqlServer, $sql, $params);
    
    $result = null;
    if ($stmt) {
        if ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $result = $row['result'];
        }
        sqlsrv_free_stmt($stmt);
    }
    
    return $result;
}
?>