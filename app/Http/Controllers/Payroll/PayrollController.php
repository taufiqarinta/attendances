<?php

namespace App\Http\Controllers\Payroll;

use App\Helpers\ApiHelper;
use App\Http\Controllers\Controller;
use App\Models\Payroll\PayrollPeriod;
use App\Models\Payroll\PayrollPeriodEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayrollController extends Controller
{
    private $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
        4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September',
        10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(Request $request)
    {
        // Cek akses
        if (
            session('comp') !== '0001' ||
            !in_array(session('nik'), ['20924438', '20425679','924577'])
        ) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
        $periods = PayrollPeriod::orderBy('period_year', 'desc')
            ->orderBy('period_month', 'desc')
            ->get();

        if (!$request->has('period_id') && $periods->isNotEmpty()) {
            $request->merge(['period_id' => $periods->first()->id]);
        }

        $query = PayrollPeriodEmployee::with('period');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        if ($request->filled('period_id')) {
            $query->where('payroll_period_id', $request->period_id);
        }

        if ($request->filled('plant')) {
            $query->where('plant', $request->plant);
        }

        if ($request->filled('department')) {
            $query->where('dept', $request->department);
        }

        $perPage = $request->input('per_page', 10);
        $employees = $query->orderBy('nama', 'asc')
            ->orderBy('nik', 'asc')
            ->paginate($perPage)
            ->appends($request->all());

        $plantPlaces = $this->plantPlaces();
        $employees->getCollection()->transform(function ($emp) use ($plantPlaces) {
            $emp->plant_name = $plantPlaces[$emp->plant] ?? $emp->plant;
            return $emp;
        });

        $departments = PayrollPeriodEmployee::select('dept')
            ->distinct()
            ->whereNotNull('dept')
            ->where('dept', '!=', '')
            ->orderBy('dept')
            ->pluck('dept');

        $filters = $request->only(['search', 'period_id', 'plant', 'department', 'per_page']);

        return view('payslip.payslip-management.index', compact(
            'employees', 'periods', 'departments', 'filters'
        ));
    }

    public function generatePage()
    {
        //cek akses
        if (
            session('comp') !== '0001' ||
            !in_array(session('nik'), ['20924438', '20425679','924577'])
        ) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
        return view('payslip.payslip-management.generate');
    }

    public function generate(Request $request)
    {
        $request->validate([
            'period' => 'required|string',
            'employees' => 'required|array|min:1',
            'employees.*.nik' => 'required|string',
            'employees.*.nama' => 'required|string',
        ]);

        $periodParts = explode('-', $request->period);
        if (count($periodParts) !== 2) {
            return response()->json([
                'success' => false,
                'message' => 'Format periode tidak valid.',
            ], 422);
        }

        $periodYear = (int) $periodParts[0];
        $periodMonth = (int) $periodParts[1];

        $monthName = $this->monthNames[$periodMonth] ?? '';
        if (!$monthName) {
            return response()->json([
                'success' => false,
                'message' => 'Bulan tidak valid.',
            ], 422);
        }

        $periodCode = "{$monthName} {$periodYear}";

        $existingPeriod = PayrollPeriod::where('period_year', $periodYear)
            ->where('period_month', $periodMonth)
            ->first();

        if ($existingPeriod) {
            $submittedNiks = collect($request->employees)->pluck('nik')->toArray();

            $duplicateEmployees = PayrollPeriodEmployee::where('payroll_period_id', $existingPeriod->id)
                ->whereIn('nik', $submittedNiks)
                ->pluck('nama', 'nik')
                ->toArray();

            if (!empty($duplicateEmployees)) {
                $names = array_values($duplicateEmployees);
                return response()->json([
                    'success' => false,
                    'message' => 'Beberapa karyawan sudah terdaftar di periode ' . $periodCode . '.',
                    'duplicate_names' => $names,
                ], 422);
            }

            try {
                DB::connection('db_payslip')->beginTransaction();

                PayrollPeriodEmployee::insert(
                    $this->buildEmployeeRows($existingPeriod->id, $request->employees)
                );

                $existingPeriod->total_employees = PayrollPeriodEmployee::where('payroll_period_id', $existingPeriod->id)->count();
                $existingPeriod->save();

                DB::connection('db_payslip')->commit();

                return response()->json([
                    'success' => true,
                    'message' => count($request->employees) . ' karyawan berhasil ditambahkan ke periode ' . $periodCode . '.',
                ]);

            } catch (\Exception $e) {
                DB::connection('db_payslip')->rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage(),
                ], 500);
            }
        }

        try {
            DB::connection('db_payslip')->beginTransaction();

            $period = PayrollPeriod::create([
                'period_code' => $periodCode,
                'period_name' => $periodCode,
                'period_year' => $periodYear,
                'period_month' => $periodMonth,
                'status' => 'COMPLETED',
                'total_employees' => count($request->employees),
                'total_uploaded' => 0,
                'created_by' => session('username'),
            ]);

            PayrollPeriodEmployee::insert(
                $this->buildEmployeeRows($period->id, $request->employees)
            );

            DB::connection('db_payslip')->commit();

            return response()->json([
                'success' => true,
                'message' => 'Periode ' . $periodCode . ' berhasil digenerate untuk ' . count($request->employees) . ' karyawan.',
            ]);

        } catch (\Exception $e) {
            DB::connection('db_payslip')->rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage(),
            ], 500);
        }
    }


    private function plantPlaces()
    {
        return [
            '1000' => 'HO - Manager & Director',
            '1001' => 'KOBIN',
            '1002' => 'CAKK',
            '1003' => 'PK-2',
            '1004' => 'MISS',
        ];
    }


    private function buildEmployeeRows($periodId, array $employees)
    {
        $rows = [];
        $now = now();
        foreach ($employees as $emp) {
            $rows[] = [
                'payroll_period_id' => $periodId,
                'nik' => $emp['nik'],
                'nama' => $emp['nama'],
                'email' => $emp['email'] ?? null,
                'level' => $emp['level'] ?? null,
                'plant' => $emp['plant'] ?? null,
                'comp' => $emp['comp'] ?? null,
                'tglmasuk' => $emp['tglmasuk'] ?? null,
                'divisi' => $emp['divisi'] ?? null,
                'dept' => $emp['dept'] ?? null,
                'jabatan' => $emp['jabatan'] ?? null,
                'kode_jabatan' => $emp['kode_jabatan'] ?? null,
                'role' => $emp['role'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        return $rows;
    }




    public function payslipView(Request $request)
    {
        $nik = session('nik');

        $rows = PayrollPeriodEmployee::with('period')
            ->where('nik', $nik)
            ->join('payroll_periods', 'payroll_period_employees.payroll_period_id', '=', 'payroll_periods.id')
            ->orderBy('payroll_periods.period_year', 'desc')
            ->orderBy('payroll_periods.period_month', 'desc')
            ->select('payroll_period_employees.*')
            ->get();

        $comp  = (string) ($rows->first()?->comp ?: '0001');
        $plant = (string) ($rows->first()?->plant ?: '0001');

        $salaryData = $rows->map(function ($emp) use ($comp, $plant) {
            $validFrom = $emp->period
                ? sprintf('%04d%02d', $emp->period->period_year, $emp->period->period_month)
                : '';

            return [
                'employee_id' => $emp->id,
                'period' => $emp->period ? $emp->period->period_name : '-',
                'valid_from' => $validFrom,
                'comp' => $comp,
                'plant' => $plant,
            ];
        })->values()->toArray();

        $totalSlip = count($salaryData);
        $latestPeriod = $totalSlip > 0 ? $salaryData[0]['period'] : '-';

        return view('payslip.payslip-view.index', compact('salaryData', 'totalSlip', 'latestPeriod'));
    }

    /**
     * Halaman "Slip Gaji" (menu user): download slip berdasarkan pilihan bulan & tahun.
     * Tidak bergantung pada periode yang di-generate admin.
     */
    public function slipGajiView(Request $request)
    {
        $nik = session('nik');

        // Ambil comp/plant dari row mana pun milik user (fallback 0001)
        $emp = PayrollPeriodEmployee::where('nik', $nik)->first();

        $comp  = (string) ($emp->comp ?: '0001');
        $plant = (string) ($emp->plant ?: '0001');

        // Daftar tahun dari 2020 sampai tahun berjalan
        $currentYear = (int) date('Y');
        $years = range(2020, $currentYear);

        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return view('payslip.slip-gaji.index', compact('years', 'comp', 'plant', 'bulan'));
    }

    /**
     * Validasi tanggal lahir yang diketik user terhadap API biodata.
     */
    public function verifyBirthDate(Request $request)
    {
        $request->validate([
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer',
            'birth_date' => 'required|string',
            'connection' => 'nullable|string',
        ]);

        $nik = session('nik');

        // Ambil comp/plant dari row mana pun milik user (fallback 0001)
        $emp = PayrollPeriodEmployee::where('nik', $nik)->first();

        $comp  = (string) ($emp->comp ?: '0001');
        $plant = (string) ($emp->plant ?: '0001');

        $actualBirth = ApiHelper::getBirthDate($nik);
        $typed = ApiHelper::normalizeBirthDate($request->birth_date);

        if (!$actualBirth || !$typed) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat memverifikasi tanggal lahir. Silakan coba lagi atau hubungi admin.',
            ], 422);
        }

        if ($typed !== $actualBirth) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal lahir tidak sesuai dengan data biodata Anda.',
            ], 422);
        }

        $validFrom = sprintf('%04d%02d', (int) $request->year, (int) $request->month);

        $connection = $request->connection ?: 'organik';

        $link = ApiHelper::buatLinkSlip($validFrom, $comp, $plant, $nik, $actualBirth, $connection);

        return response()->json([
            'success' => true,
            'url' => $link,
        ]);
    }

    public function getPeriods()
    {
        $periods = PayrollPeriod::orderBy('period_year', 'desc')
            ->orderBy('period_month', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $periods,
        ]);
    }

    public function deletePeriod($id)
    {
        $period = PayrollPeriod::find($id);

        if (!$period) {
            return response()->json([
                'success' => false,
                'message' => 'Periode tidak ditemukan.',
            ], 404);
        }

        try {
            DB::connection('db_payslip')->beginTransaction();

            PayrollPeriodEmployee::where('payroll_period_id', $period->id)->delete();
            $period->delete();

            DB::connection('db_payslip')->commit();

            return response()->json([
                'success' => true,
                'message' => 'Periode ' . $period->period_name . ' berhasil dihapus.',
            ]);

        } catch (\Exception $e) {
            DB::connection('db_payslip')->rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus data.',
            ], 500);
        }
    }

    public function deleteEmployee($id)
    {
        $employee = PayrollPeriodEmployee::find($id);

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Data karyawan tidak ditemukan.',
            ], 404);
        }

        try {
            DB::connection('db_payslip')->beginTransaction();

            $periodId = $employee->payroll_period_id;
            $nama = $employee->nama;

            $employee->delete();

            $period = PayrollPeriod::find($periodId);
            if ($period) {
                $period->total_employees = PayrollPeriodEmployee::where('payroll_period_id', $periodId)->count();
                $period->save();
            }

            DB::connection('db_payslip')->commit();

            return response()->json([
                'success' => true,
                'message' => 'Data ' . $nama . ' berhasil dihapus.',
            ]);

        } catch (\Exception $e) {
            DB::connection('db_payslip')->rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus data.',
            ], 500);
        }
    }


    public function getSummary()
    {
        $totalPeriods = PayrollPeriod::count();
        $totalEmployees = PayrollPeriodEmployee::count();

        return response()->json([
            'success' => true,
            'data' => [
                'total_periods' => $totalPeriods,
                'total_employees' => $totalEmployees,
            ],
        ]);
    }
}