<x-app-layout>
    {{-- CDN untuk testing --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="min-h-screen bg-[#F4F5F7] py-6">
        <div class="max-w-[1440px] mx-auto px-6">

            {{-- ===================================================== --}}
            {{-- HERO --}}
            {{-- ===================================================== --}}
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-red-900 via-red-800 to-red-600 shadow-lg mb-6">
                <div class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-white/10"></div>
                <div class="absolute right-10 bottom-0 h-20 w-20 rounded-full bg-white/10"></div>

                <div class="relative flex items-center gap-4 px-6 py-5">
                    <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-white/10 backdrop-blur">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-white" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 5a2 2 0 002 2h2a2 2 0 002-2" />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-white">Master Topik Training</h1>
                        <p class="text-sm text-red-100">Kelola master topik training untuk program training karyawan
                            baru</p>
                    </div>
                </div>
            </div>

            {{-- ===================================================== --}}
            {{-- CONTENT --}}
            {{-- ===================================================== --}}
            <div class="rounded-2xl bg-white shadow-sm border border-gray-200">

                {{-- Toolbar --}}
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 p-4">

                    {{-- Search --}}
                    <div class="relative w-full sm:max-w-md">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                        </svg>
                        <input type="text" id="searchInput" placeholder="Cari kode atau kegiatan..."
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white pl-10 pr-3 text-sm focus:border-red-500 focus:ring-red-500"
                            onkeyup="searchActivities()">
                    </div>

                    {{-- Right Action --}}
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <select id="statusFilter"
                            class="h-10 w-full sm:w-56 rounded-xl border border-gray-200 bg-white px-4 text-sm text-gray-700
               focus:border-red-500 focus:ring-red-500"
                            onchange="filterActivities()">
                            <option value="all">Status : Semua</option>
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between w-full sm:w-auto">
                            <a href="javascript:void(0)" onclick="exportExcel()"
                                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-green-600 px-4 text-sm font-semibold text-white transition hover:bg-green-700"
                                id="exportBtn">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                Export Excel
                            </a>

                            <button onclick="openModal('create')"
                                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white transition hover:bg-red-700">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4" />
                                </svg>
                                Tambah Training
                            </button>
                        </div>
                    </div>
                </div>

                {{-- ===================================================== --}}
                {{-- TABLE --}}
                {{-- ===================================================== --}}
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[768px]" id="activityTable">
                        <thead class="bg-slate-50/80 border-y border-gray-200">
                            <tr>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider w-12">
                                    No</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider min-w-[150px]">
                                    Kategori</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider w-28">
                                    Kode Training</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider min-w-[150px]">
                                    Nama Training</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider hidden md:table-cell min-w-[200px]">
                                    Deskripsi</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider w-24">
                                    Status</th>
                                <th
                                    class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider w-20">
                                    Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white" id="activityTableBody">
                            @php $no = $activities->firstItem() ?? 1; @endphp
                            @forelse($activities as $activity)
                                <tr class="hover:bg-slate-50/60 transition-colors duration-150 activity-row group"
                                    data-status="{{ $activity->status }}"
                                    data-name="{{ strtolower($activity->activity_name) }}"
                                    data-code="{{ strtolower($activity->code_activity ?? '') }}"
                                    data-id="{{ $activity->id }}">

                                    <td class="px-4 py-3.5 text-sm text-gray-500 text-center">
                                        <span
                                            class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-xs font-semibold text-gray-600">
                                            {{ $no++ }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-sm text-gray-700">
                                        <div class="flex flex-wrap gap-1">
                                            @forelse($activity->categories as $cat)
                                                <span class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 border border-blue-200/50">
                                                    {{ $cat->category_name }}
                                                </span>
                                            @empty
                                                <span class="text-gray-400">-</span>
                                            @endforelse
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5 text-sm font-semibold text-red-700">
                                        {{ $activity->code_activity ?? '-' }}
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="flex-shrink-0 w-8 h-8 rounded-lg bg-gradient-to-br from-blue-50 to-blue-100 flex items-center justify-center">
                                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 5a2 2 0 002 2h2a2 2 0 002-2" />
                                                </svg>
                                            </div>
                                            <div>
                                                <div class="font-medium text-sm text-gray-800">
                                                    {{ $activity->activity_name }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5 text-sm text-gray-500 hidden md:table-cell">
                                        <div class="max-w-xs truncate">
                                            {{ $activity->description ?? '-' }}
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5">
                                        @if ($activity->status == 1)
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 border border-emerald-200/50">
                                                <span class="relative flex h-2 w-2">
                                                    <span
                                                        class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                                    <span
                                                        class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                                </span>
                                                Aktif
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700 border border-red-200/50">
                                                <span class="h-2 w-2 rounded-full bg-red-500"></span>
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center justify-center gap-1">
                                            <button onclick="openModal('edit', {{ $activity->id }})"
                                                class="p-1.5 rounded-lg hover:bg-blue-50 transition-all duration-200 group/edit"
                                                title="Edit Kegiatan">
                                                <svg class="w-4 h-4 text-gray-400 group-hover/edit:text-blue-600 transition-colors"
                                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                            <button onclick="confirmDelete({{ $activity->id }})"
                                                class="p-1.5 rounded-lg hover:bg-red-50 transition-all duration-200 group/delete"
                                                title="Hapus Kegiatan">
                                                <svg class="w-4 h-4 text-gray-400 group-hover/delete:text-red-600 transition-colors"
                                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-16 text-center">
                                        <div class="flex flex-col items-center gap-4">
                                            <div
                                                class="w-20 h-20 rounded-full bg-slate-100 flex items-center justify-center">
                                                <svg class="w-10 h-10 text-slate-400" fill="none"
                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="1.5"
                                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 5a2 2 0 002 2h2a2 2 0 002-2" />
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-base font-semibold text-gray-700">Belum ada data
                                                    kegiatan</p>
                                                <p class="text-sm text-gray-400 mt-1">Klik tombol <span
                                                        class="font-medium text-gray-600">"Tambah Kegiatan"</span>
                                                    untuk menambahkan data</p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{-- ===================================================== --}}
                {{-- FOOTER TABLE WITH PAGINATION --}}
                {{-- ===================================================== --}}
                <div class="border-t border-gray-200 bg-gray-50 px-4 py-3">
                    <div class="flex justify-center lg:justify-end">
                        <div class="pagination-wrapper">
                            {{ $activities->appends(request()->query())->onEachSide(1)->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================================================== --}}
    {{-- MODAL CREATE / EDIT --}}
    {{-- ===================================================== --}}
    <script>
        window.__kategoris = @json($categories->map(fn($c) => ['id' => $c->id, 'name' => $c->category_name]));
    </script>
    <style>[x-cloak] { display: none !important; }</style>
    <div id="modalOverlay"
        class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[9999] hidden items-center justify-center p-4">
        <div
            class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] flex flex-col animate-scale-up relative">
            <div
                class="bg-white border-b border-gray-200 px-6 py-4 rounded-t-2xl flex items-center justify-between z-10 shrink-0">
                <h3 id="modalTitle" class="text-lg font-bold text-gray-800">Tambah Kegiatan</h3>
                <button onclick="closeModal()" class="p-1.5 rounded-lg hover:bg-gray-100 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="modalForm" class="p-6 space-y-4 overflow-y-auto flex-1" action="{{ route('orientation.master-activity.store') }}"
                method="POST">
                @csrf
                <input type="hidden" id="formId" name="id" value="">
                <input type="hidden" name="_method" id="formMethod" value="POST">
                {{-- Kategori (Multi-select Dropdown) --}}
                <div x-data="{
                    open: false,
                    search: '',
                    selected: [],
                    categories: window.__kategoris || [],
                    get filtered() {
                        if (!this.search.trim()) return this.categories;
                        const q = this.search.toLowerCase().trim();
                        return this.categories.filter(c => c.name.toLowerCase().includes(q));
                    },
                    toggle(id) {
                        const idx = this.selected.indexOf(id);
                        if (idx === -1) { this.selected.push(id); } else { this.selected.splice(idx, 1); }
                    },
                    isSelected(id) { return this.selected.includes(id); },
                    getName(id) { return (this.categories.find(c => c.id === id) || {}).name || ''; },
                    remove(id) { this.selected = this.selected.filter(s => s !== id); },
                    reset() { this.selected = []; this.search = ''; this.open = false; },
                    setSelected(ids) { this.selected = (ids || []).map(Number); }
                }" id="kategoriDropdownComponent">
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Kategori <span
                            class="text-red-500">*</span></label>

                    {{-- Trigger --}}
                    <button type="button" @click="open = !open; if(open) { search = ''; $nextTick(() => { $refs.kategoriSearch && $refs.kategoriSearch.focus(); }); }"
                        class="flex w-full items-center justify-between rounded-xl border bg-white px-4 py-2.5 text-left text-sm transition focus:outline-none"
                        :class="open ? 'border-red-400 ring-2 ring-red-100 rounded-b-none' : 'border-gray-200 hover:border-red-300'">
                        <span x-show="selected.length === 0" class="text-gray-400">-- Pilih Kategori --</span>
                        <span x-show="selected.length > 0" class="text-gray-700 font-medium"
                            x-text="selected.length + ' kategori dipilih'"></span>
                        <svg class="h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200"
                            :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" />
                        </svg>
                    </button>

                    {{-- Dropdown Panel (inline) --}}
                    <div x-show="open" x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="border border-t-0 rounded-b-xl bg-white overflow-hidden"
                        :class="open ? 'border-red-400' : 'border-gray-200'">

                        <div class="border-b border-gray-100 p-2">
                            <div class="relative">
                                <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-5.2-5.2m1.7-5.3a7 7 0 11-14 0a7 7 0 0114 0z" />
                                </svg>
                                <input type="text" x-model="search" x-ref="kategoriSearch" placeholder="Cari kategori..."
                                    class="w-full rounded-lg border border-gray-200 pl-9 pr-3 py-2 text-sm focus:border-red-400 focus:ring-2 focus:ring-red-100 focus:outline-none">
                            </div>
                        </div>

                        <div class="max-h-40 overflow-y-auto p-1">
                            <template x-for="cat in filtered" :key="cat.id">
                                <button type="button" @click="toggle(cat.id)"
                                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm transition hover:bg-red-50"
                                    :class="isSelected(cat.id) ? 'bg-red-50/60' : ''">
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded border transition"
                                        :class="isSelected(cat.id) ? 'bg-red-600 border-red-600' : 'border-gray-300 bg-white'">
                                        <svg x-show="isSelected(cat.id)" class="h-3 w-3 text-white" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <span class="flex-1 text-gray-700" x-text="cat.name"></span>
                                </button>
                            </template>
                            <div x-show="filtered.length === 0" class="px-3 py-4 text-center text-sm text-gray-400">
                                Kategori tidak ditemukan
                            </div>
                        </div>
                    </div>

                    {{-- Selected Badges --}}
                    <div x-show="selected.length > 0" class="flex flex-wrap gap-1.5 mt-2">
                        <template x-for="id in selected" :key="'badge-' + id">
                            <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 border border-red-200/50">
                                <span x-text="getName(id)"></span>
                                <button type="button" @click="remove(id)" class="ml-0.5 hover:text-red-900 transition">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </span>
                        </template>
                    </div>

                    {{-- Hidden Inputs --}}
                    <template x-for="id in selected" :key="'input-' + id">
                        <input type="hidden" name="category_ids[]" :value="id">
                    </template>

                    <p id="kategoriError" class="text-xs text-red-500 mt-1 hidden">Pilih minimal 1 kategori</p>
                </div>
                {{-- Nama Kegiatan --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Kegiatan <span
                            class="text-red-500">*</span></label>
                    <input type="text" id="formNama" name="activity_name"
                        class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:border-red-500 focus:ring-red-500 focus:outline-none"
                        placeholder="Masukkan nama kegiatan" required>
                </div>

                {{-- Deskripsi Kegiatan --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Deskripsi Kegiatan</label>
                    <textarea id="formDeskripsi" name="description" rows="3"
                        class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:border-red-500 focus:ring-red-500 focus:outline-none"
                        placeholder="Masukkan deskripsi kegiatan"></textarea>
                </div>

                {{-- Status --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5
                    ">Status <span
                            class="text-red-500">*</span></label>
                    <select id="formStatus" name="status"
                        class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:border-red-500 focus:ring-red-500 focus:outline-none"
                        required>
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>

                {{-- Tombol --}}
                <div class="flex gap-3 pt-2 sticky bottom-0 bg-white py-3 border-t border-gray-100 -mx-6 px-6">
                    <button type="button" onclick="closeModal()"
                        class="flex-1 rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition">Batal</button>
                    <button type="submit"
                        class="flex-1 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================================================== --}}
    {{-- STYLE ANIMASI --}}
    {{-- ===================================================== --}}
    <style>
        .animate-scale-up {
            animation: scaleUp 0.2s ease-out;
        }

        @keyframes scaleUp {
            from {
                opacity: 0;
                transform: scale(0.95);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }
    </style>
    <style>
        /* =======================================================
   PAGINATION LARAVEL TAILWIND
======================================================= */

        .pagination-wrapper nav {
            display: flex;
            justify-content: center;
            margin-top: 8px;
            background: transparent;
        }

        .pagination-wrapper nav>div:first-child {
            display: none;
            /* Sembunyikan "Showing x to y..." */
        }

        .pagination-wrapper nav>div:last-child {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .pagination-wrapper a,
        .pagination-wrapper span[aria-current="page"] span,
        .pagination-wrapper span[aria-disabled="true"] span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 38px;
            height: 38px;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            color: #374151;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all .2s ease;
        }

        .pagination-wrapper a:hover {
            background: #f9fafb;
            color: #dc2626;
            border-color: #dc2626;
        }

        .pagination-wrapper span[aria-current="page"] span {
            background: #dc2626;
            color: #ffffff;
            border-color: #dc2626;
        }

        .pagination-wrapper span[aria-disabled="true"] span {
            color: #9ca3af;
            background: #f9fafb;
            cursor: not-allowed;
        }

        .pagination-wrapper svg {
            width: 18px;
            height: 18px;
        }

        /* Mobile */
        @media (max-width:640px) {

            .pagination-wrapper nav {
                justify-content: center;
            }

            .pagination-wrapper a,
            .pagination-wrapper span[aria-current="page"] span,
            .pagination-wrapper span[aria-disabled="true"] span {
                min-width: 34px;
                height: 34px;
                padding: 0 10px;
                font-size: 13px;
            }

            .pagination-wrapper nav>div:last-child {
                gap: 4px;
            }
        }
    </style>

    <script>
        // =====================================================
        // STATE MANAGEMENT
        // =====================================================
        const state = {
            currentSearch: '',
            currentStatus: 'all',
            isModalOpen: false,
            isEditMode: false,
            editId: null
        };

        // =====================================================
        // MODAL FUNCTIONS
        // =====================================================
        function openModal(type, id = null) {
            const overlay = document.getElementById('modalOverlay');
            const title = document.getElementById('modalTitle');
            const formId = document.getElementById('formId');
            const formMethod = document.getElementById('formMethod');
            const form = document.getElementById('modalForm');

            resetModalForm();

            if (type === 'create') {
                state.isEditMode = false;
                title.textContent = 'Tambah Kegiatan';
                formId.value = '';
                formMethod.value = 'POST';
                form.action = "{{ route('orientation.master-activity.store') }}";
                document.getElementById('formStatus').value = '1';
            } else if (type === 'edit') {
                state.isEditMode = true;
                state.editId = id;
                title.textContent = 'Edit Kegiatan';
                formId.value = id;
                formMethod.value = 'PUT';
                form.action = `/orientation/master-activity/${id}`;
                fetchActivityData(id);
            }

            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
            document.body.style.overflow = 'hidden';
            state.isModalOpen = true;
        }

        function resetModalForm() {
            document.getElementById('formNama').value = '';
            document.getElementById('formDeskripsi').value = '';
            document.getElementById('kategoriError').classList.add('hidden');
            const dropdown = document.getElementById('kategoriDropdownComponent');
            if (dropdown) {
                Alpine.$data(dropdown).reset();
            }
        }

        function fetchActivityData(id) {
            fetch(`/orientation/master-activity/${id}/edit`)
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    document.getElementById('formNama').value = data.activity_name;
                    document.getElementById('formDeskripsi').value = data.description || '';
                    document.getElementById('formStatus').value = data.status == 1 ? '1' : '0';

                    const dropdown = document.getElementById('kategoriDropdownComponent');
                    if (dropdown) {
                        Alpine.$data(dropdown).setSelected(data.category_ids || []);
                    }
                })
                .catch(error => {
                    console.error('Error fetching activity data:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil data kegiatan!',
                        confirmButtonColor: '#dc2626'
                    });
                    closeModal();
                });
        }

        function closeModal() {
            const overlay = document.getElementById('modalOverlay');
            overlay.classList.add('hidden');
            overlay.classList.remove('flex');
            document.body.style.overflow = '';
            state.isModalOpen = false;
        }

        function validateForm() {
            const hiddenInputs = document.querySelectorAll('input[name="category_ids[]"]');
            const errorEl = document.getElementById('kategoriError');
            if (hiddenInputs.length === 0) {
                errorEl.classList.remove('hidden');
                return false;
            }
            errorEl.classList.add('hidden');
            return true;
        }

        // =====================================================
        // CRUD OPERATIONS
        // =====================================================
        function confirmDelete(id) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data kegiatan akan dihapus secara permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteActivity(id);
                }
            });
        }

        function deleteActivity(id) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/orientation/master-activity/${id}`;
            form.innerHTML = `
        @csrf
        @method('DELETE')
    `;
            document.body.appendChild(form);
            form.submit();
        }

        // =====================================================
        // SEARCH AND FILTER FUNCTIONS
        // =====================================================
        function searchActivities() {
            const input = document.getElementById('searchInput');
            state.currentSearch = input.value.toLowerCase().trim();
            applyFilters();
        }

        function filterActivities() {
            const select = document.getElementById('statusFilter');
            state.currentStatus = select.value;
            applyFilters();
        }

        function applyFilters() {
            const rows = document.querySelectorAll('.activity-row');
            const searchTerm = state.currentSearch;
            const statusFilter = state.currentStatus;

            rows.forEach(row => {
                let show = true;

                if (searchTerm) {
                    const name = row.getAttribute('data-name') || '';
                    const code = row.getAttribute('data-code') || '';
                    const description = row.querySelector('td:nth-child(5)')?.textContent?.toLowerCase() || '';

                    if (!name.includes(searchTerm) && !code.includes(searchTerm) && !description.includes(
                            searchTerm)) {
                        show = false;
                    }
                }

                if (show && statusFilter !== 'all') {
                    const status = row.getAttribute('data-status');
                    if (status !== statusFilter) {
                        show = false;
                    }
                }

                row.style.display = show ? '' : 'none';
            });
        }

        // =====================================================
        // EVENT LISTENERS
        // =====================================================
        document.addEventListener('DOMContentLoaded', function() {
            // Modal form submit
            document.getElementById('modalForm').addEventListener('submit', function(e) {
                e.preventDefault();
                if (validateForm()) {
                    this.submit();
                }
            });

            // Close modal on overlay click
            document.getElementById('modalOverlay').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal();
                }
            });

            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && state.isModalOpen) {
                    closeModal();
                }
            });

            // Search with debounce
            let searchTimeout;
            document.getElementById('searchInput').addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    searchActivities();
                }, 300);
            });

            console.log('Master Kegiatan page initialized');
        });

        // =====================================================
        // UTILITY FUNCTIONS
        // =====================================================
        function showToast(message, type = 'success') {
            Swal.fire({
                icon: type,
                title: message,
                showConfirmButton: false,
                timer: 2000,
                background: 'white',
                toast: true,
                position: 'top-end'
            });
        }

        function refreshData() {
            state.currentSearch = '';
            state.currentStatus = 'all';

            document.getElementById('searchInput').value = '';
            document.getElementById('statusFilter').value = 'all';

            applyFilters();
        }

        // =====================================================
        // EXPORT FUNCTION
        // =====================================================
        function exportExcel() {
            const searchTerm = state.currentSearch || '';
            const statusFilter = state.currentStatus || 'all';
            
            let url = '{{ route("orientation.master-activity.export") }}?';
            const params = new URLSearchParams();
            
            if (searchTerm) {
                params.append('search', searchTerm);
            }
            
            if (statusFilter !== 'all') {
                params.append('status', statusFilter);
            }
            
            url += params.toString();
            window.location.href = url;
        }

        // =====================================================
        // FLASH MESSAGE (SUCCESS / ERROR)
        // =====================================================
        document.addEventListener('DOMContentLoaded', function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: "{{ session('success') }}",
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                    background: 'white',
                    toast: true,
                    position: 'top-end'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: "{{ session('error') }}",
                    showConfirmButton: true,
                    confirmButtonColor: '#dc2626'
                });
            @endif

            @if ($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi Gagal!',
                    html: `{!! implode('<br>', $errors->all()) !!}`,
                    confirmButtonColor: '#dc2626'
                });
            @endif
        });

        // Export functions
        window.openModal = openModal;
        window.closeModal = closeModal;
        window.confirmDelete = confirmDelete;
        window.searchActivities = searchActivities;
        window.filterActivities = filterActivities;
        window.refreshData = refreshData;
        window.showToast = showToast;
        window.exportExcel = exportExcel;
    </script>
</x-app-layout>
