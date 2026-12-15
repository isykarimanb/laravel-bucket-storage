<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bucket Storage — Laravel Cloud Computing UNPAM</title>

    <!-- Framework Frontend Modern & Ringan: Tailwind CSS + Alpine.js v3 -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            DEFAULT: '#146c53',
                            hover: '#0f5642',
                            soft: '#e2f0eb',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-white text-slate-800 antialiased h-screen overflow-hidden" x-data="bucketStorageApp()" x-init="init()">

    <div class="flex flex-col md:flex-row h-screen w-screen">
        <!-- Sidebar Kiri -->
        <aside class="w-full md:w-64 bg-[#f6f8f7] border-b md:border-b-0 md:border-r border-slate-200 flex flex-col justify-between p-5 shrink-0">
            <div>
                <div class="flex items-center justify-between mb-5">
                    <h1 class="text-lg font-bold text-slate-900 tracking-tight">Bucket Storage</h1>
                    <span class="text-[11px] font-semibold bg-brand-soft text-brand px-2.5 py-0.5 rounded-full">
                        Laravel 11
                    </span>
                </div>

                <button
                    type="button"
                    @click="openModal('bucket')"
                    class="w-full bg-brand hover:bg-brand-hover text-white font-medium text-sm py-2.5 px-4 rounded-lg transition shadow-xs cursor-pointer"
                >
                    Buat bucket
                </button>

                <!-- Daftar Bucket -->
                <nav class="mt-5 space-y-1.5 max-h-[calc(100vh-230px)] overflow-y-auto" aria-label="Daftar Bucket">
                    <template x-for="bucket in buckets" :key="bucket.id">
                        <div
                            @click="selectBucket(bucket)"
                            :class="activeBucket && activeBucket.id === bucket.id
                                ? 'bg-brand-soft text-brand font-semibold'
                                : 'text-slate-700 hover:bg-slate-200/60'"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-lg text-sm cursor-pointer transition select-none"
                        >
                            <span class="truncate" x-text="bucket.name"></span>
                            <span
                                class="text-xs ml-2"
                                :class="activeBucket && activeBucket.id === bucket.id ? 'text-brand' : 'text-slate-400'"
                                x-text="bucket.files_count ?? 0"
                            ></span>
                        </div>
                    </template>
                </nav>
            </div>

            <!-- Footer Kapasitas & Identitas Mahasiswa -->
            <div class="pt-3 border-t border-slate-200 text-xs text-slate-500 space-y-2">
                <div class="font-medium text-slate-600" x-text="`Total terpakai: ${formatBytes(totalBytes)} di ${bucketCount} bucket`"></div>
                <div class="text-[11px] leading-relaxed text-slate-500">
                    <span class="font-semibold text-slate-700">Isykariman Biridlwanillah</span><br>
                    NIM: 241011701347 &bull; SI UNPAM
                </div>
            </div>
        </aside>

        <!-- Konten Utama -->
        <main class="flex-1 flex flex-col p-5 md:p-7 overflow-y-auto bg-white">
            <!-- Header & Toolbar -->
            <header class="flex flex-wrap items-center justify-between gap-4 mb-5">
                <!-- Breadcrumb Navigasi -->
                <div class="flex items-center flex-wrap gap-1.5 text-base font-bold text-brand">
                    <template x-if="!activeBucket">
                        <span>Pilih atau buat bucket</span>
                    </template>

                    <template x-if="activeBucket">
                        <div class="flex items-center flex-wrap gap-1.5">
                            <button
                                type="button"
                                @click="navigateToPath('')"
                                class="hover:underline cursor-pointer"
                                x-text="activeBucket.name"
                            ></button>

                            <template x-for="(crumb, idx) in breadcrumbs" :key="idx">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-400 font-normal">/</span>
                                    <button
                                        type="button"
                                        @click="navigateToPath(crumb.path)"
                                        class="hover:underline cursor-pointer"
                                        x-text="crumb.label"
                                    ></button>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Kolom Pencarian & Tombol Aksi -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="relative">
                        <input
                            type="text"
                            x-model.debounce.250ms="searchQuery"
                            @input="fetchState()"
                            placeholder="Cari nama..."
                            class="w-52 pl-3 pr-7 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/15 transition"
                        >
                        <button
                            x-show="searchQuery.length > 0"
                            x-cloak
                            @click="clearSearch()"
                            type="button"
                            class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-base cursor-pointer"
                        >&times;</button>
                    </div>

                    <button
                        type="button"
                        @click="openModal('folder')"
                        :disabled="!activeBucket"
                        class="px-3.5 py-2 text-sm font-medium bg-white border border-slate-200 text-slate-700 rounded-lg hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer"
                    >
                        Folder baru
                    </button>

                    <button
                        type="button"
                        @click="$refs.fileInput.click()"
                        :disabled="!activeBucket || isUploading"
                        class="px-3.5 py-2 text-sm font-medium bg-brand hover:bg-brand-hover text-white rounded-lg disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer"
                    >
                        <span x-text="isUploading ? 'Mengunggah...' : 'Unggah file'"></span>
                    </button>
                    <input
                        type="file"
                        x-ref="fileInput"
                        multiple
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.txt"
                        @change="handleFileSelect($event)"
                        class="hidden"
                    >

                    <button
                        type="button"
                        @click="deleteActiveBucket()"
                        :disabled="!activeBucket"
                        class="px-3.5 py-2 text-sm font-medium bg-white border border-red-200 text-red-600 rounded-lg hover:bg-red-50 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer"
                    >
                        Hapus bucket
                    </button>
                </div>
            </header>

            <!-- Area Drag & Drop Upload -->
            <section
                @click="activeBucket && $refs.fileInput.click()"
                @dragover.prevent="isDragging = true"
                @dragleave.prevent="isDragging = false"
                @drop.prevent="handleDrop($event)"
                :class="isDragging ? 'border-brand bg-brand-soft text-brand' : 'border-slate-300 bg-[#fafcfb] text-slate-500 hover:border-brand hover:bg-brand-soft/60'"
                class="border-2 border-dashed rounded-xl p-5 text-center cursor-pointer transition mb-5"
            >
                <template x-if="activeBucket">
                    <div>
                        <p class="text-sm">
                            Seret file ke sini untuk mengunggah ke
                            <strong class="text-slate-800" x-text="`${activeBucket.name}/${currentPath}`"></strong>
                        </p>
                        <span class="block text-xs text-slate-400 mt-1">
                            Mendukung format PDF, DOCX, XLSX, JPG (klik atau seret file ke area ini)
                        </span>
                    </div>
                </template>
                <template x-if="!activeBucket">
                    <p class="text-sm">Klik tombol <strong class="text-slate-800">Buat bucket</strong> di sebelah kiri untuk memulai.</p>
                </template>
            </section>

            <!-- Banner Info Hasil Pencarian -->
            <div
                x-show="searchQuery.trim().length > 0"
                x-cloak
                class="bg-brand-soft text-brand px-4 py-2.5 rounded-lg text-sm mb-4 flex items-center justify-between"
            >
                <span>
                    Hasil pencarian kata kunci <strong x-text="`&quot;${searchQuery}&quot;`"></strong>:
                    ditemukan <strong x-text="items.length"></strong> dokumen/folder di seluruh bucket.
                </span>
                <button
                    type="button"
                    @click="clearSearch()"
                    class="text-xs font-medium bg-white border border-brand/30 px-2.5 py-1 rounded-md hover:bg-slate-50 cursor-pointer"
                >
                    Reset pencarian
                </button>
            </div>

            <!-- Panel Daftar Folder & File -->
            <section class="flex-1">
                <!-- Empty State -->
                <div
                    x-show="items.length === 0"
                    class="border border-slate-200 rounded-xl py-12 px-5 text-center text-sm text-slate-500"
                >
                    <span x-text="emptyMessage"></span>
                </div>

                <!-- Tabel Folder & File -->
                <div
                    x-show="items.length > 0"
                    x-cloak
                    class="border border-slate-200 rounded-xl overflow-hidden"
                >
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                                    <th class="py-3 px-4">Nama</th>
                                    <th class="py-3 px-4">Tipe</th>
                                    <th class="py-3 px-4">Lokasi Bucket</th>
                                    <th class="py-3 px-4">Ukuran</th>
                                    <th class="py-3 px-4">Diunggah</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="item in items" :key="item.id">
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2.5 font-medium">
                                                <span
                                                    class="text-[11px] font-bold px-2 py-0.5 rounded uppercase"
                                                    :class="badgeClass(item)"
                                                    x-text="item.type === 'folder' ? 'FOLDER' : (item.extension || 'FILE')"
                                                ></span>

                                                <template x-if="item.type === 'folder'">
                                                    <button
                                                        type="button"
                                                        @click="openFolder(item)"
                                                        class="text-brand font-semibold hover:underline cursor-pointer text-left"
                                                        x-text="item.name"
                                                    ></button>
                                                </template>

                                                <template x-if="item.type === 'file'">
                                                    <span class="text-slate-800" x-text="item.name"></span>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-slate-600 uppercase text-xs" x-text="item.type === 'folder' ? 'Folder' : item.extension"></td>
                                        <td class="py-3 px-4 text-slate-500 text-xs font-mono" x-text="`${item.bucket ? item.bucket.name : activeBucket.name}/${item.parent_path}`"></td>
                                        <td class="py-3 px-4 text-slate-600" x-text="item.type === 'folder' ? '—' : formatBytes(item.size)"></td>
                                        <td class="py-3 px-4 text-slate-500 text-xs" x-text="formatDate(item.created_at)"></td>
                                        <td class="py-3 px-4 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <template x-if="item.type === 'folder'">
                                                    <button
                                                        type="button"
                                                        @click="openFolder(item)"
                                                        class="px-2.5 py-1 text-xs font-medium border border-slate-200 rounded-md hover:bg-slate-100 cursor-pointer"
                                                    >Buka</button>
                                                </template>

                                                <template x-if="item.type === 'file'">
                                                    <div class="inline-flex items-center gap-1.5">
                                                        <button
                                                            type="button"
                                                            @click="openPreview(item)"
                                                            class="px-2.5 py-1 text-xs font-medium border border-slate-200 rounded-md hover:bg-slate-100 cursor-pointer"
                                                        >Lihat</button>
                                                        <a
                                                            :href="`/api/items/${item.id}/download`"
                                                            class="px-2.5 py-1 text-xs font-medium border border-slate-200 rounded-md hover:bg-slate-100"
                                                        >Unduh</a>
                                                    </div>
                                                </template>

                                                <button
                                                    type="button"
                                                    @click="deleteItem(item)"
                                                    class="px-2.5 py-1 text-xs font-medium border border-red-200 text-red-600 rounded-md hover:bg-red-50 cursor-pointer"
                                                >Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Modal Input (Buat Bucket / Folder Baru) -->
    <div
        x-show="modalOpen"
        x-cloak
        class="fixed inset-0 z-50 bg-slate-900/40 flex items-center justify-center p-4"
        @keydown.escape.window="closeModal()"
    >
        <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl" @click.outside="closeModal()">
            <h2 class="text-base font-bold text-slate-900 mb-1" x-text="modalMode === 'bucket' ? 'Buat Bucket Baru' : 'Buat Folder Baru'"></h2>
            <p class="text-xs text-slate-500 mb-4" x-text="modalMode === 'bucket'
                ? 'Gunakan huruf kecil, angka, atau tanda hubung (contoh: bucket-akademik).'
                : `Folder akan dibuat di dalam ${activeBucket ? activeBucket.name : ''}/${currentPath}`"></p>

            <input
                type="text"
                x-ref="modalInput"
                x-model="modalValue"
                @keydown.enter="submitModal()"
                :placeholder="modalMode === 'bucket' ? 'bucket-akademik' : 'Data_Mahasiswa'"
                class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-brand"
            >
            <p x-show="modalError" x-text="modalError" class="text-xs text-red-600 mt-1.5"></p>

            <div class="flex justify-end gap-2 mt-5">
                <button
                    type="button"
                    @click="closeModal()"
                    class="px-4 py-2 text-sm font-medium border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer"
                >Batal</button>
                <button
                    type="button"
                    @click="submitModal()"
                    class="px-4 py-2 text-sm font-medium bg-brand hover:bg-brand-hover text-white rounded-lg cursor-pointer"
                >Simpan</button>
            </div>
        </div>
    </div>

    <!-- Modal Pratinjau File -->
    <div
        x-show="previewItem !== null"
        x-cloak
        class="fixed inset-0 z-50 bg-slate-900/45 flex items-center justify-center p-4"
        @keydown.escape.window="previewItem = null"
    >
        <div class="bg-white rounded-xl max-w-3xl w-full p-5 shadow-xl" @click.outside="previewItem = null">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-slate-900" x-text="previewItem ? `${previewItem.name} (${formatBytes(previewItem.size)})` : ''"></h3>
                <button
                    type="button"
                    @click="previewItem = null"
                    class="px-3 py-1 text-xs font-medium border border-slate-200 rounded-md hover:bg-slate-50 cursor-pointer"
                >Tutup</button>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-lg min-h-[280px] max-h-[62vh] overflow-auto flex items-center justify-center p-4">
                <template x-if="previewItem && ['jpg', 'jpeg', 'png'].includes((previewItem.extension || '').toLowerCase())">
                    <img :src="`/api/items/${previewItem.id}/preview`" :alt="previewItem.name" class="max-h-[55vh] rounded">
                </template>

                <template x-if="previewItem && (previewItem.extension || '').toLowerCase() === 'pdf'">
                    <iframe :src="`/api/items/${previewItem.id}/preview`" class="w-full h-[55vh] border-0"></iframe>
                </template>

                <template x-if="previewItem && !['jpg', 'jpeg', 'png', 'pdf'].includes((previewItem.extension || '').toLowerCase())">
                    <div class="text-center p-6">
                        <p class="font-semibold text-slate-800 mb-1" x-text="`Dokumen ${(previewItem.extension || '').toUpperCase()} Tersimpan di Server Laravel`"></p>
                        <p class="text-xs text-slate-500 mb-4" x-text="`Path: ${previewItem.full_path}`"></p>
                        <a
                            :href="`/api/items/${previewItem.id}/download`"
                            class="inline-block px-4 py-2 text-xs font-medium bg-brand text-white rounded-lg hover:bg-brand-hover"
                        >Unduh Dokumen</a>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Notifikasi Toast -->
    <div x-show="toastMessage" x-cloak class="fixed bottom-5 right-5 z-50">
        <div
            :class="toastType === 'error' ? 'border-l-4 border-red-500' : 'border-l-4 border-emerald-400'"
            class="bg-slate-800 text-white text-sm px-4 py-3 rounded-lg shadow-lg"
            x-text="toastMessage"
        ></div>
    </div>

    <script>
        function bucketStorageApp() {
            return {
                buckets: [],
                activeBucket: null,
                currentPath: '',
                items: [],
                totalBytes: 0,
                bucketCount: 0,
                searchQuery: '',
                isDragging: false,
                isUploading: false,

                modalOpen: false,
                modalMode: 'bucket',
                modalValue: '',
                modalError: '',

                previewItem: null,
                toastMessage: '',
                toastType: 'success',

                get csrfToken() {
                    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                },

                get breadcrumbs() {
                    if (!this.currentPath) return [];
                    const parts = this.currentPath.split('/').filter(Boolean);
                    let acc = '';
                    return parts.map(part => {
                        acc += part + '/';
                        return { label: part, path: acc };
                    });
                },

                get emptyMessage() {
                    if (!this.activeBucket) {
                        return "Belum ada bucket tersedia. Klik 'Buat bucket' untuk membuat penyimpanan baru.";
                    }
                    if (this.searchQuery.trim() !== '') {
                        return `Tidak ditemukan dokumen atau folder dengan kata kunci "${this.searchQuery}".`;
                    }
                    return "Folder ini kosong. Unggah file atau buat folder baru.";
                },

                async init() {
                    await this.fetchState();
                },

                notify(msg, type = 'success') {
                    this.toastMessage = msg;
                    this.toastType = type;
                    setTimeout(() => {
                        this.toastMessage = '';
                    }, 3200);
                },

                async fetchState() {
                    const params = new URLSearchParams();
                    if (this.activeBucket) params.append('bucket_id', this.activeBucket.id);
                    if (this.currentPath) params.append('path', this.currentPath);
                    if (this.searchQuery.trim() !== '') params.append('search', this.searchQuery.trim());

                    const res = await fetch(`/api/storage/state?${params.toString()}`);
                    const data = await res.json();

                    this.buckets = data.buckets || [];
                    this.activeBucket = data.active_bucket || null;
                    this.items = data.items || [];
                    this.totalBytes = data.total_bytes || 0;
                    this.bucketCount = data.bucket_count || 0;
                },

                async selectBucket(bucket) {
                    this.activeBucket = bucket;
                    this.currentPath = '';
                    this.searchQuery = '';
                    await this.fetchState();
                },

                async navigateToPath(path) {
                    this.currentPath = path;
                    this.searchQuery = '';
                    await this.fetchState();
                },

                async openFolder(item) {
                    if (item.bucket) {
                        this.activeBucket = item.bucket;
                    }
                    this.currentPath = item.full_path;
                    this.searchQuery = '';
                    await this.fetchState();
                },

                async clearSearch() {
                    this.searchQuery = '';
                    await this.fetchState();
                },

                openModal(mode) {
                    this.modalMode = mode;
                    this.modalValue = '';
                    this.modalError = '';
                    this.modalOpen = true;
                    this.$nextTick(() => this.$refs.modalInput.focus());
                },

                closeModal() {
                    this.modalOpen = false;
                },

                async submitModal() {
                    this.modalError = '';
                    const name = this.modalValue.trim();
                    if (!name) {
                        this.modalError = 'Nama tidak boleh kosong.';
                        return;
                    }

                    const endpoint = this.modalMode === 'bucket' ? '/api/buckets' : '/api/folders';
                    const payload = this.modalMode === 'bucket'
                        ? { name }
                        : { bucket_id: this.activeBucket.id, parent_path: this.currentPath, name };

                    const res = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await res.json();
                    if (!res.ok) {
                        this.modalError = data.message || 'Terjadi kesalahan validasi.';
                        return;
                    }

                    if (this.modalMode === 'bucket' && data.bucket) {
                        this.activeBucket = data.bucket;
                        this.currentPath = '';
                    }

                    this.closeModal();
                    this.notify(data.message);
                    await this.fetchState();
                },

                async deleteActiveBucket() {
                    if (!this.activeBucket) return;
                    if (!confirm(`Hapus bucket "${this.activeBucket.name}" beserta seluruh folder dan file di dalamnya?`)) return;

                    const res = await fetch(`/api/buckets/${this.activeBucket.id}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                    });
                    const data = await res.json();
                    this.activeBucket = null;
                    this.currentPath = '';
                    this.notify(data.message);
                    await this.fetchState();
                },

                async handleFileSelect(event) {
                    const files = event.target.files;
                    if (files && files.length > 0) {
                        await this.uploadFiles(files);
                    }
                    event.target.value = '';
                },

                async handleDrop(event) {
                    this.isDragging = false;
                    const files = event.dataTransfer.files;
                    if (files && files.length > 0) {
                        await this.uploadFiles(files);
                    }
                },

                async uploadFiles(fileList) {
                    if (!this.activeBucket) {
                        this.notify('Pilih atau buat bucket terlebih dahulu.', 'error');
                        return;
                    }

                    this.isUploading = true;
                    const formData = new FormData();
                    formData.append('bucket_id', this.activeBucket.id);
                    formData.append('parent_path', this.currentPath);
                    for (const file of fileList) {
                        formData.append('files[]', file);
                    }

                    try {
                        const res = await fetch('/api/files/upload', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: formData,
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.notify(data.message || 'Gagal mengunggah file.', 'error');
                        } else {
                            this.notify(data.message);
                            await this.fetchState();
                        }
                    } catch (e) {
                        this.notify('Koneksi ke server gagal saat mengunggah.', 'error');
                    } finally {
                        this.isUploading = false;
                    }
                },

                openPreview(item) {
                    this.previewItem = item;
                },

                async deleteItem(item) {
                    if (!confirm(`Hapus ${item.type === 'folder' ? 'folder' : 'file'} "${item.name}"?`)) return;

                    const res = await fetch(`/api/items/${item.id}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                    });
                    const data = await res.json();
                    this.notify(data.message);
                    await this.fetchState();
                },

                badgeClass(item) {
                    if (item.type === 'folder') return 'bg-sky-100 text-sky-700';
                    const ext = (item.extension || '').toLowerCase();
                    if (ext === 'pdf') return 'bg-red-100 text-red-700';
                    if (['doc', 'docx'].includes(ext)) return 'bg-blue-100 text-blue-700';
                    if (['xls', 'xlsx'].includes(ext)) return 'bg-emerald-100 text-emerald-700';
                    if (['jpg', 'jpeg', 'png'].includes(ext)) return 'bg-amber-100 text-amber-700';
                    return 'bg-slate-100 text-slate-600';
                },

                formatBytes(bytes) {
                    if (!bytes || bytes === 0) return '0 B';
                    const units = ['B', 'KB', 'MB', 'GB'];
                    const i = Math.floor(Math.log(bytes) / Math.log(1024));
                    const val = bytes / Math.pow(1024, i);
                    return `${val % 1 === 0 ? val : val.toFixed(1)} ${units[i]}`;
                },

                formatDate(isoStr) {
                    if (!isoStr) return '-';
                    const d = new Date(isoStr);
                    return d.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                }
            };
        }
    </script>
</body>
</html>
