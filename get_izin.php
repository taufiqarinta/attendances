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


$cfg = $serverMap[$connection];
$serverName = $cfg['host'];
// $serverName = "192.168.80.236"; // TESTING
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
$connMysql = new mysqli($host, $username, $password, $database);

if ($connMysql->connect_error) {
    echo json_encode([
        "success" => false,
        "message" => "Koneksi ke MySQL gagal: " . $connMysql->connect_error
    ]);
    sqlsrv_close($connSqlServer);
    exit;
}

// Set charset MySQL ke UTF-8
$connMysql->set_charset("utf8");

// Ambil parameter dari request
$method = $_SERVER['REQUEST_METHOD'];
$endpoint = isset($_GET['endpoint']) ? $_GET['endpoint'] : '';

// Router sederhana berdasarkan endpoint
switch ($endpoint) {
    case 'absence':
        handleAbsence($connSqlServer, $connMysql);
        break;
    case 'absences-data':
        handleGetAbsencesData($connSqlServer);
        break;
    case 'absences-type':
        handleGetAbsencesType($connSqlServer);
        break;
    case 'tipe-dispen':
        handleGetTipeDispen($connSqlServer);
        break;
    case 'sisa-cuti':
        handleGetSisaCuti($connSqlServer);
        break;
    case 'periode-now':
        handleGetPeriodeNow($connSqlServer);
        break;
    case 'attendance-type':
        handleGetAttendanceType($connSqlServer);
        break;
    case 'attendance-data':
        handleGetAttendanceData($connSqlServer);
        break;
    default:
        echo json_encode([
            "success" => false,
            "message" => "Endpoint tidak ditemukan",
            "available_endpoints" => [
                "absence",
                "absences-data",
                "absences-type",
                "tipe-dispen",
                "sisa-cuti",
                "periode-now",
                "attendance-type",
                "attendance-data"
            ]
        ]);
        break;
}

// Tutup kedua koneksi
sqlsrv_close($connSqlServer);
$connMysql->close();

/**
 * Handle main absence page data
 */
function handleAbsence($connSqlServer, $connMysql) {
    $nik = isset($_GET['nik']) ? $_GET['nik'] : null;
    $tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
    $plant = isset($_GET['plant']) ? $_GET['plant'] : 'DEFAULT';
    
    if (!$nik) {
        echo json_encode([
            "success" => false,
            "message" => "Parameter NIK diperlukan"
        ]);
        return;
    }
    
    // Ambil data absences
    $absencesData = getAbsencesData($connSqlServer, $nik);
    
    // Ambil tipe absences
    $tipeAbsen = getAbsencesType($connSqlServer);
    
    // Ambil tipe dispen
    $tipeDispen = getTipeDispen($connSqlServer);
    
    // Ambil sisa cuti
    $sisaCuti = getSisaCuti($connSqlServer, $nik, $tahun, $plant);
    
    // Ambil periode now
    $periodeNow = getPeriodeNow($connSqlServer);
    $validfrom = date('Y-m-d');
    
    if ($periodeNow && count($periodeNow) > 0) {
        if (isset($periodeNow[0]['VF'])) {
            // PERBAIKAN: Cek tipe data dan konversi dengan benar
            $vfValue = $periodeNow[0]['VF'];
            
            // Jika VF adalah objek DateTime
            if ($vfValue instanceof DateTime) {
                $validfrom = $vfValue->format('d/m/Y');
            } 
            // Jika VF adalah string
            else if (is_string($vfValue)) {
                $validfrom = date('d/m/Y', strtotime($vfValue));
            }
            // Jika VF sudah dalam format yang benar
            else {
                $validfrom = $vfValue;
            }
        }
    } else {
        $validfrom = date('d/m/Y');
    }
    
    // Ambil tipe ijin
    $tipeIjin = getAttendanceType($connSqlServer);
    
    // Ambil attendance data
    $attendanceData = getAttendanceData($connSqlServer, $nik);
    
    // Merge data
    $allData = array_merge($absencesData, $attendanceData);
    
    // Urutkan berdasarkan created date descending
    usort($allData, function($a, $b) {
        $dateA = isset($a['created']) ? strtotime($a['created']) : 0;
        $dateB = isset($b['created']) ? strtotime($b['created']) : 0;
        return $dateB - $dateA;
    });
    
    echo json_encode([
        "success" => true,
        "message" => "Data absence berhasil diambil",
        "data" => $allData,
        "reference_data" => [
            "tipe_absen" => $tipeAbsen,
            "tipe_ijin" => $tipeIjin,
            "tipe_dispen" => $tipeDispen,
            "sisa_cuti" => $sisaCuti,
            "valid_from" => $validfrom
        ]
    ]);
}


