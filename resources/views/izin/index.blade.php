<x-app-layout>
    <script src="https://cdn.tailwindcss.com"></script>

    <div class="min-h-screen bg-[#F4F5F7] py-6">
        <div class="max-w-[1440px] mx-auto px-6">

            {{-- HERO --}}
            <div class="relative overflow-hidden rounded-xl bg-gradient-to-r from-[#821313] via-[#A11616] to-[#D61E1E] shadow-lg">
                <div class="absolute right-0 top-0 h-40 w-40 rounded-full bg-white/10"></div>
                <div class="absolute right-24 -bottom-8 h-28 w-28 rounded-full bg-white/10"></div>

                <div class="relative flex flex-col gap-4 px-6 py-5 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/15 backdrop-blur">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-white">Izin &amp; Absensi</h1>
                            <p class="text-sm text-red-100">Ajukan cuti, sakit, dinas luar, dan pantau status persetujuan.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button onclick="modalAdd()"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-[#821313] shadow-sm transition hover:bg-red-50">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Leave
                        </button>
                        <button onclick="refreshData()"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/40 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/20">
                            <svg class="h-4 w-4 refresh-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            Refresh
                        </button>
                    </div>
                </div>
            </div>

            <!-- Loading Overlay -->
            <div id="loadingOverlay" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center">
                <div class="bg-white rounded-lg p-6 flex flex-col items-center">
                    <svg class="animate-spin h-10 w-10 text-red-700 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span class="text-gray-700">Memuat data...</span>
                </div>
            </div>

            <!-- Alert Messages -->
            <div id="alertSuccess" class="mt-4 hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl text-sm">
                <span id="successMessage"></span>
            </div>

            <div id="alertError" class="mt-4 hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
                <span id="errorMessage"></span>
            </div>

            {{-- SUMMARY --}}
            <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="rounded-xl bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Sisa Cuti</p>
                            <h2 class="text-2xl font-bold text-gray-800 leading-none"><span id="sisaCuti">0</span></h2>
                            <span class="text-xs text-gray-400">Hari</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Total Pengajuan</p>
                            <h2 class="text-2xl font-bold text-gray-800 leading-none" id="statTotal">0</h2>
                            <span class="text-xs text-gray-400">Data</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-50">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Menunggu</p>
                            <h2 class="text-2xl font-bold text-gray-800 leading-none" id="statPending">0</h2>
                            <span class="text-xs text-gray-400">Data</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-green-50">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Disetujui</p>
                            <h2 class="text-2xl font-bold text-gray-800 leading-none" id="statApproved">0</h2>
                            <span class="text-xs text-gray-400">Data</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- FILTER TOOLBAR --}}
            <div class="mt-4 rounded-xl bg-white p-5 shadow-sm border border-gray-100/80">
                <form id="filterForm" class="flex flex-col gap-4 lg:flex-row lg:items-end">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Cari</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400 group-focus-within:text-red-500 transition-colors duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                                </svg>
                            </div>
                            <input type="text" id="searchInput" placeholder="Cari tipe, status, keterangan..."
                                class="w-full rounded-lg border border-gray-300 bg-white pl-9 pr-3 py-2.5 text-sm shadow-sm focus:border-red-500 focus:ring-red-500 focus:ring-1">
                        </div>
                    </div>

                    <div class="flex-1 min-w-[150px]">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Dari Tanggal</label>
                        <input type="date" id="startDate" name="start_date"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-red-500 focus:ring-red-500 focus:ring-1">
                    </div>

                    <div class="flex-1 min-w-[150px]">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Sampai Tanggal</label>
                        <input type="date" id="endDate" name="end_date"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-red-500 focus:ring-red-500 focus:ring-1">
                    </div>

                    <div class="flex gap-2">
                                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#821313] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#A11616]">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                    </svg>
                                    Filter
                                </button>
                        <button type="button" onclick="resetFilters()"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            {{-- TABLE --}}
            <div class="mt-4 rounded-xl bg-white shadow-sm border border-gray-100 overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 bg-gray-50/50">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-medium text-gray-700">
                            <span class="text-gray-900 font-semibold" id="tableCounter">0</span> Pengajuan
                        </span>
                        <span class="h-4 w-px bg-gray-300"></span>
                        <span class="text-xs text-gray-400">Riwayat izin &amp; absensi Anda</span>
                    </div>
                </div>

                <div class="overflow-x-auto scrollbar-thin scrollbar-thumb-gray-300">
                    <table class="w-full" id="tblabsences">
                        <thead class="bg-gray-50/80 border-b border-gray-100">
                            <tr class="text-left">
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Type</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Input Date</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Start Date</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">End Date</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal Masuk Kembali</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Pengganti Tugas</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Time Off</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">File</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody" class="divide-y divide-gray-100 bg-white">
                            <!-- Data akan diisi oleh JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add New -->
    <div class="fixed inset-0 hidden items-center justify-center z-50 p-4" id="exampleModal">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" onclick="closeModal()"></div>
        <div class="relative z-10 w-full md:max-w-2xl max-h-[90vh] overflow-hidden rounded-2xl bg-white shadow-2xl flex flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50">
                        <svg class="h-5 w-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Form New Absence &amp; Attendance</h3>
                        <p class="text-xs text-gray-500">Lengkapi data pengajuan di bawah ini.</p>
                    </div>
                </div>
                <button onclick="closeModal()" aria-label="Tutup"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-6 py-5">
                <form id="add_absence_form" enctype="multipart/form-data">
                    @csrf
                    <div class="space-y-4">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Start Date <span class="text-red-600">*</span></label>
                                <input type="text" class="form-control datepicker w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-800 shadow-sm focus:border-red-500 focus:ring-2 focus:ring-red-100 focus:outline-none" name="startdate" id="startdate" placeholder="Pilih Tanggal Mulai" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">End Date <span class="text-red-600">*</span></label>
                                <input type="text" class="form-control datepicker w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-800 shadow-sm focus:border-red-500 focus:ring-2 focus:ring-red-100 focus:outline-none" name="enddate" id="enddate" placeholder="Pilih Tanggal Akhir" required>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tipe <span class="text-red-600">*</span></label>
                            <select class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-800 shadow-sm focus:border-red-500 focus:ring-2 focus:ring-red-100 focus:outline-none" name="absencestype" id="absencestype" required>
                                <option value="" selected disabled>--Pilih Tipe--</option>
                                <optgroup label="Absence Types" id="absenceTypes"></optgroup>
                                <optgroup label="Attendance Types" id="attendanceTypes"></optgroup>
                            </select>
                        </div>

                        <div id="suratcontainer" style="display: none;" class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <span id="suratlabel">Surat Dokter</span>
                                <span class="text-red-600">*</span>
                            </label>
                            <input type="file" class="w-full rounded-lg border border-gray-200 bg-white p-2 text-sm" name="buktiupload" id="buktiupload"
                                accept=".png,.pdf,.jpg,.jpeg,image/png,image/jpeg,application/pdf">
                            <small class="mt-1 block text-xs text-gray-500">Maksimal ukuran file: 10MB (format: JPG, JPEG, PNG, PDF)</small>
                            <small class="mt-0.5 block text-xs text-amber-600">Tips: Untuk file gambar besar, kompres terlebih dahulu agar upload lebih cepat</small>
                        </div>

                        <div id="dispencontainer" style="display: none;" class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Dispen</label>
                            <div id="dispenOptions" class="space-y-2"></div>
                        </div>

                        <div id="cuticontainer" style="display: none;" class="rounded-xl border border-red-100 bg-red-50/60 p-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-red-700/70">Sisa Cuti</p>
                                    <p class="text-2xl font-bold text-red-800 leading-none mt-1">
                                        <span id="sisaCutiModal">0</span>
                                        <span class="text-sm font-medium text-red-700/70">hari</span>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-gray-500">Sisa setelah pengajuan</p>
                                    <p class="text-xl font-bold text-gray-800 leading-none mt-1">
                                        <span id="sisaSetelahPengajuan">0</span>
                                        <span class="text-sm font-medium text-gray-500">hari</span>
                                    </p>
                                </div>
                            </div>
                            <input type="number" readonly class="hidden" name="sisacuti" id="sisacuti" value="0">
                        </div>

                        <div id="cutidetailcontainer" style="display: none;" class="rounded-xl border border-gray-100 bg-white p-4">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">Detail Cuti</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Hari Masuk Kembali <span class="text-red-600">*</span></label>
                                    <input type="text" class="form-control w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-800 shadow-sm focus:border-red-500 focus:ring-2 focus:ring-red-100 focus:outline-none" name="tanggal_masuk_kembali" id="tanggal_masuk_kembali" placeholder="Pilih Tanggal Masuk Kembali">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Pengganti Tugas <span class="text-red-600">*</span></label>
                                    <input type="text" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-800 shadow-sm focus:border-red-500 focus:ring-2 focus:ring-red-100 focus:outline-none" name="pengganti_tugas" id="pengganti_tugas" placeholder="Nama pengganti tugas">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan <span class="text-red-600">*</span></label>
                            <textarea class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-800 shadow-sm focus:border-red-500 focus:ring-2 focus:ring-red-100 focus:outline-none" id="keterangan" rows="4" name="keterangan" required></textarea>
                        </div>
                    </div>
                </form>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
                <button type="button" onclick="closeModal()"
                    class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">Close</button>
                <button type="button" id="btnSubmitAbsence"
                    class="rounded-lg bg-[#821313] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#A11616]">Submit</button>
            </div>
        </div>
    </div>

    <!-- Modal Foto -->
    <div id="fotoModal" class="fixed inset-0 hidden bg-black bg-opacity-75 z-50 items-center justify-center p-4">
        <div class="relative max-w-4xl max-h-full">
            <img id="modalFoto" src="" alt="Foto" class="max-w-full max-h-[90vh] object-contain rounded">
            <button onclick="closeFotoModal()" class="absolute top-4 right-4 bg-white rounded-full p-2 hover:bg-gray-200">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
    </div>

    <!-- Styles -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script> <!-- Toastr setelah jQuery -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>
    
    <script>
        // API Base URL
        // const API_BASE_URL = 'https://web.kobin.co.id/api/hris/izin/get_izin.php';
        // const API_POST_URL = 'https://web.kobin.co.id/api/hris/izin/post_izin.php';

        const API_BASE_URL = '{{ App\Helpers\ApiHelper::getApiUrl('izin/get_izin.php') }}';
        const API_POST_URL = '{{ App\Helpers\ApiHelper::getApiUrl('izin/post_izin.php') }}';

        // console.log('ðŸ“¡ API_BASE_URL:', API_BASE_URL);
        // console.log('ðŸ“¡ API_POST_URL:', API_POST_URL);

        // Ambil NIK dari session Laravel
        const USER_NIK = '{{ session('nik') }}';
        const USER_PLANT = '{{ session('plant', 'DEFAULT') }}';
        
        // State management
        let allData = [];
        let referenceData = {
            tipe_absen: [],
            tipe_ijin: [],
            tipe_dispen: [],
            sisa_cuti: 0,
            valid_from: ''
        };

        // DOM Elements
        const loadingOverlay = document.getElementById('loadingOverlay');
        const tableBody = document.getElementById('tableBody');
        const startDateInput = document.getElementById('startDate');
        const endDateInput = document.getElementById('endDate');
        const alertSuccess = document.getElementById('alertSuccess');
        const alertError = document.getElementById('alertError');
        const successMessage = document.getElementById('successMessage');
        const errorMessage = document.getElementById('errorMessage');
        const sisaCutiSpan = document.getElementById('sisaCuti');

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            if (!USER_NIK) {
                showAlert('error', 'NIK tidak ditemukan dalam session');
                return;
            }
            
            setDefaultDates();
            initializeDatepickers();
            loadReferenceData();
            
            // Event listeners
            document.getElementById('filterForm').addEventListener('submit', function(e) {
                e.preventDefault();
                filterData();
            });

        });

        $(document).ready(function() {
            // Re-initialize datepicker ketika modal dibuka
            $('#exampleModal').on('shown.bs.modal', function() {
                if (window.startDatePicker) {
                    window.startDatePicker.setDate(new Date());
                }
                if (window.endDatePicker) {
                    window.endDatePicker.setDate(new Date());
                }
            });
        });

        // Set default dates (bulan ini)
        function setDefaultDates() {
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            
            startDateInput.value = formatDateForInput(firstDay);
            endDateInput.value = formatDateForInput(lastDay);
        }

        // Initialize datepickers
        function initializeDatepickers() {
            const minAllowedDate = getMinAllowedDate();

            // Flatpickr untuk start date
            window.startDatePicker = flatpickr("#startdate", {
                locale: "id",
                dateFormat: "d/m/Y",
                allowInput: true,
                minDate: minAllowedDate,
                onChange: function(selectedDates, dateStr, instance) {
                    // Update end date jika tipe attendance
                    const tipe = $('#absencestype').val();
                    if (tipe && isAttendanceType(tipe)) {
                        $('#enddate').val(dateStr);
                    }
                    
                    // Update minDate end date jika end date aktif
                    if (window.endDatePicker && !window.endDatePicker.isDisabled) {
                        if (selectedDates.length > 0) {
                            window.endDatePicker.set('minDate', selectedDates[0]);
                        }
                    }

                    updateSisaSetelahPengajuan();
                }
            });

            // Flatpickr untuk end date
            window.endDatePicker = flatpickr("#enddate", {
                locale: "id",
                dateFormat: "d/m/Y",
                allowInput: true,
                minDate: minAllowedDate,
                onChange: function() {
                    updateSisaSetelahPengajuan();
                }
            });
            
            // Tambahkan property untuk menandai status disabled
            window.endDatePicker.isDisabled = false;

            // Flatpickr untuk tanggal masuk kembali
            window.masukKembaliPicker = flatpickr("#tanggal_masuk_kembali", {
                locale: "id",
                dateFormat: "d/m/Y",
                allowInput: true,
                onChange: function() {
                    updateSisaSetelahPengajuan();
                }
            });
        }

        // Hitung sisa cuti setelah pengajuan (sisa awal - jumlah hari pengajuan)
        function hitungJumlahHariPengajuan(startStr, endStr) {
            const start = parseFormDateToDate(startStr);
            const end = parseFormDateToDate(endStr);
            if (!start || !end) return 0;

            start.setHours(0, 0, 0, 0);
            end.setHours(0, 0, 0, 0);
            if (end < start) return 0;

            return Math.round((end - start) / 86400000) + 1;
        }

        function updateSisaSetelahPengajuan() {
            const sisaAwal = parseInt($('#sisacuti').val()) || 0;
            const jumlahHari = hitungJumlahHariPengajuan($('#startdate').val(), $('#enddate').val());
            const sisaSetelah = Math.max(0, sisaAwal - jumlahHari);
            $('#sisaSetelahPengajuan').text(sisaSetelah);
            $('#sisaCutiModal').text(sisaAwal);
        }

        // Update fungsi modalAdd untuk menggunakan Flatpickr
        function modalAdd() {
            $('#exampleModal').removeClass('hidden').addClass('flex');
            
            // Set tanggal menggunakan Flatpickr
            const today = new Date();
            const todayFormatted = formatDateToDMY(today);
            
            if (window.startDatePicker) {
                window.startDatePicker.setDate(today);
            }
            
            // Reset end date ke normal
            if (window.endDatePicker && window.endDatePicker.isDisabled) {
                // Re-initialize Flatpickr untuk end date
                window.endDatePicker = flatpickr("#enddate", {
                    locale: "id",
                    dateFormat: "d/m/Y",
                    allowInput: true,
                    minDate: getMinAllowedDate(),
                    onChange: function() {
                        updateSisaSetelahPengajuan();
                    }
                });
                window.endDatePicker.isDisabled = false;
            } else if (!window.endDatePicker) {
                window.endDatePicker = flatpickr("#enddate", {
                    locale: "id",
                    dateFormat: "d/m/Y",
                    allowInput: true,
                    minDate: getMinAllowedDate(),
                    onChange: function() {
                        updateSisaSetelahPengajuan();
                    }
                });
                window.endDatePicker.isDisabled = false;
            }
            
            if (window.endDatePicker) {
                window.endDatePicker.setDate(today);
                window.endDatePicker.set('minDate', getMinAllowedDate() || today);
            }
            
            $('#absencestype').val('');
            $('#suratcontainer').hide();
            $('#cuticontainer').hide();
            $('#cutidetailcontainer').hide();
            $('#dispencontainer').hide();
            $('#keterangan').val('');
            $('#buktiupload').val('');

            // Reset field cuti detail
            if (window.masukKembaliPicker) {
                window.masukKembaliPicker.clear();
            } else {
                $('#tanggal_masuk_kembali').val('');
            }
            $('#pengganti_tugas').val('');

            // Sisa cuti awal selalu ambil ulang dari reference data (nilai terbaru dari API)
            $('#sisacuti').val(getSisaCutiNormal());

            // Reset end date ke normal (tidak readonly)
            $('#enddate').prop('readonly', false);
            $('#enddate').removeClass('bg-gray-100');

            // Sinkronkan kartu sisa cuti (tipe belum dipilih -> tersembunyi)
            syncSisaCutiCard();
        }

        // Ambil sisa cuti normal (SQL Server) dari reference data
        function getSisaCutiNormal() {
            const sisa = referenceData && referenceData.sisa_cuti;
            if (sisa === null || sisa === undefined) return 0;

            const extract = function(v) {
                if (v === null || v === undefined) return null;
                if (typeof v === 'number') return isNaN(v) ? null : v;
                if (typeof v === 'string') {
                    const n = parseInt(v, 10);
                    return isNaN(n) ? null : n;
                }
                if (typeof v === 'object') {
                    const keys = ['SisaCuti', 'sisa_cuti', 'sisaCuti', 'Sisa'];
                    for (const k of keys) {
                        if (v[k] !== undefined && v[k] !== null && v[k] !== '') {
                            const n = parseInt(v[k], 10);
                            if (!isNaN(n)) return n;
                        }
                    }
                }
                return null;
            };

            if (Array.isArray(sisa)) {
                if (sisa.length === 0) return 0;
                const match = sisa.find(row => row && String(row.PersonnelNo || row.personnelno || '') === String(USER_NIK));
                const val = extract(match || sisa[0]);
                return val === null ? 0 : val;
            }

            const val = extract(sisa);
            return val === null ? 0 : val;
        }

        // Apakah jenis dispen carryover (Ambil sisa cuti tahun kemarin) sedang dipilih
        function isCarryoverDispenSelected() {
            return $('input[name=jenisdispen]:checked').val() === '9999';
        }

        // Ambil saldo carryover dari radio dispen terpilih (null jika tidak tersedia)
        function getCarryoverSisa() {
            const val = $('input[name=jenisdispen]:checked').data('sisa');
            if (val === '' || val === undefined || val === null) return null;
            const n = parseInt(val, 10);
            return isNaN(n) ? null : n;
        }

        // Atur tampil/sembunyi kartu Sisa Cuti + nilai sisa awal sesuai tipe & jenis dispen.
        // - 1100 (CUTI PRIBADI) : selalu tampil, saldo normal spPAValidasiCuti40
        // - 1300 (CUTI KHUSUS)  : hanya tampil jika dispen 9999 (carryover), saldo carryover
        // - tipe lain           : disembunyikan
        function syncSisaCutiCard() {
            const tipe = $('#absencestype').val();
            let show = false;
            let sisaAwal = getSisaCutiNormal();

            if (tipe === '1100') {
                show = true;
            } else if (tipe === '1300' && isCarryoverDispenSelected()) {
                show = true;
                const sisaCarry = getCarryoverSisa();
                if (sisaCarry !== null) {
                    sisaAwal = sisaCarry;
                }
            }

            $('#sisacuti').val(sisaAwal);
            if (show) {
                $('#cuticontainer').show();
            } else {
                $('#cuticontainer').hide();
            }

            updateSisaSetelahPengajuan();
        }

        function getMinAllowedDate() {
            const today = new Date();

            // Mulai tanggal 23, tanggal minimum yang bisa dipilih adalah tanggal 21 bulan ini.
            if (today.getDate() >= 23) {
                return new Date(today.getFullYear(), today.getMonth(), 21);
            }

            return null;
        }

        function parseFormDateToDate(dateStr) {
            if (!dateStr) return null;

            if (typeof dateStr === 'string' && dateStr.includes('/')) {
                const parts = dateStr.split('/');
                if (parts.length === 3) {
                    const day = parseInt(parts[0], 10);
                    const month = parseInt(parts[1], 10) - 1;
                    const year = parseInt(parts[2], 10);
                    const parsed = new Date(year, month, day);
                    return isNaN(parsed.getTime()) ? null : parsed;
                }
            }

            const parsed = new Date(dateStr);
            return isNaN(parsed.getTime()) ? null : parsed;
        }

        function isDateBeforeMinAllowed(dateStr) {
            const minAllowedDate = getMinAllowedDate();
            if (!minAllowedDate) return false;

            const selectedDate = parseFormDateToDate(dateStr);
            if (!selectedDate) return false;

            selectedDate.setHours(0, 0, 0, 0);
            minAllowedDate.setHours(0, 0, 0, 0);
            return selectedDate < minAllowedDate;
        }

        function formatDateToDMY(date) {
            if (!date) return '';
            
            try {
                // Jika date adalah string, konversi ke Date object
                if (typeof date === 'string') {
                    // Cek format YYYY-MM-DD
                    if (date.includes('-')) {
                        const parts = date.split(' ');
                        const datePart = parts[0].split('-');
                        if (datePart.length === 3) {
                            date = new Date(datePart[0], datePart[1] - 1, datePart[2]);
                        }
                    }
                    // Cek format dd/mm/yyyy
                    else if (date.includes('/')) {
                        const parts = date.split('/');
                        if (parts.length === 3) {
                            date = new Date(parts[2], parts[1] - 1, parts[0]);
                        }
                    }
                }
                
                // Jika date sudah Date object
                if (date instanceof Date && !isNaN(date)) {
                    const day = String(date.getDate()).padStart(2, '0');
                    const month = String(date.getMonth() + 1).padStart(2, '0');
                    const year = date.getFullYear();
                    return `${day}/${month}/${year}`;
                }
                
                return '';
            } catch (e) {
                console.error('Error formatting date:', e);
                return '';
            }
        }

        // Fungsi bantuan untuk format dd/mm/yyyy
        function formatDateToDMY(date) {
            const day = String(date.getDate()).padStart(2, '0');
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const year = date.getFullYear();
            return `${day}/${month}/${year}`;
        }

        // Format date untuk input date
        function formatDateForInput(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        // Format tanggal dari API
        function formatAPIDate(dateStr) {
            if (!dateStr) return '-';
            try {
                if (/^\d{4}-\d{2}-\d{2}$/.test(String(dateStr))) {
                    const parts = String(dateStr).split('-');
                    return `${parts[2]}/${parts[1]}/${parts[0]}`;
                }
                const date = new Date(dateStr);
                if (isNaN(date.getTime())) return dateStr;
                
                const day = String(date.getDate()).padStart(2, '0');
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const year = date.getFullYear();
                return `${day}/${month}/${year}`;
            } catch (e) {
                return dateStr;
            }
        }

        // Show/Hide Loading
        function showLoading() {
            loadingOverlay.classList.remove('hidden');
        }

        function hideLoading() {
            loadingOverlay.classList.add('hidden');
        }

        // Show Alert
        function showAlert(type, message) {
            if (type === 'success') {
                successMessage.textContent = message;
                alertSuccess.classList.remove('hidden');
                setTimeout(() => {
                    alertSuccess.classList.add('hidden');
                }, 3000);
            } else {
                errorMessage.textContent = message;
                alertError.classList.remove('hidden');
                setTimeout(() => {
                    alertError.classList.add('hidden');
                }, 5000);
            }
            
            // Also show toastr
            if (type === 'success') {
                toastr.success(message);
            } else {
                toastr.error(message);
            }
        }

        // Populate type options
        function populateTypeOptions() {
            const absenceSelect = $('#absencestype');
            absenceSelect.empty().append('<option value="" selected disabled>--Pilih Tipe--</option>');
            
            // Add absence types
            if (referenceData.tipe_absen && referenceData.tipe_absen.length > 0) {
                const absenceGroup = $('<optgroup label="Absence Types"></optgroup>');
                referenceData.tipe_absen.forEach(item => {
                    let nama = item.nama || item.Nama;
                    if (item.Code == '1200') nama = 'SAKIT';
                    if (item.Code == '1300') nama = 'CUTI KHUSUS';
                    absenceGroup.append(`<option value="${item.Code}">${nama}</option>`);
                });
                absenceSelect.append(absenceGroup);
            }
            
            // Add attendance types
            if (referenceData.tipe_ijin && referenceData.tipe_ijin.length > 0) {
                const attendanceGroup = $('<optgroup label="Attendance Types"></optgroup>');
                referenceData.tipe_ijin.forEach(item => {
                    attendanceGroup.append(`<option value="${item.Code}">${item.Nama || item.nama}</option>`);
                });
                absenceSelect.append(attendanceGroup);
            }
            
            // Populate dispen options
            if (referenceData.tipe_dispen && referenceData.tipe_dispen.length > 0) {
                let dispenHtml = '';
                referenceData.tipe_dispen.forEach((item, i) => {
                    const hariText = item.Hari > 0
                        ? (item.Hari >= 28 ? `(${Math.round(item.Hari/30)} bulan)` : `(${item.Hari} hari)`)
                        : '';
                    dispenHtml += `
                        <div class="flex items-center mb-2">
                            <input type="radio" class="mr-2" name="jenisdispen" id="dispen-${i}" value="${item.Code}" data-tahun="${item.tahun || ''}" data-sisa="${item.SisaEfektif || ''}" required>
                            <label for="dispen-${i}">${item.Keterangan || item.Nama} ${hariText}</label>
                        </div>
                    `;
                });
                $('#dispenOptions').html(dispenHtml)
            } else {
                console.warn('Data dispen kosong atau tidak ditemukan');
                $('#dispenOptions').html('<p class="text-red-500">Data dispen tidak tersedia</p>');
            }
        }

        // Filter data
        function filterData() {
            const start = startDateInput.value;
            const end = endDateInput.value;
            
            let filtered = [...allData];
            
            // Filter by date range
            if (start && end) {
                const startDateObj = new Date(start);
                const endDateObj = new Date(end);
                endDateObj.setHours(23, 59, 59, 999); // Sampai akhir hari
                
                filtered = filtered.filter(item => {
                    const itemDateStr = item.created || item.Crtd || item.ValidFrom;
                    const itemDate = new Date(convertToSortableDate(itemDateStr));
                    return itemDate >= startDateObj && itemDate <= endDateObj;
                });
            }
            
            // Sort filtered data dengan format yang benar
            filtered.sort((a, b) => {
                const dateA = convertToSortableDate(a.created || a.Crtd || a.ValidFrom || 0);
                const dateB = convertToSortableDate(b.created || b.Crtd || b.ValidFrom || 0);
                return dateB.localeCompare(dateA); // Descending
            });
            
            renderTable(filtered);
        }

        function convertToSortableDate(dateStr) {
            if (!dateStr) return '0000-00-00';
            
            try {
                // Handle berbagai format tanggal
                let date;
                
                // Cek format dd/mm/yyyy (dari flatpickr)
                if (typeof dateStr === 'string' && dateStr.includes('/')) {
                    const parts = dateStr.split('/');
                    if (parts.length === 3) {
                        // Asumsi format dd/mm/yyyy
                        date = new Date(parts[2], parts[1] - 1, parts[0]);
                    }
                } else {
                    // Coba parse sebagai Date object
                    date = new Date(dateStr);
                }
                
                // Validasi date
                if (date && !isNaN(date.getTime())) {
                    const year = date.getFullYear();
                    const month = String(date.getMonth() + 1).padStart(2, '0');
                    const day = String(date.getDate()).padStart(2, '0');
                    return `${year}-${month}-${day}`;
                }
                
                return '0000-00-00';
            } catch (e) {
                console.warn('Error converting date:', dateStr, e);
                return '0000-00-00';
            }
        }

        // Render table
        function renderTable(data) {
            if (!data || data.length === 0) {
                renderEmptyTable();
                return;
            }

            let html = '';
            
            // Sorting data berdasarkan Input Date (created) secara default
            data.sort((a, b) => {
                const dateA = convertToSortableDate(a.created || a.Crtd || a.ValidFrom || 0);
                const dateB = convertToSortableDate(b.created || b.Crtd || b.ValidFrom || 0);
                return dateB.localeCompare(dateA); // Descending (terbaru di atas)
            });
            
            data.forEach((item, index) => {
                // Determine badge color and status text (tema lembut ala orientation)
                let badgeClass = 'bg-gray-50 text-gray-700 border-gray-200';
                let dotClass = 'bg-gray-400';
                let statusText = 'Unknown';

                // Logika sesuai dengan kode PHP Anda
                if (item.status === 0) {
                    // Status 0 = ditolak. Bedakan siapa yang menolak via approval/approval2.
                    badgeClass = 'bg-red-50 text-red-700 border-red-100';
                    dotClass = 'bg-red-500';
                    if (item.approval === 0) {
                        statusText = 'Ditolak Apv1';
                    } else if (item.approval === 1 && (item.approval2 === 0 || item.approval2 === null)) {
                        statusText = 'Ditolak Apv2';
                    } else {
                        statusText = 'Rejected';
                    }
                } else if (item.status === null || item.status === '') {
                    // Status NULL atau kosong = Cancel (dari cancel_izin.php, status jadi null)
                    badgeClass = 'bg-gray-50 text-gray-600 border-gray-200';
                    dotClass = 'bg-gray-400';
                    statusText = 'Cancel';
                } else {
                    // Status tidak 0 (berarti 1 atau lainnya)
                    if (item.approval === 0) {
                        badgeClass = 'bg-amber-50 text-amber-700 border-amber-100';
                        dotClass = 'bg-amber-500';
                        statusText = 'Need Approve 1';
                    } else if (item.approval === 1 && item.approval2 === 0) {
                        badgeClass = 'bg-amber-50 text-amber-700 border-amber-100';
                        dotClass = 'bg-amber-500';
                        statusText = 'Need Approve 2';
                    } else if (item.approval === 1 && item.approval2 === 1) {
                        badgeClass = 'bg-green-50 text-green-700 border-green-100';
                        dotClass = 'bg-green-500';
                        statusText = 'Approved';
                    }
                }
                
                // File upload link
                let fileHtml = '<span class="text-gray-400">--</span>';
                if (item.fileupload && item.fileupload !== '') {
                    const fileName = item.fileupload.split('/').pop(); // Ambil nama file
                    
                    // Deteksi tipe dari prefix nama file
                    let folder = 'cuti-khusus'; // default
                    if (fileName.startsWith('1200_')) {
                        folder = 'sakit';
                    } else if (fileName.startsWith('1300_')) {
                        folder = 'cuti-khusus';
                    }
                    
                    // Ekstrak tahun dan bulan dari nama file atau gunakan current
                    const dateMatch = fileName.match(/(\d{4})-(\d{2})-\d{2}/);
                    const tahun = dateMatch ? dateMatch[1] : new Date().getFullYear();
                    const bulan = dateMatch ? dateMatch[2] : String(new Date().getMonth() + 1).padStart(2, '0');
                    
                    const laravelFileUrl = `/storage/izin/${tahun}/${bulan}/${folder}/${fileName}`;
                    
                    fileHtml = `<a href="${laravelFileUrl}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 border border-blue-100 transition hover:bg-blue-100">View</a>`;
                }
                
                // Action buttons
                let actionHtml = '';
                if (item.approval2 === 1 || item.status === 0) {
                    actionHtml = `<button class="rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-400 cursor-not-allowed" disabled>Cancel</button>`;
                } else {
                    // Ambil tanggal dari berbagai kemungkinan field
                    const startDateStr = item.validfrom || item.ValidFrom || item.sd;
                    const endDateStr = item.enddate || item.EndDate || item.ed;
                    
                    actionHtml = `<button class="cancel-btn rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 border border-red-100 transition hover:bg-red-100"
                        data-personnelno="${item.personnelno}" 
                        data-startdate="${startDateStr}" 
                        data-enddate="${endDateStr}">
                        Cancel
                    </button>`;
                }

                
                // Print button for approved dinas luar
                if (item.approval2 === 1 && String(item.absencetype) === '1400') {
                    const printData = btoa(JSON.stringify({
                        nik: item.personnelno,
                        v_date: item.sd || item.ValidFrom,
                        e_date: item.ed || item.EndDate
                    }));
                    actionHtml += `<button class="print-btn ml-1 rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 border border-amber-100 transition hover:bg-amber-100" onclick="doPrint('${printData}')">
                        Print
                    </button>`;
                }

                // Print button untuk CUTI PRIBADI (1100) & CUTI KHUSUS (1300)
                const kodeTipeCuti = String(item.absencetype || '');
                if (item.usage === 'ABSENCE' && (kodeTipeCuti === '1100' || kodeTipeCuti === '1300')) {
                    const sisaCutiPrint = (item.sisa_cuti_setelah_pengajuan !== null && item.sisa_cuti_setelah_pengajuan !== undefined && item.sisa_cuti_setelah_pengajuan !== '')
                        ? item.sisa_cuti_setelah_pengajuan
                        : item.sisa_cuti_awal;
                    const printCutiData = encodeBase64Json({
                        nama: item.firstname,
                        nik: item.personnelno,
                        jabatan: item.jabatan,
                        departemen: item.departemen,
                        jenis: kodeTipeCuti,
                        jumlahHari: (item.jumlah_hari !== null && item.jumlah_hari !== undefined && item.jumlah_hari !== '') ? item.jumlah_hari : item.timeoff,
                        tanggalMulai: item.sd || item.ValidFrom || item.validfrom,
                        tanggalSelesai: item.ed || item.EndDate || item.enddate,
                        tanggalMasukKembali: item.tanggal_masuk_kembali,
                        penggantiTugas: item.pengganti_tugas,
                        sisaCuti: sisaCutiPrint,
                        tanggalPengajuan: item.created || item.Crtd || item.crtd,
                        createdAt: item.created || item.Crtd || item.crtd,
                        diajukanOleh: item.firstname,
                        disetujuiOleh: item.approval1by,
                        diketahuiOleh: item.approval2by,
                        approval1: item.approval,
                        approval2: item.approval2,
                        approvalDate: item.approval_date,
                        approval2Date: item.approval2_date,
                        status: item.status
                    });
                    actionHtml += `<button class="print-btn ml-1 rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 border border-amber-100 transition hover:bg-amber-100" onclick="doPrintCuti('${printCutiData}')">
                        Print
                    </button>`;
                }
                
                html += `
                    <tr class="transition hover:bg-red-50/30">
                        <td class="px-4 py-3 text-sm text-gray-700">${item.tipe || '-'}</td>
                        <td class="px-4 py-3 text-sm text-gray-600" data-order="${convertToSortableDate(item.created || item.Crtd)}">${formatAPIDate(item.created || item.Crtd)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600" data-order="${convertToSortableDate(item.validfrom || item.ValidFrom)}">${formatAPIDate(item.validfrom || item.ValidFrom)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600" data-order="${convertToSortableDate(item.enddate || item.EndDate)}">${formatAPIDate(item.enddate || item.EndDate)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap" data-order="${convertToSortableDate(item.tanggal_masuk_kembali)}">${formatAPIDate(item.tanggal_masuk_kembali)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">${item.pengganti_tugas || '-'}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">${item.timeoff || 0}</td>
                        <td class="px-4 py-3 text-sm">${fileHtml}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1.5 rounded-full ${badgeClass} px-2.5 py-0.5 text-xs font-medium border">
                                <span class="h-1.5 w-1.5 rounded-full ${dotClass}"></span>
                                ${statusText}
                            </span>
                            ${item.reason_cancel ? `<div class="mt-1 text-xs text-red-600"><i>Alasan: ${item.reason_cancel}</i></div>` : ''}
                        </td>
                        <td class="px-4 py-3 text-center">${actionHtml}</td>
                    </tr>
                `;
            });

            // Destroy DataTable LAMA sebelum menulis ulang tbody.
            // destroy() mengembalikan DOM tabel ke state saat init pertama; kalau dipanggil
            // setelah innerHTML, baris hasil filter tertimpa kembali oleh data lama.
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tblabsences')) {
                $('#tblabsences').DataTable().destroy();
            }

            tableBody.innerHTML = html;

            updateStatistics(data);

            // Initialize DataTable langsung (sinkron) setelah tbody diisi
            const dt = $('#tblabsences').DataTable({
                order: [[1, 'desc']], // Sort by column index 1 (Input Date) descending
                pageLength: 25,
                dom: 'rtip',
                language: {
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                }
            });

            // Pencarian hanya diterapkan saat tombol Filter ditekan (bukan saat mengetik)
            const searchInput = document.getElementById('searchInput');
            const searchTerm = searchInput ? searchInput.value.trim() : '';
            if (searchTerm) {
                dt.search(searchTerm).draw();
            }

            // Samakan counter header dengan jumlah baris yang benar-benar tampil
            const elCounter = document.getElementById('tableCounter');
            if (elCounter) {
                elCounter.textContent = dt.rows({ search: 'applied' }).count();
            }
        }

        // Hitung kartu statistik + counter tabel
        function updateStatistics(data) {
            const list = data || [];
            const total = list.length;
            let pending = 0;
            let approved = 0;

            list.forEach(item => {
                const isApproved = item.approval === 1 && item.approval2 === 1;
                if (isApproved) {
                    approved++;
                } else if (item.status !== 0 && item.status !== null && item.status !== '') {
                    pending++;
                }
            });

            const elTotal = document.getElementById('statTotal');
            const elPending = document.getElementById('statPending');
            const elApproved = document.getElementById('statApproved');
            const elCounter = document.getElementById('tableCounter');

            if (elTotal) elTotal.textContent = total;
            if (elPending) elPending.textContent = pending;
            if (elApproved) elApproved.textContent = approved;
            if (elCounter) elCounter.textContent = total;
        }

        // Render empty table
        function renderEmptyTable() {
            updateStatistics([]);

            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tblabsences')) {
                $('#tblabsences').DataTable().destroy();
            }

            tableBody.innerHTML = `
                <tr>
                    <td colspan="10" class="px-4 py-12 text-center text-gray-500">
                        <div class="flex flex-col items-center justify-center">
                            <svg class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <p class="text-sm text-gray-500">Tidak ada pengajuan ditemukan</p>
                            <p class="text-xs text-gray-400 mt-1">Klik tombol "Leave" untuk membuat pengajuan baru</p>
                        </div>
                    </td>
                </tr>
            `;
        }

        // Reset filters
        function resetFilters() {
            setDefaultDates();
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.value = '';
            }
            renderTable(allData);
        }

        // Refresh data
        function refreshData() {
            const refreshIcon = document.querySelector('.refresh-icon');
            refreshIcon.classList.add('animate-spin');
            
            // Force reload dengan menghapus cache
            setTimeout(() => {
                window.location.reload();
            }, 3000); // Delay 3 detik sebelum reload
        }

        // Modifikasi loadReferenceData dengan parameter force refresh
        async function loadReferenceData(forceRefresh = false) {
            try {
                showLoading();
                
                // Tambahkan timestamp untuk menghindari cache
                const timestamp = forceRefresh ? `&_=${Date.now()}` : '';
                const url = `${API_BASE_URL}?endpoint=absence&nik=${USER_NIK}&tahun=${new Date().getFullYear()}&plant=${USER_PLANT}${timestamp}`;
                
                console.log('Fetching:', url);
                
                // HAPUS header yang bermasalah, cukup gunakan timestamp di URL
                const response = await fetch(url);
                
                const result = await response.json();
                
                console.log('API Response:', result);
                
                if (result.success) {
                    allData = result.data || [];
                    referenceData = result.reference_data || {};
                    
                    // Update sisa cuti
                    const sisaCutiNormal = getSisaCutiNormal();
                    if (sisaCutiSpan) {
                        sisaCutiSpan.textContent = sisaCutiNormal;
                    }
                    $('#sisacuti').val(sisaCutiNormal);
                    syncSisaCutiCard();
                    
                    // Populate select options
                    populateTypeOptions();
                    
                    // Render table
                    renderTable(allData);
                    
                    showAlert('success', 'Data berhasil dimuat');
                } else {
                    throw new Error(result.message || 'Gagal memuat data');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('error', 'Gagal memuat data: ' + error.message);
                renderEmptyTable();
            } finally {
                hideLoading();
            }
        }

        function closeModal() {
            $('#exampleModal').removeClass('flex').addClass('hidden');
        }

        function parseDate(dateStr) {
            if (!dateStr) return null;
            
            try {
                // Coba parse dengan Date object
                let date = new Date(dateStr);
                
                // Jika valid, return
                if (!isNaN(date.getTime())) {
                    return date;
                }
                
                // Handle format "18 Mar 2026"
                const months = {
                    'Jan': 0, 'Feb': 1, 'Mar': 2, 'Apr': 3, 'May': 4, 'Jun': 5,
                    'Jul': 6, 'Aug': 7, 'Sep': 8, 'Oct': 9, 'Nov': 10, 'Dec': 11,
                    'January': 0, 'February': 1, 'March': 2, 'April': 3, 'May': 4, 'June': 5,
                    'July': 6, 'August': 7, 'September': 8, 'October': 9, 'November': 10, 'December': 11
                };
                
                // Split string
                const parts = dateStr.split(' ');
                if (parts.length === 3) {
                    const day = parseInt(parts[0]);
                    const month = months[parts[1]];
                    const year = parseInt(parts[2]);
                    
                    if (!isNaN(day) && month !== undefined && !isNaN(year)) {
                        return new Date(year, month, day);
                    }
                }
                
                return null;
            } catch (e) {
                console.error('Error parsing date:', e);
                return null;
            }
        }

        // Fungsi untuk format ke YYYY-MM-DD
        function formatToYYYYMMDD(dateStr) {
            const date = parseDate(dateStr);
            if (!date) return dateStr;
            
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        // Cancel button handler
        $(document).on('click', '.cancel-btn', function() {
            const personnelno = $(this).data('personnelno');
            const startdate = $(this).data('startdate');
            const enddate = $(this).data('enddate');
            
            console.log('Data asli dari database:', {
                personnelno: personnelno,
                startdate: startdate,
                enddate: enddate
            });
            
            // Format tanggal ke YYYY-MM-DD
            const formattedStart = formatToYYYYMMDD(startdate);
            const formattedEnd = formatToYYYYMMDD(enddate);
            
            console.log('Data setelah format YYYY-MM-DD:', {
                personnelno: personnelno,
                startdate: formattedStart,
                enddate: formattedEnd
            });
            
            // Validasi format tanggal
            if (!formattedStart || !formattedEnd || formattedStart.includes('undefined')) {
                console.error('Gagal memformat tanggal:', {startdate, enddate});
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Format tanggal tidak valid'
                });
                return;
            }
            
            Swal.fire({
                title: "Cancel Pengajuan?",
                text: "Apakah Anda Yakin untuk Cancel pengajuan ini?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Ya, Cancel!',
                cancelButtonText: 'Batal',
                input: 'textarea',
                inputLabel: 'Alasan Cancel',
                inputPlaceholder: 'Masukkan Alasan Cancel...',
                inputValidator: (value) => {
                    if (!value) {
                        return 'Anda harus mengisi Alasan Cancel!';
                    }
                },
                preConfirm: (reason) => {
                    return submitCancel(personnelno, formattedStart, formattedEnd, reason);
                }
            });
        });

        // Fungsi untuk submit cancel ke backend
        async function submitCancel(nik, startdate, enddate, reason) {
            try {
                // Tampilkan loading
                Swal.fire({
                    title: 'Memproses...',
                    text: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Buat FormData
                const formData = new FormData();
                formData.append('nik', nik);
                formData.append('startdate', startdate);
                formData.append('enddate', enddate);
                formData.append('reason', reason);
                
                // Kirim ke backend cancel_izin.php
                const apiUrlCancel = '{{ App\Helpers\ApiHelper::getApiUrl('izin/cancel_izin.php') }}';

                // console.log('ðŸ“¡ apiUrlCancel:', apiUrlCancel);

                const response = await fetch(apiUrlCancel, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                Swal.close();
                
                if (result.success) {
                    await Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: result.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    
                    // Reload data tanpa reload halaman
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                    
                    return true;
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: result.message || 'Terjadi kesalahan saat cancel'
                    });
                    return false;
                }
                
            } catch (error) {
                console.error('Error:', error);
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal menghubungi server: ' + error.message
                });
                return false;
            }
        }

        // Auto-isi & readonly keterangan untuk dispen carryover (code 9999)
        function handleDispenKeterangan() {
            const selected = $('input[name=jenisdispen]:checked').val();
            if (selected === '9999') {
                const $radio = $('input[name=jenisdispen]:checked');
                const tahun = $radio.data('tahun') || '';
                const tahunText = tahun ? ` (${tahun})` : '';
                $('#keterangan').val(`AMBIL SISA CUTI TAHUN KEMARIN${tahunText}`);
                $('#keterangan').prop('readonly', true);
            } else {
                $('#keterangan').prop('readonly', false);
            }
            // Sinkronkan kartu sisa cuti (khusus 1300: tampil hanya saat 9999 terpilih)
            syncSisaCutiCard();
        }

        $(document).on('change', 'input[name=jenisdispen]', function() {
            handleDispenKeterangan();
        });

        // Type change handler
        $('#absencestype').change(function() {
            const val = $(this).val();
            
            // Handle container visibility
            if (val === '1200' || val === '1300') {
                $('#suratcontainer').show();
                $('#buktiupload').prop('required', true);
            } else {
                $('#suratcontainer').hide();
                $('#buktiupload').prop('required', false);
            }

            if (val === '1200') {
                $('#suratlabel').text('Surat Dokter');
            }

            // Detail cuti (masuk kembali + pengganti tugas) -> CUTI PRIBADI 1100 & CUTI KHUSUS 1300
            if (val === '1100' || val === '1300') {
                $('#cutidetailcontainer').show();
                $('#tanggal_masuk_kembali').prop('required', true);
                $('#pengganti_tugas').prop('required', true);
            } else {
                $('#cutidetailcontainer').hide();
                $('#tanggal_masuk_kembali').prop('required', false);
                $('#pengganti_tugas').prop('required', false);
            }

            if (val === '1300') {
                $('#dispencontainer').show();
                $('input[name=jenisdispen]').prop('required', true);
                $('#suratlabel').text('Bukti Upload');
                handleDispenKeterangan();
            } else {
                $('#dispencontainer').hide();
                $('input[name=jenisdispen]').prop('checked', false).prop('required', false);
                $('#keterangan').prop('readonly', false);
                // Reset kartu sisa cuti ke saldo normal sesuai tipe terpilih
                syncSisaCutiCard();
            }
            
            // CEK APAKAH INI ATTENDANCE
            if (isAttendanceType(val)) {
                console.log('Tipe attendance terpilih:', val);
                
                // Set end date = start date
                const startDateValue = $('#startdate').val();
                $('#enddate').val(startDateValue);
                
                // Nonaktifkan end date Flatpickr sepenuhnya
                if (window.endDatePicker) {
                    window.endDatePicker.destroy(); // Hancurkan instance Flatpickr
                    window.endDatePicker = null; // Set ke null
                    window.endDatePicker = {
                        isDisabled: true,
                        setDate: function() {}, // Dummy function
                        set: function() {} // Dummy function
                    };
                }
                
                // Buat input biasa (non-flatpickr)
                $('#enddate').prop('readonly', true);
                $('#enddate').addClass('bg-gray-100');
                $('#enddate').off('click'); // Hapus event click flatpickr
                
            } else {
                // Untuk absence, aktifkan kembali end date
                if (window.endDatePicker && window.endDatePicker.isDisabled) {
                    // Re-initialize Flatpickr untuk end date
                    window.endDatePicker = flatpickr("#enddate", {
                        locale: "id",
                        dateFormat: "d/m/Y",
                        allowInput: true,
                        minDate: getMinAllowedDate(),
                        onChange: function() {
                            updateSisaSetelahPengajuan();
                        }
                    });
                    window.endDatePicker.isDisabled = false;
                } else if (!window.endDatePicker) {
                    // Buat baru jika belum ada
                    window.endDatePicker = flatpickr("#enddate", {
                        locale: "id",
                        dateFormat: "d/m/Y",
                        allowInput: true,
                        minDate: getMinAllowedDate(),
                        onChange: function() {
                            updateSisaSetelahPengajuan();
                        }
                    });
                    window.endDatePicker.isDisabled = false;
                }
                
                $('#enddate').prop('readonly', false);
                $('#enddate').removeClass('bg-gray-100');
                
                // Set minDate end date berdasarkan start date
                if (window.startDatePicker) {
                    const startDate = window.startDatePicker.selectedDates[0];
                    if (startDate && window.endDatePicker) {
                        window.endDatePicker.set('minDate', startDate);
                    }
                }
            }

            // Hitung ulang sisa cuti setelah pengajuan setiap tipe berubah
            updateSisaSetelahPengajuan();
        });

        // Submit button handler - MODIFIED TO USE FETCH API
        $('#btnSubmitAbsence').click(async function() {
    const tipe = $('#absencestype').val();
    
    if (!tipe) {
        Swal.fire('Error', 'Pilih tipe terlebih dahulu', 'error');
        return;
    }
    
    // CEK APAKAH INI ATTENDANCE
    const isAttendance = isAttendanceType(tipe);

    const startDateValue = $('#startdate').val();
    const endDateValue = $('#enddate').val();
    if (isDateBeforeMinAllowed(startDateValue) || isDateBeforeMinAllowed(endDateValue)) {
        Swal.fire('Error', 'Mulai tanggal 23, hanya boleh pilih tanggal 21 bulan ini dan setelahnya.', 'error');
        return;
    }
    
    // Validasi khusus untuk attendance
    if (isAttendance) {
        if (!$('#keterangan').val()) {
            Swal.fire('Error', 'Keterangan Harus Diisi!', 'error');
            return;
        }
        
        // Pastikan end date sama dengan start date untuk attendance
        const startDate = $('#startdate').val();
        $('#enddate').val(startDate);
        
        // Submit ke endpoint attendance
        await submitAttendance(tipe);
            } else {
                // Validasi untuk absence (seperti biasa)
                if (tipe === '1200' || tipe === '1300') {
                    const fileInput = $('#buktiupload')[0];
                    if (!fileInput.files.length) {
                        Swal.fire('Error', 'Upload Bukti File masih kosong!', 'error');
                        return;
                    }
                    
                    // Validate file type
                    const file = fileInput.files[0];
                    const allowedTypes = ['image/png', 'image/jpeg', 'image/jpg', 'application/pdf'];
                    const allowedExtensions = ['.png', '.jpg', '.jpeg', '.pdf'];
                    const fileName = file.name;
                    const fileExtension = '.' + fileName.split('.').pop().toLowerCase();
                    const fileType = file.type;
                    
                    if (!allowedExtensions.includes(fileExtension) || !allowedTypes.includes(fileType)) {
                        Swal.fire('Error', 'File harus berformat PNG, JPG, JPEG, atau PDF!', 'error');
                        $('#buktiupload').val(''); // Clear the file input
                        return;
                    }
                    
                    // Optional: Validate file size (max 10MB)
                    const maxSize = 10 * 1024 * 1024; // 10MB
                    if (file.size > maxSize) {
                        Swal.fire('Error', 'Ukuran file maksimal 10MB!', 'error');
                        $('#buktiupload').val('');
                        return;
                    }
                }
                
                if (tipe === '1100') {
                    const sisaCuti = parseInt($('#sisacuti').val());
                    if (sisaCuti === 0) {
                        Swal.fire('Gagal', 'Sisa Cuti Anda sudah habis!', 'error');
                        return;
                    }
                }

                // Wajib untuk CUTI PRIBADI (1100) & CUTI KHUSUS (1300)
                if (tipe === '1100' || tipe === '1300') {
                    if (!$('#tanggal_masuk_kembali').val()) {
                        Swal.fire('Error', 'Hari masuk kembali wajib diisi!', 'error');
                        return;
                    }
                    if (!$('#pengganti_tugas').val().trim()) {
                        Swal.fire('Error', 'Pengganti tugas wajib diisi!', 'error');
                        return;
                    }
                }
                
                if (!$('#keterangan').val()) {
                    Swal.fire('Error', 'Keterangan Harus Diisi!', 'error');
                    return;
                }
                
                // Submit ke endpoint absence
                await submitAbsence(tipe);
            }
        });

        // Update submitAttendance function - pastikan enddate dikirim
        async function submitAttendance(tipe) {
            Swal.fire({
                title: 'Menyimpan...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            try {
                const formData = new FormData();
                formData.append('nik', USER_NIK);
                formData.append('plant', USER_PLANT);
                formData.append('startdate', $('#startdate').val());
                formData.append('enddate', $('#enddate').val()); // Pastikan enddate ikut terkirim
                formData.append('absencestype', tipe);
                formData.append('keterangan', $('#keterangan').val());
                
                // Kirim ke endpoint attendance
                const response = await fetch(`${API_POST_URL}?endpoint=attendance`, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                Swal.close();
                
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: result.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    
                    closeModal();
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: result.message || 'Terjadi kesalahan'
                    });
                }
                
            } catch (error) {
                console.error('Error:', error);
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal menghubungi server'
                });
            }
        }

        // Fungsi untuk submit absence (TAMBAHKAN INI!)
        async function submitAbsence(tipe) {
            Swal.fire({
                title: 'Menyimpan...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            try {
                // Prepare form data untuk PHP backend
                const formData = new FormData();
                formData.append('nik', USER_NIK);
                formData.append('plant', USER_PLANT);
                formData.append('startdate', $('#startdate').val());
                formData.append('enddate', $('#enddate').val());
                formData.append('absencestype', tipe);
                formData.append('keterangan', $('#keterangan').val());
                formData.append('sisacuti', $('#sisacuti').val());

                // Detail cuti (CUTI PRIBADI 1100 & CUTI KHUSUS 1300)
                if (tipe === '1100' || tipe === '1300') {
                    formData.append('tanggal_masuk_kembali', $('#tanggal_masuk_kembali').val());
                    formData.append('pengganti_tugas', $('#pengganti_tugas').val());
                }
                
                // Add jenisdispen if type is 1300
                if (tipe === '1300') {
                    const jenisDispen = $('input[name=jenisdispen]:checked').val();
                    if (!jenisDispen) {
                        Swal.fire('Error', 'Pilih jenis dispen terlebih dahulu', 'error');
                        return;
                    }
                    formData.append('jenisdispen', jenisDispen);
                }
                
                // Add file if type is 1200 or 1300
                if (tipe === '1200' || tipe === '1300') {
                    const file = $('#buktiupload')[0].files[0];
                    
                    // Add validation here as well
                    const allowedExtensions = ['.png', '.jpg', '.jpeg', '.pdf'];
                    const fileName = file.name;
                    const fileExtension = '.' + fileName.split('.').pop().toLowerCase();
                    
                    if (!allowedExtensions.includes(fileExtension)) {
                        Swal.fire('Error', 'File harus berformat PNG, JPG, JPEG, atau PDF!', 'error');
                        return;
                    }
                    
                    // Optional: Validate file size (max 5MB)
                    const maxSize = 5 * 1024 * 1024; // 5MB
                    if (file.size > maxSize) {
                        Swal.fire('Error', 'Ukuran file maksimal 5MB!', 'error');
                        return;
                    }
                    
                    // Upload file ke Laravel
                    const laravelFormData = new FormData();
                    laravelFormData.append('file', file);
                    laravelFormData.append('nik', USER_NIK);
                    laravelFormData.append('tipe', tipe);
                    laravelFormData.append('startdate', $('#startdate').val());
                    laravelFormData.append('enddate', $('#enddate').val());
                    
                    const laravelResponse = await fetch('/izin/upload-file', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: laravelFormData
                    });

                    const laravelResult = await laravelResponse.json();

                    if (laravelResult.success) {
                        // Kirim path file ke backend PHP
                        formData.append('laravel_file_path', laravelResult.data.file_path);
                    } else {
                        Swal.fire('Error', 'Gagal upload file ke server', 'error');
                        return;
                    }
                }
                
                // Send to PHP API
                const response = await fetch(API_POST_URL, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                Swal.close();
                
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: result.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    
                    closeModal();
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: result.message || 'Terjadi kesalahan'
                    });
                }
                
            } catch (error) {
                console.error('Error:', error);
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal menghubungi server'
                });
            }
        }

        function isAttendanceType(tipe) {
            const attendanceTypes = ['2100', '2200', '2300', '2400', '2500'];
            return attendanceTypes.includes(tipe);
        }

        // Fungsi untuk mengatur end date berdasarkan tipe
        function handleEndDateByType(tipe) {
            const startDateValue = $('#startdate').val();
            
            if (isAttendanceType(tipe)) {
                // Untuk attendance, end date = start date dan di-lock
                $('#enddate').val(startDateValue);
                $('#enddate').prop('readonly', true);
                $('#enddate').addClass('bg-gray-100'); // Tambah style untuk menunjukkan readonly
            } else {
                // Untuk absence, end date bisa diubah
                $('#enddate').prop('readonly', false);
                $('#enddate').removeClass('bg-gray-100');
                
                // Set minDate end date berdasarkan start date
                if (window.startDatePicker && window.endDatePicker) {
                    const startDate = window.startDatePicker.selectedDates[0];
                    if (startDate) {
                        window.endDatePicker.set('minDate', startDate);
                    }
                }
            }
        }

        // Encode objek ke base64 yang aman untuk Unicode
        function encodeBase64Json(obj) {
            const json = JSON.stringify(obj);
            return btoa(unescape(encodeURIComponent(json)));
        }

        // Print function (dinas luar / 1400)
        function doPrint(encodedData) {
            try {
                // Test decode untuk memastikan format benar
                const testDecode = atob(encodedData);
                const testParams = JSON.parse(testDecode);
                console.log('Print params:', testParams);

                // Buka halaman print blade dengan parameter data
                const printUrl = `/print-page?data=${encodedData}`;
                window.open(printUrl, '_blank');
            } catch (e) {
                console.error('Error encoding print data:', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal memproses data print'
                });
            }
        }

        // Print function (cuti pribadi 1100 / cuti khusus 1300)
        function doPrintCuti(encodedData) {
            try {
                const printUrl = `/print-cuti?data=${encodeURIComponent(encodedData)}`;
                window.open(printUrl, '_blank');
            } catch (e) {
                console.error('Error encoding print data:', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal memproses data print cuti'
                });
            }
        }

        // Foto modal
        function openFotoModal(url) {
            $('#modalFoto').attr('src', url);
            $('#fotoModal').removeClass('hidden').addClass('flex');
        }

        function closeFotoModal() {
            $('#fotoModal').removeClass('flex').addClass('hidden');
        }
    </script>

    <style>
        /* ===== Safety net padding/border form control =====
           Tailwind preflight me-reset padding & border-width input/select/textarea
           sehingga teks jadi mepet dan border hilang. Aturan ini memaksa nilai aman. */
        #exampleModal input[type="text"],
        #exampleModal input[type="number"],
        #exampleModal input[type="date"],
        #exampleModal select,
        #exampleModal textarea,
        #searchInput,
        #startDate,
        #endDate {
            padding: 0.625rem 0.75rem !important;
            border-width: 1px !important;
            border-style: solid !important;
            border-color: #d1d5db !important;
            border-radius: 0.5rem !important;
            background-color: #fff !important;
            font-size: 0.875rem !important;
            line-height: 1.35 !important;
            color: #1f2937 !important;
            min-height: 42px;
            box-sizing: border-box !important;
            appearance: none;
            -webkit-appearance: none;
        }

        /* Placeholder & select dropdown panah */
        #exampleModal select,
        #absencestype {
            padding-right: 2.25rem !important;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%236b7280'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z' clip-rule='evenodd'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 0.65rem center !important;
            background-size: 1.1rem 1.1rem !important;
        }

        /* Search icon: beri ruang kiri lebih */
        #searchInput {
            padding-left: 2.5rem !important;
        }

        /* Textarea jangan dipaksa min-height kecil */
        #exampleModal textarea {
            min-height: 110px;
            padding: 0.75rem !important;
        }

        /* Fokus ring merah, konsisten */
        #exampleModal input:focus,
        #exampleModal select:focus,
        #exampleModal textarea:focus,
        #searchInput:focus,
        #startDate:focus,
        #endDate:focus {
            border-color: #dc2626 !important;
            outline: none !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15) !important;
        }

        /* Input readonly (hidden field sisacuti) tidak perlu ikut aturan tampilan */
        #exampleModal input[type="number"][readonly].hidden,
        #exampleModal input.hidden {
            display: none !important;
            padding: 0 !important;
            min-height: 0 !important;
        }

        /* List radio jenis dispen */
        #dispenOptions label {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            color: #374151;
            cursor: pointer;
        }

        #dispenOptions label:hover {
            background-color: #fef2f2;
        }

        #dispenOptions input[type="radio"] {
            min-height: 0 !important;
            width: 1rem !important;
            height: 1rem !important;
            padding: 0 !important;
            border-radius: 9999px !important;
            accent-color: #821313;
        }

        /* Input tanggal: kembalikan ikon kalender bawaan browser */
        #startDate,
        #endDate,
        #exampleModal input[type="date"] {
            -webkit-appearance: auto !important;
            appearance: auto !important;
        }

        /* Input file */
        #exampleModal input[type="file"] {
            padding: 0.5rem !important;
            border: 1px solid #d1d5db !important;
            border-radius: 0.5rem !important;
            background: #fff !important;
            font-size: 0.8rem !important;
            color: #4b5563 !important;
        }

        /* ===== DataTables shell ===== */
        .dataTables_wrapper {
            padding: 0 1rem 1rem !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .dataTables_length,
        .dataTables_filter {
            display: none !important; /* pakai toolbar sendiri */
        }

        .dataTables_info {
            margin: 0.75rem 0.25rem !important;
            color: #6b7280 !important;
            font-size: 0.8rem !important;
        }

        .dataTables_paginate {
            margin: 0.75rem 0.25rem !important;
            display: flex !important;
            gap: 0.25rem !important;
            flex-wrap: wrap !important;
            justify-content: flex-end !important;
        }

        .dataTables_paginate .paginate_button {
            padding: 0.375rem 0.7rem !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 0.6rem !important;
            background: #fff !important;
            color: #374151 !important;
            cursor: pointer !important;
            font-size: 0.8rem !important;
            font-weight: 600 !important;
            transition: all 0.15s !important;
        }

        .dataTables_paginate .paginate_button:hover:not(.disabled):not(.current) {
            background: #fef2f2 !important;
            border-color: #fca5a5 !important;
            color: #821313 !important;
        }

        .dataTables_paginate .paginate_button.current {
            background: #821313 !important;
            border-color: #821313 !important;
            color: #fff !important;
            box-shadow: 0 2px 6px rgba(130, 19, 19, 0.25) !important;
        }

        .dataTables_paginate .paginate_button.disabled {
            opacity: 0.45 !important;
            cursor: not-allowed !important;
            pointer-events: none !important;
        }

        /* ===== Tabel ===== */
        #tblabsences {
            width: 100% !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
        }

        #tblabsences thead th {
            background-color: #f9fafb !important;
            color: #6b7280 !important;
            font-size: 0.68rem !important;
            font-weight: 700 !important;
            letter-spacing: 0.06em !important;
            text-transform: uppercase !important;
            padding: 12px 16px !important;
            border-bottom: 1px solid #f1f5f9 !important;
            white-space: nowrap;
        }

        #tblabsences tbody td {
            border-bottom: 1px solid #f1f5f9 !important;
        }

        #tblabsences tbody tr:hover {
            background-color: #fef2f2 !important;
        }

        #tblabsences tbody tr:last-child td {
            border-bottom: none !important;
        }

        /* Sort arrow DataTables */
        #tblabsences thead th.sorting:after,
        #tblabsences thead th.sorting_asc:after,
        #tblabsences thead th.sorting_desc:after {
            color: #9ca3af !important;
            opacity: 0.8 !important;
        }

        /* ===== Scrollbar ===== */
        .scrollbar-thin::-webkit-scrollbar {
            height: 8px;
            width: 8px;
        }

        .scrollbar-thin::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .scrollbar-thin::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }

        .scrollbar-thin::-webkit-scrollbar-thumb:hover {
            background: #a1a1a1;
        }

        /* ===== Flatpickr tema merah ===== */
        .flatpickr-calendar {
            font-family: inherit;
            border-radius: 0.75rem;
            border: 1px solid #e5e7eb;
            box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.15);
        }

        .flatpickr-day.selected,
        .flatpickr-day.selected:hover {
            background-color: #821313;
            border-color: #821313;
        }

        .flatpickr-day.today {
            border-color: #821313;
        }

        .flatpickr-day.today:hover {
            background-color: #fef2f2;
            color: #821313;
        }

        .flatpickr-input[readonly] {
            background-color: #fff;
            cursor: pointer;
        }

        .flatpickr-calendar.open {
            z-index: 9999 !important;
        }

        /* ===== Input readonly ===== */
        input[readonly].bg-gray-100 {
            background-color: #f3f4f6;
        }

        /* ===== Modal ===== */
        #exampleModal.flex {
            display: flex;
        }

        #fotoModal.flex {
            display: flex;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .animate-spin {
            animation: spin 1s linear infinite;
        }

        @media (max-width: 768px) {
            #tblabsences tbody td {
                padding: 0.5rem 0.5rem !important;
                font-size: 0.75rem !important;
            }

            .dataTables_paginate {
                justify-content: center !important;
            }
        }
    </style>
</x-app-layout>
