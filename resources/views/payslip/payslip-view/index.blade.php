<x-app-layout>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="min-h-screen bg-slate-100 py-6">

        <!-- =========================================================
             MAIN CONTAINER
        ========================================================== -->
        <div class="max-w-[1600px] mx-auto px-6">

            <!-- =====================================================
                 HEADER
            ====================================================== -->
            <div
                class="relative overflow-hidden rounded-xl bg-gradient-to-r from-red-800 via-red-700 to-red-600 px-6 py-5 shadow-sm">

                <!-- Decorative Circle -->
                <div class="pointer-events-none absolute -right-8 -top-14 h-36 w-36 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute right-12 -top-10 h-36 w-36 rounded-full bg-white/10"></div>

                <div class="relative flex items-center gap-4">

                    <div
                        class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white/15 backdrop-blur-sm">

                        <svg class="h-7 w-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z" />

                        </svg>

                    </div>

                    <div>

                        <h1 class="text-2xl font-bold tracking-tight text-white">
                            Slip Gaji Saya
                        </h1>

                        <p class="mt-1 text-sm text-red-100">
                            Lihat slip gaji Anda berdasarkan periode.
                        </p>

                    </div>

                </div>

            </div>


            <!-- =====================================================
                 SUMMARY
            ====================================================== -->
            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">

                <!-- Total Slip -->
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">

                    <div class="flex items-center gap-4">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50">

                            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z" />

                            </svg>

                        </div>

                        <div>

                            <p class="text-xs font-medium text-slate-500">
                                Total Slip Saya
                            </p>

                            <p id="totalSlip" class="mt-0.5 text-xl font-bold text-slate-900">
                                {{ $totalSlip }}
                            </p>

                            <p class="text-xs text-slate-400">
                                Dokumen
                            </p>

                        </div>

                    </div>

                </div>


                <!-- Slip Terakhir -->
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">

                    <div class="flex items-center gap-4">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-green-50">

                            <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">

                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />

                            </svg>

                        </div>

                        <div>

                            <p class="text-xs font-medium text-slate-500">
                                Slip Terakhir
                            </p>

                            <p class="mt-0.5 text-xl font-bold text-slate-900">
                                {{ $latestPeriod }}
                            </p>

                            <p class="text-xs text-slate-400">
                                Periode
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            <!-- =====================================================
                 TABLE CARD
            ====================================================== -->
            <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

                <!-- Table Header -->
                <div
                    class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">

                    <div>

                        <h2 class="text-base font-bold text-slate-900">
                            Daftar Slip Gaji
                        </h2>

                        <p class="mt-0.5 text-xs text-slate-500">
                            Daftar slip gaji yang tersedia untuk Anda.
                        </p>

                    </div>


                    <!-- Search -->
                    <div class="relative w-full sm:w-64">

                        <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-4.35-4.35m1.35-5.65a7 7 0 11-14 0 7 7 0 0114 0z" />

                        </svg>

                        <input id="searchInput" type="text" placeholder="Cari periode..."
                            class="h-10 w-full rounded-lg border border-slate-200 bg-white pl-9 pr-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-red-400 focus:ring-2 focus:ring-red-100">

                    </div>

                </div>


                <!-- Table -->
                <div class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead>

                            <tr class="border-b border-slate-200 bg-slate-50">

                                <th class="w-16 px-5 py-3 text-xs font-semibold text-slate-500">
                                    No
                                </th>

                                <th class="px-5 py-3 text-xs font-semibold text-slate-500">
                                    Periode
                                </th>

                                <th class="px-5 py-3 text-xs font-semibold text-slate-500">
                                    Status
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold text-slate-500">
                                    Aksi
                                </th>

                            </tr>

                        </thead>

                        <tbody id="salaryTable" class="divide-y divide-slate-100">

                        </tbody>

                    </table>

                </div>


                <!-- Empty State -->
                <div id="emptyState" class="hidden px-6 py-12 text-center">

                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">

                        <svg class="h-6 w-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z" />

                        </svg>

                    </div>

                    <p class="mt-3 text-sm font-medium text-slate-700">
                        Slip gaji tidak ditemukan
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Coba gunakan kata pencarian lainnya.
                    </p>

                </div>


                <!-- =================================================
                     TABLE FOOTER
                ================================================== -->
                <div
                    class="flex flex-col gap-3 border-t border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">

                    <p id="tableInfo" class="text-xs text-slate-500">
                        Menampilkan 1 - 10 dari 12 data
                    </p>

                    <div class="flex items-center gap-1">

                        <button id="prevBtn" type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition hover:bg-slate-50">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 19l-7-7 7-7" />

                            </svg>

                        </button>


                        <div id="pagination" class="flex items-center gap-1">
                        </div>


                        <button id="nextBtn" type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-50">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5l7 7-7 7" />

                            </svg>

                        </button>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- =============================================================
         MODAL KONFIRMASI TANGGAL LAHIR
    ============================================================== -->
    <div id="birthModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4">

        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">

            <!-- Modal Header -->
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50">

                        <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />

                        </svg>

                    </div>

                    <div>

                        <h3 class="text-lg font-bold text-slate-900">
                            Konfirmasi Tanggal Lahir
                        </h3>

                        <p class="text-xs text-slate-500">
                            Verifikasi untuk mengunduh slip gaji.
                        </p>

                    </div>

                </div>


                <button onclick="closeBirthModal()"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">

                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />

                    </svg>

                </button>

            </div>


            <!-- Modal Body -->
            <div class="p-6">

                <div class="rounded-xl border border-red-100 bg-red-50/60 p-4">

                    <p class="text-xs text-slate-500">
                        Periode Slip Gaji
                    </p>

                    <p id="birthPeriod" class="mt-1 text-base font-bold text-slate-900">
                        September 2026
                    </p>

                </div>


                <div class="mt-5">

                    <label class="mb-2 block text-sm font-semibold text-slate-700">
                        Tanggal Lahir
                    </label>

                    <div class="relative">

                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">

                            <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">

                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />

                            </svg>

                        </div>


                        <input id="birthDateInput" type="text" autocomplete="off" maxlength="8"
                            placeholder="ddmmyyyy (contoh: 14121998)"
                            class="h-12 w-full rounded-xl border border-slate-200 bg-white pl-11 pr-4 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-red-400 focus:ring-2 focus:ring-red-100">

                    </div>

                    <p class="mt-2 text-xs text-slate-400">
                        Masukkan tanggal lahir Anda (ddmmyyyy). Akan dicocokkan dengan data biodata Anda.
                    </p>

                </div>

            </div>


            <!-- Modal Footer -->
            <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">

                <button onclick="closeBirthModal()" type="button"
                    class="rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">

                    Batal

                </button>


                <button onclick="confirmDownload()" type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700">

                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 4v12m0 0l-4-4m4 4l4-4" />

                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 20h14" />

                    </svg>

                    Download

                </button>

            </div>

        </div>

    </div>


    <!-- =============================================================
         JAVASCRIPT
    ============================================================== -->
    <script>
        /*
                    |--------------------------------------------------------------------------
                    | DATA SLIP GAJI
                    |--------------------------------------------------------------------------
                    | Untuk sementara menggunakan data UI.
                    | Nantinya bagian ini bisa diganti dengan data dari Laravel.
                    */

        const salaryData = @json($salaryData);


        /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

        const perPage = 10;

        let currentPage = 1;

        let filteredData = [...salaryData];

        let selectedEmployeeId = null;


        /*
        |--------------------------------------------------------------------------
        | RENDER TABLE
        |--------------------------------------------------------------------------
        */

        function renderTable() {

            const table = document.getElementById("salaryTable");

            const emptyState = document.getElementById("emptyState");

            const start = (currentPage - 1) * perPage;

            const end = start + perPage;

            const pageData = filteredData.slice(start, end);


            table.innerHTML = "";


            if (pageData.length === 0) {

                emptyState.classList.remove("hidden");

            } else {

                emptyState.classList.add("hidden");

            }


            pageData.forEach((item, index) => {

                const number = start + index + 1;

                const badge =
                    '<span class="inline-flex items-center gap-2 rounded-md bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-600"><span class="h-2 w-2 rounded-full bg-green-500"></span>Tersedia</span>';

                const downloadSvg =
                    '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 20h14"/></svg>';

                const actionBtn = '<button onclick="openBirthModal(' + item.employee_id +
                    ')" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700">' +
                    downloadSvg + 'Download</button>';


                const row = document.createElement("tr");

                row.className = "transition hover:bg-slate-50";


                row.innerHTML = `

                    <td class="px-5 py-3 text-xs text-slate-500">
                        ${number}
                    </td>

                    <td class="px-5 py-3">

                        <span class="text-sm font-semibold text-slate-800">
                            ${item.period}
                        </span>

                    </td>

                    <td class="px-5 py-3">
                        ${badge}
                    </td>

                    <td class="px-5 py-3 text-right">
                        ${actionBtn}
                    </td>

                `;


                table.appendChild(row);

            });


            renderPagination();

        }


        /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

        function renderPagination() {

            const pagination = document.getElementById("pagination");

            const totalPages = Math.ceil(filteredData.length / perPage);

            pagination.innerHTML = "";


            for (let page = 1; page <= totalPages; page++) {

                const button = document.createElement("button");

                button.type = "button";

                button.textContent = page;

                button.className = `
                    flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition
                    ${
                        page === currentPage
                            ? "bg-red-600 text-white"
                            : "border border-transparent text-slate-600 hover:bg-slate-100"
                    }
                `;


                button.addEventListener("click", () => {

                    currentPage = page;

                    renderTable();

                });


                pagination.appendChild(button);

            }


            document.getElementById("prevBtn").disabled = currentPage === 1;

            document.getElementById("nextBtn").disabled = currentPage === totalPages;


            document.getElementById("prevBtn").classList.toggle(
                "opacity-40",
                currentPage === 1
            );


            document.getElementById("nextBtn").classList.toggle(
                "opacity-40",
                currentPage === totalPages
            );


            const total = filteredData.length;

            const start = total === 0 ?
                0 :
                ((currentPage - 1) * perPage) + 1;

            const end = Math.min(
                currentPage * perPage,
                total
            );


            document.getElementById("tableInfo").innerHTML =
                `Menampilkan <strong class="text-slate-700">${start} - ${end}</strong> dari <strong class="text-slate-700">${total}</strong> data`;

        }


        /*
        |--------------------------------------------------------------------------
        | SEARCH
        |--------------------------------------------------------------------------
        */

        document.getElementById("searchInput").addEventListener(
            "input",
            function() {

                const keyword = this.value
                    .toLowerCase()
                    .trim();


                filteredData = salaryData.filter(item =>
                    item.period.toLowerCase().includes(keyword)
                );


                currentPage = 1;

                renderTable();

            }
        );


        /*
        |--------------------------------------------------------------------------
        | PREVIOUS PAGE
        |--------------------------------------------------------------------------
        */

        document.getElementById("prevBtn").addEventListener(
            "click",
            function() {

                if (currentPage > 1) {

                    currentPage--;

                    renderTable();

                }

            }
        );


        /*
        |--------------------------------------------------------------------------
        | NEXT PAGE
        |--------------------------------------------------------------------------
        */

        document.getElementById("nextBtn").addEventListener(
            "click",
            function() {

                const totalPages = Math.ceil(
                    filteredData.length / perPage
                );


                if (currentPage < totalPages) {

                    currentPage++;

                    renderTable();

                }

            }
        );


        /*
        |--------------------------------------------------------------------------
        | OPEN BIRTH MODAL
        |--------------------------------------------------------------------------
        */

        function openBirthModal(employeeId) {

            selectedEmployeeId = employeeId;

            const match = salaryData.find(item => item.employee_id === employeeId);

            document.getElementById("birthPeriod").textContent = match ? match.period : "-";

            document.getElementById("birthDateInput").value = "";

            const modal = document.getElementById("birthModal");

            modal.classList.remove("hidden");

            modal.classList.add("flex");


            setTimeout(() => {

                document.getElementById("birthDateInput").focus();

            }, 100);

        }


        /*
        |--------------------------------------------------------------------------
        | CLOSE BIRTH MODAL
        |--------------------------------------------------------------------------
        */

        function closeBirthModal() {

            const modal = document.getElementById("birthModal");

            modal.classList.add("hidden");

            modal.classList.remove("flex");

            document.getElementById("birthDateInput").value = "";

            selectedEmployeeId = null;

        }


        /*
        |--------------------------------------------------------------------------
        | CONFIRM DOWNLOAD
        |--------------------------------------------------------------------------
        */

        function confirmDownload() {

            const birth = document.getElementById("birthDateInput").value.trim();

            if (!birth) {

                Swal.fire({
                    icon: "warning",
                    title: "Tanggal Lahir Diperlukan",
                    text: "Silakan masukkan tanggal lahir Anda (ddmmyyyy).",
                    confirmButtonColor: "#dc2626",
                    confirmButtonText: "Mengerti"
                });

                return;
            }

            if (!/^\d{8}$/.test(birth)) {

                Swal.fire({
                    icon: "warning",
                    title: "Format Tidak Valid",
                    text: "Format tanggal lahir harus ddmmyyyy (8 digit). Contoh: 14112000.",
                    confirmButtonColor: "#dc2626"
                });

                return;
            }

            if (!selectedEmployeeId) return;


            Swal.fire({
                title: "Memverifikasi...",
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });


            fetch("{{ route('payslip.verify-birth') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({
                        employee_id: selectedEmployeeId,
                        birth_date: birth,
                        connection: window.HRIS_CONNECTION || "organik"
                    })
                })
                .then(response => response.json())
                .then(data => {

                    if (!data.success) {

                        Swal.fire({
                            icon: "error",
                            title: "Verifikasi Gagal",
                            text: data.message || "Tanggal lahir tidak sesuai.",
                            confirmButtonColor: "#dc2626"
                        });

                        return;
                    }

                    Swal.close();
                    closeBirthModal();

                    window.open(data.url, "_blank");

                })
                .catch(() => {

                    Swal.fire({
                        icon: "error",
                        title: "Terjadi Kesalahan",
                        text: "Tidak dapat terhubung ke server.",
                        confirmButtonColor: "#dc2626"
                    });

                });

        }


        /*
        |--------------------------------------------------------------------------
        | CLICK OUTSIDE MODAL
        |--------------------------------------------------------------------------
        */

        document.getElementById("birthModal").addEventListener(
            "click",
            function(event) {

                if (event.target === this) {

                    closeBirthModal();

                }

            }
        );


        /*
        |--------------------------------------------------------------------------
        | ESC KEY
        |--------------------------------------------------------------------------
        */

        document.addEventListener(
            "keydown",
            function(event) {

                if (event.key !== "Escape") return;

                const modal = document.getElementById("birthModal");

                if (!modal.classList.contains("hidden")) {

                    closeBirthModal();

                }

            }
        );


        /*
        |--------------------------------------------------------------------------
        | INITIALIZE
        |--------------------------------------------------------------------------
        */

        document.addEventListener(
            "DOMContentLoaded",
            function() {

                renderTable();

            }
        );
    </script>

</x-app-layout>