/**
 * Handle get absences data
 */
function handleGetAbsencesData($connSqlServer) {
    $nik = isset($_GET['nik']) ? $_GET['nik'] : null;
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : null;
    
    if (!$nik) {
        echo json_encode([
            "success" => false,
            "message" => "Parameter NIK diperlukan"
        ]);
        return;
    }
    
    $tanggal = [];
    if ($start_date && $end_date) {
        $tanggal = [
            'start' => $start_date,
            'end' => $end_date
        ];
    }
    
    $data = getAbsencesData($connSqlServer, $nik, $tanggal);
    
    echo json_encode([
        "success" => true,
        "message" => "Data absences berhasil diambil",
        "data" => $data,
        "total" => count($data)
    ]);
}

/**
 * Handle get absences type
 */
function handleGetAbsencesType($connSqlServer) {
    $data = getAbsencesType($connSqlServer);
    
    echo json_encode([
        "success" => true,
        "message" => "Data tipe absences berhasil diambil",
        "data" => $data,
        "total" => count($data)
    ]);
}

/**
 * Handle get tipe dispen by id
 */
function handleGetTipeDispen($connSqlServer) {
    $id = isset($_GET['id']) ? $_GET['id'] : null;
    
    if ($id) {
        $data = getTipeDispenById($connSqlServer, $id);
    } else {
        $data = getTipeDispen($connSqlServer);
    }
    
    echo json_encode([
        "success" => true,
        "message" => "Data tipe dispen berhasil diambil",
        "data" => $data,
        "total" => count($data)
    ]);
}

/**
 * Handle get sisa cuti
 */
function handleGetSisaCuti($connSqlServer) {
    $nik = isset($_GET['nik']) ? $_GET['nik'] : null;
    $tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
    $plant = isset($_GET['plant']) ? $_GET['plant'] : 'DEFAULT';
    
    // Tambah log parameter untuk debug
    error_log("getSisaCuti params: comp=0001, plant=$plant, tahun=$tahun, nik=$nik");
    
    $data = getSisaCuti($connSqlServer, $nik, $tahun, $plant);
    
    echo json_encode([
        "success" => true,
        "message" => "Data sisa cuti berhasil diambil",
        "data" => $data,
        "debug" => [  // hapus ini setelah beres
            "nik" => $nik,
            "tahun" => $tahun,
            "plant" => $plant
        ]
    ]);
}

/**
 * Handle get periode now
 */
function handleGetPeriodeNow($connSqlServer) {
    $comp = isset($_GET['comp']) ? $_GET['comp'] : '0001';
    
    $data = getPeriodeNow($connSqlServer, $comp);
    
    echo json_encode([
        "success" => true,
        "message" => "Data periode sekarang berhasil diambil",
        "data" => $data,
        "total" => count($data)
    ]);
}

/**
 * Handle get attendance type
 */
function handleGetAttendanceType($connSqlServer) {
    $data = getAttendanceType($connSqlServer);
    
    echo json_encode([
        "success" => true,
        "message" => "Data tipe attendance berhasil diambil",
        "data" => $data,
        "total" => count($data)
    ]);
}

/**
 * Handle get attendance data
 */
function handleGetAttendanceData($connSqlServer) {
    $nik = isset($_GET['nik']) ? $_GET['nik'] : null;
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : null;
    
    if (!$nik) {
        echo json_encode([
            "success" => false,
            "message" => "Parameter NIK diperlukan"
        ]);
        return;
    }
    
    $tanggal = [];
    if ($start_date && $end_date) {
        $tanggal = [
            'start' => $start_date,
            'end' => $end_date
        ];
    }
    
    $data = getAttendanceData($connSqlServer, $nik, $tanggal);
    
    echo json_encode([
        "success" => true,
        "message" => "Data attendance berhasil diambil",
        "data" => $data,
        "total" => count($data)
    ]);
}

