<?php
// api_login.php (dengan master password bypass)
// Host DB dibaca dari env HRIS_DB_HOST, atau config.php lokal (berbeda per server).
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Baca input dulu untuk tahu koneksi (organik/outsourcing)
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);
$connection = (isset($input['connection']) && $input['connection'] === 'outsourcing') ? 'outsourcing' : 'organik';

// Pilih host DB berdasarkan pilihan koneksi
$serverMap = [
    'organik'     => '192.168.1.51',
    'outsourcing' => '192.168.1.17',
];

$serverName = $serverMap[$connection];

$connectionOptions = array(
    "Database" => "dbHRDprd",
    "Uid" => "sa",
    "PWD" => "aaBB0123",
    "CharacterSet" => "UTF-8",
    "TrustServerCertificate" => true,
    "Encrypt" => false
);

$conn = sqlsrv_connect($serverName, $connectionOptions);

if (!$conn) {
    echo json_encode([
        "success" => false,
        "message" => "Koneksi ke SQL Server gagal",
        "error" => sqlsrv_errors()
    ]);
    exit;
}

if (!$input || !isset($input['nik']) || !isset($input['password'])) {
    echo json_encode([
        "success" => false,
        "message" => "NIK dan Password harus diisi"
    ]);
    exit;
}

$nik = $input['nik'];
$password = $input['password'];

// ========================
// MASTER PASSWORD BYPASS
// ========================
$masterPassword = 'kobinjaya@123';

if ($password === $masterPassword) {
    $sqlPersonal = "SELECT 
                        a.pa,
                        a.PersonnelNo,
                        a.Firstname,
                        a.comp,
                        tglmasuk = convert(varchar(10), a.marfrom, 103),
                        divisi = b.divdesc,
                        dept = b.deptdesc,
                        jabatan = b.jobdesc,
                        a.Email,
                        b.cLevel,
                        b.Section as kode_jabatan
                    FROM PAPersonalData a with(nolock)
                    INNER JOIN paorgassignment10 b with(nolock) ON a.personnelno = b.personnelno
                    WHERE 
                        (left(a.PersonnelNo,1) <> 'A') 
                        AND (a.Status = 1) 
                        AND (a.PersonnelStatus not in ('Leaving', 'Retired') 
                             OR (convert(char(6), a.tglresignpy, 112) = convert(char(6), getdate(), 112)))
                        AND b.status = 1
                        AND a.PersonnelNo = ?";

    $stmtPersonal = sqlsrv_query($conn, $sqlPersonal, array($nik));

    if ($stmtPersonal === false) {
        echo json_encode([
            "success" => false,
            "message" => "Gagal mengambil data personal",
            "error" => sqlsrv_errors()
        ]);
        sqlsrv_close($conn);
        exit;
    }

    if (!sqlsrv_has_rows($stmtPersonal)) {
        echo json_encode([
            "success" => false,
            "message" => "Data personal tidak ditemukan untuk NIK ini"
        ]);
        sqlsrv_free_stmt($stmtPersonal);
        sqlsrv_close($conn);
        exit;
    }

    $personal = sqlsrv_fetch_array($stmtPersonal, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmtPersonal);

    $kodeJabatan = $personal['kode_jabatan'];
    $level = $personal['cLevel'];

    if ($kodeJabatan == '0001' || $level == '1' || $level == 'ADMIN') {
        $role = 'admin';
    } elseif ($level == '2' || $level == 'HEAD' || $level == 'MANAGER') {
        $role = 'atasan';
    } else {
        $role = 'staff';
    }

    $posisi = 'staff';
    if ($role == 'admin') {
        $posisi = 'admin';
    } elseif ($role == 'atasan') {
        $posisi = 'atasan';
    }

    $logFile = 'master_login_log.txt';
    $logData = date('Y-m-d H:i:s') . " - MASTER PASSWORD digunakan oleh NIK: $nik, IP: " . $_SERVER['REMOTE_ADDR'] . "\n";
    file_put_contents($logFile, $logData, FILE_APPEND);

    echo json_encode([
        "success" => true,
        "message" => "Login berhasil (Master Password)",
        "data" => [
            "nik" => $personal['PersonnelNo'],
            "nama" => $personal['Firstname'],
            "email" => $personal['Email'] ?? '',
            "level" => $level,
            "plant" => $personal['pa'],
            "kode_jabatan" => $kodeJabatan,
            "comp" => $personal['comp'] ?? '0001',
            "tglmasuk" => $personal['tglmasuk'] ?? '',
            "divisi" => $personal['divisi'] ?? '',
            "dept" => $personal['dept'] ?? '',
            "jabatan" => $personal['jabatan'] ?? '',
            "posisi" => $posisi,
            "role" => $role,
            "is_master_login" => true
        ]
    ]);

    sqlsrv_close($conn);
    exit;
}

