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
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-white">History Approval</h1>
                            <p class="text-sm text-red-100">Riwayat pengajuan izin &amp; cuti yang telah diproses.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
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
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Total Riwayat</p>
                            <h2 class="text-2xl font-bold text-gray-800 leading-none" id="statTotal">0</h2>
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
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Ditolak</p>
                            <h2 class="text-2xl font-bold text-gray-800 leading-none" id="statRejected">0</h2>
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
                            <input type="text" id="searchInput" placeholder="Cari nama, tipe, keterangan..."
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
                            <span class="text-gray-900 font-semibold" id="tableCounter">0</span> Riwayat
                        </span>
                        <span class="h-4 w-px bg-gray-300"></span>
                        <span class="text-xs text-gray-400">Riwayat persetujuan izin &amp; cuti</span>
                    </div>
                </div>

                <div class="overflow-x-auto scrollbar-thin scrollbar-thumb-gray-300">
                    <table class="w-full" id="historyTable">
                        <thead class="bg-gray-50/80 border-b border-gray-100">
                            <tr class="text-left">
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Type</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Input Date</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Start Date</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">End Date</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal Masuk Kembali</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Pengganti Tugas</th>
                                <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Keterangan</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Approve 1</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Approve 2</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">File</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Print</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <script>
        // API Base URL
        const API_BASE_URL = '{{ App\Helpers\ApiHelper::getApiUrl('history/get_history.php') }}';

        console.log('📡 API URL:', API_BASE_URL);

        // Ambil NIK dari session Laravel
        const USER_NIK = '{{ session('nik') }}';
        const USER_PLANT = '{{ session('plant', 'DEFAULT') }}';

        // State management
        let allData = [];

        // DOM Elements
        const loadingOverlay = document.getElementById('loadingOverlay');
        const tableBody = document.getElementById('tableBody');
        const startDateInput = document.getElementById('startDate');
        const endDateInput = document.getElementById('endDate');
        const alertSuccess = document.getElementById('alertSuccess');
        const alertError = document.getElementById('alertError');
        const successMessage = document.getElementById('successMessage');
        const errorMessage = document.getElementById('errorMessage');
        const searchInput = document.getElementById('searchInput');

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            if (!USER_NIK) {
                showAlert('error', 'NIK tidak ditemukan dalam session');
                return;
            }

            setDefaultDates();
            loadHistoryData();

            // Event listeners
            document.getElementById('filterForm').addEventListener('submit', function(e) {
                e.preventDefault();
                filterData();
            });

            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    if ($.fn.DataTable && $.fn.DataTable.isDataTable('#historyTable')) {
                        const dt = $('#historyTable').DataTable();
                        dt.search(this.value.trim()).draw();
                        updateTableCounter(dt);
                    }
                });
            }
        });

        // Set default dates (awal tahun s/d akhir tahun berjalan)
        function setDefaultDates() {
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), 0, 1);
            const lastDay = new Date(today.getFullYear(), 11, 31);

            startDateInput.value = formatDateForInput(firstDay);
            endDateInput.value = formatDateForInput(lastDay);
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
            if (/^\d{4}-\d{2}-\d{2}$/.test(String(dateStr))) {
                const parts = String(dateStr).split('-');
                return `${parts[2]}/${parts[1]}/${parts[0]}`;
            }
            try {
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

        // Load history data from API
        async function loadHistoryData() {
            try {
                showLoading();

                const url = `${API_BASE_URL}?nik=${USER_NIK}&plant=${USER_PLANT}&start_date=${startDateInput.value}&end_date=${endDateInput.value}&_=${Date.now()}`;

                console.log('Fetching:', url);

                const response = await fetch(url);
                const result = await response.json();

                console.log('API Response:', result);

                if (result.success) {
                    allData = result.data || [];
                    renderTable(allData);
                    showAlert('success', 'Data history berhasil dimuat');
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

        // Filter data -> minta ulang ke API dengan rentang tanggal baru
        function filterData() {
            loadHistoryData();
        }

        // Reset filters -> balik ke default awal s/d akhir tahun, lalu muat ulang
        function resetFilters() {
            setDefaultDates();
            if (searchInput) searchInput.value = '';
            loadHistoryData();
        }

        // Refresh data
        function refreshData() {
            const refreshIcon = document.querySelector('.refresh-icon');
            refreshIcon.classList.add('animate-spin');

            setTimeout(() => {
                window.location.reload();
            }, 2000);
        }

        // Get badge class based on status
        function getBadgeClass(status) {
            if (status === 1) {
                return 'bg-green-500';
            } else if (status === 0) {
                return 'bg-red-500';
            } else {
                return 'bg-yellow-500';
            }
        }

        function getStatusText(status, approval, approval2) {
            if (status === 0) {
                return 'Rejected';
            } else {
                if (approval === 0) {
                    return 'Need Approve 1';
                } else if (approval === 1 && (approval2 === 0 || approval2 === null)) {
                    return 'Need Approve 2';
                } else if (approval === 1 && approval2 === 1) {
                    return 'Approved';
                }
            }
            return 'Unknown';
        }

        function updateTableCounter(dt) {
            const elCounter = document.getElementById('tableCounter');
            if (!elCounter) return;
            if (dt) {
                elCounter.textContent = dt.rows({ search: 'applied' }).count();
            }
        }

        // Hitung statistik ringkasan
        function updateStatistics(data) {
            const list = data || [];
            const total = list.length;
            let approved = 0;
            let pending = 0;
            let rejected = 0;

            list.forEach(item => {
                const statusText = item.status_text || '';
                if (statusText === 'Approved') {
                    approved++;
                } else if (statusText === 'Rejected') {
                    rejected++;
                } else {
                    pending++;
                }
            });

            const elTotal = document.getElementById('statTotal');
            const elApproved = document.getElementById('statApproved');
            const elPending = document.getElementById('statPending');
            const elRejected = document.getElementById('statRejected');

            if (elTotal) elTotal.textContent = total;
            if (elApproved) elApproved.textContent = approved;
            if (elPending) elPending.textContent = pending;
            if (elRejected) elRejected.textContent = rejected;
        }

        // Render table
        function renderTable(data) {
            if (!data || data.length === 0) {
                renderEmptyTable();
                return;
            }

            // Destroy instance lama SEBELUM mengubah DOM, agar DataTables tidak me-restore baris lama
            if ($.fn.DataTable.isDataTable('#historyTable')) {
                $('#historyTable').DataTable().destroy();
            }

            let html = '';

            data.forEach((item, index) => {
                // Ambil status dari response API
                const badgeClass = item.badge;
                const statusText = item.status_text;

                // Map badge API ke pill Tailwind + dot
                let pillClass = 'bg-gray-50 text-gray-700 border-gray-200';
                let dotClass = 'bg-gray-400';
                if (badgeClass === 'success') {
                    pillClass = 'bg-green-50 text-green-700 border-green-100';
                    dotClass = 'bg-green-500';
                } else if (badgeClass === 'warning') {
                    pillClass = 'bg-amber-50 text-amber-700 border-amber-100';
                    dotClass = 'bg-amber-500';
                } else if (badgeClass === 'danger') {
                    pillClass = 'bg-red-50 text-red-700 border-red-100';
                    dotClass = 'bg-red-500';
                }

                // File upload link
                let fileHtml = '<span class="text-gray-400">--</span>';
                if (item.fileupload && item.fileupload !== '') {
                    // Langsung gunakan path dari database, karena sudah lengkap
                    // Contoh value: izin/2026/05/cuti-khusus/1300_20623033_2026-06-08_1778664366.jpg
                    const laravelFileUrl = `/storage/${item.fileupload}`;

                    fileHtml = `<a href="${laravelFileUrl}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 border border-blue-100 transition hover:bg-blue-100">View</a>`;
                }

                // Print button untuk CUTI PRIBADI (1100) & CUTI KHUSUS (1300)
                let printHtml = '<span class="text-gray-400">--</span>';
                const kodeTipeCuti = String(item.kode_tipe || '');
                if (item.type === 'absences' && (kodeTipeCuti === '1100' || kodeTipeCuti === '1300')) {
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
                        tanggalMulai: item.sd,
                        tanggalSelesai: item.ed,
                        tanggalMasukKembali: item.tanggal_masuk_kembali,
                        penggantiTugas: item.pengganti_tugas,
                        sisaCuti: sisaCutiPrint,
                        tanggalPengajuan: item.created_date || item.crtd,
                        createdAt: item.created_date || item.crtd,
                        diajukanOleh: item.firstname,
                        disetujuiOleh: item.approval1by,
                        diketahuiOleh: (item.approval2by && item.approval2by !== '-') ? item.approval2by : '',
                        approval1: item.approval,
                        approval2: item.approval2,
                        approvalDate: item.approval_date,
                        approval2Date: item.approval2_date,
                        status: item.status
                    });
                    printHtml = `<button class="rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 border border-amber-100 transition hover:bg-amber-100 print-btn" onclick="doPrintCuti('${printCutiData}')">Print</button>`;
                }

                html += `
                    <tr class="transition hover:bg-red-50/30">
                        <td class="px-4 py-3 text-sm font-medium text-gray-800">${item.firstname || '-'}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">${item.tipe || '-'}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 text-center whitespace-nowrap" data-order="${toSortableTimestamp(item.crtd)}">${formatAPIDate(item.crtd)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 text-center whitespace-nowrap" data-order="${toSortableTimestamp(item.validfrom)}">${formatAPIDate(item.validfrom)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 text-center whitespace-nowrap" data-order="${toSortableTimestamp(item.enddate)}">${formatAPIDate(item.enddate)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 text-center whitespace-nowrap" data-order="${toSortableTimestamp(item.tanggal_masuk_kembali)}">${formatAPIDate(item.tanggal_masuk_kembali)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">${item.pengganti_tugas || '-'}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 text-left max-w-xs break-words">${item.ShortText || '-'}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 text-center whitespace-nowrap">${item.approval1by || '—'}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 text-center whitespace-nowrap">${item.approval2by || '—'}</td>
                        <td class="px-4 py-3 text-center">${fileHtml}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">${printHtml}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 rounded-full ${pillClass} px-2.5 py-0.5 text-xs font-medium border">
                                <span class="h-1.5 w-1.5 rounded-full ${dotClass}"></span>
                                ${statusText}
                            </span>
                        </td>
                    </tr>
                `;
            });

            tableBody.innerHTML = html;

            updateStatistics(data);

            // Initialize DataTable (destroy sudah dilakukan sebelum DOM ditulis)
            const dt = $('#historyTable').DataTable({
                order: [[2, 'desc']], // Sort by Input Date
                pageLength: 25,
                dom: 'rtip',
                columnDefs: [
                    { orderable: false, targets: [8, 9, 10, 11, 12] }
                ],
                language: {
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(difilter dari _MAX_ total data)',
                    zeroRecords: 'Tidak ada data yang ditemukan',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                }
            });

            // Terapkan pencarian yang sedang aktif
            const searchTerm = searchInput ? searchInput.value.trim() : '';
            if (searchTerm) {
                dt.search(searchTerm).draw();
            }

            updateTableCounter(dt);
        }

        function toSortableTimestamp(dateStr) {
            if (!dateStr) return '0';
            try {
                const date = new Date(dateStr);
                if (isNaN(date.getTime())) return '0';
                return date.getTime().toString(); // pakai milliseconds, pasti akurat
            } catch(e) {
                return '0';
            }
        }

        // Render empty table
        function renderEmptyTable() {
            // Destroy instance lama SEBELUM mengubah DOM
            if ($.fn.DataTable.isDataTable('#historyTable')) {
                $('#historyTable').DataTable().destroy();
            }

            updateStatistics([]);

            tableBody.innerHTML = `
                <tr>
                    <td colspan="13" class="px-4 py-12 text-center text-gray-500">
                        <div class="flex flex-col items-center justify-center">
                            <svg class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                            </svg>
                            <p class="text-sm text-gray-500">Tidak ada data ditemukan</p>
                            <p class="text-xs text-gray-400 mt-1">Coba ubah rentang tanggal pencarian</p>
                        </div>
                    </td>
                </tr>
            `;

            const elCounter = document.getElementById('tableCounter');
            if (elCounter) elCounter.textContent = '0';
        }

        // Encode objek ke base64 yang aman untuk Unicode
        function encodeBase64Json(obj) {
            const json = JSON.stringify(obj);
            return btoa(unescape(encodeURIComponent(json)));
        }

        // Print function (cuti pribadi 1100 / cuti khusus 1300)
        function doPrintCuti(encodedData) {
            try {
                const printUrl = `/print-cuti?data=${encodeURIComponent(encodedData)}`;
                window.open(printUrl, '_blank');
            } catch (e) {
                console.error('Error encoding print data:', e);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Gagal memproses data print cuti'
                    });
                }
            }
        }

        // Foto modal functions
        function openFotoModal(url) {
            document.getElementById('modalFoto').src = url;
            document.getElementById('fotoModal').classList.remove('hidden');
            document.getElementById('fotoModal').classList.add('flex');
        }

        function closeFotoModal() {
            document.getElementById('fotoModal').classList.remove('flex');
            document.getElementById('fotoModal').classList.add('hidden');
        }
    </script>

    <style>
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
        #historyTable {
            width: 100% !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
        }

        #historyTable thead th {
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

        #historyTable tbody td {
            border-bottom: 1px solid #f1f5f9 !important;
            vertical-align: middle !important;
        }

        #historyTable tbody tr:hover {
            background-color: #fef2f2 !important;
        }

        #historyTable tbody tr:last-child td {
            border-bottom: none !important;
        }

        /* Sort arrow DataTables */
        #historyTable thead th.sorting:after,
        #historyTable thead th.sorting_asc:after,
        #historyTable thead th.sorting_desc:after {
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

        /* ===== Input toolbar ===== */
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
        }

        #searchInput {
            padding-left: 2.5rem !important;
        }

        #searchInput:focus,
        #startDate:focus,
        #endDate:focus {
            border-color: #dc2626 !important;
            outline: none !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15) !important;
        }

        #startDate,
        #endDate {
            -webkit-appearance: auto !important;
            appearance: auto !important;
        }

        /* ===== Modal ===== */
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
            #historyTable tbody td {
                padding: 0.5rem 0.5rem !important;
                font-size: 0.75rem !important;
            }

            .dataTables_paginate {
                justify-content: center !important;
            }
        }
    </style>
</x-app-layout>
