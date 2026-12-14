<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import {
    BarChart3, Flame, Trophy, Target, Clock,
    Layers, Play, Calendar, Award, TrendingUp, Radar
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataFilterBar from '@/Components/DataFilterBar.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import ActivityDotChart from '@/Components/Charts/ActivityDotChart.vue';
import MasteryRadarChart from '@/Components/Charts/MasteryRadarChart.vue';
import DeckMasteryBarChart from '@/Components/Charts/DeckMasteryBarChart.vue';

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
const dotChartDays = ref(30);

// Search, Filter & Pagination for Per-Deck Breakdown
const searchQuery = ref('');
const filterValues = ref({
    mode: '',
    mastery_band: '',
});
const sortBy = ref('mastery_desc');
const currentPage = ref(1);
const perPage = ref(8);

const filterConfigs = computed(() => [
    {
        key: 'mode',
        label: 'Study Mode',
        allLabel: 'All Modes',
        value: filterValues.value.mode,
        options: [
            { value: 'flashcard', label: 'Flashcard' },
            { value: 'quiz', label: 'Quiz' },
        ],
    },
    {
        key: 'mastery_band',
        label: 'Mastery Level',
        allLabel: 'Any Mastery',
        value: filterValues.value.mastery_band,
        options: [
            { value: 'high', label: 'High (≥ 80%)' },
            { value: 'in_progress', label: 'In Progress (1–79%)' },
            { value: 'unstarted', label: 'Unstarted (0%)' },
            { value: 'has_lapsed', label: 'Has Lapsed Items' },
        ],
    },
]);

const sortConfig = computed(() => ({
    label: 'Sort Decks',
    value: sortBy.value,
    defaultValue: 'mastery_desc',
    options: [
        { value: 'mastery_desc', label: 'Highest Mastery First' },
        { value: 'mastery_asc', label: 'Lowest Mastery First' },
        { value: 'lapsed_desc', label: 'Most Lapsed First' },
        { value: 'entries_desc', label: 'Most Entries First' },
        { value: 'title_asc', label: 'Title: A → Z' },
    ],
}));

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

const formattedStudyTime = computed(() => {
    const totalSec = overview.value.total_study_seconds || 0;
    const hours = Math.floor(totalSec / 3600);
    const minutes = Math.floor((totalSec % 3600) / 60);

    if (hours > 0) return `${hours}h ${minutes}m`;
    if (minutes > 0) return `${minutes}m`;
    return `${totalSec}s`;
});

const activeDaysCount = computed(() =>
    (overview.value.heatmap || []).filter(d => d.entries_reviewed > 0).length
);

// 5-Axis Radar Metrics (0-100 scale)
const radarMetrics = computed(() => {
    const totalEntries = deckStats.value.reduce((acc, d) => acc + (d.entries_count || 0), 0);
    const masteredEntries = deckStats.value.reduce((acc, d) => acc + (d.mastery?.mastered || 0), 0);
    const touchedEntries = deckStats.value.reduce(
        (acc, d) => acc + ((d.entries_count || 0) - (d.mastery?.new || 0)),
        0
    );

    const masteryRate = totalEntries > 0 ? Math.round((masteredEntries / totalEntries) * 100) : 0;
    const coverageRate = totalEntries > 0 ? Math.round((touchedEntries / totalEntries) * 100) : 0;
    const accuracyRate = Math.round(overview.value.quiz_accuracy_percent || 0);
    const streakScore = Math.min(100, Math.round(((overview.value.current_streak || 0) / 14) * 100));
    const consistencyScore = Math.min(100, Math.round((activeDaysCount.value / 30) * 100));

    return [
        { label: 'Mastery', value: masteryRate, detail: `${masteredEntries}/${totalEntries} entries mastered` },
        { label: 'Accuracy', value: accuracyRate, detail: `${overview.value.total_quiz_correct}/${overview.value.total_quiz_answered} quiz correct` },
        { label: 'Coverage', value: coverageRate, detail: `${touchedEntries}/${totalEntries} entries studied` },
        { label: 'Streak', value: streakScore, detail: `${overview.value.current_streak} day streak (14d target)` },
        { label: 'Activity', value: consistencyScore, detail: `${activeDaysCount.value} active days logged` },
    ];
});

// Top 6 Decks for Comparative Horizontal Bar Chart
const topBarDecks = computed(() =>
    [...deckStats.value]
        .sort((a, b) => (b.mastery_percent ?? 0) - (a.mastery_percent ?? 0))
        .slice(0, 6)
);

// 53-week (365-day) calendar grid
const heatmapWeeks = computed(() => {
    const logMap = new Map();
    for (const item of overview.value.heatmap || []) {
        logMap.set(item.date, item);
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const start = new Date(today);
    start.setDate(today.getDate() - 364);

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

const getCellStyle = (day) => {
    if (!day.inRange) return { opacity: 0, pointerEvents: 'none' };
    const count = day.entries_reviewed;

    if (count === 0) return { background: 'var(--bg-subtle)', opacity: 0.65 };
    if (count < 10) return { background: 'var(--accent-primary)', opacity: 0.35 };
    if (count < 25) return { background: 'var(--accent-primary)', opacity: 0.6 };
    if (count < 50) return { background: 'var(--accent-primary)', opacity: 0.85 };
    return { background: 'var(--accent-primary)', opacity: 1 };
};

const filteredDecks = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    let list = deckStats.value.filter((d) => {
        if (filterValues.value.mode && d.mode !== filterValues.value.mode) return false;

        if (filterValues.value.mastery_band === 'high' && d.mastery_percent < 80) return false;
        if (filterValues.value.mastery_band === 'in_progress' && (d.mastery_percent === 0 || d.mastery_percent >= 80)) return false;
        if (filterValues.value.mastery_band === 'unstarted' && d.mastery_percent > 0) return false;
        if (filterValues.value.mastery_band === 'has_lapsed' && !(d.mastery?.lapsed > 0)) return false;

        if (q && !d.title.toLowerCase().includes(q)) return false;

        return true;
    });

    if (sortBy.value === 'mastery_desc') {
        list = [...list].sort((a, b) => (b.mastery_percent ?? 0) - (a.mastery_percent ?? 0));
    } else if (sortBy.value === 'mastery_asc') {
        list = [...list].sort((a, b) => (a.mastery_percent ?? 0) - (b.mastery_percent ?? 0));
    } else if (sortBy.value === 'lapsed_desc') {
        list = [...list].sort((a, b) => (b.mastery?.lapsed ?? 0) - (a.mastery?.lapsed ?? 0));
    } else if (sortBy.value === 'entries_desc') {
        list = [...list].sort((a, b) => (b.entries_count ?? 0) - (a.entries_count ?? 0));
    } else if (sortBy.value === 'title_asc') {
        list = [...list].sort((a, b) => a.title.localeCompare(b.title));
    }

    return list;
});

const paginatedDecks = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    return filteredDecks.value.slice(start, start + perPage.value);
});

