<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import {
    ArrowLeft, Copy, Check, Download, Play, Square, Eye, EyeOff,
    Users, Trophy, BarChart3, RefreshCw, Flame
} from 'lucide-vue-next';

const props = defineProps({
    hostedSessionId: {
        type: Number,
        required: true,
    },
});

const hostedSession = ref(null);
const decks = ref([]);
const summary = ref({ participants: 0, completed: 0, average_accuracy: 0 });
const leaderboard = ref([]);
const itemBreakdown = ref([]);
const loading = ref(true);
const updating = ref(false);
const copied = ref(false);
const showEndConfirm = ref(false);
let pollTimer = null;

const fetchRoomState = async (silent = false) => {
    if (!silent) loading.value = true;
    try {
        const { data } = await window.axios.get(`/api/v1/hosted-sessions/${props.hostedSessionId}`);
        hostedSession.value = data.hosted_session;
        decks.value = data.decks || [];
        summary.value = data.summary || { participants: 0, completed: 0, average_accuracy: 0 };
        leaderboard.value = data.leaderboard || [];
        itemBreakdown.value = data.item_breakdown || [];
    } catch (e) {
        console.error('Failed to fetch hosted session', e);
    } finally {
        loading.value = false;
    }
};

const updateRoom = async (payload) => {
    updating.value = true;
    try {
        const { data } = await window.axios.patch(`/api/v1/hosted-sessions/${props.hostedSessionId}`, payload);
        hostedSession.value = data.hosted_session;
        await fetchRoomState(true);
    } catch (e) {
        console.error('Failed to update room', e);
    } finally {
        updating.value = false;
        showEndConfirm.value = false;
    }
};

const copyJoinCode = async () => {
    if (!hostedSession.value) return;
    await navigator.clipboard.writeText(hostedSession.value.join_code);
    copied.value = true;
    setTimeout(() => { copied.value = false; }, 2000);
};

