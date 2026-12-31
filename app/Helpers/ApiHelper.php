<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Http;

class ApiHelper
{
    /**
     * Bangun full URL endpoint, otomatis sisipkan /test
     * kalau APP_MODE (config attendance.mode) = 'test'.
     */
    public static function getApiUrl(string $endpoint): string
    {
        $baseUrl = config('attendance.base_url');
        $mode    = config('attendance.mode');

        $parsed = parse_url($baseUrl);
        $path   = isset($parsed['path']) ? rtrim($parsed['path'], '/') : '';

        // Mode test: sisipkan /test kalau belum ada di path
        if ($mode === 'test' && !str_contains($path, '/test')) {
            $path .= '/test';
        }

        $url = $parsed['scheme'] . '://' . $parsed['host'];

        if (isset($parsed['port'])) {
            $url .= ':' . $parsed['port'];
        }

        $url .= $path . '/' . ltrim($endpoint, '/');

        return $url;
    }

    /**
     * Ambil tanggal lahir (BirthDate) karyawan dari API biodata.
     *
     * Mengembalikan string ddmmyyyy (mis. "14112000"), atau null
     * bila API gagal / NIK tidak ditemukan / format tidak dikenal.
     */
    public static function getBirthDate(string $nik): ?string
    {
        try {
            $url  = self::getApiUrl('biodata/get_biodata.php');
            $resp = Http::timeout(10)->get($url, [
                'action' => 'getBiodata',
                'nik'    => $nik,
            ]);

            if (!$resp->successful()) {
                return null;
            }

            $body = $resp->json();
            $birth = $body['data']['BirthDate'] ?? $body['data']['birthdate'] ?? null;

            return self::normalizeBirthDate($birth);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Normalisasi berbagai format tanggal lahir menjadi ddmmyyyy.
     *
     * Didukung:
     *  - Y-m-d        (MySQL / ISO)
     *  - d/m/Y, d-m-Y, d.m.Y
     *  - m/d/Y
     *  - d M Y / d M Y (nama bulan)
     *  - ddmmyyyy (sudah sesuai)
     */
    public static function normalizeBirthDate($birth): ?string
    {
        if (empty($birth) || !is_string($birth)) {
            return null;
        }

        $s = trim($birth);
        if (preg_match('/^\d{8}$/', $s)) {
            // Sudah ddmmyyyy
            $d = (int) substr($s, 0, 2);
            $m = (int) substr($s, 2, 2);
            $y = substr($s, 4, 4);
            if (checkdate($m, $d, $y)) {
                return $s;
            }
            return null;
        }

        // d/m/Y, d-m-Y, d.m.Y
        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $s, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%02d%02d%04d', $d, $mo, $y);
            }
            // coba m/d/Y
            if (checkdate($d, $mo, $y)) {
                return sprintf('%02d%02d%04d', $mo, $d, $y);
            }
            return null;
        }

        // Y-m-d
        if (preg_match('/^(\d{4})[\-](\d{1,2})[\-](\d{1,2})$/', $s, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%02d%02d%04d', $d, $mo, $y);
            }
            return null;
        }

        // d M Y / d M Y dengan nama bulan Indonesia/Inggris
        $bulan = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
            'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
            'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8,
            'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
            'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4,
            'mei' => 5, 'jun' => 6, 'jul' => 7, 'aug' => 8,
            'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12,
        ];

        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/', $s, $m)) {
            $d = (int) $m[1];
            $mo = $bulan[strtolower($m[2])] ?? null;
            $y = (int) $m[3];
            if ($mo && checkdate($mo, $d, $y)) {
                return sprintf('%02d%02d%04d', $d, $mo, $y);
            }
        }

        return null;
    }

    /**
     * Bangun link slip gaji bertanda tangan HMAC (lihat docs/api_slip.md).
     *
     * $db adalah kode database pada server slip eksternal:
     *   'organik'     -> 'DB1'
     *   'outsourcing' -> 'DB2'
     */
    public static function buatLinkSlip(
        string $validFrom,
        string $comp,
        string $plant,
        string $nik,
        string $birth,
        string $db = '',
        int $berlakuDetik = 86400 * 7
    ): string {
        $data = [
            'ValidFrom'   => $validFrom,
            'Comp'        => $comp,
            'Plant'       => $plant,
            'PersonnelNo' => $nik,
            'BirthDate'   => $birth,
            'Exp'         => time() + $berlakuDetik,
        ];

        $dbCode = self::mapConnectionToDb($db);
        if ($dbCode !== '') {
            $data['Db'] = $dbCode;
        }

        $secret = config('attendance.slip_secret');
        $base   = rtrim(config('attendance.slip_base'), '/');

        $p   = self::b64url(http_build_query($data));
        $sig = self::b64url(hash_hmac('sha256', $p, $secret, true));

        return $base . "?q={$p}.{$sig}";
    }

    /**
     * Petakan nilai koneksi menjadi kode database slip eksternal.
     */
    private static function mapConnectionToDb(string $connection): string
    {
        return match (strtolower(trim($connection))) {
            'organik'     => 'DB1',
            'outsourcing', 'outsorcing' => 'DB2',
            default        => '',
        };
    }

    private static function b64url(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }
}