<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { GitBranch, Plus, Route, Settings, Trash2, X } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface Props {
    roles?: string[];
    channels?: { id: number; name: string }[];
}

const props = withDefaults(defineProps<Props>(), {
    roles: () => [],
    channels: () => [],
});

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/dashboard' },
    { title: 'Master Survei', href: '/admin/master-survei' },
    { title: 'Buat Survei Baru', href: '/admin/master-survei/create' },
];

interface OptionItem {
    teks: string;
    skor: number;
    aksi: 'lanjut' | 'selesai' | 'lompat';
    target_urutan: number | null;
}

interface QuestionItem {
    teks_pertanyaan: string;
    tipe_jawaban: 'teks' | 'pilihan' | 'angka' | 'foto';
    opsi_pilihan: OptionItem[];
    wajib_diisi: boolean;
}

interface FormState {
    judul: string;
    channel_id: string | number;
    deskripsi: string;
    batas_pengisian: 'sekali' | 'berkali_kali';
    tanggal_mulai: string;
    tanggal_selesai: string;
    target_roles: string[];
    is_active: boolean;
    pertanyaans: QuestionItem[];
}

const form = useForm<FormState>({
    judul: '',
    channel_id: '',
    deskripsi: '',
    batas_pengisian: 'sekali',
    tanggal_mulai: '',
    tanggal_selesai: '',
    target_roles: [],
    is_active: true,
    pertanyaans: [
        {
            teks_pertanyaan: '',
            tipe_jawaban: 'pilihan',
            opsi_pilihan: [
                { teks: 'Berjalan', skor: 10, aksi: 'lanjut', target_urutan: null },
                { teks: 'Tidak Berjalan', skor: 0, aksi: 'selesai', target_urutan: null },
            ],
            wajib_diisi: true,
        },
    ],
});

const toggleRole = (role: string) => {
    const idx = form.target_roles.indexOf(role);
    if (idx > -1) form.target_roles.splice(idx, 1);
    else form.target_roles.push(role);
};

const toggleAllRoles = () => {
    if (form.target_roles.length === props.roles.length) form.target_roles = [];
    else form.target_roles = [...props.roles];
};

const tambahPertanyaan = () => {
    form.pertanyaans.push({
        teks_pertanyaan: '',
        tipe_jawaban: 'teks',
        opsi_pilihan: [{ teks: '', skor: 0, aksi: 'lanjut', target_urutan: null }],
        wajib_diisi: true,
    });
};

const hapusPertanyaan = (idx: number) => {
    if (form.pertanyaans.length > 1) {
        form.pertanyaans.splice(idx, 1);
    }
};

const tambahOpsi = (qIdx: number) => {
    form.pertanyaans[qIdx].opsi_pilihan.push({
        teks: '',
        skor: 0,
        aksi: 'lanjut',
        target_urutan: null,
    });
};

const hapusOpsi = (qIdx: number, oIdx: number) => {
    if (form.pertanyaans[qIdx].opsi_pilihan.length > 1) {
        form.pertanyaans[qIdx].opsi_pilihan.splice(oIdx, 1);
    }
};

const submit = () => {
    form.post('/admin/master-survei');
};
</script>

