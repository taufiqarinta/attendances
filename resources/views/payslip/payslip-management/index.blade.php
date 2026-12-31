<x-app-layout>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            scrollbar-width: thin;
            scrollbar-color: #d1d5db transparent;
        }

        body {
            background: #f5f6f8;
        }

        .soft-shadow {
            box-shadow:
                0 1px 2px rgba(0, 0, 0, .03),
                0 8px 24px rgba(15, 23, 42, .05);
        }

        .header-shadow {
            box-shadow:
                0 10px 25px rgba(127, 29, 29, .18);
        }

        .table-row {
            transition: all .18s ease;
        }

        .table-row:hover {
            background: #fafafa;
        }

        .custom-select {
            appearance: none;
            background-image: none;
        }
    </style>


    <div class="min-h-screen bg-[#f5f6f8] px-4 py-6 sm:px-6 lg:px-8">
        <div class="max-w-[1600px] mx-auto px-6">

            <!-- =====================================================
             HEADER
        ====================================================== -->

            <div
                class="relative mb-5 overflow-hidden rounded-xl bg-gradient-to-r from-red-800 via-red-700 to-red-600 px-6 py-5 shadow-sm">

                <!-- Decorative Circle -->
                <div class="pointer-events-none absolute -right-8 -top-14 h-36 w-36 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute right-12 -top-10 h-36 w-36 rounded-full bg-white/10"></div>

                <div class="relative flex items-center justify-between gap-4">

                    <!-- Left: Title -->
                    <div class="flex items-center gap-4">

                        <div
                            class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white/15 backdrop-blur-sm">

                            <svg class="h-9 w-9 text-white" fill="none" stroke="currentColor" stroke-width="1.8"
                                viewBox="0 0 24 24">

                                <rect x="5" y="3" width="14" height="18" rx="2">
                                </rect>

                                <path stroke-linecap="round" d="M9 3.5V5h6V3.5">
                                </path>

                                <path stroke-linecap="round" d="M9 10h6M9 14h6M9 18h4">
                                </path>

                            </svg>
                        </div>

                        <div>
                            <h1 class="text-2xl font-bold tracking-tight text-white">
                                Slip Gaji
                            </h1>

                            <p class="mt-1 text-sm text-red-100">
                                Kelola slip gaji karyawan berdasarkan periode.
                            </p>
                        </div>

                    </div>

                    <!-- Right: Generate Button -->
                    <div class="relative shrink-0">

                        <a type="button" href="{{ route('payslip.generate') }}"
                            class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-red-700 shadow-sm transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-white/50">

                            <!-- Icon -->
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                                viewBox="0 0 24 24">

                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4">
                                </path>

                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M5 21h14a2 2 0 002-2v-4M3 15v4a2 2 0 002 2">
                                </path>

                            </svg>

                            Generate Periode Slip Gaji

                        </a>

                    </div>

                </div>
            </div>


            <!-- =====================================================
             MAIN CARD
        ====================================================== -->
            <div class="soft-shadow overflow-hidden rounded-2xl border border-gray-100 bg-white">


                <!-- =================================================
                 TABS
            ================================================== -->
                <div class="border-b border-gray-100 px-3 sm:px-5">

                    <div class="flex overflow-x-auto">

                        <button type="button" onclick="switchTab('slip')" id="tabBtnSlip"
                            class="flex items-center gap-2 whitespace-nowrap border-b-[3px] border-red-600 px-4 py-4 text-sm font-semibold text-red-600">

                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                                viewBox="0 0 24 24">

                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M6 3h8l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z">
                                </path>

                                <path stroke-linecap="round" d="M14 3v5h5">
                                </path>

                            </svg>

                            Daftar Slip Gaji

                        </button>


                        <button type="button" onclick="switchTab('period')" id="tabBtnPeriod"
                            class="flex items-center gap-2 whitespace-nowrap border-b-[3px] border-transparent px-4 py-4 text-sm font-medium text-gray-500 transition hover:text-red-600">

                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                                viewBox="0 0 24 24">

                                <rect x="3" y="4" width="18" height="17" rx="2">
                                </rect>

                                <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18">
                                </path>

                            </svg>

                            Daftar Periode

                        </button>

                    </div>

                </div>


                <!-- =================================================
                 TAB: DAFTAR SLIP GAJI
            ================================================== -->
                <div id="tabSlip">

                <!-- =================================================
                 FILTER AREA
            ================================================== -->
                <form method="GET" action="{{ route('payslip.index') }}">

                    <div class="border-b border-gray-100 p-5">

                        <div class="flex flex-col gap-3 xl:flex-row">

                            <!-- Search -->
                            <div class="relative flex-1">

                                <svg class="absolute left-3.5 top-1/2 h-5 w-5
                                   -translate-y-1/2 text-gray-400"
                                    fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">

                                    <circle cx="11" cy="11" r="7"></circle>

                                    <path stroke-linecap="round" d="M20 20l-4-4">
                                    </path>

                                </svg>

                                <input name="search" type="text" value="{{ $filters['search'] ?? '' }}"
                                    placeholder="Cari NIK atau nama karyawan..."
                                    class="h-11 w-full rounded-xl border border-gray-200
                                   bg-gray-50/50 pl-11 pr-4 text-sm
                                   text-gray-700 outline-none transition
                                   placeholder:text-gray-400
                                   focus:border-red-400 focus:bg-white
                                   focus:ring-4 focus:ring-red-50">

                            </div>


                            <!-- Search Button -->
                            <button type="submit"
                                class="flex h-11 items-center justify-center gap-2
                               rounded-xl bg-[#343b45] px-5 text-sm
                               font-semibold text-white transition
                               hover:bg-[#252b33]">

                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">

                                    <circle cx="11" cy="11" r="7"></circle>

                                    <path stroke-linecap="round" d="M20 20l-4-4">
                                    </path>

                                </svg>

                                Cari

                            </button>


                            <!-- Upload -->
                            {{-- <button type="button" onclick="openUploadModal()"
                            class="flex h-11 items-center justify-center gap-2
                               rounded-xl bg-[#d71920] px-5 text-sm
                               font-semibold text-white shadow-sm
                               transition hover:bg-[#b90f15]">

                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">

                                <path stroke-linecap="round" d="M12 5v14M5 12h14">
                                </path>

                            </svg>

                            Upload Slip Gaji

                        </button> --}}

                        </div>


                        <!-- Filters -->
                        <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">

                            <!-- Periode -->
                            <div>

                                <label class="mb-1.5 block text-xs font-semibold text-gray-500">
                                    PERIODE
                                </label>

                                <div class="relative">

                                    <select name="period_id" onchange="this.form.submit()"
                                        class="custom-select h-11 w-full rounded-xl
                                       border border-gray-200 bg-gray-50/50
                                       px-3 pr-10 text-sm text-gray-700
                                       outline-none focus:border-red-400
                                       focus:bg-white focus:ring-4
                                       focus:ring-red-50">

                                        <option value="">Semua Periode</option>
                                        @foreach ($periods as $period)
                                            <option value="{{ $period->id }}"
                                                {{ ($filters['period_id'] ?? '') == $period->id ? 'selected' : '' }}>
                                                {{ $period->period_name }}
                                            </option>
                                        @endforeach

                                    </select>

                                    <svg class="pointer-events-none absolute right-3
                                       top-1/2 h-4 w-4 -translate-y-1/2
                                       text-gray-400"
                                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">

                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6">
                                        </path>

                                    </svg>

                                </div>

                            </div>


                            <!-- Plant -->
                            <div>

                                <label class="mb-1.5 block text-xs font-semibold text-gray-500">
                                    PLANT
                                </label>

                                <div class="relative">

                                    <select name="plant" onchange="this.form.submit()"
                                        class="custom-select h-11 w-full rounded-xl
                                       border border-gray-200 bg-gray-50/50
                                       px-3 pr-10 text-sm text-gray-700
                                       outline-none focus:border-red-400
                                       focus:bg-white focus:ring-4
                                       focus:ring-red-50">

                                        <option value="">Semua Plant</option>
                                        <option value="1000"
                                            {{ ($filters['plant'] ?? '') == '1000' ? 'selected' : '' }}>1000 - HO -
                                            Manager & Director</option>
                                        <option value="1001"
                                            {{ ($filters['plant'] ?? '') == '1001' ? 'selected' : '' }}>1001 - KOBIN
                                        </option>
                                        <option value="1002"
                                            {{ ($filters['plant'] ?? '') == '1002' ? 'selected' : '' }}>1002 - CAKK
                                        </option>
                                        <option value="1003"
                                            {{ ($filters['plant'] ?? '') == '1003' ? 'selected' : '' }}>1003 - PK-2
                                        </option>
                                        <option value="1004"
                                            {{ ($filters['plant'] ?? '') == '1004' ? 'selected' : '' }}>1004 - MISS
                                        </option>

                                    </select>

                                    <svg class="pointer-events-none absolute right-3
                                       top-1/2 h-4 w-4 -translate-y-1/2
                                       text-gray-400"
                                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">

                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6">
                                        </path>

                                    </svg>

                                </div>

                            </div>


                            <!-- Department -->
                            <div>

                                <label class="mb-1.5 block text-xs font-semibold text-gray-500">
                                    DEPARTEMEN
                                </label>

                                <div class="relative">

                                    <select name="department" onchange="this.form.submit()"
                                        class="custom-select h-11 w-full rounded-xl
                                       border border-gray-200 bg-gray-50/50
                                       px-3 pr-10 text-sm text-gray-700
                                       outline-none focus:border-red-400
                                       focus:bg-white focus:ring-4
                                       focus:ring-red-50">

                                        <option value="">Semua Departemen</option>
                                        @foreach ($departments as $dept)
                                            <option value="{{ $dept }}"
                                                {{ ($filters['department'] ?? '') == $dept ? 'selected' : '' }}>
                                                {{ $dept }}
                                            </option>
                                        @endforeach

                                    </select>

                                    <svg class="pointer-events-none absolute right-3
                                       top-1/2 h-4 w-4 -translate-y-1/2
                                       text-gray-400"
                                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">

                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6">
                                        </path>

                                    </svg>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- =================================================
                 TABLE HEADER
            ================================================== -->
                    <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">

                        <div class="flex items-center gap-3">

                            <h2 class="text-base font-bold text-gray-800">
                                {{ number_format($employees->total()) }}
                                Data Slip Gaji
                            </h2>

                            <span class="hidden h-4 w-px bg-gray-200 sm:block"></span>

                            <p class="text-sm text-gray-400">
                                Menampilkan
                                <span class="font-semibold text-gray-700">{{ $employees->firstItem() ?? 0 }} -
                                    {{ $employees->lastItem() ?? 0 }}</span>
                                dari
                                <span class="font-semibold text-gray-700">{{ number_format($employees->total()) }}</span>
                                data
                            </p>

                        </div>

                    </div>


                    <!-- =================================================
                 TABLE
            ================================================== -->
                    <div class="overflow-x-auto">

                        <table class="w-full min-w-[1200px]">

                            <thead>

                                <tr class="border-y border-gray-100 bg-gray-50/70">

                                    <th
                                        class="px-5 py-3.5 text-left text-[11px]
                                       font-bold uppercase tracking-wider text-gray-400">
                                        No
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                       font-bold uppercase tracking-wider text-gray-400">
                                        NIK
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                       font-bold uppercase tracking-wider text-gray-400">
                                        Nama Karyawan
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                       font-bold uppercase tracking-wider text-gray-400">
                                        Plant
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                       font-bold uppercase tracking-wider text-gray-400">
                                        Departemen
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                       font-bold uppercase tracking-wider text-gray-400">
                                        Periode
                                    </th>

                                    <th
                                        class="px-5 py-3.5 text-center text-[11px]
                                       font-bold uppercase tracking-wider text-gray-400">
                                        Aksi
                                    </th>

                                </tr>

                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @forelse($employees as $index => $emp)
                                    <tr class="table-row">

                                        <td class="px-5 py-3.5 text-sm text-gray-500">
                                            {{ $employees->firstItem() + $index }}
                                        </td>

                                        <td class="px-4 py-3.5 text-sm font-semibold text-gray-700">
                                            {{ $emp->nik }}
                                        </td>

                                        <td class="px-4 py-3.5">

                                            <div class="flex items-center gap-3">

                                                <div
                                                    class="flex h-8 w-8 shrink-0
                                                       items-center justify-center
                                                       rounded-lg bg-gray-100
                                                       text-xs font-bold text-gray-500">

                                                    {{ Str::substr($emp->nama, 0, 1) }}

                                                </div>

                                                <span class="text-sm font-medium text-gray-800">
                                                    {{ $emp->nama }}
                                                </span>

                                            </div>

                                        </td>

                                        <td class="px-4 py-3.5 text-sm text-gray-600">
                                            {{ $emp->plant_name }}
                                        </td>

                                        <td class="px-4 py-3.5 text-sm text-gray-600">
                                            {{ $emp->dept }}
                                        </td>

                                        <td class="px-4 py-3.5 text-sm text-gray-600">
                                            {{ $emp->period->period_name ?? '' }}
                                        </td>

                                        <td class="px-5 py-3.5">

                                            <div class="flex justify-center">

                                                <div class="flex items-center justify-center gap-1">

                                                    <button type="button"
                                                        onclick="deleteEmployee('{{ $emp->id }}', '{{ addslashes($emp->nama) }}', false)"
                                                        title="Hapus"
                                                        class="flex h-8 w-8
                                                           items-center justify-center
                                                           rounded-lg border
                                                           border-gray-200
                                                           text-gray-500
                                                           hover:bg-red-50 hover:text-red-600 hover:border-red-200">

                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                            stroke-width="1.8" viewBox="0 0 24 24">

                                                            <path stroke-linecap="round"
                                                                d="M4 7h16M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-9 0l1 13a1 1 0 001 1h8a1 1 0 001-1l1-13">
                                                                </path>

                                                            </svg>

                                                        </button>
                                                    </div>

                                            </div>

                                        </td>

                                    </tr>
                                @empty
                                @endforelse
                            </tbody>

                        </table>


                        <!-- Empty -->
                        @if ($employees->isEmpty())
                            <div class="px-6 py-20 text-center">

                                <div
                                    class="mx-auto flex h-16 w-16 items-center
                               justify-center rounded-2xl bg-gray-100">

                                    <svg class="h-7 w-7 text-gray-400" fill="none" stroke="currentColor"
                                        stroke-width="1.8" viewBox="0 0 24 24">

                                        <circle cx="11" cy="11" r="7"></circle>

                                        <path stroke-linecap="round" d="M20 20l-4-4">
                                        </path>

                                    </svg>

                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-gray-700">
                                    Data tidak ditemukan
                                </h3>

                                <p class="mt-1 text-sm text-gray-400">
                                    Silakan ubah filter atau kata pencarian.
                                </p>

                            </div>
                        @endif

                    </div>


                    <!-- =================================================
                 PAGINATION
            ================================================== -->
                    <div
                        class="flex flex-col gap-4 border-t border-gray-100
                       px-5 py-4 lg:flex-row lg:items-center
                       lg:justify-between">

                        <p class="text-sm text-gray-400">

                            Menampilkan

                            <span class="font-semibold text-gray-700">
                                {{ $employees->firstItem() ?? 0 }}
                            </span>

                            -

                            <span class="font-semibold text-gray-700">
                                {{ $employees->lastItem() ?? 0 }}
                            </span>

                            dari

                            <span class="font-semibold text-gray-700">
                                {{ number_format($employees->total()) }}
                            </span>

                            data

                        </p>


                        <div class="flex items-center gap-3">

                            <div class="flex items-center gap-2 text-sm text-gray-500">

                                Tampil

                                <select name="per_page" onchange="this.form.submit()"
                                    class="h-9 rounded-lg border border-gray-200
                                   bg-white px-2 text-sm outline-none
                                   focus:border-red-400">

                                    <option value="10" {{ ($filters['per_page'] ?? 10) == 10 ? 'selected' : '' }}>
                                        10</option>
                                    <option value="25" {{ ($filters['per_page'] ?? 10) == 25 ? 'selected' : '' }}>
                                        25</option>
                                    <option value="50" {{ ($filters['per_page'] ?? 10) == 50 ? 'selected' : '' }}>
                                        50</option>

                                </select>

                                data

                            </div>


                            @if ($employees->lastPage() > 1)
                                <div class="flex items-center gap-1">

                                    @php
                                        $current = $employees->currentPage();
                                        $last = $employees->lastPage();

                                        $pages = [1];
                                        $rangeStart = max(2, $current - 1);
                                        $rangeEnd = min($last - 1, $current + 1);
                                        if ($current <= 3) {
                                            $rangeStart = 2;
                                            $rangeEnd = min(4, $last - 1);
                                        }
                                        if ($current >= $last - 2) {
                                            $rangeStart = max(2, $last - 3);
                                            $rangeEnd = $last - 1;
                                        }
                                        for ($i = $rangeStart; $i <= $rangeEnd; $i++) {
                                            $pages[] = $i;
                                        }
                                        if ($last > 1) {
                                            $pages[] = $last;
                                        }
                                        $pages = array_unique($pages);
                                        sort($pages);
                                    @endphp

                                    <a href="{{ $current > 1 ? $employees->url($current - 1) : '#' }}"
                                        class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 {{ $current === 1 ? 'opacity-30 pointer-events-none' : '' }}">
                                        &#8249;
                                    </a>

                                    @foreach ($pages as $i => $page)
                                        @if ($i > 0 && $page - $pages[$i - 1] > 1)
                                            <span
                                                class="flex h-9 w-9 items-center justify-center text-sm text-gray-400">...</span>
                                        @endif

                                        <a href="{{ $employees->url($page) }}"
                                            class="flex h-9 min-w-9 items-center justify-center rounded-lg px-2 text-sm font-medium {{ $page === $current ? 'bg-[#d71920] text-white' : 'border border-gray-200 text-gray-600 hover:bg-gray-50' }}">
                                            {{ $page }}
                                        </a>
                                    @endforeach

                                    <a href="{{ $current < $last ? $employees->url($current + 1) : '#' }}"
                                        class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 {{ $current === $last ? 'opacity-30 pointer-events-none' : '' }}">
                                        &#8250;
                                    </a>

                                </div>
                            @endif

                        </div>

                    </div>

                </form>

                </div><!-- /tabSlip -->


                <!-- =================================================
                 TAB: DAFTAR PERIODE
            ================================================== -->
                <div id="tabPeriod" class="hidden">

                    <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">

                        <div class="flex items-center gap-3">

                            <h2 class="text-base font-bold text-gray-800">
                                {{ number_format($periods->count()) }}
                                Periode Slip Gaji
                            </h2>

                        </div>

                    </div>


                    <div class="overflow-x-auto">

                        <table class="w-full min-w-[1000px]">

                            <thead>

                                <tr class="border-y border-gray-100 bg-gray-50/70">

                                    <th
                                        class="px-5 py-3.5 text-left text-[11px]
                                           font-bold uppercase tracking-wider text-gray-400">
                                        No
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                           font-bold uppercase tracking-wider text-gray-400">
                                        Periode
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                           font-bold uppercase tracking-wider text-gray-400">
                                        Total Karyawan
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                           font-bold uppercase tracking-wider text-gray-400">
                                        Status
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                           font-bold uppercase tracking-wider text-gray-400">
                                        Dibuat Oleh
                                    </th>

                                    <th
                                        class="px-4 py-3.5 text-left text-[11px]
                                           font-bold uppercase tracking-wider text-gray-400">
                                        Tanggal Dibuat
                                    </th>

                                    <th
                                        class="px-5 py-3.5 text-center text-[11px]
                                           font-bold uppercase tracking-wider text-gray-400">
                                        Aksi
                                    </th>

                                </tr>

                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @forelse($periods as $index => $period)
                                    <tr class="table-row">

                                        <td class="px-5 py-3.5 text-sm text-gray-500">
                                            {{ $index + 1 }}
                                        </td>

                                        <td class="px-4 py-3.5 text-sm font-semibold text-gray-700">
                                            {{ $period->period_name }}
                                        </td>

                                        <td class="px-4 py-3.5 text-sm text-gray-600">
                                            {{ number_format($period->total_employees) }} karyawan
                                        </td>

                                        <td class="px-4 py-3.5">

                                            @if ($period->status === 'COMPLETED')
                                                <span
                                                    class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-600">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                    Completed
                                                </span>
                                            @elseif($period->status === 'ACTIVE')
                                                <span
                                                    class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-600">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                                    Active
                                                </span>
                                            @elseif($period->status === 'CANCELLED')
                                                <span
                                                    class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                                    Cancelled
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-500">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>
                                                    Draft
                                                </span>
                                            @endif

                                        </td>

                                        <td class="px-4 py-3.5 text-sm text-gray-500">
                                            {{ $period->created_by ?? '-' }}
                                        </td>

                                        <td class="px-4 py-3.5 text-sm text-gray-500">
                                            {{ $period->created_at ? $period->created_at->format('d M Y H:i') : '-' }}
                                        </td>

                                        <td class="px-5 py-3.5">

                                            <div class="flex justify-center">

                                                <button type="button"
                                                    onclick="deletePeriod('{{ $period->id }}', '{{ addslashes($period->period_name) }}', '{{ $period->total_employees }}')"
                                                    title="Hapus Periode"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">

                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                        stroke-width="1.8" viewBox="0 0 24 24">

                                                        <path stroke-linecap="round"
                                                            d="M4 7h16M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-9 0l1 13a1 1 0 001 1h8a1 1 0 001-1l1-13">
                                                        </path>

                                                    </svg>

                                                </button>

                                            </div>

                                        </td>

                                    </tr>
                                @empty
                                @endforelse
                            </tbody>

                        </table>


                        @if ($periods->isEmpty())
                            <div class="px-6 py-20 text-center">

                                <div
                                    class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-100">

                                    <svg class="h-7 w-7 text-gray-400" fill="none" stroke="currentColor"
                                        stroke-width="1.8" viewBox="0 0 24 24">

                                        <rect x="3" y="4" width="18" height="17" rx="2">
                                        </rect>

                                        <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18">
                                        </path>

                                    </svg>

                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-gray-700">
                                    Belum ada periode
                                </h3>

                                <p class="mt-1 text-sm text-gray-400">
                                    Buat periode slip gaji terlebih dahulu.
                                </p>

                            </div>
                        @endif

                    </div>

                </div><!-- /tabPeriod -->

            </div>




    <!-- =====================================================
         JAVASCRIPT
    ====================================================== -->
    <script>

        function switchTab(tab) {
            const isSlip = tab === 'slip';

            document.getElementById('tabSlip').classList.toggle('hidden', !isSlip);
            document.getElementById('tabPeriod').classList.toggle('hidden', isSlip);

            const btnSlip = document.getElementById('tabBtnSlip');
            const btnPeriod = document.getElementById('tabBtnPeriod');

            btnSlip.className = 'flex items-center gap-2 whitespace-nowrap border-b-[3px] px-4 py-4 text-sm transition ' +
                (isSlip ? 'border-red-600 font-semibold text-red-600' : 'border-transparent font-medium text-gray-500 hover:text-red-600');
            btnPeriod.className = 'flex items-center gap-2 whitespace-nowrap border-b-[3px] px-4 py-4 text-sm transition ' +
                (!isSlip ? 'border-red-600 font-semibold text-red-600' : 'border-transparent font-medium text-gray-500 hover:text-red-600');

            try {
                localStorage.setItem('payslipActiveTab', tab);
            } catch (e) {}
        }

        (function restorePayslipTab() {
            let tab = 'slip';
            try {
                tab = localStorage.getItem('payslipActiveTab') || 'slip';
            } catch (e) {}
            if (tab !== 'slip' && tab !== 'period') tab = 'slip';
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function() {
                    switchTab(tab);
                });
            } else {
                switchTab(tab);
            }
        })();

        async function deletePeriod(id, name, totalEmployees) {
            const confirm = await Swal.fire({
                title: 'Hapus Periode?',
                html: '<div class="text-left">' +
                    '<div class="mb-3 rounded-lg bg-slate-50 p-3">' +
                    '<p class="text-xs text-slate-500">Periode</p>' +
                    '<p class="mt-1 text-sm font-semibold text-slate-800">' + name + '</p>' +
                    '</div>' +
                    '<div class="rounded-lg border border-red-100 bg-red-50 px-3 py-2.5">' +
                    '<p class="text-xs leading-5 text-red-700">Seluruh <strong>' + totalEmployees + ' karyawan</strong> dalam periode ini ikut <strong>terhapus permanen</strong>.</p>' +
                    '</div>' +
                    '</div>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
                reverseButtons: true
            });
            if (!confirm.isConfirmed) return;

            Swal.fire({
                title: 'Menghapus...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
                const response = await fetch('/payslip/period/' + id, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                });
                const data = await response.json();
                if (data.success) {
                    Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: data.message,
                            confirmButtonColor: '#d71920'
                        })
                        .then(() => {
                            window.location.reload();
                        });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message || 'Gagal menghapus periode.',
                        confirmButtonColor: '#d71920'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi Kesalahan',
                    text: 'Tidak dapat terhubung ke server.',
                    confirmButtonColor: '#d71920'
                });
            }
        }

        async function deleteEmployee(id, nama, hasSlip = true) {
            const confirm = await Swal.fire({
                title: 'Hapus Data?',
                html: '<p class="text-sm text-slate-600">Data <strong>' + nama +
                    '</strong> akan dihapus dari periode ini.</p>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
                reverseButtons: true
            });
            if (!confirm.isConfirmed) return;

            Swal.fire({
                title: 'Menghapus...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
                const response = await fetch('/payslip/employee/' + id, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                });
                const data = await response.json();
                if (data.success) {
                    Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: data.message,
                            confirmButtonColor: '#d71920'
                        })
                        .then(() => {
                            window.location.reload();
                        });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message || 'Gagal menghapus data.',
                        confirmButtonColor: '#d71920'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi Kesalahan',
                    text: 'Tidak dapat terhubung ke server.',
                    confirmButtonColor: '#d71920'
                });
            }
        }

    </script>

</x-app-layout>
