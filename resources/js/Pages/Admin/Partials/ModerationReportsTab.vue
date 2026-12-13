<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { EyeOff, Trash2 } from 'lucide-vue-next';
import PaginationBar from '@/Components/PaginationBar.vue';

const emit = defineEmits(['notify']);

const reportStatus = ref('pending');
const reports = ref([]);
const reportsMeta = ref({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(false);
const resolvingId = ref(null);

const fetchReports = async (pageNum = 1) => {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/v1/admin/reports', {
            params: { status: reportStatus.value, page: pageNum },
        });
        reports.value = data.data || [];
        reportsMeta.value = {
            current_page: data.current_page ?? 1,
            last_page: data.last_page ?? 1,
            total: data.total ?? reports.value.length,
        };
    } finally {
        loading.value = false;
    }
};

const handleReportAction = async (report, action) => {
    if (resolvingId.value) return;
    resolvingId.value = report.id;
    try {
        const { data } = await axios.patch(`/api/v1/admin/reports/${report.id}`, { action });
        emit('notify', data.message || 'Report action executed.');
        await fetchReports(reportsMeta.value.current_page);
    } catch (err) {
        emit('notify', err.response?.data?.message || 'Failed to resolve report.');
    } finally {
        resolvingId.value = null;
    }
};

const isDeckReport = (report) =>
    report.reportable_type?.toLowerCase().includes('deck') &&
    !report.reportable_type?.toLowerCase().includes('comment');

const isCommentReport = (report) =>
    report.reportable_type?.toLowerCase().includes('comment');

onMounted(() => fetchReports(1));
</script>

<template>
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex gap-2">
                <button
                    v-for="st in ['pending', 'resolved', 'dismissed']"
                    :key="st"
                    type="button"
                    @click="reportStatus = st; fetchReports(1)"
                    class="px-3 py-1.5 border rounded-lg text-xs capitalize font-semibold transition"
                    :style="reportStatus === st ? 'background: var(--bg-subtle); border-color: var(--accent-primary);' : 'border-color: var(--border-color);'"
                >
                    {{ st }}
                </button>
            </div>
            <span class="text-xs opacity-70">{{ reportsMeta.total }} total {{ reportStatus }} reports</span>
        </div>

        <div v-if="loading" class="p-8 border rounded-xl text-center text-xs opacity-70" style="background: var(--bg-surface); border-color: var(--border-color);">
            Loading moderation reports...
        </div>

        <div v-else-if="reports.length === 0" class="p-8 border rounded-xl text-center text-xs opacity-70" style="background: var(--bg-surface); border-color: var(--border-color);">
            No {{ reportStatus }} reports in queue.
        </div>

        <div v-else class="space-y-3">
            <div
                v-for="report in reports"
                :key="report.id"
                class="p-4 border rounded-xl space-y-3"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded border mr-2" style="border-color: var(--border-color);">
                            {{ report.reason }}
                        </span>
                        <span class="text-xs font-semibold">
                            Target: {{ isDeckReport(report) ? 'Deck' : (isCommentReport(report) ? 'Comment' : report.reportable_type) }} #{{ report.reportable_id }}
                        </span>
                        <div class="text-[11px] opacity-70 mt-1">
                            Reported by @{{ report.reporter?.username || 'unknown' }} on {{ new Date(report.created_at).toLocaleString() }}
                        </div>
                    </div>

                    <span class="text-xs uppercase font-bold opacity-75">{{ report.status }}</span>
                </div>

                <p v-if="report.details" class="text-xs p-2.5 rounded-lg border opacity-85" style="background: var(--bg-primary); border-color: var(--border-color);">
                    "{{ report.details }}"
                </p>

                <div v-if="report.reportable" class="text-xs p-3 rounded-lg border space-y-1" style="background: var(--bg-subtle); border-color: var(--border-color);">
                    <div class="font-bold">{{ report.reportable.title || 'Comment Content' }}</div>
                    <p class="opacity-80 line-clamp-3">
                        {{ report.reportable.description || report.reportable.body || report.reportable.content || '(No body text)' }}
                    </p>
                </div>
                <div v-else class="text-xs italic opacity-60">Target entity was already deleted.</div>

                <div v-if="report.status === 'pending'" class="flex flex-wrap gap-2 pt-2 border-t" style="border-color: var(--border-color);">
                    <button
                        type="button"
                        @click="handleReportAction(report, 'dismiss')"
                        :disabled="resolvingId === report.id"
                        class="px-3 py-1.5 border rounded-lg text-xs font-semibold"
                        style="border-color: var(--border-color);"
                    >
                        Dismiss Report
                    </button>

                    <template v-if="isDeckReport(report) && report.reportable">
                        <button
                            type="button"
                            @click="handleReportAction(report, 'quarantine_deck')"
                            :disabled="resolvingId === report.id"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-600 text-white flex items-center gap-1"
                        >
                            <EyeOff class="w-3.5 h-3.5" /> Quarantine Deck
                        </button>
                        <button
                            type="button"
                            @click="handleReportAction(report, 'delete_deck')"
                            :disabled="resolvingId === report.id"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-600 text-white flex items-center gap-1"
                        >
                            <Trash2 class="w-3.5 h-3.5" /> Delete Deck
                        </button>
                    </template>

                    <button
                        v-if="isCommentReport(report) && report.reportable"
                        type="button"
                        @click="handleReportAction(report, 'delete_comment')"
                        :disabled="resolvingId === report.id"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-600 text-white flex items-center gap-1"
                    >
                        <Trash2 class="w-3.5 h-3.5" /> Delete Comment
                    </button>
                </div>
            </div>
        </div>

        <PaginationBar
            v-if="reportsMeta.last_page > 1"
            :current-page="reportsMeta.current_page"
            :last-page="reportsMeta.last_page"
            @page-change="fetchReports"
        />
    </section>
</template>