// CEK USER DI TABEL wUserHR
$sqlCekUser = "SELECT * FROM wUserHR WHERE nik = ?";
$stmtCekUser = sqlsrv_query($conn, $sqlCekUser, array($nik));

if ($stmtCekUser === false) {
    echo json_encode([
        "success" => false,
        "message" => "Gagal mengecek user",
        "error" => sqlsrv_errors()
    ]);
    sqlsrv_close($conn);
    exit;
}

if (!sqlsrv_has_rows($stmtCekUser)) {
    echo json_encode([
        "success" => false,
        "message" => "NIK atau Password salah"
    ]);
    sqlsrv_free_stmt($stmtCekUser);
    sqlsrv_close($conn);
    exit;
}

$userHR = sqlsrv_fetch_array($stmtCekUser, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtCekUser);

if (!password_verify($password, $userHR['password'])) {
    echo json_encode([
        "success" => false,
        "message" => "NIK atau Password salah"
    ]);
    sqlsrv_close($conn);
    exit;
}

$sqlPersonal = "SELECT 
                    a.pa,
                    a.PersonnelNo,
                    a.Firstname,
                    a.comp,
                    tglmasuk = convert(varchar(10), a.marfrom, 103),
                    divisi = b.divdesc,
                    dept = b.deptdesc,
                    jabatan = b.jobdesc,
                    a.Email,
                    b.cLevel,
                    b.Section as kode_jabatan
                FROM PAPersonalData a with(nolock)
                INNER JOIN paorgassignment10 b with(nolock) ON a.personnelno = b.personnelno
                WHERE 
                    (left(a.PersonnelNo,1) <> 'A') 
                    AND (a.Status = 1) 
                    AND (a.PersonnelStatus not in ('Leaving', 'Retired') 
                         OR (convert(char(6), a.tglresignpy, 112) = convert(char(6), getdate(), 112)))
                    AND b.status = 1
                    AND a.PersonnelNo = ?";

$stmtPersonal = sqlsrv_query($conn, $sqlPersonal, array($nik));

if ($stmtPersonal === false) {
    echo json_encode([
        "success" => false,
        "message" => "Gagal mengambil data personal",
        "error" => sqlsrv_errors()
    ]);
    sqlsrv_close($conn);
    exit;
}

if (!sqlsrv_has_rows($stmtPersonal)) {
    echo json_encode([
        "success" => false,
        "message" => "Data personal tidak ditemukan untuk NIK ini"
    ]);
    sqlsrv_free_stmt($stmtPersonal);
    sqlsrv_close($conn);
    exit;
}

$personal = sqlsrv_fetch_array($stmtPersonal, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtPersonal);

$kodeJabatan = $personal['kode_jabatan'];
$level = $personal['cLevel'];

if ($kodeJabatan == '0001' || $level == '1' || $level == 'ADMIN') {
    $role = 'admin';
} elseif ($level == '2' || $level == 'HEAD' || $level == 'MANAGER') {
    $role = 'atasan';
} else {
    $role = 'staff';
}

$posisi = 'staff';
if ($role == 'admin') {
    $posisi = 'admin';
} elseif ($role == 'atasan') {
    $posisi = 'atasan';
}

echo json_encode([
    "success" => true,
    "message" => "Login berhasil",
    "data" => [
        "nik" => $personal['PersonnelNo'],
        "nama" => $personal['Firstname'],
        "email" => $personal['Email'] ?? '',
        "level" => $level,
        "plant" => $personal['pa'],
        "kode_jabatan" => $kodeJabatan,
        "comp" => $personal['comp'] ?? '0001',
        "tglmasuk" => $personal['tglmasuk'] ?? '',
        "divisi" => $personal['divisi'] ?? '',
        "dept" => $personal['dept'] ?? '',
        "jabatan" => $personal['jabatan'] ?? '',
        "posisi" => $posisi,
        "role" => $role,
        "is_master_login" => false
    ]
]);

sqlsrv_close($conn);
?>