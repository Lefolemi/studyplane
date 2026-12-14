<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Flame, Trophy, Layers, Play, PlusCircle, Compass,
    BarChart3, CheckCircle2, Clock, Sparkles, ArrowRight,
    Search, X, Target, TrendingUp, Award, FolderKanban
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PopupPanel from '@/Components/PopupPanel.vue';
import ActivityDotChart from '@/Components/Charts/ActivityDotChart.vue';

const props = defineProps({
    dashboardData: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const dashboard = computed(() => ({
    streak: {
        current_streak: props.dashboardData?.streak?.current_streak ?? user.value?.current_streak ?? 0,
        longest_streak: props.dashboardData?.streak?.longest_streak ?? user.value?.longest_streak ?? 0,
        studied_today: props.dashboardData?.streak?.studied_today ?? false,
        entries_reviewed_today: props.dashboardData?.streak?.entries_reviewed_today ?? 0,
        daily_goal: props.dashboardData?.streak?.daily_goal ?? 20,
    },
    summary: {
        total_decks: props.dashboardData?.summary?.total_decks ?? 0,
        total_entries: props.dashboardData?.summary?.total_entries ?? 0,
        total_study_seconds: props.dashboardData?.summary?.total_study_seconds ?? 0,
        active_days_30: props.dashboardData?.summary?.active_days_30 ?? 0,
        quiz_accuracy_percent: props.dashboardData?.summary?.quiz_accuracy_percent ?? 0,
        total_quiz_correct: props.dashboardData?.summary?.total_quiz_correct ?? 0,
        total_quiz_answered: props.dashboardData?.summary?.total_quiz_answered ?? 0,
        mastery: {
            mastered: props.dashboardData?.summary?.mastery?.mastered ?? 0,
            learning: props.dashboardData?.summary?.mastery?.learning ?? 0,
            lapsed: props.dashboardData?.summary?.mastery?.lapsed ?? 0,
            new: props.dashboardData?.summary?.mastery?.new ?? 0,
        },
    },
    recent_logs: props.dashboardData?.recent_logs ?? [],
    due_entries_count: props.dashboardData?.due_entries_count ?? 0,
    recent_decks: props.dashboardData?.recent_decks ?? [],
    recommended_decks: props.dashboardData?.recommended_decks ?? [],
}));

const chartDays = ref(14);
const quickSearch = ref('');
const previewDeck = ref(null);

const dailyGoalPercent = computed(() => {
    const goal = Math.max(1, dashboard.value.streak.daily_goal);
    return Math.min(100, Math.round((dashboard.value.streak.entries_reviewed_today / goal) * 100));
});

const formattedFocusTime = computed(() => {
    const totalSec = dashboard.value.summary.total_study_seconds || 0;
    const hours = Math.floor(totalSec / 3600);
    const minutes = Math.floor((totalSec % 3600) / 60);
    if (hours > 0) return `${hours}h ${minutes}m`;
    if (minutes > 0) return `${minutes}m`;
    return `${totalSec}s`;
});

const masteryPercent = computed(() => {
    const total = dashboard.value.summary.total_entries;
    if (!total) return 0;
    return Math.round((dashboard.value.summary.mastery.mastered / total) * 100);
});

const pct = (part, total) => {
    if (!total || total <= 0) return 0;
    return Math.min(100, Math.round((part / total) * 100));
};

const filteredRecentDecks = computed(() => {
    const q = quickSearch.value.trim().toLowerCase();
    if (!q) return dashboard.value.recent_decks.slice(0, 4);

    return dashboard.value.recent_decks
        .filter(d =>
            [d.title, d.description, d.mode, d.folder?.name]
                .filter(Boolean)
                .join(' ')
                .toLowerCase()
                .includes(q)
        )
        .slice(0, 4);
});
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto px-3 sm:px-6 py-4 sm:py-6 space-y-5 sm:space-y-6">
            <!-- Hero Command Header Banner -->
            <header
                class="p-4 sm:p-6 border rounded-xl relative overflow-hidden"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 sm:gap-5">
                    <div class="space-y-2 max-w-2xl min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold uppercase tracking-wider opacity-75">
                            <span
                                class="px-2.5 py-0.5 rounded-full border inline-flex items-center gap-1"
                                style="border-color: var(--border-color); background: var(--bg-primary);"
                            >
                                <Sparkles class="w-3 h-3" /> Command Center
                            </span>
                            <span>{{ dashboard.summary.total_decks }} Decks · {{ dashboard.summary.total_entries }} Entries</span>
                        </div>

                        <h1 class="text-xl sm:text-3xl font-extrabold tracking-tight break-words">
                            Welcome back, {{ user?.name }}
                        </h1>

                        <p class="text-xs sm:text-sm opacity-80 leading-relaxed">
                            {{ dashboard.due_entries_count > 0
                                ? `You have ${dashboard.due_entries_count} spaced-repetition cards due for review right now.`
                                : dashboard.streak.studied_today
                                    ? `All due cards cleared! You've reviewed ${dashboard.streak.entries_reviewed_today} entries today.`
                                    : 'Your due queue is clear. Start a practice session or build a new deck.' }}
                        </p>
                    </div>

                    <!-- Primary Action Cluster (Full-width on mobile for easy thumb taps) -->
                    <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5 shrink-0 w-full lg:w-auto">
                        <Link
                            :href="route('editor.create')"
                            class="w-full sm:w-auto justify-center px-4 py-2.5 min-h-[42px] border rounded-lg text-xs font-semibold flex items-center gap-1.5 hover:opacity-85 transition"
                            style="border-color: var(--border-color); background: var(--bg-primary);"
                        >
                            <PlusCircle class="w-4 h-4 shrink-0" /> Create Deck
                        </Link>

                        <Link
                            :href="route('study.session', { due_only: dashboard.due_entries_count > 0 ? 1 : 0 })"
                            class="w-full sm:w-auto justify-center px-4 py-2.5 min-h-[42px] rounded-lg text-xs font-semibold flex items-center gap-1.5 hover:opacity-90 transition shadow-sm"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            <Play class="w-4 h-4 shrink-0" />
                            {{ dashboard.due_entries_count > 0
                                ? `Review Due (${dashboard.due_entries_count})`
                                : 'Start Study Session' }}
                        </Link>
                    </div>
                </div>

                <!-- Daily Goal Progress Strip -->
                <div class="mt-4 sm:mt-5 pt-3.5 sm:pt-4 border-t flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3" style="border-color: var(--border-color);">
                    <div class="flex items-center gap-2 text-xs">
                        <CheckCircle2 v-if="dailyGoalPercent >= 100" class="w-4 h-4 text-emerald-500 shrink-0" />
                        <Clock v-else class="w-4 h-4 opacity-70 shrink-0" />
                        <span>
                            Today's Review Goal:
                            <strong>{{ dashboard.streak.entries_reviewed_today }} / {{ dashboard.streak.daily_goal }}</strong> entries
                            ({{ dailyGoalPercent }}%)
                        </span>
                    </div>

                    <div class="w-full sm:w-64 h-2 rounded-full overflow-hidden" style="background: var(--bg-subtle, rgba(148,163,184,0.2));">
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :style="{
                                width: `${dailyGoalPercent}%`,
                                background: dailyGoalPercent >= 100 ? '#10b981' : 'var(--accent-primary)',
                            }"
                        />
                    </div>
                </div>
            </header>

            <!-- Unverified Tier 1 Notice -->
            <div
                v-if="user && !user.email_verified_at && !user.is_verified"
                class="p-3.5 sm:p-4 border rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs"
                style="background: var(--bg-surface); border-color: var(--accent-primary);"
            >
                <div class="leading-relaxed">
                    <strong>Tier 1 Account (Unverified Email):</strong> You can author private decks and study locally. Verify your email to unlock public publishing, cloning, voting, and comments.
                </div>
                <Link :href="route('profile.edit')" class="underline font-bold shrink-0 self-start sm:self-center py-1">
                    Verify Email &rarr;
                </Link>
            </div>

            <!-- 5-Card Executive KPI Strip -->
            <section class="grid grid-cols-2 lg:grid-cols-5 gap-2.5 sm:gap-4">
                <div class="p-3.5 sm:p-4 border rounded-lg space-y-1 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between gap-1 text-xs opacity-75">
                        <span class="truncate">Current Streak</span>
                        <Flame class="w-4 h-4 text-orange-500 shrink-0" />
                    </div>
                    <div class="text-xl sm:text-2xl font-extrabold">{{ dashboard.streak.current_streak }}d</div>
                    <div class="text-[11px] opacity-70 truncate">
                        Best: {{ dashboard.streak.longest_streak }} days
                    </div>
                </div>

                <div class="p-3.5 sm:p-4 border rounded-lg space-y-1 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between gap-1 text-xs opacity-75">
                        <span class="truncate">Due Queue</span>
                        <Layers class="w-4 h-4 text-sky-500 shrink-0" />
                    </div>
                    <div class="text-xl sm:text-2xl font-extrabold">{{ dashboard.due_entries_count }}</div>
                    <div class="text-[11px]">
                        <Link :href="route('study.session', { due_only: 1 })" class="underline opacity-80 hover:opacity-100">
                            Review now &rarr;
                        </Link>
                    </div>
                </div>

                <div class="p-3.5 sm:p-4 border rounded-lg space-y-1 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between gap-1 text-xs opacity-75">
                        <span class="truncate">Library Mastery</span>
                        <Award class="w-4 h-4 text-emerald-500 shrink-0" />
                    </div>
                    <div class="text-xl sm:text-2xl font-extrabold">{{ masteryPercent }}%</div>
                    <div class="text-[11px] opacity-70 truncate">
                        {{ dashboard.summary.mastery.mastered }} / {{ dashboard.summary.total_entries }} mastered
                    </div>
                </div>

                <div class="p-3.5 sm:p-4 border rounded-lg space-y-1 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between gap-1 text-xs opacity-75">
                        <span class="truncate">Quiz Accuracy</span>
                        <Target class="w-4 h-4 text-violet-500 shrink-0" />
                    </div>
                    <div class="text-xl sm:text-2xl font-extrabold">{{ dashboard.summary.quiz_accuracy_percent }}%</div>
                    <div class="text-[11px] opacity-70 truncate">
                        {{ dashboard.summary.total_quiz_correct }}/{{ dashboard.summary.total_quiz_answered }} correct
                    </div>
                </div>

                <div class="col-span-2 lg:col-span-1 p-3.5 sm:p-4 border rounded-lg space-y-1 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between gap-1 text-xs opacity-75">
                        <span class="truncate">Total Focus</span>
                        <Trophy class="w-4 h-4 text-amber-500 shrink-0" />
                    </div>
                    <div class="text-xl sm:text-2xl font-extrabold">{{ formattedFocusTime }}</div>
                    <div class="text-[11px]">
                        <Link :href="route('statistics.index')" class="underline opacity-80 hover:opacity-100">
                            Full analytics &rarr;
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Visual Telemetry Row: 14-Day Activity Chart + Library Mastery Snapshot -->
            <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <!-- 14-Day Velocity Chart (2 columns) -->
                <div class="lg:col-span-2 min-w-0 overflow-hidden p-4 sm:p-5 border rounded-lg space-y-3" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <TrendingUp class="w-4 h-4 opacity-75 shrink-0" />
                            <h2 class="text-sm font-bold">14-Day Review Velocity</h2>
                        </div>
                        <Link :href="route('statistics.index')" class="text-xs font-semibold underline flex items-center gap-1">
                            365-Day Analytics <BarChart3 class="w-3.5 h-3.5" />
                        </Link>
                    </div>

                    <ActivityDotChart
                        :heatmap="dashboard.recent_logs"
                        :days="chartDays"
                        @update:days="chartDays = $event"
                    />
                </div>

                <!-- Library Mastery Snapshot & Quick Shortcuts (1 column) -->
                <div class="min-w-0 p-4 sm:p-5 border rounded-lg flex flex-col justify-between gap-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold flex items-center gap-2">
                                <Award class="w-4 h-4 opacity-75 shrink-0" /> Library Mastery
                            </h2>
                            <span class="text-xs font-extrabold text-emerald-500">{{ masteryPercent }}%</span>
                        </div>

                        <!-- Stacked Progress Bar -->
                        <div class="w-full h-3 rounded-full overflow-hidden flex" style="background: var(--bg-subtle, rgba(148,163,184,0.2));">
                            <div
                                class="bg-emerald-500 h-full transition-all"
                                :style="{ width: `${pct(dashboard.summary.mastery.mastered, dashboard.summary.total_entries)}%` }"
                                :title="`Mastered: ${dashboard.summary.mastery.mastered}`"
                            />
                            <div
                                class="bg-sky-500 h-full transition-all"
                                :style="{ width: `${pct(dashboard.summary.mastery.learning, dashboard.summary.total_entries)}%` }"
                                :title="`Learning: ${dashboard.summary.mastery.learning}`"
                            />
                            <div
                                class="bg-amber-500 h-full transition-all"
                                :style="{ width: `${pct(dashboard.summary.mastery.lapsed, dashboard.summary.total_entries)}%` }"
                                :title="`Lapsed: ${dashboard.summary.mastery.lapsed}`"
                            />
                        </div>

                        <!-- 4-State Breakdown -->
                        <div class="grid grid-cols-2 gap-2 pt-1 text-xs">
                            <div class="p-2 rounded border flex items-center justify-between gap-1" style="border-color: var(--border-color);">
                                <span class="flex items-center gap-1.5 opacity-80 truncate">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" /> Mastered
                                </span>
                                <strong>{{ dashboard.summary.mastery.mastered }}</strong>
                            </div>
                            <div class="p-2 rounded border flex items-center justify-between gap-1" style="border-color: var(--border-color);">
                                <span class="flex items-center gap-1.5 opacity-80 truncate">
                                    <span class="w-2 h-2 rounded-full bg-sky-500 shrink-0" /> Learning
                                </span>
                                <strong>{{ dashboard.summary.mastery.learning }}</strong>
                            </div>
                            <div class="p-2 rounded border flex items-center justify-between gap-1" style="border-color: var(--border-color);">
                                <span class="flex items-center gap-1.5 opacity-80 truncate">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0" /> Lapsed
                                </span>
                                <strong>{{ dashboard.summary.mastery.lapsed }}</strong>
                            </div>
                            <div class="p-2 rounded border flex items-center justify-between gap-1" style="border-color: var(--border-color);">
                                <span class="flex items-center gap-1.5 opacity-80 truncate">
                                    <span class="w-2 h-2 rounded-full bg-zinc-400 shrink-0" /> New
                                </span>
                                <strong>{{ dashboard.summary.mastery.new }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Jump Links -->
                    <div class="pt-3 border-t grid grid-cols-2 gap-2 text-xs" style="border-color: var(--border-color);">
                        <Link
                            :href="route('decks.index')"
                            class="px-3 py-2.5 min-h-[40px] border rounded font-semibold flex items-center justify-center gap-1.5 hover:opacity-80"
                            style="border-color: var(--border-color);"
                        >
                            <FolderKanban class="w-3.5 h-3.5 shrink-0" /> My Library
                        </Link>
                        <Link
                            :href="route('explore.index')"
                            class="px-3 py-2.5 min-h-[40px] border rounded font-semibold flex items-center justify-center gap-1.5 hover:opacity-80"
                            style="border-color: var(--border-color);"
                        >
                            <Compass class="w-3.5 h-3.5 shrink-0" /> Explore
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Recent Personal Decks -->
            <section class="space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold uppercase tracking-wider opacity-75">Recent Personal Decks</h2>
                        <Link :href="route('decks.index')" class="sm:hidden text-xs font-semibold underline flex items-center gap-1 shrink-0">
                            All Decks <ArrowRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>

                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <div v-if="dashboard.recent_decks.length > 0" class="relative w-full sm:w-56">
                            <Search class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 opacity-50 pointer-events-none" />
                            <input
                                v-model="quickSearch"
                                type="text"
                                placeholder="Quick filter recent..."
                                class="w-full pl-8 pr-8 py-2 sm:py-1.5 min-h-[38px] sm:min-h-0 border rounded text-xs"
                                style="background: var(--bg-surface); border-color: var(--border-color);"
                            />
                            <button
                                v-if="quickSearch"
                                type="button"
                                @click="quickSearch = ''"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 opacity-60 hover:opacity-100 p-1"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <Link :href="route('decks.index')" class="hidden sm:flex text-xs font-semibold underline items-center gap-1 shrink-0">
                            All Library Decks <ArrowRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                </div>

                <div v-if="dashboard.recent_decks.length === 0" class="p-6 sm:p-8 border rounded-lg text-center space-y-2" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <Layers class="w-7 h-7 mx-auto opacity-50" />
                    <div class="text-sm font-semibold">Your deck library is empty</div>
                    <p class="text-xs opacity-70">Create your first Flashcard or Quiz deck, or clone one from Explore.</p>
                    <div class="pt-2 flex flex-col sm:flex-row justify-center gap-2">
                        <Link :href="route('editor.create')" class="px-4 py-2.5 rounded text-xs font-semibold" style="background: var(--accent-primary); color: var(--accent-text);">
                            Create Deck
                        </Link>
                        <Link :href="route('explore.index')" class="px-4 py-2.5 border rounded text-xs font-semibold" style="border-color: var(--border-color);">
                            Browse Explore
                        </Link>
                    </div>
                </div>

                <div v-else-if="filteredRecentDecks.length === 0" class="p-6 border rounded-lg text-center text-xs opacity-75" style="background: var(--bg-surface); border-color: var(--border-color);">
                    No recent decks match "{{ quickSearch }}".
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div
                        v-for="deck in filteredRecentDecks"
                        :key="deck.id"
                        class="p-4 border rounded-lg flex flex-col justify-between gap-3 min-w-0"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2 text-[11px] uppercase opacity-70">
                                <span class="shrink-0">{{ deck.mode }} · {{ deck.visibility }}</span>
                                <span v-if="deck.folder" class="truncate max-w-[120px]">{{ deck.folder.name }}</span>
                            </div>
                            <Link :href="route('decks.show', deck.id)" class="font-bold text-sm hover:underline line-clamp-1 block">
                                {{ deck.title }}
                            </Link>
                            <p class="text-xs opacity-70 line-clamp-2">
                                {{ deck.description || 'No description provided.' }}
                            </p>
                        </div>

                        <div class="pt-2 border-t flex items-center justify-between text-xs" style="border-color: var(--border-color);">
                            <span class="opacity-70">{{ deck.entries_count ?? 0 }} items</span>
                            <Link
                                :href="route('study.session', { decks: deck.id })"
                                class="font-semibold underline flex items-center gap-1 py-1"
                            >
                                <Play class="w-3 h-3" /> Study
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Recommended Community Decks -->
            <section class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold uppercase tracking-wider opacity-75 flex items-center gap-1.5">
                        <Sparkles class="w-3.5 h-3.5 shrink-0" /> Recommended From Community
                    </h2>
                    <Link :href="route('explore.index')" class="text-xs font-semibold underline flex items-center gap-1 shrink-0">
                        Explore <Compass class="w-3.5 h-3.5" />
                    </Link>
                </div>

                <div v-if="dashboard.recommended_decks.length === 0" class="p-6 border rounded-lg text-center text-xs opacity-70" style="background: var(--bg-surface); border-color: var(--border-color);">
                    No community recommendations available right now.
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div
                        v-for="deck in dashboard.recommended_decks.slice(0, 4)"
                        :key="'rec-' + deck.id"
                        class="p-4 border rounded-lg flex flex-col justify-between gap-3 min-w-0"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="space-y-1">
                            <div class="text-[11px] uppercase opacity-70 truncate">
                                {{ deck.mode }} · {{ deck.category || 'General' }}
                            </div>
                            <Link :href="route('explore.show', deck.id)" class="font-bold text-sm hover:underline line-clamp-1 block">
                                {{ deck.title }}
                            </Link>
                            <p class="text-xs opacity-70 line-clamp-2">
                                {{ deck.description || 'Shared by community.' }}
                            </p>
                        </div>

                        <div class="pt-2 border-t flex items-center justify-between gap-2 text-xs" style="border-color: var(--border-color);">
                            <span class="opacity-70 truncate">@{{ deck.user?.username || deck.user?.name || 'student' }}</span>
                            <button type="button" @click="previewDeck = deck" class="font-semibold underline shrink-0 py-1">
                                Quick Info
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Centered Community Deck Quick Preview Popup -->
        <PopupPanel
            :show="Boolean(previewDeck)"
            :title="previewDeck?.title || 'Deck Overview'"
            :subtitle="previewDeck ? `${previewDeck.mode.toUpperCase()} · ${previewDeck.category || 'General'} · ${previewDeck.entries_count ?? 0} entries` : ''"
            max-width-class="max-w-md"
            @update:show="!$event && (previewDeck = null)"
        >
            <div v-if="previewDeck" class="space-y-3 text-xs">
                <p class="leading-relaxed opacity-85">
                    {{ previewDeck.description || 'No description provided by the author.' }}
                </p>
                <div class="opacity-70">
                    Author: <strong>@{{ previewDeck.user?.username || previewDeck.user?.name || 'student' }}</strong>
                </div>
            </div>

            <template #footer>
                <button
                    type="button"
                    @click="previewDeck = null"
                    class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 border rounded text-xs font-medium text-center"
                    style="border-color: var(--border-color); background: var(--bg-surface);"
                >
                    Close
                </button>
                <Link
                    v-if="previewDeck"
                    :href="route('explore.show', previewDeck.id)"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 rounded text-xs font-semibold text-center"
                    style="background: var(--accent-primary); color: var(--accent-text);"
                >
                    Open Full Deck &rarr;
                </Link>
            </template>
        </PopupPanel>
    </AuthenticatedLayout>
</template>