<template>
    <Head title="Buat Survei Baru" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="max-w-4xl mx-auto w-full p-4 md:p-6 flex flex-col gap-6 text-foreground">
            <div class="flex items-center justify-between select-none">
                <div>
                    <h1 class="text-2xl font-bold text-foreground">Buat Survei Baru</h1>
                    <p class="text-xs text-muted-foreground mt-1">
                        Konfigurasi survei dinamis, alur percabangan, sistem skor, dan penempatan channel.
                    </p>
                </div>
                <Link
                    href="/admin/master-survei"
                    class="px-4 py-2 border border-border rounded-xl text-xs font-semibold text-foreground hover:bg-muted transition-colors no-underline"
                >
                    Kembali
                </Link>
            </div>

            <form @submit.prevent="submit" class="flex flex-col gap-6">
                <!-- 1. PENGATURAN UMUM -->
                <div class="bg-card border border-border rounded-2xl p-6 shadow-sm flex flex-col gap-5">
                    <h2 class="font-bold text-sm text-primary uppercase tracking-wider select-none flex items-center gap-1.5 border-b border-border pb-3">
                        <Settings class="size-4" />
                        1. Pengaturan & Aturan Akses Survei
                    </h2>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-foreground">Judul Survei *</label>
                        <input
                            v-model="form.judul"
                            type="text"
                            required
                            placeholder="Contoh: Survei Layanan Lapas/Rutan"
                            class="h-10 px-3.5 border border-input rounded-xl bg-background text-xs text-foreground placeholder:text-muted-foreground focus:outline-none focus:border-primary"
                        />
                        <p v-if="form.errors.judul" class="text-xs text-destructive">{{ form.errors.judul }}</p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-foreground">Deskripsi / Petunjuk</label>
                        <textarea
                            v-model="form.deskripsi"
                            rows="2"
                            placeholder="Petunjuk pengerjaan..."
                            class="p-3 border border-input rounded-xl bg-background text-xs text-foreground placeholder:text-muted-foreground focus:outline-none focus:border-primary resize-none"
                        ></textarea>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="text-xs font-bold text-foreground">Batas Pengisian *</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label
                                :class="[
                                    'flex items-center gap-2 p-3 rounded-xl border text-xs font-semibold cursor-pointer transition-colors',
                                    form.batas_pengisian === 'sekali'
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'border-border bg-muted/30 text-foreground',
                                ]"
                            >
                                <input type="radio" value="sekali" v-model="form.batas_pengisian" class="accent-primary" />
                                <div>
                                    <p class="font-bold">1 Kali Pengisian (Bisa Diedit)</p>
                                    <p class="text-[10px] text-muted-foreground font-normal">
                                        Tiap akun hanya mengisi 1 kali.
                                    </p>
                                </div>
                            </label>
                            <label
                                :class="[
                                    'flex items-center gap-2 p-3 rounded-xl border text-xs font-semibold cursor-pointer transition-colors',
                                    form.batas_pengisian === 'berkali_kali'
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'border-border bg-muted/30 text-foreground',
                                ]"
                            >
                                <input
                                    type="radio"
                                    value="berkali_kali"
                                    v-model="form.batas_pengisian"
                                    class="accent-primary"
                                />
                                <div>
                                    <p class="font-bold">Bebas / Berulang Kali</p>
                                    <p class="text-[10px] text-muted-foreground font-normal">
                                        Bisa kirim respon baru berkali-kali.
                                    </p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-bold text-foreground">Tanggal Mulai</label>
                            <input
                                v-model="form.tanggal_mulai"
                                type="date"
                                class="h-10 px-3 border border-input rounded-xl bg-background text-xs text-foreground focus:outline-none focus:border-primary"
                            />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-bold text-foreground">Tanggal Berakhir (Deadline)</label>
                            <input
                                v-model="form.tanggal_selesai"
                                type="date"
                                class="h-10 px-3 border border-input rounded-xl bg-background text-xs text-foreground focus:outline-none focus:border-primary"
                            />
                            <p v-if="form.errors.tanggal_selesai" class="text-xs text-destructive">
                                {{ form.errors.tanggal_selesai }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 pt-2 border-t border-border">
                        <div class="flex items-center justify-between select-none">
                            <label class="text-xs font-bold text-foreground">Role yang Berhak Mengisi:</label>
                            <button
                                type="button"
                                @click="toggleAllRoles"
                                class="text-[11px] font-bold text-primary hover:underline border-none bg-transparent cursor-pointer"
                            >
                                {{ form.target_roles.length === roles.length ? 'Kosongkan Semua' : 'Pilih Semua Role' }}
                            </button>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 max-h-40 overflow-y-auto p-2 rounded-xl bg-muted/40 border border-border">
                            <label
                                v-for="r in roles"
                                :key="r"
                                class="flex items-center gap-2 p-1.5 rounded-lg text-xs font-medium cursor-pointer text-foreground hover:bg-muted"
                            >
                                <input
                                    type="checkbox"
                                    :checked="form.target_roles.includes(r)"
                                    @change="toggleRole(r)"
                                    class="accent-primary rounded"
                                />
                                <span class="truncate">{{ r }}</span>
                            </label>
                        </div>
                        <p class="text-[11px] text-muted-foreground">
                            Kosongkan jika seluruh role diperbolehkan mengisi survei ini.
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-foreground">
                            Pilih Channel (Saluran) Penempatan Survei
                        </label>
                        <select
                            v-model="form.channel_id"
                            class="h-10 px-3 border border-input rounded-xl bg-background text-xs text-foreground focus:outline-none focus:border-primary"
                        >
                            <option value="">General Feed</option>
                            <option v-for="ch in channels" :key="ch.id" :value="ch.id">{{ ch.name }}</option>
                        </select>
                    </div>
                </div>

                <!-- 2. BUTIR SOAL DENGAN SKIP LOGIC & SKOR -->
                <div class="bg-card border border-border rounded-2xl p-6 shadow-sm flex flex-col gap-5">
                    <div class="flex items-center justify-between select-none border-b border-border pb-3">
                        <div>
                            <h2 class="font-bold text-sm text-primary uppercase tracking-wider flex items-center gap-1.5">
                                <Route class="size-4" />
                                2. Pertanyaan & Alur ({{ form.pertanyaans.length }})
                            </h2>
                            <p class="text-[11px] text-muted-foreground mt-0.5">
                                Atur alur percabangan dan bobot skor pada tiap pilihan.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="tambahPertanyaan"
                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-primary/10 hover:bg-primary/20 text-primary rounded-lg text-xs font-bold transition-colors border-none cursor-pointer"
                        >
                            <Plus class="size-4" />
                            Tambah Soal
                        </button>
                    </div>

                    <div
                        v-for="(q, qIdx) in form.pertanyaans"
                        :key="qIdx"
                        class="p-5 rounded-2xl bg-muted/40 border border-border flex flex-col gap-4"
                    >
                        <div class="flex items-center justify-between border-b border-border pb-2">
                            <span class="text-xs font-bold text-primary">Soal #{{ qIdx + 1 }}</span>
                            <div class="flex items-center gap-3">
                                <label class="flex items-center gap-1.5 text-xs font-semibold cursor-pointer select-none">
                                    <input type="checkbox" v-model="q.wajib_diisi" class="accent-primary rounded" />
                                    <span>Wajib Diisi (Required)</span>
                                </label>
                                <button
                                    v-if="form.pertanyaans.length > 1"
                                    type="button"
                                    @click="hapusPertanyaan(qIdx)"
                                    class="text-destructive hover:bg-destructive/10 p-1 rounded-md border-none bg-transparent cursor-pointer flex items-center justify-center"
                                    title="Hapus Soal"
                                >
                                    <Trash2 class="size-4" />
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2 flex flex-col gap-1">
                                <label class="text-[11px] font-bold text-foreground">Teks Pertanyaan *</label>
                                <input
                                    v-model="q.teks_pertanyaan"
                                    type="text"
                                    required
                                    placeholder="Tuliskan pertanyaan..."
                                    class="h-10 px-3 border border-input rounded-xl bg-background text-xs text-foreground placeholder:text-muted-foreground focus:outline-none focus:border-primary"
                                />
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-[11px] font-bold text-foreground">Tipe Jawaban</label>
                                <select
                                    v-model="q.tipe_jawaban"
                                    class="h-10 px-3 border border-input rounded-xl bg-background text-xs text-foreground focus:outline-none focus:border-primary cursor-pointer"
                                >
                                    <option value="pilihan">Pilihan Ganda</option>
                                    <option value="teks">Teks</option>
                                    <option value="angka">Angka</option>
                                    <option value="foto">Upload Foto</option>
                                </select>
                            </div>
                        </div>

                        <!-- OPSI PILIHAN GANDA DENGAN PERCABANGAN & SKOR -->
                        <div
                            v-if="q.tipe_jawaban === 'pilihan'"
                            class="p-4 bg-card rounded-xl border border-border flex flex-col gap-3"
                        >
                            <label class="text-[11px] font-bold text-foreground flex items-center gap-1.5">
                                <GitBranch class="size-4 text-primary" />
                                Atur Opsi Jawaban, Poin & Alur:
                            </label>

                            <div
                                v-for="(opsi, oIdx) in q.opsi_pilihan"
                                :key="oIdx"
                                class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 p-2.5 rounded-lg bg-muted/40 border border-border"
                            >
                                <!-- Teks Pilihan -->
                                <input
                                    v-model="opsi.teks"
                                    type="text"
                                    required
                                    placeholder="Teks opsi (misal: Berjalan, Ya, Tidak)..."
                                    class="h-8 px-2.5 flex-1 border border-input rounded-lg text-xs text-foreground bg-background focus:outline-none focus:border-primary"
                                />

                                <!-- Input Skor/Poin -->
                                <div class="flex items-center gap-1.5 bg-background px-2 py-1 rounded-lg border border-input shrink-0">
                                    <span class="text-[10px] font-bold text-muted-foreground uppercase select-none">
                                        Poin:
                                    </span>
                                    <input
                                        v-model.number="opsi.skor"
                                        type="number"
                                        placeholder="0"
                                        class="w-12 h-6 text-xs text-center font-bold text-primary border-none bg-transparent focus:outline-none"
                                    />
                                </div>

                                <!-- Pilihan Aksi Percabangan -->
                                <div class="flex items-center gap-2">
                                    <select
                                        v-model="opsi.aksi"
                                        class="h-8 px-2 border border-input rounded-lg text-xs text-foreground bg-background focus:outline-none font-medium"
                                    >
                                        <option value="lanjut">Lanjut Soal Berikutnya</option>
                                        <option value="selesai">Langsung Selesai (Soal Terakhir)</option>
                                        <option value="lompat">Lompat ke Soal Lain</option>
                                    </select>

                                    <!-- Target Soal Jika Lompat -->
                                    <select
                                        v-if="opsi.aksi === 'lompat'"
                                        v-model.number="opsi.target_urutan"
                                        class="h-8 px-2 border border-primary text-primary rounded-lg text-xs bg-background font-bold"
                                    >
                                        <option :value="null">Pilih Tujuan</option>
                                        <option
                                            v-for="(_, targetIdx) in form.pertanyaans"
                                            :key="targetIdx"
                                            :value="targetIdx + 1"
                                            :disabled="targetIdx === qIdx"
                                        >
                                            Ke Soal #{{ targetIdx + 1 }}
                                        </option>
                                    </select>

                                    <button
                                        type="button"
                                        @click="hapusOpsi(qIdx, oIdx)"
                                        class="text-destructive hover:bg-destructive/10 p-1 rounded-md border-none bg-transparent cursor-pointer inline-flex items-center"
                                        title="Hapus Opsi"
                                    >
                                        <X class="size-4" />
                                    </button>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="tambahOpsi(qIdx)"
                                class="self-start text-[11px] font-bold text-primary hover:underline border-none bg-transparent cursor-pointer mt-1"
                            >
                                + Tambah Pilihan Baru
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pb-12">
                    <Link
                        href="/admin/master-survei"
                        class="px-5 py-2.5 border border-border rounded-xl text-xs font-semibold text-foreground hover:bg-muted transition-colors no-underline"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-8 py-2.5 bg-primary text-primary-foreground rounded-xl font-bold text-sm hover:bg-primary/90 transition-colors disabled:opacity-50 border-none cursor-pointer shadow-sm"
                    >
                        {{ form.processing ? 'Posting...' : 'Post Survei' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
