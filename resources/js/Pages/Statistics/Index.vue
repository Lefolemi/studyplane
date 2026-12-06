<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import {
    BarChart3, Flame, Trophy, Target, Clock,
    Layers, Play, Calendar, Award
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const loading = ref(true);
const overview = ref({
    timezone: 'UTC',
    current_streak: 0,
    longest_streak: 0,
    last_studied_date: null,
    quiz_accuracy_percent: 0,
    total_quiz_correct: 0,
    total_quiz_answered: 0,
    total_study_seconds: 0,
    heatmap: [],
});
const deckStats = ref([]);
const hoveredDay = ref(null);
const modeFilter = ref('all');

const fetchStatistics = async () => {
    loading.value = true;
    try {
        const [overviewRes, decksRes] = await Promise.all([
            axios.get('/api/v1/stats/overview'),
            axios.get('/api/v1/stats/decks'),
        ]);

        overview.value = overviewRes.data;
        deckStats.value = decksRes.data.decks || [];
    } finally {
        loading.value = false;
    }
};

// Format total_study_seconds into human-readable hours & minutes
const formattedStudyTime = computed(() => {
    const totalSec = overview.value.total_study_seconds || 0;
    const hours = Math.floor(totalSec / 3600);
    const minutes = Math.floor((totalSec % 3600) / 60);

    if (hours > 0) return `${hours}h ${minutes}m`;
    if (minutes > 0) return `${minutes}m`;
    return `${totalSec}s`;
});

// Build 53-week (365-day) calendar grid aligned by weekday
const heatmapWeeks = computed(() => {
    const logMap = new Map();
    for (const item of overview.value.heatmap || []) {
        logMap.set(item.date, item);
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const start = new Date(today);
    start.setDate(today.getDate() - 364);

    // Pad back to Sunday so columns align cleanly
    const gridStart = new Date(start);
    gridStart.setDate(start.getDate() - start.getDay());

    const weeks = [];
    let currentWeek = [];
    const cursor = new Date(gridStart);

    while (cursor <= today) {
        const iso = [
            cursor.getFullYear(),
            String(cursor.getMonth() + 1).padStart(2, '0'),
            String(cursor.getDate()).padStart(2, '0'),
        ].join('-');

        const inRange = cursor >= start && cursor <= today;
        const entry = logMap.get(iso);

        currentWeek.push({
            date: iso,
            inRange,
            entries_reviewed: entry?.entries_reviewed ?? 0,
            sessions_completed: entry?.sessions_completed ?? 0,
            study_seconds: entry?.study_seconds ?? 0,
        });

        if (currentWeek.length === 7) {
            weeks.push(currentWeek);
            currentWeek = [];
        }

        cursor.setDate(cursor.getDate() + 1);
    }

    if (currentWeek.length > 0) {
        weeks.push(currentWeek);
    }

    return weeks;
});

const activeDaysCount = computed(() =>
    (overview.value.heatmap || []).filter(d => d.entries_reviewed > 0).length
);

const getCellStyle = (day) => {
    if (!day.inRange) return { opacity: 0, pointerEvents: 'none' };
    const count = day.entries_reviewed;

    if (count === 0) {
        return { background: 'var(--bg-subtle)', opacity: 0.65 };
    }
    if (count < 10) {
        return { background: 'var(--accent-primary)', opacity: 0.35 };
    }
    if (count < 25) {
        return { background: 'var(--accent-primary)', opacity: 0.6 };
    }
    if (count < 50) {
        return { background: 'var(--accent-primary)', opacity: 0.85 };
    }
    return { background: 'var(--accent-primary)', opacity: 1 };
};

const filteredDecks = computed(() => {
    if (modeFilter.value === 'all') return deckStats.value;
    return deckStats.value.filter(d => d.mode === modeFilter.value);
});

const pct = (part, total) => {
    if (!total || total <= 0) return 0;
    return Math.min(100, Math.round((part / total) * 100));
};

onMounted(fetchStatistics);
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto space-y-6">
            <!-- Page Header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold flex items-center gap-2">
                        <BarChart3 class="w-6 h-6" /> Study Analytics &amp; Telemetry
                    </h1>
                    <p class="text-xs opacity-75 mt-1">
                        Track your daily consistency, quiz accuracy, and per-deck mastery progression ({{ overview.timezone }}).
                    </p>
                </div>

                <Link
                    :href="route('study.session')"
                    class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5"
                    style="background: var(--accent-primary); color: var(--accent-text);"
                >
                    <Play class="w-3.5 h-3.5" /> Start Study Session
                </Link>
            </div>

            <div v-if="loading" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div v-for="n in 4" :key="n" class="h-28 border rounded-lg animate-pulse" style="background: var(--bg-surface); border-color: var(--border-color);" />
            </div>

            <template v-else>
                <!-- KPI Summary Cards (FR-STAT-01 & FR-STAT-02) -->
                <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 border rounded-lg space-y-1.5" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center justify-between text-xs opacity-75">
                            <span>Current Streak</span>
                            <Flame class="w-4 h-4 text-orange-500" />
                        </div>
                        <div class="text-2xl font-extrabold">{{ overview.current_streak }} Days</div>
                        <div class="text-[11px] opacity-70">
                            Last studied: {{ overview.last_studied_date || 'Never' }}
                        </div>
                    </div>

                    <div class="p-4 border rounded-lg space-y-1.5" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center justify-between text-xs opacity-75">
                            <span>Longest Streak</span>
                            <Trophy class="w-4 h-4 text-amber-500" />
                        </div>
                        <div class="text-2xl font-extrabold">{{ overview.longest_streak }} Days</div>
                        <div class="text-[11px] opacity-70">
                            {{ activeDaysCount }} active days in past year
                        </div>
                    </div>

                    <div class="p-4 border rounded-lg space-y-1.5" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center justify-between text-xs opacity-75">
                            <span>Quiz Accuracy</span>
                            <Target class="w-4 h-4 text-emerald-500" />
                        </div>
                        <div class="text-2xl font-extrabold">{{ overview.quiz_accuracy_percent }}%</div>
                        <div class="text-[11px] opacity-70">
                            {{ overview.total_quiz_correct }} / {{ overview.total_quiz_answered }} questions correct
                        </div>
                    </div>

                    <div class="p-4 border rounded-lg space-y-1.5" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center justify-between text-xs opacity-75">
                            <span>Total Focus Time</span>
                            <Clock class="w-4 h-4 text-sky-500" />
                        </div>
                        <div class="text-2xl font-extrabold">{{ formattedStudyTime }}</div>
                        <div class="text-[11px] opacity-70">
                            Across all flashcard &amp; quiz sessions
                        </div>
                    </div>
                </section>

                <!-- 365-Day Activity Heatmap (FR-STAT-01) -->
                <section class="p-5 border rounded-lg space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Calendar class="w-4 h-4 opacity-75" />
                            <h2 class="text-sm font-bold">365-Day Study Activity</h2>
                        </div>

                        <div class="text-xs opacity-80 min-h-[1.25rem]">
                            <span v-if="hoveredDay">
                                <strong>{{ hoveredDay.date }}</strong>: {{ hoveredDay.entries_reviewed }} entries reviewed ·
                                {{ hoveredDay.sessions_completed }} sessions ({{ Math.round(hoveredDay.study_seconds / 60) }}m)
                            </span>
                            <span v-else class="opacity-65">Hover any square to inspect daily telemetry</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto pb-2">
                        <div class="inline-flex gap-1">
                            <div
                                v-for="(week, wIdx) in heatmapWeeks"
                                :key="wIdx"
                                class="flex flex-col gap-1"
                            >
                                <div
                                    v-for="day in week"
                                    :key="day.date"
                                    @mouseenter="hoveredDay = day"
                                    @mouseleave="hoveredDay = null"
                                    class="w-3 h-3 rounded-sm cursor-pointer transition-transform hover:scale-125"
                                    :style="getCellStyle(day)"
                                    :title="`${day.date}: ${day.entries_reviewed} reviewed`"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-1.5 text-[11px] opacity-75">
                        <span>Less</span>
                        <span class="w-3 h-3 rounded-sm inline-block" style="background: var(--bg-subtle); opacity: 0.65;" />
                        <span class="w-3 h-3 rounded-sm inline-block" style="background: var(--accent-primary); opacity: 0.35;" />
                        <span class="w-3 h-3 rounded-sm inline-block" style="background: var(--accent-primary); opacity: 0.6;" />
                        <span class="w-3 h-3 rounded-sm inline-block" style="background: var(--accent-primary); opacity: 0.85;" />
                        <span class="w-3 h-3 rounded-sm inline-block" style="background: var(--accent-primary); opacity: 1;" />
                        <span>More</span>
                    </div>
                </section>

                <!-- Per-Deck Mastery Breakdown (FR-STAT-03) -->
                <section class="p-5 border rounded-lg space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold flex items-center gap-2">
                                <Award class="w-4 h-4 opacity-75" /> Per-Deck Mastery Breakdown
                            </h2>
                            <p class="text-xs opacity-70 mt-0.5">
                                Distribution of Mastered, Learning, Lapsed, and Unseen entries per deck.
                            </p>
                        </div>

                        <div class="flex items-center gap-1.5 text-xs">
                            <button
                                v-for="tab in ['all', 'flashcard', 'quiz']"
                                :key="tab"
                                @click="modeFilter = tab"
                                class="px-3 py-1.5 border rounded capitalize font-medium"
                                :style="modeFilter === tab
                                    ? 'background: var(--accent-primary); color: var(--accent-text); border-color: var(--accent-primary);'
                                    : 'border-color: var(--border-color);'"
                            >
                                {{ tab }}
                            </button>
                        </div>
                    </div>

                    <!-- Legend -->
                    <div class="flex flex-wrap gap-4 text-xs opacity-80">
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500" /> Mastered</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-500" /> Learning</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500" /> Lapsed</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-zinc-400" /> New</span>
                    </div>

                    <div v-if="filteredDecks.length === 0" class="p-8 border rounded text-center space-y-2" style="border-color: var(--border-color);">
                        <Layers class="w-7 h-7 mx-auto opacity-50" />
                        <div class="text-sm font-semibold">No decks in this view</div>
                        <p class="text-xs opacity-70">Create or clone a deck to start tracking mastery progress.</p>
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="item in filteredDecks"
                            :key="item.deck_id"
                            class="p-4 border rounded-lg space-y-2.5"
                            style="border-color: var(--border-color);"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <Link :href="route('decks.show', item.deck_id)" class="font-bold text-sm hover:underline">
                                        {{ item.title }}
                                    </Link>
                                    <span class="ml-2 text-[11px] uppercase opacity-65">
                                        {{ item.mode }} · {{ item.entries_count }} entries
                                    </span>
                                </div>

                                <div class="flex items-center gap-3">
                                    <span class="text-xs font-bold text-emerald-500">
                                        {{ item.mastery_percent }}% Mastered
                                    </span>
                                    <Link
                                        :href="route('study.session', { decks: item.deck_id })"
                                        class="px-2.5 py-1 border rounded text-xs font-semibold hover:opacity-80"
                                        style="border-color: var(--border-color);"
                                    >
                                        Study
                                    </Link>
                                </div>
                            </div>

                            <!-- Stacked Mastery Progress Bar -->
                            <div class="w-full h-2.5 rounded-full overflow-hidden flex" style="background: var(--bg-subtle);">
                                <div
                                    class="bg-emerald-500 h-full transition-all"
                                    :style="{ width: `${pct(item.mastery.mastered, item.entries_count)}%` }"
                                    :title="`Mastered: ${item.mastery.mastered}`"
                                />
                                <div
                                    class="bg-sky-500 h-full transition-all"
                                    :style="{ width: `${pct(item.mastery.learning, item.entries_count)}%` }"
                                    :title="`Learning: ${item.mastery.learning}`"
                                />
                                <div
                                    class="bg-amber-500 h-full transition-all"
                                    :style="{ width: `${pct(item.mastery.lapsed, item.entries_count)}%` }"
                                    :title="`Lapsed: ${item.mastery.lapsed}`"
                                />
                            </div>

                            <div class="grid grid-cols-4 gap-2 text-[11px] opacity-80">
                                <div>Mastered: <strong>{{ item.mastery.mastered }}</strong></div>
                                <div>Learning: <strong>{{ item.mastery.learning }}</strong></div>
                                <div>Lapsed: <strong>{{ item.mastery.lapsed }}</strong></div>
                                <div>New: <strong>{{ item.mastery.new }}</strong></div>
                            </div>
                        </div>
                    </div>
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>