<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-TOKEN");
header('Content-Type: application/json');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ===== KONEKSI KE SQL SERVER =====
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
    "ReturnDatesAsStrings" => true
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

// Fungsi untuk mendapatkan approval history (persis seperti model lama)
function getApprovalHistory($conn, $nik, $startDate = null, $endDate = null) {
    global $connMysql;

    // Default date range (awal tahun s/d akhir tahun berjalan)
    if (!$startDate || !$endDate) {
        $startDate = date('Y-01-01');
        $endDate = date('Y-12-31');
    }
    
    $sql = "
    SET NOCOUNT ON;
    DECLARE @nik VARCHAR(10) = ?;
    DECLARE @startDate DATE = ?;
    DECLARE @endDate DATE = ?;
    
    -- Query untuk PAAbsences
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
        crtd = CONVERT(varchar(11), b.crtd, 106),
        validfrom = CONVERT(varchar(11), b.validfrom, 106),
        enddate = CONVERT(varchar(11), b.EndDate, 106),
        timeoff = DATEDIFF(day, b.ValidFrom, b.EndDate) + 1,
        fileupload = ISNULL(fileupload, ''),
        b.status,
        approval = ISNULL(b.approval, 0),
        approval2 = ISNULL(b.approval2, 0),
        b.ShortText,
        approval1by = e.firstname,
        approval2by = f.firstname,
        kode_tipe = b.AbsenceType,
        jabatan = jbt.JobDesc,
        departemen = jbt.DeptDesc,
        created_date = b.Crtd,
        approval_date = b.ApprovalDate,
        approval2_date = b.Approval2Date,
        'type' = 'absences'
    FROM PAAbsences b
    LEFT JOIN OMApprove20 jenis ON jenis.ApvType = b.AbsenceType AND jenis.apvgroup = 'SIK' AND jenis.status = 1
    LEFT JOIN PAPersonalData d ON b.PersonnelNo = d.PersonnelNo AND d.Status = 1
    LEFT JOIN PAOrgAssignment10 jbt ON jbt.PersonnelNo = d.PersonnelNo AND jbt.Status = 1
    LEFT JOIN OMApprove10 apr ON apr.Code = jbt.Section AND apr.Area = d.PA
    LEFT JOIN PAAbsencesType c ON b.AbsenceType = c.Code
    LEFT JOIN PAOrgAssignment10 jbt_apv ON jbt_apv.PersonnelNo = @nik AND jbt_apv.Status = 1
    INNER JOIN PAPersonalData e ON b.approvalby = e.personnelno AND e.status = 1
    LEFT JOIN PAPersonalData f ON b.approval2by = f.personnelno AND f.status = 1
    WHERE
        (
            (jbt_apv.section = dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 1) AND b.approval = 1)
            OR (jbt_apv.section = dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 2) AND b.approval2 = 1)
        )
        AND CONVERT(varchar(8), b.crtd, 112) >= '20220317'
        AND apr.apvgroup = 'SIK'
        AND (
            (FORMAT(b.validfrom, 'yyyy-MM-dd') BETWEEN @startDate AND @endDate)
            OR (FORMAT(b.enddate, 'yyyy-MM-dd') BETWEEN @startDate AND @endDate)
        )
    
    UNION ALL
    
    -- Query untuk PAAttendances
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
        crtd = CONVERT(varchar(11), b.crtd, 106),
        validfrom = CONVERT(varchar(11), b.validfrom, 106),
        enddate = CONVERT(varchar(11), b.validfrom, 106),
        timeoff = 1,
        fileupload = NULL,
        b.Status,
        approval = ISNULL(b.approval, 0),
        approval2 = NULL,
        b.ShortText,
        approval1by = e.firstname,
        approval2by = '',
        kode_tipe = b.AbsenceType,
        jabatan = jbt.JobDesc,
        departemen = jbt.DeptDesc,
        created_date = b.Crtd,
        approval_date = b.ApprovalDate,
        approval2_date = CAST(NULL AS DATETIME),
        'type' = 'attendances'
    FROM PAAttendances b
    LEFT JOIN OMApprove20 jenis ON jenis.ApvType = b.AbsenceType AND jenis.apvgroup = 'SIK' AND jenis.status = 1
    LEFT JOIN PAAttendancesType c ON b.AbsenceType = c.Code
    LEFT JOIN PAPersonalData d ON b.PersonnelNo = d.PersonnelNo AND d.Status = 1
    LEFT JOIN PAOrgAssignment10 jbt ON jbt.PersonnelNo = d.PersonnelNo AND jbt.Status = 1
    LEFT JOIN OMApprove10 apr ON apr.Code = jbt.Section AND apr.Area = d.PA
    LEFT JOIN PAOrgAssignment10 jbt_apv ON jbt_apv.PersonnelNo = @nik AND jbt_apv.Status = 1
    INNER JOIN PAPersonalData e ON b.approvalby = e.personnelno AND e.status = 1
    WHERE
        (jbt_apv.section = dbo.fcCheckApprovalSIK(b.personnelno, @nik, b.absencetype, 1) AND b.approval = 1)
        AND CONVERT(varchar(8), b.crtd, 112) >= '20220317'
        AND apr.apvgroup = 'SIK'
        AND (
            (FORMAT(b.validfrom, 'yyyy-MM-dd') BETWEEN @startDate AND @endDate)
            OR (FORMAT(b.enddate, 'yyyy-MM-dd') BETWEEN @startDate AND @endDate)
        )
    
    ORDER BY validfrom DESC";
    
    $stmt = sqlsrv_query($conn, $sql, array($nik, $startDate, $endDate));
    
    if ($stmt === false) {
        return array();
    }
    
    $result = array();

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

    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        // Tandai cuti khusus yang berasal dari carryover sisa cuti tahun kemarin
        if ($row['type'] === 'absences' && $row['tipe'] === 'CUTI KHUSUS' && $stmtCarryover) {
            $tglMulai   = $row['sd'] instanceof DateTime ? $row['sd']->format('Y-m-d') : substr((string)$row['sd'], 0, 10);
            $tglSelesai = $row['ed'] instanceof DateTime ? $row['ed']->format('Y-m-d') : substr((string)$row['ed'], 0, 10);
            $stmtCarryover->bind_param('sss', $row['personnelno'], $tglMulai, $tglSelesai);
            $stmtCarryover->execute();
            $cntRow = $stmtCarryover->get_result()->fetch_assoc();
            if ($cntRow && !empty($cntRow['tahun_sumber'])) {
                $row['tipe'] = 'AMBIL SISA CUTI TAHUN KEMARIN (' . $cntRow['tahun_sumber'] . ')';
            }
        }

        // Detail transaksi cuti dari MySQL (tanggal masuk kembali, pengganti tugas, sisa cuti)
        $tanggalMasukKembali = null;
        $penggantiTugas = null;
        $jumlahHari = null;
        $sisaCutiAwal = null;
        $sisaCutiSetelahPengajuan = null;
        if ($row['type'] === 'absences' && $stmtCutiTransaksi) {
            $tglMulaiCuti = $row['sd'] instanceof DateTime ? $row['sd']->format('Y-m-d') : substr((string)$row['sd'], 0, 10);
            $tglSelesaiCuti = $row['ed'] instanceof DateTime ? $row['ed']->format('Y-m-d') : substr((string)$row['ed'], 0, 10);
            $stmtCutiTransaksi->bind_param('sss', $row['personnelno'], $tglMulaiCuti, $tglSelesaiCuti);
            $stmtCutiTransaksi->execute();
            $cutiRow = $stmtCutiTransaksi->get_result()->fetch_assoc();
            if ($cutiRow) {
                $tanggalMasukKembali = $cutiRow['tanggal_masuk_kembali'];
                $penggantiTugas = $cutiRow['pengganti_tugas'];
                $jumlahHari = $cutiRow['jumlah_hari'];
                $sisaCutiAwal = $cutiRow['sisa_cuti_awal'];
                $sisaCutiSetelahPengajuan = $cutiRow['sisa_cuti_setelah_pengajuan'];
            }
        }

        // Format status badge
        $badgeClass = '';
        $statusText = '';
        $disabled = '';

        if ($row['status'] == 0) {
            $badgeClass = 'danger';
            $statusText = 'Rejected';
            $disabled = 'disabled';
        } else {
            if ($row['approval'] == 0) {
                $badgeClass = 'warning';
                $statusText = 'Need Approve 1';
            } else if ($row['approval'] == 1 && ($row['approval2'] == 0 || $row['approval2'] === null)) {
                // Cek tipe untuk approval khusus
                $tipe = $row['tipe'];
                if ($tipe == 'DATANG TERLAMBAT' || $tipe == 'LUPA ABSEN' || $tipe == 'PULANG AWAL') {
                    $badgeClass = 'success';
                    $statusText = 'Approved';
                } else {
                    $badgeClass = 'warning';
                    $statusText = 'Need Approve 2';
                }
            } else if ($row['approval'] == 1 && $row['approval2'] == 1) {
                $badgeClass = 'success';
                $statusText = 'Approved';
                $disabled = 'disabled';
            }
        }
        
        $result[] = array(
            'firstname' => $row['firstname'],
            'personnelno' => $row['personnelno'],
            'tipe' => $row['tipe'],
            'crtd' => $row['crtd'],
            'validfrom' => $row['validfrom'],
            'enddate' => $row['enddate'],
            'ShortText' => $row['ShortText'],
            'approval1by' => $row['approval1by'],
            'approval2by' => $row['approval2by'] ?: '-',
            'fileupload' => $row['fileupload'],
            'status' => $row['status'],           // Tambahkan ini
            'approval' => $row['approval'],        // Tambahkan ini
            'approval2' => $row['approval2'],      // Tambahkan ini
            'badge' => $badgeClass,
            'status_text' => $statusText,
            'sd' => $row['sd'] instanceof DateTime ? $row['sd']->format('Y-m-d') : $row['sd'],
            'ed' => $row['ed'] instanceof DateTime ? $row['ed']->format('Y-m-d') : $row['ed'],
            'timeoff' => $row['timeoff'],
            'type' => $row['type'],
            'kode_tipe' => $row['kode_tipe'],
            'jabatan' => $row['jabatan'],
            'departemen' => $row['departemen'],
            'created_date' => $row['created_date'] instanceof DateTime ? $row['created_date']->format('Y-m-d H:i:s') : $row['created_date'],
            'approval_date' => $row['approval_date'] instanceof DateTime ? $row['approval_date']->format('Y-m-d H:i:s') : $row['approval_date'],
            'approval2_date' => $row['approval2_date'] instanceof DateTime ? $row['approval2_date']->format('Y-m-d H:i:s') : $row['approval2_date'],
            'tanggal_masuk_kembali' => $tanggalMasukKembali,
            'pengganti_tugas' => $penggantiTugas,
            'jumlah_hari' => $jumlahHari,
            'sisa_cuti_awal' => $sisaCutiAwal,
            'sisa_cuti_setelah_pengajuan' => $sisaCutiSetelahPengajuan
        );
    }
    
    sqlsrv_free_stmt($stmt);

    if ($stmtCarryover) {
        $stmtCarryover->close();
    }

    if ($stmtCutiTransaksi) {
        $stmtCutiTransaksi->close();
    }

    return $result;
}

// Handle request
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $nik = isset($_GET['nik']) ? $_GET['nik'] : null;
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : null;
    
    if (!$nik) {
        echo json_encode([
            "success" => false,
            "message" => "Parameter nik wajib diisi"
        ]);
        sqlsrv_close($connSqlServer);
        exit;
    }
    
    $data = getApprovalHistory($connSqlServer, $nik, $start_date, $end_date);
    
    echo json_encode([
        "success" => true,
        "message" => "Data history berhasil diambil",
        "data" => $data,
        "total" => count($data)
    ]);
    
} elseif ($method === 'POST') {
    // Untuk approve/reject (jika diperlukan)
    $input = json_decode(file_get_contents('php://input'), true);
    $action = isset($input['action']) ? $input['action'] : null;
    
    if ($action === 'approve') {
        // Implementasi approve jika diperlukan
        echo json_encode([
            "success" => true,
            "message" => "Approve functionality - to be implemented"
        ]);
    } elseif ($action === 'reject') {
        // Implementasi reject jika diperlukan
        echo json_encode([
            "success" => true,
            "message" => "Reject functionality - to be implemented"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Action tidak dikenal"
        ]);
    }
}

sqlsrv_close($connSqlServer);
$connMysql->close();
?>