const exportCsv = async () => {
    try {
        const response = await window.axios.get(`/api/v1/hosted-sessions/${props.hostedSessionId}/export`, {
            responseType: 'blob',
        });
        const blob = new Blob([response.data], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `studyplane-session-${hostedSession.value?.join_code?.toLowerCase() || 'export'}.csv`;
        link.click();
        URL.revokeObjectURL(link.href);
    } catch (e) {
        console.error('Failed to export CSV', e);
    }
};

onMounted(() => {
    fetchRoomState();
    pollTimer = setInterval(() => {
        if (hostedSession.value && hostedSession.value.status !== 'ended') {
            fetchRoomState(true);
        }
    }, 3500);
});

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <Head :title="hostedSession ? `Host: ${hostedSession.title}` : 'Hosted Session'" />

    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto px-3 sm:px-6 py-4 sm:py-8 space-y-5 sm:space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <Link
                    :href="route('host.index')"
                    class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] py-1.5"
                >
                    <ArrowLeft class="w-4 h-4 shrink-0" />
                    All Hosted Sessions
                </Link>

                <button
                    type="button"
                    @click="fetchRoomState(true)"
                    class="inline-flex items-center gap-1.5 px-3 py-2 min-h-[38px] rounded-lg border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)]"
                >
                    <RefreshCw class="w-3.5 h-3.5 shrink-0" />
                    Refresh Live Data
                </button>
            </div>

            <div v-if="loading" class="h-64 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] animate-pulse" />

            <template v-else-if="hostedSession">
                <!-- Top Control Banner -->
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5 sm:gap-6 min-w-0">
                    <div class="space-y-2 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span
                                class="px-2.5 py-0.5 text-xs font-bold uppercase rounded-full"
                                :class="{
                                    'bg-amber-500/15 text-amber-500': hostedSession.status === 'lobby',
                                    'bg-emerald-500/15 text-emerald-500': hostedSession.status === 'active',
                                    'bg-slate-500/15 text-slate-400': hostedSession.status === 'ended',
                                }"
                            >
                                {{ hostedSession.status }}
                            </span>
                            <span class="text-xs font-medium text-[var(--text-secondary)] capitalize">
                                {{ hostedSession.mode }} · {{ hostedSession.pacing === 'live' ? 'Live Room' : 'Self-Paced' }}
                            </span>
                        </div>

                        <h1 class="text-xl sm:text-2xl font-bold text-[var(--text-primary)] break-words">{{ hostedSession.title }}</h1>

                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-xs text-[var(--text-secondary)]">
                            <span>Decks:</span>
                            <span
                                v-for="d in decks"
                                :key="d.id"
                                class="px-2 py-0.5 rounded-md bg-[var(--bg-primary)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-medium max-w-full truncate"
                            >
                                {{ d.title }}
                            </span>
                        </div>
                    </div>

                    <!-- Join Code Box & Room Actions -->
                    <div class="flex flex-col sm:flex-row lg:flex-col xl:flex-row items-stretch sm:items-center gap-3 shrink-0">
                        <div class="px-4 py-2.5 rounded-xl bg-[var(--bg-primary)] border border-[var(--border-subtle)] flex items-center justify-between gap-4">
                            <div>
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
                                    Join Code
                                </div>
                                <div class="font-mono text-xl sm:text-2xl font-extrabold tracking-widest text-[var(--accent-primary)]">
                                    {{ hostedSession.join_code }}
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="copyJoinCode"
                                class="inline-flex items-center gap-1.5 px-3 py-2 min-h-[38px] rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-xs font-semibold text-[var(--text-primary)] hover:border-[var(--accent-primary)]"
                            >
                                <Check v-if="copied" class="w-3.5 h-3.5 text-emerald-500 shrink-0" />
                                <Copy v-else class="w-3.5 h-3.5 shrink-0" />
                                {{ copied ? 'Copied Code' : 'Copy Code' }}
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2">
                            <!-- Start Live Lobby -->
                            <button
                                v-if="hostedSession.status === 'lobby'"
                                type="button"
                                :disabled="updating"
                                @click="updateRoom({ status: 'active' })"
                                class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 min-h-[42px] rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-500 transition"
                            >
                                <Play class="w-4 h-4 shrink-0" />
                                Start Session
                            </button>

                            <!-- Toggle Answer Key Reveal -->
                            <button
                                type="button"
                                :disabled="updating"
                                @click="updateRoom({ show_answers_after: !hostedSession.show_answers_after })"
                                class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-3.5 py-2.5 min-h-[42px] rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] text-xs font-semibold text-[var(--text-primary)] hover:border-[var(--accent-primary)] transition"
                            >
                                <Eye v-if="hostedSession.show_answers_after" class="w-4 h-4 text-emerald-500 shrink-0" />
                                <EyeOff v-else class="w-4 h-4 text-amber-500 shrink-0" />
                                {{ hostedSession.show_answers_after ? 'Answers Revealed' : 'Answers Hidden' }}
                            </button>

                            <!-- Export CSV -->
                            <button
                                type="button"
                                @click="exportCsv"
                                class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-3.5 py-2.5 min-h-[42px] rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] text-xs font-semibold text-[var(--text-primary)] hover:border-[var(--accent-primary)] transition"
                            >
                                <Download class="w-4 h-4 shrink-0" />
                                Export CSV
                            </button>

                            <!-- End Session -->
                            <button
                                v-if="hostedSession.status !== 'ended'"
                                type="button"
                                :disabled="updating"
                                @click="showEndConfirm = true"
                                class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-3.5 py-2.5 min-h-[42px] rounded-xl bg-red-600/15 text-red-500 border border-red-500/30 text-xs font-semibold hover:bg-red-600/25 transition"
                            >
                                <Square class="w-4 h-4 shrink-0" />
                                End Room
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Summary Metrics -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                    <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-[var(--accent-primary)]/10 text-[var(--accent-primary)] flex items-center justify-center shrink-0">
                            <Users class="w-5 h-5" />
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs text-[var(--text-secondary)]">Participants Joined</div>
                            <div class="text-xl font-bold text-[var(--text-primary)]">{{ summary.participants }}</div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center shrink-0">
                            <Trophy class="w-5 h-5" />
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs text-[var(--text-secondary)]">Completed Submissions</div>
                            <div class="text-xl font-bold text-[var(--text-primary)]">
                                {{ summary.completed }} / {{ summary.participants }}
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center shrink-0">
                            <BarChart3 class="w-5 h-5" />
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs text-[var(--text-secondary)]">Class Average Accuracy</div>
                            <div class="text-xl font-bold text-[var(--text-primary)]">{{ summary.average_accuracy }}%</div>
                        </div>
                    </div>
                </div>

                <!-- Live Leaderboard -->
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] overflow-hidden">
                    <div class="px-4 sm:px-6 py-4 border-b border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Trophy class="w-5 h-5 text-amber-500 shrink-0" />
                            <h2 class="text-base font-bold text-[var(--text-primary)]">Live Leaderboard</h2>
                        </div>
                        <span class="text-xs text-[var(--text-secondary)]">Auto-updates every 3.5s while active</span>
                    </div>

                    <div v-if="leaderboard.length === 0" class="p-8 sm:p-10 text-center text-xs sm:text-sm text-[var(--text-secondary)]">
                        Waiting for participants to enter code <span class="font-mono font-bold text-[var(--accent-primary)]">{{ hostedSession.join_code }}</span>...
                    </div>

                    <template v-else>
                        <!-- Mobile Stacked Leaderboard Cards (< md) -->
                        <div class="md:hidden divide-y divide-[var(--border-subtle)]">
                            <div v-for="row in leaderboard" :key="'m-' + row.session_id" class="p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-7 h-7 rounded-lg bg-[var(--bg-primary)] border border-[var(--border-subtle)] flex items-center justify-center text-xs font-extrabold text-[var(--text-primary)] shrink-0">
                                            #{{ row.rank }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-sm text-[var(--text-primary)] truncate">{{ row.participant_label }}</div>
                                            <div v-if="row.user" class="text-xs text-[var(--text-secondary)] truncate">@{{ row.user.username }}</div>
                                        </div>
                                    </div>
                                    <span
                                        class="px-2 py-0.5 text-[11px] font-semibold rounded-full shrink-0"
                                        :class="row.status === 'completed'
                                            ? 'bg-emerald-500/15 text-emerald-500'
                                            : 'bg-amber-500/15 text-amber-500'"
                                    >
                                        {{ row.status === 'completed' ? 'Completed' : 'In Progress' }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-4 gap-2 pt-1 text-xs">
                                    <div class="p-2 rounded-lg bg-[var(--bg-primary)] border border-[var(--border-subtle)]">
                                        <div class="text-[10px] text-[var(--text-secondary)]">Accuracy</div>
                                        <div class="font-bold text-[var(--text-primary)]">{{ row.accuracy_percent }}%</div>
                                    </div>
                                    <div class="p-2 rounded-lg bg-[var(--bg-primary)] border border-[var(--border-subtle)]">
                                        <div class="text-[10px] text-[var(--text-secondary)]">Score</div>
                                        <div class="font-mono font-bold text-[var(--accent-primary)]">{{ row.score_points }}</div>
                                    </div>
                                    <div class="p-2 rounded-lg bg-[var(--bg-primary)] border border-[var(--border-subtle)]">
                                        <div class="text-[10px] text-[var(--text-secondary)]">Streak</div>
                                        <div class="font-semibold text-amber-500 inline-flex items-center gap-0.5">
                                            <Flame class="w-3 h-3" /> {{ row.max_streak }}
                                        </div>
                                    </div>
                                    <div class="p-2 rounded-lg bg-[var(--bg-primary)] border border-[var(--border-subtle)]">
                                        <div class="text-[10px] text-[var(--text-secondary)]">Time</div>
                                        <div class="font-medium text-[var(--text-primary)]">{{ row.duration_seconds }}s</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Desktop Table (md+) -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-[var(--border-subtle)] text-[11px] font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
                                        <th class="py-3 px-4">Rank</th>
                                        <th class="py-3 px-4">Participant</th>
                                        <th class="py-3 px-4">Status</th>
                                        <th class="py-3 px-4">Accuracy</th>
                                        <th class="py-3 px-4">Score</th>
                                        <th class="py-3 px-4">Streak</th>
                                        <th class="py-3 px-4">Time</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[var(--border-subtle)] text-sm">
                                    <tr v-for="row in leaderboard" :key="row.session_id" class="hover:bg-[var(--bg-primary)]/60">
                                        <td class="py-3 px-4 font-bold text-[var(--text-primary)]">#{{ row.rank }}</td>
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-[var(--text-primary)]">{{ row.participant_label }}</div>
                                            <div v-if="row.user" class="text-xs text-[var(--text-secondary)]">@{{ row.user.username }}</div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span
                                                class="px-2 py-0.5 text-xs font-semibold rounded-full"
                                                :class="row.status === 'completed'
                                                    ? 'bg-emerald-500/15 text-emerald-500'
                                                    : 'bg-amber-500/15 text-amber-500'"
                                            >
                                                {{ row.status === 'completed' ? 'Completed' : 'In Progress' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 font-medium text-[var(--text-primary)]">
                                            {{ row.accuracy_percent }}% ({{ row.correct_count }}/{{ row.total_entries }})
                                        </td>
                                        <td class="py-3 px-4 font-mono font-bold text-[var(--accent-primary)]">
                                            {{ row.score_points }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-500">
                                                <Flame class="w-3.5 h-3.5" /> {{ row.max_streak }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-xs text-[var(--text-secondary)]">
                                            {{ row.duration_seconds }}s
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>

                <!-- Per-Question Item Analysis -->
                <div v-if="itemBreakdown.length > 0" class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 sm:p-6 space-y-4">
                    <div class="flex items-center gap-2">
                        <BarChart3 class="w-5 h-5 text-[var(--accent-primary)] shrink-0" />
                        <h2 class="text-base font-bold text-[var(--text-primary)]">Question Accuracy Breakdown</h2>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="(item, idx) in itemBreakdown"
                            :key="item.deck_entry_id"
                            class="p-3.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] space-y-2 min-w-0"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="text-xs sm:text-sm font-medium text-[var(--text-primary)] min-w-0 break-words">
                                    <span class="font-bold text-[var(--text-secondary)] mr-1.5">Q{{ idx + 1 }}.</span>
                                    {{ item.prompt }}
                                </div>
                                <span class="shrink-0 text-xs font-bold" :class="item.accuracy_percent >= 70 ? 'text-emerald-500' : 'text-amber-500'">
                                    {{ item.accuracy_percent }}% ({{ item.correct_count }}/{{ item.attempts }})
                                </span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-[var(--bg-surface)] overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="item.accuracy_percent >= 70 ? 'bg-emerald-500' : 'bg-amber-500'"
                                    :style="{ width: `${item.accuracy_percent}%` }"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <ConfirmModal
            :show="showEndConfirm"
            title="End Hosted Session?"
            message="Closing this room prevents new students from joining or submitting answers. You can still view the leaderboard and export CSV grades."
            confirm-text="End Room Now"
            danger
            @confirm="updateRoom({ status: 'ended' })"
            @cancel="showEndConfirm = false"
        />
    </AuthenticatedLayout>
</template>