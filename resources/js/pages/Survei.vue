<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    ClipboardList,
    FileEdit,
    Lock,
    Play,
    Plus,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

type OptionItem = {
    teks: string;
    aksi?: 'lanjut' | 'selesai' | 'lompat';
    target_urutan?: number | null;
};

type Question = {
    id: number;
    teks_pertanyaan: string;
    tipe_jawaban: 'teks' | 'pilihan' | 'angka' | 'foto' | 'upload';
    opsi_pilihan: any[];
    wajib_diisi: boolean;
    urutan: number;
};

type SurveyItem = {
    id: number;
    judul: string;
    deskripsi: string | null;
    batas_pengisian: 'sekali' | 'berkali_kali';
    tanggal_mulai: string | null;
    tanggal_selesai: string | null;
    total_pertanyaan: number;
    pertanyaans: Question[];
    sudah_diisi: boolean;
    existingResponse: {
        id: number;
        jawaban: Record<string, any>;
        tanggal_submit: string;
        tanggal_update: string;
    } | null;
    isReadOnly: boolean;
};

const props = defineProps<{
    surveis: SurveyItem[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Survei Pegawai', href: '/survei' }];

const page = usePage();
const flashSuccess = computed(() => (page.props as any).flash?.success as string | undefined);
const flashError = computed(() => (page.props as any).flash?.error as string | undefined);

const activeSurvei = ref<SurveyItem | null>(null);
const currentQuestionIndex = ref<number>(0);
const questionHistory = ref<number[]>([0]);
const skippedQuestionIds = ref<number[]>([]);

const form = useForm({
    jawaban: {} as Record<string, any>,
    jawaban_foto: {} as Record<string, File>,
    soal_dilewati: [] as number[],
});

const photoPreviews = ref<Record<string, string>>({});

onMounted(() => {
    if (props.surveis.length === 1) {
        const single = props.surveis[0];
        bukaSurvei(single, single.existingResponse ? 'edit' : 'baru');
    }
});

const bukaSurvei = (s: SurveyItem, action: 'baru' | 'edit' = 'edit') => {
    activeSurvei.value = { ...s };
    currentQuestionIndex.value = 0;
    questionHistory.value = [0];
    skippedQuestionIds.value = [];
    photoPreviews.value = {};

    if (action === 'edit' && s.existingResponse?.jawaban) {
        form.jawaban = { ...s.existingResponse.jawaban };
        activeSurvei.value.existingResponse = s.existingResponse;
    } else {
        form.jawaban = {};
        activeSurvei.value.existingResponse = null;
    }
    form.jawaban_foto = {};
};

const tutupSurvei = () => {
    if (props.surveis.length === 1) {
        window.history.back();
        return;
    }
    activeSurvei.value = null;
    form.reset();
    photoPreviews.value = {};
};

const currentQuestion = computed(() => {
    if (!activeSurvei.value || activeSurvei.value.pertanyaans.length === 0) return null;
    return activeSurvei.value.pertanyaans[currentQuestionIndex.value] || null;
});

const isPhotoType = (tipe: string) => tipe === 'foto' || tipe === 'upload';

const parseOption = (opt: any): OptionItem => {
    if (typeof opt === 'string') {
        return { teks: opt, aksi: 'lanjut', target_urutan: null };
    }
    return {
        teks: opt?.teks || '',
        aksi: opt?.aksi || 'lanjut',
        target_urutan: opt?.target_urutan || null,
    };
};

const currentSelectedOptionAction = computed<OptionItem>(() => {
    if (!currentQuestion.value || currentQuestion.value.tipe_jawaban !== 'pilihan') {
        return { teks: '', aksi: 'lanjut', target_urutan: null };
    }
    const answer = form.jawaban[currentQuestion.value.id];
    if (!answer) return { teks: '', aksi: 'lanjut', target_urutan: null };

    const found = currentQuestion.value.opsi_pilihan?.find((o: any) => {
        const parsed = parseOption(o);
        return parsed.teks === answer;
    });

    return found ? parseOption(found) : { teks: answer, aksi: 'lanjut', target_urutan: null };
});

const isLastQuestion = computed(() => {
    if (!activeSurvei.value) return false;
    if (currentSelectedOptionAction.value.aksi === 'selesai') return true;
    return currentQuestionIndex.value === activeSurvei.value.pertanyaans.length - 1;
});

const isCurrentQuestionEmpty = computed(() => {
    if (!currentQuestion.value) return true;
    const q = currentQuestion.value;
    const val = form.jawaban[q.id];

    if (isPhotoType(q.tipe_jawaban)) {
        const adaFotoBaru = !!form.jawaban_foto[q.id];
        const adaFotoLama = !!form.jawaban[q.id];
        return !adaFotoBaru && !adaFotoLama;
    }

    return val === null || val === undefined || val === '';
});

const handleNext = () => {
    if (!activeSurvei.value || !currentQuestion.value) return;

    const action = currentSelectedOptionAction.value;
    const totalQuestions = activeSurvei.value.pertanyaans.length;

    let nextIndex = currentQuestionIndex.value + 1;

    if (action.aksi === 'lompat' && action.target_urutan) {
        const targetIdx = action.target_urutan - 1;
        if (targetIdx >= 0 && targetIdx < totalQuestions) {
            for (let i = currentQuestionIndex.value + 1; i < targetIdx; i++) {
                const skippedId = activeSurvei.value.pertanyaans[i].id;
                if (!skippedQuestionIds.value.includes(skippedId)) {
                    skippedQuestionIds.value.push(skippedId);
                }
            }
            nextIndex = targetIdx;
        }
    }

    if (nextIndex < totalQuestions) {
        currentQuestionIndex.value = nextIndex;
        questionHistory.value.push(nextIndex);
    }
};

const handleBack = () => {
    if (questionHistory.value.length > 1) {
        questionHistory.value.pop();
        const prevIdx = questionHistory.value[questionHistory.value.length - 1];
        currentQuestionIndex.value = prevIdx;
    }
};

const handlePhotoUpload = (qId: number, e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        const file = target.files[0];
        form.jawaban_foto[qId] = file;
        photoPreviews.value[qId] = URL.createObjectURL(file);
    }
};

const hapusFotoBaru = (qId: number) => {
    delete form.jawaban_foto[qId];
    delete photoPreviews.value[qId];
};

const submitJawaban = () => {
    if (!activeSurvei.value) return;

    form.soal_dilewati = skippedQuestionIds.value;

    const options = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => tutupSurvei(),
    };

    if (activeSurvei.value.existingResponse) {
        form.post(`/survei/${activeSurvei.value.id}/update`, options);
    } else {
        form.post(`/survei/${activeSurvei.value.id}`, options);
    }
};
</script>

