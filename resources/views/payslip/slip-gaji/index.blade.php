<x-app-layout>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        .ts-wrapper .ts-control {
            height: 48px;
            border-radius: 0.75rem;
            border-color: #e2e8f0;
            background: #fff;
            box-shadow: none;
            padding: 0 2.75rem 0 1rem;
            font-size: 0.875rem;
            color: #1e293b;
        }

        .ts-wrapper .ts-control:hover {
            border-color: #fca5a5;
        }

        .ts-wrapper.focus .ts-control {
            border-color: #f87171;
            box-shadow: 0 0 0 2px rgba(254, 226, 226, 1);
        }

        .ts-wrapper .ts-control .item {
            color: #1e293b;
            font-weight: 500;
        }

        .ts-dropdown {
            z-index: 9999 !important;
            max-width: calc(100vw - 32px);
            border-radius: 0.75rem;
            border-color: #e2e8f0;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .ts-dropdown .ts-dropdown-content {
            max-height: 200px;
            overflow-y: auto;
        }

        .ts-dropdown .ts-dropdown-content .option {
            font-size: 0.875rem;
            color: #334155;
            padding: 0.625rem 0.875rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .ts-dropdown .ts-dropdown-content .option:hover {
            background: #fef2f2;
            color: #dc2626;
        }

        .ts-dropdown .ts-dropdown-content .option.active {
            background: #fef2f2;
            color: #dc2626;
            font-weight: 600;
        }

        .ts-dropdown .ts-dropdown-content .option.selected {
            background: #fee2e2;
            color: #dc2626;
            font-weight: 600;
        }

        .ts-wrapper .ts-control .ts-input,
        .ts-wrapper .ts-control input {
            font-size: 0.875rem;
            line-height: 48px;
            height: 48px;
            padding: 0;
            margin: 0;
        }

        .ts-wrapper .ts-control .item {
            line-height: 48px;
            height: 48px;
            margin: 0;
        }

        .ts-wrapper .ts-control .placeholder {
            color: #94a3b8;
            line-height: 48px;
        }

        .ts-dropdown .ts-dropdown-content .option .ts-opt {
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ts-dropdown .ts-dropdown-content .option mark.ts-mark {
            background: transparent;
            color: #dc2626;
            font-weight: 700;
            padding: 0;
        }
    </style>

    <div class="min-h-screen bg-slate-100 py-8">

        <div class="mx-auto max-w-2xl px-6">

            <!-- =====================================================
                 HEADER
            ====================================================== -->
            <div
                class="relative overflow-hidden rounded-xl bg-gradient-to-r from-red-800 via-red-700 to-red-600 px-6 py-6 shadow-sm">

                <div class="pointer-events-none absolute -right-8 -top-14 h-36 w-36 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute right-12 -top-10 h-36 w-36 rounded-full bg-white/10"></div>

                <div class="relative flex items-center gap-4">

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/15">

                        <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z" />

                        </svg>

                    </div>

                    <div>

                        <h1 class="text-lg font-bold text-white">
                            Slip Gaji
                        </h1>

                        <p class="mt-0.5 text-xs text-red-100">
                            Pilih periode, lalu unduh slip gaji Anda.
                        </p>

                    </div>

                </div>

            </div>


            <!-- =====================================================
                 CARD PILIH PERIODE
            ====================================================== -->
            <div class="mt-6 overflow-visible rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="rounded-t-2xl border-b border-slate-100 bg-slate-50/60 px-6 py-4">

                    <h2 class="text-base font-bold text-slate-900">
                        Unduh Slip Gaji
                    </h2>

                    <p class="mt-0.5 text-xs text-slate-500">
                        Pilih periode dan klik tombol download.
                    </p>

                </div>


                <div class="p-6">

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <!-- Bulan -->
                        <div>

                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Bulan
                            </label>

                            <select id="monthSelect" class="ts-select">
                                @foreach ($bulan as $m => $nama)
                                    <option value="{{ $m }}">{{ $nama }}</option>
                                @endforeach
                            </select>

                        </div>

                        <!-- Tahun -->
                        <div>

                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Tahun
                            </label>

                            <select id="yearSelect" class="ts-select">
                                @foreach ($years as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </select>

                        </div>

                    </div>


                    <button id="downloadBtn" onclick="handleDownload()" type="button"
                        class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-red-700">

                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4v12m0 0l-4-4m4 4l4-4" />

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 20h14" />

                        </svg>

                        Download Slip Gaji

                    </button>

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
                        -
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
        | NAMA-NAMA BULAN
        |--------------------------------------------------------------------------
        */

        const bulanNama = {
            1: "Januari", 2: "Februari", 3: "Maret", 4: "April",
            5: "Mei", 6: "Juni", 7: "Juli", 8: "Agustus",
            9: "September", 10: "Oktober", 11: "November", 12: "Desember"
        };

        let selectedMonth = null;

        let selectedYear = null;


        /*
        |--------------------------------------------------------------------------
        | TOM SELECT (DROPDOWN + SEARCH)
        |--------------------------------------------------------------------------
        | Menggunakan Tom Select yang sudah dimuat di layout app.
        | dropdownParent: 'body' -> dropdown dirender di <body> sehingga tidak
        | pernah terpotong / tenggelam oleh container manapun.
        */

        let monthSelect, yearSelect;

        const defaultMonth = String(new Date().getMonth() + 1);

        const defaultYear = String(new Date().getFullYear());

        document.addEventListener("DOMContentLoaded", function () {

            const tsDefaults = {
                placeholder: 'Pilih...',
                allowEmptyOption: false,
                create: false,
                createOnBlur: false,
                dropdownParent: 'body',
                dropdownPosition: 'auto',
                fixDropdownPosition: true,
                closeAfterSelect: true,
                maxOptions: null,
                maxItems: 1,
                searchField: ['text'],
                searchConjunction: 'and',
                render: {
                    option: function (data, escape) {
                        const label = escape(data.text);
                        const q = (this.currentResults && this.currentResults.query) || '';
                        let html = label;
                        if (q) {
                            const i = label.toLowerCase().indexOf(q.toLowerCase());
                            if (i > -1) {
                                html = label.slice(0, i) +
                                    '<mark class="ts-mark">' + label.slice(i, i + q.length) + '</mark>' +
                                    label.slice(i + q.length);
                            }
                        }
                        return '<div class="ts-opt">' + html + '</div>';
                    }
                },
                onDropdownOpen: function () {
                    const input = this.control_input;
                    if (input) {
                        input.focus();
                        input.select();
                    }
                }
            };

            function initTs(selector, defaultValue) {

                if (typeof TomSelect === 'undefined') return null;

                const inst = new TomSelect(selector, { ...tsDefaults });

                if (defaultValue) inst.setValue(defaultValue);

                return inst;

            }

            monthSelect = initTs('#monthSelect', defaultMonth);

            yearSelect = initTs('#yearSelect', defaultYear);

            // Jaminan: jika TomSelect gagal dimuat, pastikan <select> native
            // tetap tersedia dan bernilai default.
            if (!monthSelect) {
                document.getElementById('monthSelect').value = defaultMonth;
            }
            if (!yearSelect) {
                document.getElementById('yearSelect').value = defaultYear;
            }

        });


        /*
        |--------------------------------------------------------------------------
        | HANDLE DOWNLOAD
        |--------------------------------------------------------------------------
        | User memilih bulan & tahun, lalu klik download.
        */

        function handleDownload() {

            const month = monthSelect ? monthSelect.getValue() : document.getElementById('monthSelect').value;

            const year = yearSelect ? yearSelect.getValue() : document.getElementById('yearSelect').value;

            if (!month || !year) {

                Swal.fire({
                    icon: "warning",
                    title: "Pilih Bulan & Tahun",
                    text: "Silakan pilih bulan dan tahun slip gaji yang ingin diunduh.",
                    confirmButtonColor: "#dc2626",
                    confirmButtonText: "Mengerti"
                });

                return;
            }

            selectedMonth = month;

            selectedYear = year;

            const periodText = (bulanNama[month] || month) + " " + year;

            openBirthModal(periodText);

        }


        /*
        |--------------------------------------------------------------------------
        | OPEN BIRTH MODAL
        |--------------------------------------------------------------------------
        */

        function openBirthModal(periodText) {

            document.getElementById("birthPeriod").textContent = periodText;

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

            selectedMonth = null;

            selectedYear = null;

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

            if (!selectedMonth || !selectedYear) return;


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
                        month: selectedMonth,
                        year: selectedYear,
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
    </script>

</x-app-layout>
