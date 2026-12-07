<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Flame, Trophy, Layers, Play, PlusCircle, Compass,
    BarChart3, CheckCircle2, Clock, Sparkles, ArrowRight, Search, X
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PopupPanel from '@/Components/PopupPanel.vue';

const props = defineProps({
    dashboardData: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const user = page.props.auth.user;

const dashboard = computed(() => ({
    streak: {
        current_streak: props.dashboardData?.streak?.current_streak ?? user.current_streak ?? 0,
        longest_streak: props.dashboardData?.streak?.longest_streak ?? user.longest_streak ?? 0,
        studied_today: props.dashboardData?.streak?.studied_today ?? false,
        entries_reviewed_today: props.dashboardData?.streak?.entries_reviewed_today ?? 0,
    },
    due_entries_count: props.dashboardData?.due_entries_count ?? 0,
    recent_decks: props.dashboardData?.recent_decks ?? [],
    recommended_decks: props.dashboardData?.recommended_decks ?? [],
}));

const quickSearch = ref('');
const previewDeck = ref(null);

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
        <div class="max-w-6xl mx-auto space-y-6">
            <!-- Top Welcome & Quick Actions -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold">
                        Welcome back, {{ user.name }}
                    </h1>
                    <p class="text-xs opacity-75 mt-1">
                        {{ dashboard.streak.studied_today
                            ? `Daily goal active: ${dashboard.streak.entries_reviewed_today} entries reviewed today.`
                            : 'Complete a study session today to extend your streak.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('editor.create')"
                        class="px-3.5 py-2 border rounded text-xs font-semibold flex items-center gap-1.5"
                        style="border-color: var(--border-color); background: var(--bg-surface);"
                    >
                        <PlusCircle class="w-3.5 h-3.5" /> New Deck
                    </Link>

                    <Link
                        :href="route('study.session', { due_only: dashboard.due_entries_count > 0 ? 1 : 0 })"
                        class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Play class="w-3.5 h-3.5" />
                        {{ dashboard.due_entries_count > 0
                            ? `Review Due (${dashboard.due_entries_count})`
                            : 'Start Study Session' }}
                    </Link>
                </div>
            </div>

            <!-- Unverified Tier 1 Notice -->
            <div
                v-if="!user.email_verified_at"
                class="p-4 border rounded-lg flex flex-wrap items-center justify-between gap-3 text-xs"
                style="background: var(--bg-surface); border-color: var(--accent-primary);"
            >
                <div>
                    <strong>Tier 1 Account (Unverified Email):</strong> You can author private decks and study locally. Verify your email to unlock public publishing, cloning, voting, and comments.
                </div>
                <Link :href="route('profile.edit')" class="underline font-bold shrink-0">
                    Verify Email &rarr;
                </Link>
            </div>

            <!-- KPI Strip -->
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 border rounded-lg space-y-1.5" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between text-xs opacity-75">
                        <span>Current Streak</span>
                        <Flame class="w-4 h-4 text-orange-500" />
                    </div>
                    <div class="text-2xl font-extrabold">{{ dashboard.streak.current_streak }} Days</div>
                    <div class="text-[11px] flex items-center gap-1" :class="dashboard.streak.studied_today ? 'text-emerald-500' : 'opacity-70'">
                        <CheckCircle2 v-if="dashboard.streak.studied_today" class="w-3.5 h-3.5" />
                        <Clock v-else class="w-3.5 h-3.5" />
                        <span>{{ dashboard.streak.studied_today ? 'Studied today' : 'Pending today' }}</span>
                    </div>
                </div>

                <div class="p-4 border rounded-lg space-y-1.5" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between text-xs opacity-75">
                        <span>Longest Streak</span>
                        <Trophy class="w-4 h-4 text-amber-500" />
                    </div>
                    <div class="text-2xl font-extrabold">{{ dashboard.streak.longest_streak }} Days</div>
                    <div class="text-[11px] opacity-70">Personal consistency record</div>
                </div>

                <div class="p-4 border rounded-lg space-y-1.5" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between text-xs opacity-75">
                        <span>Due Flashcards</span>
                        <Layers class="w-4 h-4 text-sky-500" />
                    </div>
                    <div class="text-2xl font-extrabold">{{ dashboard.due_entries_count }}</div>
                    <div class="text-[11px]">
                        <Link :href="route('study.session', { due_only: 1 })" class="underline opacity-80 hover:opacity-100">
                            Launch SM-2 queue &rarr;
                        </Link>
                    </div>
                </div>

                <div class="p-4 border rounded-lg space-y-1.5" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between text-xs opacity-75">
                        <span>Reviewed Today</span>
                        <BarChart3 class="w-4 h-4 text-emerald-500" />
                    </div>
                    <div class="text-2xl font-extrabold">{{ dashboard.streak.entries_reviewed_today }}</div>
                    <div class="text-[11px]">
                        <Link :href="route('statistics.index')" class="underline opacity-80 hover:opacity-100">
                            View 365-day heatmap &rarr;
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Recent Personal Decks -->
            <section class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-bold uppercase tracking-wider opacity-75">Recent Personal Decks</h2>

                    <div class="flex items-center gap-3">
                        <div v-if="dashboard.recent_decks.length > 0" class="relative w-48 sm:w-56">
                            <Search class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 opacity-50 pointer-events-none" />
                            <input
                                v-model="quickSearch"
                                type="text"
                                placeholder="Quick filter recent..."
                                class="w-full pl-8 pr-7 py-1 border rounded text-xs"
                                style="background: var(--bg-surface); border-color: var(--border-color);"
                            />
                            <button
                                v-if="quickSearch"
                                type="button"
                                @click="quickSearch = ''"
                                class="absolute right-2 top-1/2 -translate-y-1/2 opacity-60 hover:opacity-100"
                            >
                                <X class="w-3 h-3" />
                            </button>
                        </div>

                        <Link :href="route('decks.index')" class="text-xs font-semibold underline flex items-center gap-1 shrink-0">
                            All Library Decks <ArrowRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                </div>

                <div v-if="dashboard.recent_decks.length === 0" class="p-8 border rounded-lg text-center space-y-2" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <Layers class="w-7 h-7 mx-auto opacity-50" />
                    <div class="text-sm font-semibold">Your deck library is empty</div>
                    <p class="text-xs opacity-70">Create your first Flashcard or Quiz deck, or clone one from Explore.</p>
                    <div class="pt-2 flex justify-center gap-2">
                        <Link :href="route('editor.create')" class="px-3.5 py-1.5 rounded text-xs font-semibold" style="background: var(--accent-primary); color: var(--accent-text);">
                            Create Deck
                        </Link>
                        <Link :href="route('explore.index')" class="px-3.5 py-1.5 border rounded text-xs font-semibold" style="border-color: var(--border-color);">
                            Browse Explore
                        </Link>
                    </div>
                </div>

                <div v-else-if="filteredRecentDecks.length === 0" class="p-6 border rounded-lg text-center text-xs opacity-75" style="background: var(--bg-surface); border-color: var(--border-color);">
                    No recent decks match "{{ quickSearch }}".
                </div>

                <div v-else class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div
                        v-for="deck in filteredRecentDecks"
                        :key="deck.id"
                        class="p-4 border rounded-lg flex flex-col justify-between gap-3"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-[11px] uppercase opacity-70">
                                <span>{{ deck.mode }} · {{ deck.visibility }}</span>
                                <span v-if="deck.folder" class="truncate max-w-[110px]">{{ deck.folder.name }}</span>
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
                                class="font-semibold underline flex items-center gap-1"
                            >
                                <Play class="w-3 h-3" /> Study
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Recommended Community Decks -->
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold uppercase tracking-wider opacity-75 flex items-center gap-1.5">
                        <Sparkles class="w-3.5 h-3.5" /> Recommended From Community
                    </h2>
                    <Link :href="route('explore.index')" class="text-xs font-semibold underline flex items-center gap-1">
                        Explore Marketplace <Compass class="w-3.5 h-3.5" />
                    </Link>
                </div>

                <div v-if="dashboard.recommended_decks.length === 0" class="p-6 border rounded-lg text-center text-xs opacity-70" style="background: var(--bg-surface); border-color: var(--border-color);">
                    No community recommendations available right now.
                </div>

                <div v-else class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div
                        v-for="deck in dashboard.recommended_decks.slice(0, 4)"
                        :key="'rec-' + deck.id"
                        class="p-4 border rounded-lg flex flex-col justify-between gap-3"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="space-y-1">
                            <div class="text-[11px] uppercase opacity-70">
                                {{ deck.mode }} · {{ deck.category || 'General' }}
                            </div>
                            <Link :href="route('explore.show', deck.id)" class="font-bold text-sm hover:underline line-clamp-1 block">
                                {{ deck.title }}
                            </Link>
                            <p class="text-xs opacity-70 line-clamp-2">
                                {{ deck.description || 'Shared by community.' }}
                            </p>
                        </div>

                        <div class="pt-2 border-t flex items-center justify-between text-xs" style="border-color: var(--border-color);">
                            <span class="opacity-70 truncate">@{{ deck.user?.username || deck.user?.name || 'student' }}</span>
                            <button type="button" @click="previewDeck = deck" class="font-semibold underline">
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
                    class="px-3.5 py-2 border rounded text-xs font-medium"
                    style="border-color: var(--border-color); background: var(--bg-surface);"
                >
                    Close
                </button>
                <Link
                    v-if="previewDeck"
                    :href="route('explore.show', previewDeck.id)"
                    class="px-4 py-2 rounded text-xs font-semibold"
                    style="background: var(--accent-primary); color: var(--accent-text);"
                >
                    Open Full Deck &rarr;
                </Link>
            </template>
        </PopupPanel>
    </AuthenticatedLayout>
</template>