<template>
    <Head :title="activeSurvei ? activeSurvei.judul : 'Survei & Kuisioner Pegawai'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="max-w-3xl mx-auto w-full p-4 md:p-6 flex flex-col gap-6 text-foreground">
            <!-- Flash Messages -->
            <div
                v-if="flashSuccess"
                class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-2 select-none"
            >
                <CheckCircle2 class="size-5 shrink-0" />
                {{ flashSuccess }}
            </div>

            <div
                v-if="flashError"
                class="rounded-xl border border-destructive/20 bg-destructive/10 px-4 py-3 text-sm font-semibold text-destructive flex items-center gap-2 select-none"
            >
                <AlertCircle class="size-5 shrink-0" />
                {{ flashError }}
            </div>

            <!-- TAMPILAN 1: DAFTAR KARTU SURVEI -->
            <div v-if="!activeSurvei" class="flex flex-col gap-6">
                <div class="border-b border-border pb-4 select-none">
                    <h1 class="text-2xl font-bold text-foreground">Survei & Kuisioner Aktif</h1>
                    <p class="text-xs text-muted-foreground mt-1">
                        Pilih survei untuk mengisi atau mengubah jawaban Anda.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        v-for="s in surveis"
                        :key="s.id"
                        class="p-6 rounded-2xl bg-card border border-border shadow-sm flex flex-col justify-between gap-4"
                    >
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between">
                                <span
                                    :class="[
                                        'text-[10px] font-bold px-2.5 py-0.5 rounded-full select-none',
                                        s.sudah_diisi
                                            ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20'
                                            : 'bg-primary/10 text-primary border border-primary/20',
                                    ]"
                                >
                                    {{ s.sudah_diisi ? '✓ Sudah Diisi' : 'Belum Diisi' }}
                                </span>
                                <span v-if="s.tanggal_selesai" class="text-[11px] text-muted-foreground font-medium">
                                    s/d {{ s.tanggal_selesai }}
                                </span>
                            </div>

                            <h2 class="text-base font-bold text-foreground">{{ s.judul }}</h2>
                            <p class="text-xs text-muted-foreground line-clamp-2 leading-relaxed">
                                {{ s.deskripsi || 'Tidak ada deskripsi.' }}
                            </p>
                        </div>

                        <div class="pt-3 border-t border-border flex items-center justify-between">
                            <span class="text-xs text-muted-foreground font-medium">
                                {{ s.total_pertanyaan }} Soal
                            </span>

                            <div v-if="s.batas_pengisian === 'berkali_kali' && s.sudah_diisi" class="flex gap-2">
                                <button
                                    type="button"
                                    @click="bukaSurvei(s, 'baru')"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer border-none shadow-xs bg-primary hover:bg-primary/90 text-primary-foreground"
                                >
                                    <Plus class="size-3.5" />
                                    <span>Isi Baru</span>
                                </button>
                                <button
                                    type="button"
                                    @click="bukaSurvei(s, 'edit')"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer border-none shadow-xs bg-muted hover:bg-muted/80 text-foreground"
                                >
                                    <FileEdit class="size-3.5" />
                                    <span>Edit Terakhir</span>
                                </button>
                            </div>

                            <div v-else>
                                <button
                                    type="button"
                                    @click="bukaSurvei(s, 'edit')"
                                    :class="[
                                        'inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold cursor-pointer border-none shadow-xs transition-colors',
                                        s.sudah_diisi
                                            ? 'bg-muted hover:bg-muted/80 text-foreground'
                                            : 'bg-primary hover:bg-primary/90 text-primary-foreground',
                                    ]"
                                >
                                    <FileEdit v-if="s.sudah_diisi" class="size-3.5" />
                                    <Play v-else class="size-3.5" />
                                    <span>{{ s.sudah_diisi ? 'Lihat / Edit Jawaban' : 'Mulai Isi Survei' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="surveis.length === 0"
                        class="col-span-2 p-12 text-center text-muted-foreground rounded-2xl border border-border bg-card select-none"
                    >
                        <ClipboardList class="size-12 text-muted-foreground/40 mx-auto mb-2" />
                        <p class="font-bold text-sm">Tidak ada survei aktif untuk Anda saat ini.</p>
                    </div>
                </div>
            </div>

            <!-- TAMPILAN 2: PENGISIAN SATU PER SATU -->
            <div v-else-if="currentQuestion" class="flex flex-col gap-5">
                <!-- Header Atas: Tombol Keluar & Progress Bar -->
                <div class="flex items-center justify-between select-none">
                    <button
                        type="button"
                        @click="tutupSurvei"
                        class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl border border-border text-xs font-bold text-foreground hover:bg-muted transition-colors cursor-pointer bg-transparent"
                    >
                        <X class="size-3.5" />
                        <span>Keluar Survei</span>
                    </button>

                    <span class="text-xs font-bold text-primary">
                        Soal {{ currentQuestionIndex + 1 }} dari {{ activeSurvei.pertanyaans.length }}
                    </span>
                </div>

                <!-- Progress Bar -->
                <div class="w-full bg-muted h-2 rounded-full overflow-hidden select-none">
                    <div
                        class="bg-primary h-full transition-all duration-300 rounded-full"
                        :style="{
                            width: `${((currentQuestionIndex + 1) / activeSurvei.pertanyaans.length) * 100}%`,
                        }"
                    ></div>
                </div>

                <!-- Banner Mode Edit -->
                <div
                    v-if="activeSurvei.existingResponse && !activeSurvei.isReadOnly"
                    class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 text-xs font-semibold flex items-center gap-2 select-none"
                >
                    <FileEdit class="size-4 shrink-0" />
                    <span>
                        Mode Edit Tanggapan (Terakhir disimpan:
                        {{ activeSurvei.existingResponse.tanggal_update || activeSurvei.existingResponse.tanggal_submit }})
                    </span>
                </div>

                <div
                    v-if="activeSurvei.isReadOnly"
                    class="p-3.5 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-600 dark:text-blue-400 text-xs font-semibold flex items-center gap-2 select-none"
                >
                    <Lock class="size-4 shrink-0" />
                    <span>Survei telah ditutup. Anda hanya dapat melihat jawaban.</span>
                </div>

                <!-- KARTU SOAL TUNGGAL (ONE-BY-ONE) -->
                <div class="bg-card border border-border rounded-3xl p-6 sm:p-10 shadow-sm flex flex-col gap-6">
                    <div class="flex flex-col gap-2">
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-xs font-bold text-primary uppercase tracking-wider select-none">
                                Pertanyaan #{{ currentQuestionIndex + 1 }}
                            </span>

                            <span
                                v-if="currentQuestion.wajib_diisi && isCurrentQuestionEmpty"
                                class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-600 dark:text-amber-400 bg-amber-500/10 px-2.5 py-0.5 rounded-full border border-amber-500/20 select-none transition-all duration-200"
                            >
                                <AlertTriangle class="size-3" /> Harap Diisi
                            </span>
                        </div>

                        <h2 class="text-xl sm:text-2xl font-bold text-foreground leading-snug">
                            {{ currentQuestion.teks_pertanyaan }}
                            <span v-if="currentQuestion.wajib_diisi" class="text-destructive">*</span>
                        </h2>
                    </div>

                    <!-- AREA INPUT JAWABAN -->
                    <div class="pt-2">
                        <!-- 1. Tipe Pilihan Ganda -->
                        <div
                            v-if="currentQuestion.tipe_jawaban === 'pilihan' && currentQuestion.opsi_pilihan"
                            class="flex flex-col gap-3"
                        >
                            <button
                                v-for="(optRaw, oIdx) in currentQuestion.opsi_pilihan"
                                :key="oIdx"
                                type="button"
                                :disabled="activeSurvei.isReadOnly"
                                @click="form.jawaban[currentQuestion.id] = parseOption(optRaw).teks"
                                :class="[
                                    'p-4 rounded-2xl border text-left cursor-pointer transition-all flex items-center justify-between',
                                    form.jawaban[currentQuestion.id] === parseOption(optRaw).teks
                                        ? 'border-primary bg-primary/10 text-primary font-bold ring-1 ring-primary'
                                        : 'border-border bg-muted/30 text-foreground hover:bg-muted/60',
                                    activeSurvei.isReadOnly ? 'opacity-70 cursor-not-allowed' : '',
                                ]"
                            >
                                <span class="text-sm font-semibold">{{ parseOption(optRaw).teks }}</span>
                                <CheckCircle2
                                    v-if="form.jawaban[currentQuestion.id] === parseOption(optRaw).teks"
                                    class="size-5 text-primary shrink-0"
                                />
                            </button>
                        </div>

                        <!-- 2. Tipe Teks -->
                        <div v-else-if="currentQuestion.tipe_jawaban === 'teks'">
                            <textarea
                                v-model="form.jawaban[currentQuestion.id]"
                                rows="3"
                                :disabled="activeSurvei.isReadOnly"
                                placeholder="Ketikkan jawaban Anda di sini..."
                                class="w-full p-4 border border-input rounded-2xl bg-background text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:border-primary resize-none disabled:opacity-60"
                            ></textarea>
                        </div>

                        <!-- 3. Tipe Angka -->
                        <div v-else-if="currentQuestion.tipe_jawaban === 'angka'">
                            <input
                                v-model.number="form.jawaban[currentQuestion.id]"
                                type="number"
                                :disabled="activeSurvei.isReadOnly"
                                placeholder="Masukkan angka..."
                                class="w-full h-12 px-4 border border-input rounded-2xl bg-background text-base text-foreground placeholder:text-muted-foreground focus:outline-none focus:border-primary disabled:opacity-60"
                            />
                        </div>

                        <!-- 4. Tipe Foto -->
                        <div v-else-if="isPhotoType(currentQuestion.tipe_jawaban)" class="flex flex-col gap-3">
                            <div
                                v-if="photoPreviews[currentQuestion.id]"
                                class="relative w-full max-w-sm rounded-xl overflow-hidden border border-border"
                            >
                                <img :src="photoPreviews[currentQuestion.id]" class="w-full h-48 object-cover" />
                                <button
                                    v-if="!activeSurvei.isReadOnly"
                                    type="button"
                                    @click="hapusFotoBaru(currentQuestion.id)"
                                    class="absolute top-2 right-2 bg-destructive text-destructive-foreground p-1 rounded-lg border-none cursor-pointer"
                                >
                                    <X class="size-4" />
                                </button>
                            </div>

                            <div
                                v-else-if="form.jawaban[currentQuestion.id]"
                                class="relative w-full max-w-sm rounded-xl overflow-hidden border border-border"
                            >
                                <img :src="form.jawaban[currentQuestion.id]" class="w-full h-48 object-cover" />
                                <span class="absolute bottom-2 left-2 bg-black/70 text-white text-[10px] px-2 py-0.5 rounded font-mono">
                                    Foto Tersimpan
                                </span>
                            </div>

                            <input
                                v-if="!activeSurvei.isReadOnly"
                                type="file"
                                accept="image/*"
                                @change="(e) => handlePhotoUpload(currentQuestion!.id, e)"
                                class="text-xs text-muted-foreground file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary file:text-primary-foreground file:cursor-pointer"
                            />
                        </div>
                    </div>

                    <!-- TOMBOL NAVIGASI BAWAH KARTU -->
                    <div class="flex items-center justify-between pt-6 border-t border-border mt-2">
                        <button
                            type="button"
                            :disabled="questionHistory.length <= 1"
                            @click="handleBack"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-border text-xs font-bold text-foreground hover:bg-muted transition-colors disabled:opacity-30 cursor-pointer bg-transparent"
                        >
                            <ArrowLeft class="size-4" />
                            <span>Sebelumnya</span>
                        </button>

                        <div v-if="!activeSurvei.isReadOnly">
                            <button
                                v-if="!isLastQuestion"
                                type="button"
                                :disabled="currentQuestion.wajib_diisi && isCurrentQuestionEmpty"
                                @click="handleNext"
                                class="inline-flex items-center gap-1.5 px-6 py-2.5 bg-primary text-primary-foreground rounded-xl font-bold text-xs hover:bg-primary/90 transition-colors disabled:opacity-40 cursor-pointer border-none shadow-sm"
                            >
                                <span>Lanjutkan</span>
                                <ArrowRight class="size-4" />
                            </button>

                            <button
                                v-else
                                type="button"
                                :disabled="form.processing || (currentQuestion.wajib_diisi && isCurrentQuestionEmpty)"
                                @click="submitJawaban"
                                class="inline-flex items-center gap-1.5 px-8 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition-colors disabled:opacity-40 cursor-pointer border-none shadow-sm"
                            >
                                <CheckCircle2 class="size-4" />
                                <span>
                                    {{
                                        form.processing
                                            ? 'Menyimpan...'
                                            : activeSurvei.existingResponse
                                              ? 'Perbarui Jawaban'
                                              : 'Selesai & Kirim'
                                    }}
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
