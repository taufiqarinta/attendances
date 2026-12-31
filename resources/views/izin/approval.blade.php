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
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-white">Leave Approval</h1>
                            <p class="text-sm text-red-100">Setujui atau tolak pengajuan izin &amp; cuti karyawan.</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input type="hidden" id="approve_all_data" value="">
                        <button id="btnApproveAll" disabled onclick="modalApproveAll()"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-[#821313] shadow-sm transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-60">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Approve All
                        </button>
                        <button onclick="refreshData()"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/40 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/20">
                            <svg class="h-4 w-4 refresh-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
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
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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

            <!-- Filter Section (disembunyikan, perilaku lama dipertahankan) -->
            <div class="hidden">
                <form id="filterForm" class="flex items-end gap-3">
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                        <input type="date" id="startDate" name="start_date"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                        <input type="date" id="endDate" name="end_date"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="flex gap-3">
                        <button type="submit"
                            class="px-4 h-10 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl text-sm flex items-center justify-center gap-2">
                            Filter
                        </button>
                        <button type="button" onclick="resetFilters()"
                            class="px-4 h-10 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-xl text-sm flex items-center justify-center gap-2">
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            {{-- TABLE --}}
            <div class="mt-4 rounded-xl bg-white shadow-sm border border-gray-100 overflow-hidden">
                <div class="flex flex-col gap-3 px-4 py-3 border-b border-gray-100 bg-gray-50/50 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-medium text-gray-700">
                            <span class="text-gray-900 font-semibold" id="tableCounter">0</span> Pengajuan
                        </span>
                        <span class="h-4 w-px bg-gray-300"></span>
                        <span class="text-xs text-gray-400">Menunggu persetujuan Anda</span>
                    </div>

                    <div class="relative w-full sm:w-72">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                        </div>
                        <input type="text" id="searchInput" placeholder="Cari nama, tipe, keterangan..."
                            class="w-full rounded-lg border border-gray-300 bg-white pl-9 pr-3 py-2 text-sm shadow-sm focus:border-red-500 focus:ring-red-500 focus:ring-1">
                    </div>
                </div>

                <div class="overflow-x-auto scrollbar-thin scrollbar-thumb-gray-300">
                    <table class="w-full" id="tblapproval">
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
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">File</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    <input type="checkbox" id="checkAll" class="rounded border-gray-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50">
                                </th>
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
        const API_BASE_URL = '{{ App\Helpers\ApiHelper::getApiUrl('izin/get_approval.php') }}';
        const API_UPDATE_URL = '{{ App\Helpers\ApiHelper::getApiUrl('izin/update_approval.php') }}';
        const API_APPROVE_ALL_URL = '{{ App\Helpers\ApiHelper::getApiUrl('izin/approve_all.php') }}';

        // Ambil NIK dari session Laravel
        const USER_NIK = '{{ session('nik') }}';
        const USER_PLANT = '{{ session('plant', 'DEFAULT') }}';

        // State management
        let allData = [];
        let selectedItems = [];

        // DOM Elements
        const loadingOverlay = document.getElementById('loadingOverlay');
        const tableBody = document.getElementById('tableBody');
        const startDateInput = document.getElementById('startDate');
        const endDateInput = document.getElementById('endDate');
        const alertSuccess = document.getElementById('alertSuccess');
        const alertError = document.getElementById('alertError');
        const successMessage = document.getElementById('successMessage');
        const errorMessage = document.getElementById('errorMessage');
        const checkAll = document.getElementById('checkAll');
        const btnApproveAll = document.getElementById('btnApproveAll');
        const approveAllData = document.getElementById('approve_all_data');
        const searchInput = document.getElementById('searchInput');

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            if (!USER_NIK) {
                showAlert('error', 'NIK tidak ditemukan dalam session');
                return;
            }

            setDefaultDates();
            loadApprovalData();

            // Event listeners
            document.getElementById('filterForm').addEventListener('submit', function(e) {
                e.preventDefault();
                filterData();
            });

            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tblapproval')) {
                        const dt = $('#tblapproval').DataTable();
                        dt.search(this.value.trim()).draw();
                        updateTableCounter(dt);
                    }
                });
            }

            checkAll.addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('.checkbox-item');
                checkboxes.forEach(cb => {
                    cb.checked = this.checked;
                });
                updateSelectedItems();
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

        // Load approval data from API
        async function loadApprovalData() {
            try {
                showLoading();

                const url = `${API_BASE_URL}?nik=${USER_NIK}&plant=${USER_PLANT}&_=${Date.now()}`;

                console.log('Fetching:', url);

                const response = await fetch(url);
                const result = await response.json();

                console.log('API Response:', result);

                if (result.success) {
                    allData = result.data || [];
                    renderTable(allData);
                    showAlert('success', 'Data approval berhasil dimuat');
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

        // Filter data
        function filterData() {
            const start = startDateInput.value;
            const end = endDateInput.value;

            if (!start || !end) {
                renderTable(allData);
                return;
            }

            const startDateObj = new Date(start);
            const endDateObj = new Date(end);
            endDateObj.setHours(23, 59, 59, 999);

            const filtered = allData.filter(item => {
                const itemDateStr = item.created_date || item.crtd;
                if (!itemDateStr) return false;

                const itemDate = new Date(itemDateStr);
                return itemDate >= startDateObj && itemDate <= endDateObj;
            });

            renderTable(filtered);
        }

        // Reset filters
        function resetFilters() {
            setDefaultDates();
            renderTable(allData);
        }

        // Refresh data
        function refreshData() {
            const refreshIcon = document.querySelector('.refresh-icon');
            refreshIcon.classList.add('animate-spin');

            setTimeout(() => {
                window.location.reload();
            }, 2000);
        }

        function toSortableTimestamp(dateStr) {
            if (!dateStr) return '0';
            try {
                const date = new Date(dateStr);
                if (isNaN(date.getTime())) return '0';
                return date.getTime().toString();
            } catch(e) {
                return '0';
            }
        }

        // Update counter tabel sesuai baris yang tampil
        function updateTableCounter(dt) {
            const elCounter = document.getElementById('tableCounter');
            if (!elCounter) return;
            if (dt) {
                elCounter.textContent = dt.rows({ search: 'applied' }).count();
            }
        }

        // Reset state checkbox / approve all
        function resetSelectionState() {
            selectedItems = [];
            if (approveAllData) approveAllData.value = '';
            if (btnApproveAll) btnApproveAll.disabled = true;
            if (checkAll) {
                checkAll.checked = false;
                checkAll.indeterminate = false;
            }
        }

        // Hitung statistik ringkasan
        function updateStatistics(data) {
            const list = data || [];
            const total = list.length;
            let pending = 0;
            let approved = 0;

            list.forEach(item => {
                const isRejected = item.status === 0;
                const isApproved = item.approval === 1 && item.approval2 === 1;
                if (isApproved) {
                    approved++;
                } else if (!isRejected) {
                    pending++;
                }
            });

            const elTotal = document.getElementById('statTotal');
            const elPending = document.getElementById('statPending');
            const elApproved = document.getElementById('statApproved');

            if (elTotal) elTotal.textContent = total;
            if (elPending) elPending.textContent = pending;
            if (elApproved) elApproved.textContent = approved;
        }

        // Render table
        function renderTable(data) {
            if (!data || data.length === 0) {
                renderEmptyTable();
                return;
            }

            // Destroy DataTable LAMA sebelum menulis ulang tbody.
            // destroy() mengembalikan DOM tabel ke state awal; kalau dipanggil setelah
            // innerHTML, baris hasil filter bisa tertimpa data lama (flicker).
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tblapproval')) {
                $('#tblapproval').DataTable().destroy();
            }

            resetSelectionState();

            let html = '';

            data.forEach((item, index) => {
                // Determine badge color and status text (tema pill lembut)
                let badgeClass = 'bg-gray-50 text-gray-700 border-gray-200';
                let dotClass = 'bg-gray-400';
                let statusText = 'Unknown';
                let disableApprove = false;

                if (item.status === 0) {
                    badgeClass = 'bg-red-50 text-red-700 border-red-100';
                    dotClass = 'bg-red-500';
                    statusText = 'Rejected';
                    disableApprove = true;
                } else {
                    if (item.approval === 0) {
                        badgeClass = 'bg-amber-50 text-amber-700 border-amber-100';
                        dotClass = 'bg-amber-500';
                        statusText = 'Need Approve 1';
                    } else if (item.approval === 1 && (item.approval2 === 0 || item.approval2 === null)) {
                        badgeClass = 'bg-amber-50 text-amber-700 border-amber-100';
                        dotClass = 'bg-amber-500';
                        statusText = 'Need Approve 2';
                    } else if (item.approval === 1 && item.approval2 === 1) {
                        badgeClass = 'bg-green-50 text-green-700 border-green-100';
                        dotClass = 'bg-green-500';
                        statusText = 'Approved';
                        disableApprove = true;
                    }
                }

                // File upload link
                let fileHtml = '<span class="text-gray-400">--</span>';
                if (item.fileupload && item.fileupload !== '') {
                    const laravelFileUrl = `/storage/${item.fileupload}`;

                    fileHtml = `<a href="${laravelFileUrl}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 border border-blue-100 transition hover:bg-blue-100">View</a>`;
                }

                // Action buttons
                let actionParts = [];
                if (!disableApprove) {
                    actionParts.push(`
                        <button class="rounded-lg bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700 border border-green-100 transition hover:bg-green-100 approve-btn"
                            data-personnelno="${item.personnelno}"
                            data-startdate="${item.sd}"
                            data-enddate="${item.ed}"
                            data-keterangan="${item.keterangan}"
                            data-tipe="${item.kode_tipe}"
                            data-sumber="${item.sumber_data}">
                            Approve
                        </button>
                    `);
                }

                // Print button untuk CUTI PRIBADI (1100) & CUTI KHUSUS (1300)
                const kodeTipeCuti = String(item.kode_tipe || '');
                if (item.sumber_data === 'ABSENCE' && (kodeTipeCuti === '1100' || kodeTipeCuti === '1300')) {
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
                        diketahuiOleh: item.approval2by,
                        approval1: item.approval,
                        approval2: item.approval2,
                        approvalDate: item.approval_date,
                        approval2Date: item.approval2_date,
                        status: item.status
                    });
                    actionParts.push(`
                        <button class="rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 border border-amber-100 transition hover:bg-amber-100 print-btn"
                            onclick="doPrintCuti('${printCutiData}')">
                            Print
                        </button>
                    `);
                }

                let actionHtml = actionParts.length > 0
                    ? `<div class="inline-flex flex-wrap items-center justify-center gap-1">${actionParts.join('')}</div>`
                    : '<span class="text-gray-400">--</span>';

                html += `
                    <tr class="transition hover:bg-red-50/30">
                        <td class="px-4 py-3 text-sm font-medium text-gray-800">${item.firstname || '-'}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">${item.tipe || '-'}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap" data-order="${toSortableTimestamp(item.crtd)}">${formatAPIDate(item.crtd)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap" data-order="${toSortableTimestamp(item.validfrom)}">${formatAPIDate(item.validfrom)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap" data-order="${toSortableTimestamp(item.enddate)}">${formatAPIDate(item.enddate)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap" data-order="${toSortableTimestamp(item.tanggal_masuk_kembali)}">${formatAPIDate(item.tanggal_masuk_kembali)}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">${item.pengganti_tugas || '-'}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 max-w-xs break-words">${item.keterangan || '-'}</td>
                        <td class="px-4 py-3 text-center">${fileHtml}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 rounded-full ${badgeClass} px-2.5 py-0.5 text-xs font-medium border">
                                <span class="h-1.5 w-1.5 rounded-full ${dotClass}"></span>
                                ${statusText}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">${actionHtml}</td>
                        <td class="px-4 py-3 text-center">
                            ${!disableApprove ? `
                                <input type="checkbox" class="checkbox-item rounded border-gray-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50"
                                    data-personnelno="${item.personnelno}"
                                    data-startdate="${item.sd}"
                                    data-enddate="${item.ed}"
                                    data-keterangan="${item.keterangan}"
                                    data-tipe="${item.kode_tipe}"
                                    data-sumber="${item.sumber_data}">
                            ` : ''}
                        </td>
                    </tr>
                `;
            });

            tableBody.innerHTML = html;

            updateStatistics(data);

            // Initialize DataTable langsung (sinkron) setelah tbody diisi
            const dt = $('#tblapproval').DataTable({
                order: [[2, 'desc']], // Sort by Input Date
                pageLength: 25,
                dom: 'rtip',
                columnDefs: [
                    { orderable: false, targets: [8, 9, 10, 11] }
                ],
                language: {
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                }
            });

            // Terapkan pencarian yang sedang aktif
            const searchTerm = searchInput ? searchInput.value.trim() : '';
            if (searchTerm) {
                dt.search(searchTerm).draw();
            }

            updateTableCounter(dt);

            // Re-attach event listeners setelah DOM final
            attachEventListeners();
        }

        // Render empty table
        function renderEmptyTable() {
            // Destroy instance lama SEBELUM mengubah DOM
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tblapproval')) {
                $('#tblapproval').DataTable().destroy();
            }

            resetSelectionState();
            updateStatistics([]);

            tableBody.innerHTML = `
                <tr>
                    <td colspan="12" class="px-4 py-12 text-center text-gray-500">
                        <div class="flex flex-col items-center justify-center">
                            <svg class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                            </svg>
                            <p class="text-sm text-gray-500">Tidak ada data ditemukan</p>
                            <p class="text-xs text-gray-400 mt-1">Belum ada pengajuan yang menunggu persetujuan</p>
                        </div>
                    </td>
                </tr>
            `;

            const elCounter = document.getElementById('tableCounter');
            if (elCounter) elCounter.textContent = '0';
        }

        // Attach event listeners to buttons
        function attachEventListeners() {
            // Approve buttons
            document.querySelectorAll('.approve-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const data = {
                        personnelno: this.dataset.personnelno,
                        startdate: this.dataset.startdate,
                        enddate: this.dataset.enddate,
                        keterangan: this.dataset.keterangan,
                        tipe: this.dataset.tipe,
                        sumber: this.dataset.sumber
                    };
                    showApprovalDialog(data);
                });
            });

            // Checkbox items
            document.querySelectorAll('.checkbox-item').forEach(cb => {
                cb.addEventListener('change', updateSelectedItems);
            });
        }

        // Update selected items for approve all
        function updateSelectedItems() {
            selectedItems = [];
            const checkboxes = document.querySelectorAll('.checkbox-item:checked');

            checkboxes.forEach(cb => {
                selectedItems.push({
                    nik: cb.dataset.personnelno,
                    start_date: cb.dataset.startdate,
                    end_date: cb.dataset.enddate,
                    keterangan: cb.dataset.keterangan,
                    tipe: cb.dataset.tipe,
                    sumber: cb.dataset.sumber,
                    isapprove: 1
                });
            });

            // Update hidden input
            approveAllData.value = JSON.stringify(selectedItems);

            // Enable/disable approve all button
            if (selectedItems.length > 0) {
                btnApproveAll.disabled = false;
            } else {
                btnApproveAll.disabled = true;
            }

            // Update check all
            const totalCheckboxes = document.querySelectorAll('.checkbox-item').length;
            const checkedCheckboxes = checkboxes.length;

            if (totalCheckboxes > 0) {
                checkAll.checked = totalCheckboxes === checkedCheckboxes;
                checkAll.indeterminate = checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes;
            } else {
                checkAll.checked = false;
                checkAll.indeterminate = false;
            }
        }

        // Show approval dialog
        function showApprovalDialog(data) {
            Swal.fire({
                title: 'Approval Pengajuan',
                text: `Apakah Anda yakin untuk approve pengajuan ini?`,
                icon: 'question',
                showCancelButton: true,
                showDenyButton: true,
                confirmButtonText: 'Approve',
                denyButtonText: 'Reject',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#28a745',
                denyButtonColor: '#dc3545',
            }).then((result) => {
                if (result.isConfirmed) {
                    // Approve
                    submitApproval(data, 1);
                } else if (result.isDenied) {
                    // Reject with reason
                    showRejectDialog(data);
                }
            });
        }

        // Show reject dialog
        function showRejectDialog(data) {
            Swal.fire({
                title: 'Alasan Reject',
                input: 'textarea',
                inputLabel: 'Masukkan alasan reject',
                inputPlaceholder: 'Tulis alasan reject di sini...',
                inputAttributes: {
                    'aria-label': 'Tulis alasan reject di sini'
                },
                showCancelButton: true,
                confirmButtonText: 'Reject',
                confirmButtonColor: '#dc3545',
                cancelButtonText: 'Batal',
                inputValidator: (value) => {
                    if (!value) {
                        return 'Alasan reject harus diisi!';
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    data.reason = result.value;
                    submitApproval(data, 0);
                }
            });
        }

        // Submit approval to API
        async function submitApproval(data, isapprove) {
            try {
                showLoading();

                const formData = new FormData();
                formData.append('personnelno', data.personnelno);
                formData.append('atasan', USER_NIK);
                formData.append('startdate', data.startdate);
                formData.append('enddate', data.enddate);
                formData.append('tipe', data.tipe);
                formData.append('isapprove', isapprove);

                if (data.reason) {
                    formData.append('reason', data.reason);
                }

                const response = await fetch(API_UPDATE_URL, {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                hideLoading();

                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: result.message,
                        timer: 1500,
                        showConfirmButton: false
                    });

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
                hideLoading();
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal menghubungi server: ' + error.message
                });
            }
        }

        // Modal approve all
        function modalApproveAll() {
            if (selectedItems.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan!',
                    text: 'Pilih data yang akan di-approve terlebih dahulu'
                });
                return;
            }

            Swal.fire({
                title: 'Konfirmasi Approve All',
                text: `Apakah Anda yakin untuk approve ${selectedItems.length} data yang dipilih?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Approve All!',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#28a745'
            }).then((result) => {
                if (result.isConfirmed) {
                    submitApproveAll();
                }
            });
        }

        // Submit approve all
        async function submitApproveAll() {
            try {
                showLoading();

                const formData = new FormData();
                formData.append('bulk_data', approveAllData.value);
                formData.append('atasan', USER_NIK);

                const response = await fetch(API_APPROVE_ALL_URL, {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                hideLoading();

                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: result.message,
                        timer: 1500,
                        showConfirmButton: false
                    });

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
                hideLoading();
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal menghubungi server: ' + error.message
                });
            }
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
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal memproses data print cuti'
                });
            }
        }

        // Foto modal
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
        #tblapproval {
            width: 100% !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
        }

        #tblapproval thead th {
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

        #tblapproval tbody td {
            border-bottom: 1px solid #f1f5f9 !important;
            vertical-align: middle !important;
        }

        #tblapproval tbody tr:hover {
            background-color: #fef2f2 !important;
        }

        #tblapproval tbody tr:last-child td {
            border-bottom: none !important;
        }

        /* Sort arrow DataTables */
        #tblapproval thead th.sorting:after,
        #tblapproval thead th.sorting_asc:after,
        #tblapproval thead th.sorting_desc:after {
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
        #searchInput {
            padding-left: 2.5rem !important;
        }

        #searchInput:focus {
            border-color: #dc2626 !important;
            outline: none !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15) !important;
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
            #tblapproval tbody td {
                padding: 0.5rem 0.5rem !important;
                font-size: 0.75rem !important;
            }

            .dataTables_paginate {
                justify-content: center !important;
            }
        }
    </style>
</x-app-layout>