watch([searchQuery, filterValues, sortBy, perPage], () => {
    currentPage.value = 1;
}, { deep: true });

const handleFilterUpdate = ({ key, value }) => {
    filterValues.value[key] = value;
};

const resetFilters = () => {
    searchQuery.value = '';
    filterValues.value = { mode: '', mastery_band: '' };
    sortBy.value = 'mastery_desc';
    currentPage.value = 1;
};

const pct = (part, total) => {
    if (!total || total <= 0) return 0;
    return Math.min(100, Math.round((part / total) * 100));
};

onMounted(fetchStatistics);
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto space-y-5 sm:space-y-6">
            <!-- Page Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-2xl font-bold flex items-center gap-2">
                        <BarChart3 class="w-5 h-5 sm:w-6 sm:h-6 shrink-0" /> Study Analytics &amp; Telemetry
                    </h1>
                    <p class="text-xs opacity-75 mt-1 leading-relaxed">
                        Track your daily consistency, quiz accuracy, and per-deck mastery progression ({{ overview.timezone }}).
                    </p>
                </div>

                <Link
                    :href="route('study.session')"
                    class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 min-h-[42px] rounded-lg text-xs font-semibold flex items-center gap-1.5 shrink-0"
                    style="background: var(--accent-primary); color: var(--accent-text);"
                >
                    <Play class="w-3.5 h-3.5 shrink-0" /> Start Study Session
                </Link>
            </div>

            <div v-if="loading" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div v-for="n in 4" :key="n" class="h-28 border rounded-lg animate-pulse" style="background: var(--bg-surface); border-color: var(--border-color);" />
            </div>

            <template v-else>
                <!-- KPI Summary Cards -->
                <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div class="p-3.5 sm:p-4 border rounded-lg space-y-1.5 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center justify-between gap-1 text-xs opacity-75">
                            <span class="truncate">Current Streak</span>
                            <Flame class="w-4 h-4 text-orange-500 shrink-0" />
                        </div>
                        <div class="text-xl sm:text-2xl font-extrabold">{{ overview.current_streak }} Days</div>
                        <div class="text-[11px] opacity-70 truncate">
                            Last: {{ overview.last_studied_date || 'Never' }}
                        </div>
                    </div>

                    <div class="p-3.5 sm:p-4 border rounded-lg space-y-1.5 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center justify-between gap-1 text-xs opacity-75">
                            <span class="truncate">Longest Streak</span>
                            <Trophy class="w-4 h-4 text-amber-500 shrink-0" />
                        </div>
                        <div class="text-xl sm:text-2xl font-extrabold">{{ overview.longest_streak }} Days</div>
                        <div class="text-[11px] opacity-70 truncate">
                            {{ activeDaysCount }} active days (1y)
                        </div>
                    </div>

                    <div class="p-3.5 sm:p-4 border rounded-lg space-y-1.5 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center justify-between gap-1 text-xs opacity-75">
                            <span class="truncate">Quiz Accuracy</span>
                            <Target class="w-4 h-4 text-emerald-500 shrink-0" />
                        </div>
                        <div class="text-xl sm:text-2xl font-extrabold">{{ overview.quiz_accuracy_percent }}%</div>
                        <div class="text-[11px] opacity-70 truncate">
                            {{ overview.total_quiz_correct }} / {{ overview.total_quiz_answered }} correct
                        </div>
                    </div>

                    <div class="p-3.5 sm:p-4 border rounded-lg space-y-1.5 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center justify-between gap-1 text-xs opacity-75">
                            <span class="truncate">Total Focus Time</span>
                            <Clock class="w-4 h-4 text-sky-500 shrink-0" />
                        </div>
                        <div class="text-xl sm:text-2xl font-extrabold">{{ formattedStudyTime }}</div>
                        <div class="text-[11px] opacity-70 truncate">
                            Flashcard &amp; quiz time
                        </div>
                    </div>
                </section>

                <!-- Daily Review Velocity (Dot Progression Chart) -->
                <section class="p-4 sm:p-5 border rounded-lg space-y-3 min-w-0 overflow-hidden" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center gap-2">
                        <TrendingUp class="w-4 h-4 opacity-75 shrink-0" />
                        <h2 class="text-sm font-bold">Daily Review Progression</h2>
                    </div>
                    <ActivityDotChart
                        :heatmap="overview.heatmap"
                        :days="dotChartDays"
                        @update:days="dotChartDays = $event"
                    />
                </section>

                <!-- Radar Chart & Top Decks Bar Chart -->
                <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="p-4 sm:p-5 border rounded-lg space-y-3 min-w-0 overflow-hidden" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center gap-2">
                            <Radar class="w-4 h-4 opacity-75 shrink-0" />
                            <h2 class="text-sm font-bold">Study Balance Radar</h2>
                        </div>
                        <MasteryRadarChart :metrics="radarMetrics" />
                    </div>

                    <div class="p-4 sm:p-5 border rounded-lg space-y-3 min-w-0 overflow-hidden" style="background: var(--bg-surface); border-color: var(--border-color);">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <BarChart3 class="w-4 h-4 opacity-75 shrink-0" />
                                <h2 class="text-sm font-bold truncate">Top Decks by Mastery</h2>
                            </div>
                            <span class="text-[11px] opacity-65 shrink-0">Top {{ topBarDecks.length }}</span>
                        </div>

                        <div v-if="topBarDecks.length === 0" class="py-10 text-center text-xs opacity-70">
                            No deck mastery data yet.
                        </div>
                        <DeckMasteryBarChart v-else :decks="topBarDecks" />
                    </div>
                </section>

                <!-- 365-Day Activity Heatmap -->
                <section class="p-4 sm:p-5 border rounded-lg space-y-3.5 sm:space-y-4 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 sm:gap-2">
                        <div class="flex items-center gap-2">
                            <Calendar class="w-4 h-4 opacity-75 shrink-0" />
                            <h2 class="text-sm font-bold">365-Day Study Activity</h2>
                        </div>

                        <div class="text-xs opacity-80 min-h-[1.25rem]">
                            <span v-if="hoveredDay">
                                <strong>{{ hoveredDay.date }}</strong>: {{ hoveredDay.entries_reviewed }} entries reviewed ·
                                {{ hoveredDay.sessions_completed }} sessions ({{ Math.round(hoveredDay.study_seconds / 60) }}m)
                            </span>
                            <span v-else class="opacity-65">Tap or hover any square to inspect daily telemetry</span>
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
                                    @click="hoveredDay = day"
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

                <!-- Per-Deck Mastery Breakdown -->
                <section class="p-4 sm:p-5 border rounded-lg space-y-4 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold flex items-center gap-2">
                                <Award class="w-4 h-4 opacity-75 shrink-0" /> Per-Deck Mastery Breakdown
                            </h2>
                            <p class="text-xs opacity-70 mt-0.5 leading-relaxed">
                                Distribution of Mastered, Learning, Lapsed, and New entries per deck.
                            </p>
                        </div>

                        <!-- Legend -->
                        <div class="flex flex-wrap gap-x-3 gap-y-1.5 text-xs opacity-80 shrink-0">
                            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0" /> Mastered</span>
                            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-500 shrink-0" /> Learning</span>
                            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0" /> Lapsed</span>
                            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-zinc-400 shrink-0" /> New</span>
                        </div>
                    </div>

                    <!-- Reusable Search & Filter Bar -->
                    <DataFilterBar
                        v-if="deckStats.length"
                        :search="searchQuery"
                        search-placeholder="Search decks by title..."
                        :filters="filterConfigs"
                        :sort="sortConfig"
                        :total-count="deckStats.length"
                        :filtered-count="filteredDecks.length"
                        @update:search="searchQuery = $event"
                        @update:filter="handleFilterUpdate"
                        @update:sort="sortBy = $event"
                        @reset="resetFilters"
                    />

                    <div v-if="deckStats.length === 0" class="p-8 border rounded-lg text-center space-y-2" style="border-color: var(--border-color);">
                        <Layers class="w-7 h-7 mx-auto opacity-50" />
                        <div class="text-sm font-semibold">No decks in this view</div>
                        <p class="text-xs opacity-70">Create or clone a deck to start tracking mastery progress.</p>
                    </div>

                    <div v-else-if="filteredDecks.length === 0" class="p-6 border rounded-lg text-center space-y-2.5" style="border-color: var(--border-color);">
                        <p class="text-sm opacity-75">No decks match your current search or filter criteria.</p>
                        <button type="button" @click="resetFilters" class="px-4 py-2 min-h-[40px] border rounded text-xs font-medium" style="border-color: var(--border-color);">
                            Clear Filters
                        </button>
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="item in paginatedDecks"
                            :key="item.deck_id"
                            class="p-3.5 sm:p-4 border rounded-lg space-y-2.5 min-w-0"
                            style="border-color: var(--border-color);"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <Link :href="route('decks.show', item.deck_id)" class="font-bold text-sm hover:underline break-words">
                                        {{ item.title }}
                                    </Link>
                                    <span class="block sm:inline sm:ml-2 text-[11px] uppercase opacity-65 mt-0.5 sm:mt-0">
                                        {{ item.mode }} · {{ item.entries_count }} entries
                                    </span>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                    <span class="text-xs font-bold text-emerald-500">
                                        {{ item.mastery_percent }}% Mastered
                                    </span>
                                    <Link
                                        :href="route('study.session', { decks: item.deck_id })"
                                        class="px-3 py-1.5 min-h-[36px] inline-flex items-center justify-center border rounded-md text-xs font-semibold hover:opacity-80"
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

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-x-3 gap-y-1 text-[11px] opacity-80">
                                <div>Mastered: <strong>{{ item.mastery.mastered }}</strong></div>
                                <div>Learning: <strong>{{ item.mastery.learning }}</strong></div>
                                <div>Lapsed: <strong>{{ item.mastery.lapsed }}</strong></div>
                                <div>New: <strong>{{ item.mastery.new }}</strong></div>
                            </div>
                        </div>
                    </div>

                    <!-- Reusable Pagination Bar -->
                    <PaginationBar
                        v-if="filteredDecks.length"
                        :current-page="currentPage"
                        :total-items="filteredDecks.length"
                        :per-page="perPage"
                        :per-page-options="[8, 16, 32]"
                        @update:current-page="currentPage = $event"
                        @update:per-page="perPage = $event"
                    />
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>