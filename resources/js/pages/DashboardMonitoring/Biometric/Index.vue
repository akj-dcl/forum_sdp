<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import MapComponent from '../SelfService/Partials/MapComponent.vue';
import PerformanceTrendChart from '../SelfService/Partials/PerformanceTrendChart.vue';
import KanwilPerformanceTable from '../SelfService/Partials/KanwilPerformanceTable.vue';
import UptPerformanceTable from '../SelfService/Partials/UptPerformanceTable.vue';
import KioskDetailModal from '../SelfService/Partials/KioskDetailModal.vue';

const props = defineProps({
    module_meta: {
        type: Object,
        required: true,
    },
    cards: {
        type: Object,
        required: true,
    },
    kiosk_stats: {
        type: Object,
        default: () => ({}),
    },
    kanwil_performance: {
        type: Array,
        default: () => [],
    },
    upt_performance: {
        type: Array,
        default: () => [],
    },
    trend_data: {
        type: Array,
        default: () => [],
    },
    all_kanwils: {
        type: Array,
        default: () => [],
    },
    all_upts: {
        type: Array,
        default: () => [],
    },
    latest_data_date: {
        type: String,
        default: () => new Date().toISOString().slice(0, 10),
    },
    last_sync: {
        type: Object,
        default: null,
    },
    sync_config: {
        type: Object,
        default: () => ({ auto_sync_due: false, interval_minutes: 30 }),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const deviceLabel = computed(() => props.module_meta?.device_label || 'Aplikasi');
const baseUrl = computed(() => props.module_meta?.base_url || '/monitoring/registrasi');
const showDouble = computed(() => props.module_meta?.show_double !== false);
const includeBapas = computed(() => Boolean(props.module_meta?.include_bapas || props.kiosk_stats?.include_bapas));
const bapasStats = computed(() => props.kiosk_stats?.bapas_stats || null);
const metricLabels = computed(() => ({
    total: props.module_meta?.labels?.total || 'Total Login',
    found: props.module_meta?.labels?.found || 'Data Ditemukan',
    not_found: props.module_meta?.labels?.not_found || 'Data Tidak Ditemukan',
    double: props.module_meta?.labels?.double || 'Double Login',
}));

const MONTH_NAMES = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const effectiveLatestDate = computed(() => {
    return props.latest_data_date || new Date().toISOString().slice(0, 10);
});

const latestYear = computed(() => {
    return Number(effectiveLatestDate.value.slice(0, 4)) || new Date().getFullYear();
});

const monthOptions = computed(() => {
    const year = latestYear.value;
    const latestMonth = Number(effectiveLatestDate.value.slice(5, 7)) || (new Date().getMonth() + 1);
    const currentDate = new Date();
    const maxMonth = year === currentDate.getFullYear()
        ? Math.max(latestMonth, currentDate.getMonth() + 1)
        : latestMonth;

    const list = [];
    for (let m = maxMonth; m >= 1; m--) {
        const value = `${year}-${String(m).padStart(2, '0')}`;
        const label = `${MONTH_NAMES[m - 1]} ${year}${m === maxMonth ? ' (Terbaru)' : ''}`;
        list.push({ value, label });
    }
    return list;
});

const computeMonthsBackStart = (monthsBack) => {
    const [y, m] = effectiveLatestDate.value.split('-').map(Number);
    const d = new Date(y, (m - 1) - (monthsBack - 1), 1);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`;
};

// Form state
const filterForm = ref({
    kanwil_id: props.filters.kanwil_id || '',
    upt_id: props.filters.upt_id || '',
    start_date: props.filters.start_date || `${latestYear.value}-01-01`,
    end_date: props.filters.end_date || effectiveLatestDate.value,
});

// Period Preset State
const selectedPeriodPreset = ref('ytd-current');

const syncPeriodPresetFromDates = () => {
    const s = filterForm.value.start_date;
    const e = filterForm.value.end_date;
    const latest = effectiveLatestDate.value;
    const ytdStart = `${latestYear.value}-01-01`;
    const last3Start = computeMonthsBackStart(3);
    const last6Start = computeMonthsBackStart(6);

    if (s === ytdStart && (e === latest || e === props.filters.end_date)) {
        selectedPeriodPreset.value = 'ytd-current';
    } else if (s === last3Start && e === latest) {
        selectedPeriodPreset.value = 'last-3m';
    } else if (s === last6Start && e === latest) {
        selectedPeriodPreset.value = 'last-6m';
    } else if (s === '2025-01-01' && e === '2025-12-31') {
        selectedPeriodPreset.value = 'year-2025';
    } else if (s === '2019-01-01' || s === '2014-01-01' || s === '2014-12-16') {
        selectedPeriodPreset.value = 'all-time';
    } else if (s && e && s.slice(0, 7) === e.slice(0, 7)) {
        selectedPeriodPreset.value = s.slice(0, 7);
    } else {
        selectedPeriodPreset.value = 'custom';
    }
};

const onPeriodPresetChange = () => {
    if (selectedPeriodPreset.value === 'custom') return;
    const latest = effectiveLatestDate.value;

    if (selectedPeriodPreset.value === 'ytd-current') {
        filterForm.value.start_date = `${latestYear.value}-01-01`;
        filterForm.value.end_date = latest;
    } else if (selectedPeriodPreset.value === 'last-3m') {
        filterForm.value.start_date = computeMonthsBackStart(3);
        filterForm.value.end_date = latest;
    } else if (selectedPeriodPreset.value === 'last-6m') {
        filterForm.value.start_date = computeMonthsBackStart(6);
        filterForm.value.end_date = latest;
    } else if (selectedPeriodPreset.value === 'year-2025') {
        filterForm.value.start_date = '2025-01-01';
        filterForm.value.end_date = '2025-12-31';
    } else if (selectedPeriodPreset.value === 'all-time') {
        filterForm.value.start_date = '2014-01-01';
        filterForm.value.end_date = latest;
    } else if (selectedPeriodPreset.value.match(/^\d{4}-\d{2}$/)) {
        const [year, month] = selectedPeriodPreset.value.split('-').map(Number);
        const lastDay = new Date(year, month, 0).getDate();
        filterForm.value.start_date = `${year}-${String(month).padStart(2, '0')}-01`;
        filterForm.value.end_date = `${year}-${String(month).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
    }
    applyFilter();
};

const onDateChange = () => {
    syncPeriodPresetFromDates();
    applyFilter();
};

// Available UPTs based on selected Kanwil (always reactive to props.all_upts)
const availableUpts = computed(() => {
    const list = props.all_upts || [];
    if (filterForm.value.kanwil_id) {
        return list.filter(u => u.kanwil_id == filterForm.value.kanwil_id);
    }
    return list;
});

watch(() => filterForm.value.kanwil_id, () => {
    if (filterForm.value.upt_id && !availableUpts.value.find(u => u.id == filterForm.value.upt_id)) {
        filterForm.value.upt_id = '';
    }
});

const onKanwilChange = () => {
    if (filterForm.value.upt_id && !availableUpts.value.find(u => u.id == filterForm.value.upt_id)) {
        filterForm.value.upt_id = '';
    }
    applyFilter();
};

watch(() => props.filters, (newFilters) => {
    if (newFilters) {
        if (newFilters.kanwil_id !== undefined) filterForm.value.kanwil_id = newFilters.kanwil_id || '';
        if (newFilters.upt_id !== undefined) filterForm.value.upt_id = newFilters.upt_id || '';
        if (newFilters.start_date !== undefined) filterForm.value.start_date = newFilters.start_date || '';
        if (newFilters.end_date !== undefined) filterForm.value.end_date = newFilters.end_date || '';
        syncPeriodPresetFromDates();
    }
}, { deep: true });

const applyFilter = () => {
    router.get(baseUrl.value, filterForm.value, {
        preserveState: true,
        preserveScroll: true,
        only: ['module_meta', 'cards', 'kiosk_stats', 'kanwil_performance', 'upt_performance', 'trend_data', 'all_upts', 'filters'],
    });
};

const resetFilter = () => {
    selectedPeriodPreset.value = 'ytd-current';
    filterForm.value = {
        kanwil_id: '',
        upt_id: '',
        start_date: `${latestYear.value}-01-01`,
        end_date: effectiveLatestDate.value,
    };
    applyFilter();
};

const formatDisplayDate = (dateStr) => {
    if (!dateStr) return '-';
    const parts = String(dateStr).split('-');
    if (parts.length !== 3) return dateStr;
    const mIdx = Number(parts[1]) - 1;
    const monthShort = (MONTH_NAMES[mIdx] || parts[1]).slice(0, 3);
    return `${parts[2]} ${monthShort} ${parts[0]}`;
};

const exportExcel = () => {
    const params = new URLSearchParams();
    if (filterForm.value.kanwil_id) params.set('kanwil_id', filterForm.value.kanwil_id);
    if (filterForm.value.upt_id) params.set('upt_id', filterForm.value.upt_id);
    if (filterForm.value.start_date) params.set('start_date', filterForm.value.start_date);
    if (filterForm.value.end_date) params.set('end_date', filterForm.value.end_date);
    const qs = params.toString();
    window.location.href = `${baseUrl.value}/export${qs ? '?' + qs : ''}`;
};

// Selection Handlers (Interactive table/map clicks)
const handleSelectKanwil = (kanwilId) => {
    if (filterForm.value.kanwil_id == kanwilId) {
        filterForm.value.kanwil_id = '';
    } else {
        filterForm.value.kanwil_id = kanwilId;
    }
    filterForm.value.upt_id = '';
    applyFilter();
};

const handleSelectUpt = (upt) => {
    if (filterForm.value.upt_id == upt.id) {
        filterForm.value.upt_id = '';
    } else {
        filterForm.value.kanwil_id = upt.kanwil_id;
        filterForm.value.upt_id = upt.id;
    }
    applyFilter();
};

const selectedKanwilName = computed(() => {
    if (!filterForm.value.kanwil_id) return '';
    const k = props.all_kanwils.find(item => item.id == filterForm.value.kanwil_id);
    return k ? k.name : '';
});

const selectedUptName = computed(() => {
    if (!filterForm.value.upt_id) return '';
    const u = props.all_upts.find(item => item.id == filterForm.value.upt_id);
    return u ? u.name : '';
});

const clearKanwil = () => {
    filterForm.value.kanwil_id = '';
    filterForm.value.upt_id = '';
    applyFilter();
};

const clearUpt = () => {
    filterForm.value.upt_id = '';
    applyFilter();
};

const clearLocationFilter = () => {
    filterForm.value.kanwil_id = '';
    filterForm.value.upt_id = '';
    applyFilter();
};

const formatNumber = (num) => {
    return new Intl.NumberFormat('en-US').format(num || 0);
};

// Modal state
const showModal = ref(false);
const modalType = ref(''); // 'active', 'inactive', 'no_kiosk'

const currentKanwilGroups = computed(() => {
    if (!props.kiosk_stats?.kanwil_groups) return [];
    return props.kiosk_stats.kanwil_groups[modalType.value] || [];
});

const currentTotalUptCount = computed(() => {
    if (!props.kiosk_stats) return 0;
    return props.kiosk_stats[modalType.value] || 0;
});

const openModal = (type) => {
    modalType.value = type;
    showModal.value = true;
};

// Handle seamless navigation between /monitoring/registrasi, /kunjungan, /portir, /sppn
watch(() => props.module_meta?.jenis, () => {
    showModal.value = false;
    filterForm.value = {
        kanwil_id: props.filters.kanwil_id || '',
        upt_id: props.filters.upt_id || '',
        start_date: props.filters.start_date || `${latestYear.value}-01-01`,
        end_date: props.filters.end_date || effectiveLatestDate.value,
    };
    syncPeriodPresetFromDates();
});

onMounted(() => {
    syncPeriodPresetFromDates();
});
</script>

<template>
    <Head :title="module_meta.page_title" />

    <AppLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold leading-tight text-foreground flex items-center gap-2">
                        {{ module_meta.title }}
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">{{ module_meta.subtitle }}</p>
                </div>

                <!-- Indikator Mode Data Lokal -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 text-xs font-semibold shadow-2xs">
                        <span class="inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        <span>Mode Data Lokal</span>
                    </div>

                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-border bg-card text-xs text-foreground shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-muted-foreground shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>
                            <span class="text-muted-foreground">Data Terbaru:</span>
                            <strong class="font-semibold text-foreground ml-1">
                                {{ formatDisplayDate(effectiveLatestDate) }}
                            </strong>
                        </span>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

                <!-- Flash Notification Banner -->
                <div v-if="$page.props.flash?.success" class="mb-4 flex items-center justify-between rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="font-medium">{{ $page.props.flash.success }}</span>
                    </div>
                </div>

                <div v-if="$page.props.flash?.error" class="mb-4 flex items-center justify-between rounded-xl border border-destructive/20 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-destructive shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="font-medium">{{ $page.props.flash.error }}</span>
                    </div>
                </div>

                <!-- Active Filter Indicator -->
                <div v-if="filterForm.kanwil_id || filterForm.upt_id" class="flex flex-wrap items-center gap-2 mb-4 bg-primary/10 border border-primary/20 text-foreground px-4 py-2.5 rounded-xl text-xs relative">
                    <span class="font-bold flex items-center gap-1.5 text-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        Filter Wilayah Aktif:
                    </span>

                    <span v-if="selectedKanwilName" class="inline-flex items-center gap-1.5 bg-background border border-primary/30 text-primary px-2.5 py-1 rounded-lg font-semibold shadow-xs">
                        Kanwil: {{ selectedKanwilName }}
                        <button @click="clearKanwil" title="Hapus filter Kanwil" class="w-4 h-4 rounded-full hover:bg-destructive/20 hover:text-destructive flex items-center justify-center transition-colors">✕</button>
                    </span>

                    <span v-if="selectedUptName" class="inline-flex items-center gap-1.5 bg-background border border-primary/30 text-primary px-2.5 py-1 rounded-lg font-semibold shadow-xs">
                        UPT: {{ selectedUptName }}
                        <button @click="clearUpt" title="Hapus filter UPT" class="w-4 h-4 rounded-full hover:bg-destructive/20 hover:text-destructive flex items-center justify-center transition-colors">✕</button>
                    </span>

                    <button @click="clearLocationFilter" class="ml-auto text-xs text-primary hover:text-destructive font-semibold hover:underline">
                        Hapus Filter Wilayah
                    </button>
                </div>

                <!-- Section Search / Filter Bar -->
                <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-4 mb-6 relative">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                        <!-- Kanwil -->
                        <div class="lg:col-span-3 min-w-0">
                            <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Kanwil</label>
                            <div class="relative">
                                <select v-model="filterForm.kanwil_id" @change="onKanwilChange" class="w-full h-10 text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary pl-3 pr-8 truncate appearance-none cursor-pointer">
                                    <option value="">Semua Kanwil</option>
                                    <option v-for="k in all_kanwils" :key="k.id" :value="k.id">{{ k.name }}</option>
                                </select>
                                <svg class="w-4 h-4 text-muted-foreground pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- UPT -->
                        <div class="lg:col-span-3 min-w-0">
                            <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">UPT</label>
                            <div class="relative">
                                <select v-model="filterForm.upt_id" @change="applyFilter" class="w-full h-10 text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary pl-3 pr-8 truncate appearance-none cursor-pointer">
                                    <option value="">Semua UPT</option>
                                    <option v-for="u in availableUpts" :key="u.id" :value="u.id">{{ u.name }}</option>
                                </select>
                                <svg class="w-4 h-4 text-muted-foreground pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Periode / Bulan Cepat -->
                        <div class="lg:col-span-2 min-w-0">
                            <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Periode / Bulan</label>
                            <div class="relative">
                                <select v-model="selectedPeriodPreset" @change="onPeriodPresetChange" class="w-full h-10 text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary pl-3 pr-8 truncate appearance-none cursor-pointer">
                                    <option value="custom">Kustom Tanggal</option>
                                    <optgroup label="Pilihan Bulan">
                                        <option v-for="m in monthOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
                                    </optgroup>
                                    <optgroup label="Rentang Waktu">
                                        <option value="ytd-current">Tahun {{ latestYear }} (Januari s/d Sekarang)</option>
                                        <option value="last-3m">3 Bulan Terakhir</option>
                                        <option value="last-6m">6 Bulan Terakhir</option>
                                        <option value="year-2025">Tahun 2025 Penuh</option>
                                        <option value="all-time">Semua Data (2014 - Sekarang)</option>
                                    </optgroup>
                                </select>
                                <svg class="w-4 h-4 text-muted-foreground pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Dari Tanggal -->
                        <div class="lg:col-span-2 min-w-0">
                            <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Dari Tanggal</label>
                            <input
                                v-model="filterForm.start_date"
                                type="date"
                                @change="onDateChange"
                                class="w-full h-10 text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary px-3"
                            >
                        </div>

                        <!-- Sampai Tanggal -->
                        <div class="lg:col-span-2 min-w-0">
                            <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Sampai Tanggal</label>
                            <input
                                v-model="filterForm.end_date"
                                type="date"
                                @change="onDateChange"
                                class="w-full h-10 text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary px-3"
                            >
                        </div>
                    </div>

                    <!-- Footer Actions Row -->
                    <div class="mt-3 pt-3 border-t border-border/60 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                            <span class="inline-flex items-center gap-1.5 bg-muted/60 border border-border px-2.5 py-1 rounded-md font-medium text-foreground">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                {{ formatDisplayDate(filterForm.start_date) }} – {{ formatDisplayDate(filterForm.end_date) }}
                            </span>
                            <span class="hidden sm:inline text-muted-foreground/80">•</span>
                            <span class="hidden sm:inline">{{ availableUpts.length }} UPT tersedia</span>
                        </div>

                        <div class="flex items-center gap-2 ml-auto">
                            <button
                                type="button"
                                @click="resetFilter"
                                class="h-9 inline-flex items-center gap-1.5 px-3.5 text-xs font-semibold text-muted-foreground hover:text-foreground bg-background hover:bg-muted border border-border rounded-lg transition-colors cursor-pointer"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                Reset Filter
                            </button>

                            <button
                                type="button"
                                @click="exportExcel"
                                class="h-9 inline-flex items-center gap-1.5 px-4 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors shadow-xs cursor-pointer border-none"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                Export Excel
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 3 Status Cards (Penamaan sesuai menu: Registrasi / Kunjungan / Portir / SPPN) -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 relative">
                    <!-- Aktif / Berjalan -->
                    <div id="card-device-active" @click="openModal('active')" class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 cursor-pointer hover:border-emerald-500/50 hover:shadow-md transition-all group flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-emerald-500/10 flex items-center justify-center text-emerald-500 group-hover:scale-110 transition-transform shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1">Memiliki {{ deviceLabel }} Berjalan</div>
                            <div class="text-2xl font-black text-foreground">
                                {{ kiosk_stats.active || 0 }} <span class="text-sm font-medium text-muted-foreground">/ {{ kiosk_stats.total_eligible || cards.total_upt || 0 }} UPT</span>
                            </div>
                            <div v-if="includeBapas" class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-2 py-0.5 rounded-full">
                                <span>Termasuk BAPAS</span>
                                <span v-if="bapasStats" class="font-bold">({{ bapasStats.active }} / {{ bapasStats.total }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tidak Berjalan -->
                    <div id="card-device-inactive" @click="openModal('inactive')" class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 cursor-pointer hover:border-amber-500/50 hover:shadow-md transition-all group flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-amber-500/10 flex items-center justify-center text-amber-500 group-hover:scale-110 transition-transform shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1">{{ deviceLabel }} Tidak Berjalan</div>
                            <div class="text-2xl font-black text-foreground">
                                {{ kiosk_stats.inactive || 0 }} <span class="text-sm font-medium text-muted-foreground">/ {{ kiosk_stats.total_eligible || cards.total_upt || 0 }} UPT</span>
                            </div>
                            <div v-if="includeBapas" class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] font-medium text-amber-600 dark:text-amber-400 bg-amber-500/10 border border-amber-500/20 px-2 py-0.5 rounded-full">
                                <span>Termasuk BAPAS</span>
                                <span v-if="bapasStats" class="font-bold">({{ bapasStats.inactive }} / {{ bapasStats.total }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tidak Memiliki -->
                    <div id="card-device-none" @click="openModal('no_kiosk')" class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 cursor-pointer hover:border-rose-500/50 hover:shadow-md transition-all group flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-rose-500/10 flex items-center justify-center text-rose-500 group-hover:scale-110 transition-transform shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1">Tidak Memiliki {{ deviceLabel }}</div>
                            <div class="text-2xl font-black text-foreground">
                                {{ kiosk_stats.no_kiosk || 0 }} <span class="text-sm font-medium text-muted-foreground">/ {{ kiosk_stats.total_eligible || cards.total_upt || 0 }} UPT</span>
                            </div>
                            <div v-if="includeBapas" class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] font-medium text-rose-600 dark:text-rose-400 bg-rose-500/10 border border-rose-500/20 px-2 py-0.5 rounded-full">
                                <span>Termasuk BAPAS</span>
                                <span v-if="bapasStats" class="font-bold">({{ bapasStats.no_kiosk }} / {{ bapasStats.total }})</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Map Monitoring -->
                <MapComponent
                    v-if="!filterForm.upt_id"
                    :kanwils="kanwil_performance"
                    :upts="upt_performance"
                    :all-upts="all_upts"
                    :selected-kanwil-id="filterForm.kanwil_id"
                    :selected-upt-id="filterForm.upt_id"
                    :device-label="deviceLabel"
                    :source-label="module_meta.source_label"
                    :labels="metricLabels"
                    @select-kanwil="handleSelectKanwil"
                    @select-upt="handleSelectUpt"
                    @reset-kanwil="clearKanwil"
                    class="relative"
                />

                <!-- Performance Tables -->
                <KanwilPerformanceTable
                    v-if="!filterForm.upt_id"
                    :kanwils="kanwil_performance"
                    :selected-kanwil-id="filterForm.kanwil_id"
                    :labels="metricLabels"
                    :show-double="showDouble"
                    @select-kanwil="handleSelectKanwil"
                    class="mt-6 relative"
                />

                <UptPerformanceTable
                    :upts="upt_performance"
                    :selected-upt-id="filterForm.upt_id"
                    :labels="metricLabels"
                    :show-double="showDouble"
                    @select-upt="handleSelectUpt"
                    class="mt-6 relative"
                />

                <!-- Trend Chart -->
                <PerformanceTrendChart
                    :data="trend_data"
                    :labels="metricLabels"
                    :show-double-series="showDouble"
                    class="relative"
                />

            </div>
        </div>

        <!-- Detail Modal -->
        <KioskDetailModal
            :show="showModal"
            :type="modalType"
            :kanwil-groups="currentKanwilGroups"
            :total-upt-count="currentTotalUptCount"
            :total-eligible="kiosk_stats.total_eligible || cards.total_upt || 0"
            :device-label="deviceLabel"
            :total-label="metricLabels.total"
            @close="showModal = false"
        />
    </AppLayout>
</template>
