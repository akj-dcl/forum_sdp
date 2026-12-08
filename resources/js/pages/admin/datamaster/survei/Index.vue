<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Eye, PlusCircle, Search, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const formatTanggal = (dateStr: string | null) => {
    if (!dateStr) return null;
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};

type MasterSurveiItem = {
    id: number;
    judul: string;
    deskripsi: string | null;
    batas_pengisian: 'sekali' | 'berkali_kali';
    tanggal_mulai: string | null;
    tanggal_selesai: string | null;
    target_roles: string[];
    is_active: boolean;
    pertanyaans_count: number;
    respons_count: number;
    user: { name: string } | null;
};

type PaginationLink = { url: string | null; label: string; active: boolean };

const props = defineProps<{
    surveis: {
        data: MasterSurveiItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: { search?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/dashboard' },
    { title: 'Master Survei', href: '/admin/master-survei' },
];

const page = usePage();
const flashSuccess = computed(() => (page.props as any).flash?.success as string | undefined);
const search = ref(props.filters.search || '');

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(search, (newSearch: string) => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(
            '/admin/master-survei',
            { search: newSearch || undefined },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }, 300);
});

const destroySurvei = (id: number) => {
    if (
        !confirm(
            'Apakah Anda yakin ingin menghapus Survei ini? Seluruh pertanyaan dan respon user akan terhapus.',
        )
    ) {
        return;
    }
    router.delete(`/admin/master-survei/${id}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Master Survei" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6 bg-background text-foreground">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between select-none">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-foreground">Master Survei</h1>
                    <p class="text-sm text-muted-foreground">
                        Buat dan kelola instrumen survei dinamis untuk seluruh pegawai dan UPT.
                    </p>
                </div>

                <Link
                    href="/admin/master-survei/create"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-primary px-5 py-2.5 text-xs font-bold text-primary-foreground shadow-sm hover:bg-primary/90 transition-colors border-none no-underline"
                >
                    <PlusCircle class="size-4" />
                    Buat Survei Baru
                </Link>
            </div>

            <!-- Flash Success -->
            <div
                v-if="flashSuccess"
                class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-2 select-none"
            >
                <CheckCircle2 class="size-5 shrink-0" />
                {{ flashSuccess }}
            </div>

            <!-- Search -->
            <div class="relative w-full max-w-md">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground size-4" />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari judul survei..."
                    class="w-full h-10 pl-9 pr-3 rounded-xl border border-input bg-background text-xs text-foreground placeholder:text-muted-foreground focus:outline-none focus:border-primary"
                />
            </div>

            <!-- Table -->
            <div class="rounded-2xl border border-border bg-card text-card-foreground shadow-sm overflow-hidden">
                <div class="relative w-full overflow-x-auto">
                    <table class="w-full caption-bottom text-xs border-collapse">
                        <thead class="bg-muted/60 border-b border-border text-muted-foreground font-bold">
                            <tr>
                                <th class="h-11 px-4 text-left">Judul Survei</th>
                                <th class="h-11 px-4 text-center">Batas Pengisian</th>
                                <th class="h-11 px-4 text-center">Rentang Tanggal</th>
                                <th class="h-11 px-4 text-center">Soal</th>
                                <th class="h-11 px-4 text-center">Respon Masuk</th>
                                <th class="h-11 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="s in surveis.data"
                                :key="s.id"
                                class="hover:bg-muted/40 transition-colors"
                            >
                                <td class="p-4">
                                    <div class="font-bold text-foreground text-sm">{{ s.judul }}</div>
                                    <div class="text-[11px] text-muted-foreground mt-0.5 line-clamp-1">
                                        {{ s.deskripsi || 'Tidak ada deskripsi' }}
                                    </div>
                                    <div class="text-[10px] text-muted-foreground mt-1 font-mono">
                                        Dibuat oleh: {{ s.user?.name || '-' }}
                                    </div>
                                </td>

                                <td class="p-4 text-center">
                                    <span
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[10px] font-bold select-none',
                                            s.batas_pengisian === 'sekali'
                                                ? 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300'
                                                : 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
                                        ]"
                                    >
                                        {{ s.batas_pengisian === 'sekali' ? 'Hanya 1x' : 'Bebas / Berulang' }}
                                    </span>
                                </td>

                                <td class="p-4 text-center">
                                    <div
                                        v-if="s.tanggal_mulai || s.tanggal_selesai"
                                        class="text-[11px] font-medium text-foreground"
                                    >
                                        {{ formatTanggal(s.tanggal_mulai) || 'Sekarang' }}
                                        <span class="text-muted-foreground mx-1">-</span>
                                        {{ formatTanggal(s.tanggal_selesai) || 'Seterusnya' }}
                                    </div>
                                    <span v-else class="text-muted-foreground text-[11px]">Tanpa Batas Waktu</span>
                                </td>

                                <td class="p-4 text-center font-bold font-mono">{{ s.pertanyaans_count }}</td>

                                <td class="p-4 text-center">
                                    <span class="font-bold text-primary px-2.5 py-1 rounded-md bg-primary/10">
                                        {{ s.respons_count }} Respon
                                    </span>
                                </td>

                                <td class="p-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <Link
                                            :href="`/admin/master-survei/${s.id}`"
                                            class="p-1.5 text-primary hover:bg-primary/10 rounded-lg transition-colors cursor-pointer no-underline inline-flex items-center"
                                            title="Lihat Hasil Survei"
                                        >
                                            <Eye class="size-4" />
                                        </Link>
                                        <button
                                            type="button"
                                            @click="destroySurvei(s.id)"
                                            class="p-1.5 text-destructive hover:bg-destructive/10 rounded-lg transition-colors cursor-pointer border-none bg-transparent inline-flex items-center"
                                            title="Hapus Survei"
                                        >
                                            <Trash2 class="size-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="surveis.data.length === 0">
                                <td colspan="6" class="p-8 text-center text-muted-foreground select-none">
                                    Belum ada survei yang dibuat. Klik tombol "Buat Survei Baru" untuk memulai.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="surveis.links.length > 3"
                class="flex justify-between items-center text-xs text-muted-foreground"
            >
                <span>
                    Menampilkan {{ surveis.from ?? 0 }} sampai {{ surveis.to ?? 0 }} dari {{ surveis.total }} survei
                </span>
                <div class="flex gap-1">
                    <template v-for="(link, key) in surveis.links" :key="key">
                        <div
                            v-if="link.url === null"
                            class="px-3 py-1.5 text-muted-foreground/50 border border-transparent"
                            v-html="link.label"
                        />
                        <Link
                            v-else
                            :href="link.url"
                            class="px-3 py-1.5 rounded-lg border transition-colors cursor-pointer no-underline"
                            :class="
                                link.active
                                    ? 'bg-primary text-primary-foreground border-primary font-semibold'
                                    : 'border-border bg-card text-foreground hover:bg-muted'
                            "
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
