<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class ApiAuthService
{
    protected $apiUrl;
    protected $apiPersonalUrl;
    protected $connection;

    public function __construct(?string $connection = null)
    {
        $this->connection = $connection ?? session('hris_connection', 'organik');
        $base = config("hris.connections.{$this->connection}.url", env('API_LOGIN_URL', 'http://192.168.1.51'));

        $this->apiUrl = rtrim($base, '/') . '/api_login.php';
        $this->apiPersonalUrl = rtrim($base, '/') . '/api_get_personal_data.php';
    }

    /**
     * Attempt login via API
     */
    public function attemptLogin($nik, $password, ?string $connection = null)
    {
        if ($connection && $connection !== $this->connection) {
            // Re-init for different connection
            $this->__construct($connection);
        }

        try {
            $response = Http::timeout(10)->post($this->apiUrl, [
                'nik' => $nik,
                'password' => $password
            ]);

            if ($response->successful()) {
                return $response->json();
            } else {
                Log::error('API Login gagal: ' . $response->body());
                return [
                    'success' => false,
                    'message' => 'Gagal terhubung ke server autentikasi'
                ];
            }
        } catch (\Exception $e) {
            Log::error('Exception saat login via API: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan koneksi ke server: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get personal data from API
     */
    public function getPersonalData($nik, ?string $connection = null)
    {
        if ($connection && $connection !== $this->connection) {
            $this->__construct($connection);
        }

        try {
            $response = Http::timeout(10)->post($this->apiPersonalUrl, [
                'nik' => $nik
            ]);

            if ($response->successful()) {
                $result = $response->json();

                if ($result['success'] ?? false) {
                    return $result['data'] ?? [];
                }
            }

            return [];
        } catch (\Exception $e) {
            Log::error('Exception saat get personal data via API: ' . $e->getMessage());
            return [];
        }
    }
}