/**
 * Function to get absences data from SQL Server
 */
function getAbsencesData($connSqlServer, $nik, $tanggal = false) {
    $where = '';
    if ($tanggal && isset($tanggal['start']) && isset($tanggal['end'])) {
        $where = " AND ((a.validfrom between '".$tanggal['start']."' and '".$tanggal['end']."') OR (a.enddate between '".$tanggal['start']."' and '".$tanggal['end']."'))";
    }
    
    $sql = "
        select 
            a.absencetype,
            a.personnelno,
            a.ShortText as keterangan,
            a.validfrom as sd,
            a.enddate as ed,
            case 
                when a.AbsenceType='1200' then 'SAKIT' 
                when a.AbsenceType='1300' then 'CUTI KHUSUS' 
                else b.nama 
            end as tipe,
            convert(varchar(11), a.crtd, 106) as crtd,
            convert(varchar(11), a.validfrom, 106) as validfrom,
            convert(varchar(11), a.EndDate, 106) as enddate,
            datediff(day, ValidFrom, EndDate) + 1 as timeoff,
            isnull(fileupload, '') as fileupload,
            a.status,
            isnull(a.approval, 0) as approval,
            isnull(a.approval2, 0) as approval2,
            a.Crtd as created,
            a.ValidFrom,
            a.EndDate,
            'ABSENCE' as usage,
            a.reason_cancel
        from PAAbsences a
        left join PAAbsencesType b on a.AbsenceType = b.Code
        where PersonnelNo = ? and convert(varchar(8), crtd, 112) >= '20220317' $where
        order by crtd desc
    ";
    
    $params = array($nik);
    $stmt = sqlsrv_query($connSqlServer, $sql, $params);
    
    $data = array();
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            // Format datetime objects if they exist
            if (isset($row['ValidFrom']) && $row['ValidFrom'] instanceof DateTime) {
                $row['ValidFrom'] = $row['ValidFrom']->format('Y-m-d H:i:s');
            }
            if (isset($row['EndDate']) && $row['EndDate'] instanceof DateTime) {
                $row['EndDate'] = $row['EndDate']->format('Y-m-d H:i:s');
            }
            if (isset($row['created']) && $row['created'] instanceof DateTime) {
                $row['created'] = $row['created']->format('Y-m-d H:i:s');
            }
            
            $data[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    return $data;
}

/**
 * Function to get absences type from SQL Server
 */
function getAbsencesType($connSqlServer) {
    $sql = "select * from PAAbsencesType with(nolock) where code <> '5100' order by nama";
    $stmt = sqlsrv_query($connSqlServer, $sql);
    
    $data = array();
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $data[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    return $data;
}

/**
 * Function to get tipe dispen from SQL Server
 */
function getTipeDispen($connSqlServer) {
    $sql = "select * from wDispensasiType with(nolock) order by Keterangan";
    $stmt = sqlsrv_query($connSqlServer, $sql);
    
    $data = array();
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $data[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    return $data;
}

/**
 * Function to get tipe dispen by id from SQL Server
 */
function getTipeDispenById($connSqlServer, $id) {
    $sql = "select * from wDispensasiType with(nolock) where code = ?";
    $stmt = sqlsrv_query($connSqlServer, $sql, array($id));
    
    $data = array();
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $data[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    return $data;
}

/**
 * Function to get sisa cuti from SQL Server stored procedure
 */
function getSisaCuti($connSqlServer, $nik, $tahun, $plant) {
    sqlsrv_configure("WarningsReturnAsErrors", 0);
    
    $sql = "exec spPAValidasiCuti40 ?, ?, ?, ?";
    $params = array('0001', $plant, $tahun, $nik);
    
    $stmt = sqlsrv_query($connSqlServer, $sql, $params);
    
    if ($stmt === false) {
        sqlsrv_configure("WarningsReturnAsErrors", 1);
        return ['__error' => sqlsrv_errors()];
    }
    
    $data = array();
    $lastResultSet = array();
    
    // Loop semua result set, simpan yang punya kolom PersonnelNo
    do {
        $rows = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $rows[] = $row;
        }
        
        // Simpan result set yang ada kolom PersonnelNo (result set final dari SP)
        if (!empty($rows) && isset($rows[0]['PersonnelNo'])) {
            $lastResultSet = $rows;
        }
        
    } while (sqlsrv_next_result($stmt));
    
    sqlsrv_free_stmt($stmt);
    sqlsrv_configure("WarningsReturnAsErrors", 1);
    
    return $lastResultSet;
}

/**
 * Function to get periode now from SQL Server
 */
function getPeriodeNow($connSqlServer, $comp = '0001') {
    $sql = "
        select * from TMCutoffmst a
        left join TMCutoffdtl b on a.CGroup = b.CGroup
        where b.Comp = ? and convert(varchar(8), vf, 112) <= convert(varchar(8), getdate(), 112)
        and convert(varchar(8), ed, 112) >= convert(varchar(8), getdate(), 112)
    ";
    
    $stmt = sqlsrv_query($connSqlServer, $sql, array($comp));
    
    $data = array();
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            // Buat array baru dengan format yang sudah dikonversi
            $formattedRow = [];
            
            foreach ($row as $key => $value) {
                // Jika value adalah objek DateTime, konversi ke string
                if ($value instanceof DateTime) {
                    // Simpan dengan key yang sama tapi nilai sudah string
                    $formattedRow[$key] = $value->format('Y-m-d H:i:s');
                    // Juga simpan dengan format tanggal saja untuk field tertentu
                    if ($key == 'vf') {
                        $formattedRow['VF'] = $value->format('Y-m-d');
                    }
                    if ($key == 'ed') {
                        $formattedRow['ED'] = $value->format('Y-m-d');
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

/**
 * Function to get attendance type from SQL Server
 */
function getAttendanceType($connSqlServer) {
    $sql = "select * from PAAttendancesType with(nolock) where Nama not like 'telat%' order by Nama";
    $stmt = sqlsrv_query($connSqlServer, $sql);
    
    $data = array();
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $data[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    return $data;
}

/**
 * Function to get attendance data from SQL Server
 */
function getAttendanceData($connSqlServer, $nik, $tanggal = false) {
    $where = '';
    if ($tanggal && isset($tanggal['start']) && isset($tanggal['end'])) {
        $where = " AND ((a.validfrom between '".$tanggal['start']."' and '".$tanggal['end']."') OR (a.enddate between '".$tanggal['start']."' and '".$tanggal['end']."'))";
    }
    
    $sql = "
        select 
            a.absencetype,
            a.ShortText as keterangan,
            a.personnelno,
            a.validfrom as sd,
            a.enddate as ed,
            b.Nama as tipe,
            convert(varchar(11), a.crtd, 106) as crtd,
            convert(varchar(11), a.validfrom, 106) as validfrom,
            convert(varchar(11), a.EndDate, 106) as enddate,
            datediff(day, a.ValidFrom, a.EndDate) + 1 as timeoff,
            '' as fileupload,
            isnull(a.approval, 0) as approval,
            isnull(a.approval, 0) as approval2,
            a.status,
            a.Crtd as created,
            a.ValidFrom,
            a.EndDate,
            'ATTENDANCE' as usage,
            a.reason_cancel
        from PAAttendances a
        left join PAAttendancesType b on a.AbsenceType = b.Code
        where personnelno = ? and convert(varchar(8), crtd, 112) >= '20220317' $where
        order by a.crtd desc
    ";
    
    $params = array($nik);
    $stmt = sqlsrv_query($connSqlServer, $sql, $params);
    
    $data = array();
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            // Format datetime objects
            if (isset($row['ValidFrom']) && $row['ValidFrom'] instanceof DateTime) {
                $row['ValidFrom'] = $row['ValidFrom']->format('Y-m-d H:i:s');
            }
            if (isset($row['EndDate']) && $row['EndDate'] instanceof DateTime) {
                $row['EndDate'] = $row['EndDate']->format('Y-m-d H:i:s');
            }
            if (isset($row['created']) && $row['created'] instanceof DateTime) {
                $row['created'] = $row['created']->format('Y-m-d H:i:s');
            }
            
            $data[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    }
    
    return $data;
}
?>