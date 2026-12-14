<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PopupPanel from '@/Components/PopupPanel.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import SearchableSelectList from '@/Components/SearchableSelectList.vue';
import {
    Radio, Plus, Copy, Check, ExternalLink, Users, CheckCircle2,
    Eye, EyeOff, Sparkles
} from 'lucide-vue-next';

const sessions = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 15 });
const loading = ref(true);

// Create Modal State
const showCreateModal = ref(false);
const availableDecks = ref([]);
const loadingDecks = ref(false);
const creating = ref(false);
const formErrors = ref({});
const copiedCode = ref(null);

const form = ref({
    title: '',
    deck_ids: [],
    pacing: 'self_paced',
    show_answers_after: false,
    max_attempts_per_user: 1,
    expires_at: '',
});

const deckFilterConfigs = [
    {
        key: 'mode',
        label: 'Deck Mode',
        allLabel: 'All Modes',
        options: [
            { value: 'quiz', label: 'Quiz' },
            { value: 'flashcard', label: 'Flashcard' },
        ],
    },
    {
        key: 'visibility',
        label: 'Visibility',
        allLabel: 'Private & Public',
        options: [
            { value: 'private', label: 'Private' },
            { value: 'public', label: 'Public' },
        ],
    },
];

const deckSortConfig = {
    label: 'Sort Decks',
    defaultValue: 'recent',
    options: [
        { value: 'recent', label: 'Recently Updated' },
        { value: 'title_asc', label: 'Title: A → Z' },
        { value: 'entries_desc', label: 'Most Items' },
    ],
    comparators: {
        recent: (a, b) => new Date(b.updated_at || 0) - new Date(a.updated_at || 0),
        title_asc: (a, b) => String(a.title || '').localeCompare(String(b.title || '')),
        entries_desc: (a, b) => (b.entries_count || 0) - (a.entries_count || 0),
    },
};

const fetchHostedSessions = async (page = 1) => {
    loading.value = true;
    try {
        const { data } = await window.axios.get('/api/v1/hosted-sessions', { params: { page } });
        sessions.value = data.data || [];
        pagination.value = {
            current_page: data.current_page || 1,
            last_page: data.last_page || 1,
            total: data.total || 0,
            per_page: data.per_page || 15,
        };
    } catch (e) {
        console.error('Failed to load hosted sessions', e);
    } finally {
        loading.value = false;
    }
};

const openCreateModal = async () => {
    formErrors.value = {};
    form.value = {
        title: '',
        deck_ids: [],
        pacing: 'self_paced',
        show_answers_after: false,
        max_attempts_per_user: 1,
        expires_at: '',
    };
    showCreateModal.value = true;

    loadingDecks.value = true;
    try {
        const { data } = await window.axios.get('/decks', {
            headers: { Accept: 'application/json' },
            params: { picker: 1 },
        });
        const list = Array.isArray(data) ? data : (data.decks || data.data || []);
        // Exclude drafts (must be private or public with >= 1 entry)
        availableDecks.value = list.filter(d => d.visibility !== 'draft' && (d.entries_count ?? 1) > 0);
    } catch (e) {
        console.error('Failed to load decks', e);
    } finally {
        loadingDecks.value = false;
    }
};

const handleDeckSelect = ({ item, selected, selectedIds }) => {
    if (selected && !form.value.title && selectedIds.length === 1) {
        form.value.title = `${item.title} — Class Session`;
    }
};

const submitCreate = async () => {
    creating.value = true;
    formErrors.value = {};
    try {
        const payload = {
            ...form.value,
            expires_at: form.value.expires_at || null,
        };
        const { data } = await window.axios.post('/api/v1/hosted-sessions', payload);
        showCreateModal.value = false;
        router.visit(route('host.show', data.hosted_session.id));
    } catch (e) {
        if (e.response?.status === 422) {
            formErrors.value = e.response.data.errors || {};
        }
    } finally {
        creating.value = false;
    }
};

const copyJoinInfo = async (code) => {
    await navigator.clipboard.writeText(code);
    copiedCode.value = code;
    setTimeout(() => { copiedCode.value = null; }, 2000);
};

const statusBadgeClass = (status) => {
    if (status === 'active') return 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30';
    if (status === 'lobby') return 'bg-amber-500/15 text-amber-500 border-amber-500/30';
    return 'bg-slate-500/15 text-slate-400 border-slate-500/30';
};

onMounted(() => fetchHostedSessions());
</script>

<template>
    <Head title="Hosted Sessions" />

    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto px-3 sm:px-6 py-4 sm:py-8 space-y-5 sm:space-y-6">
            <!-- Header -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5">
                        <Radio class="w-5 h-5 sm:w-6 sm:h-6 text-[var(--accent-primary)] shrink-0" />
                        <h1 class="text-xl sm:text-2xl font-bold text-[var(--text-primary)]">Hosted Sessions</h1>
                    </div>
                    <p class="text-xs sm:text-sm text-[var(--text-secondary)] mt-1 leading-relaxed">
                        Launch private quiz or flashcard rooms with a 6-character join code, live leaderboard, and CSV gradebook.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:flex sm:items-center gap-2.5 sm:gap-3 w-full lg:w-auto shrink-0">
                    <Link
                        :href="route('study.join')"
                        class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 min-h-[42px] rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-sm font-medium text-[var(--text-primary)] hover:border-[var(--accent-primary)] transition"
                    >
                        <ExternalLink class="w-4 h-4 shrink-0" />
                        Join with Code
                    </Link>
                    <button
                        type="button"
                        @click="openCreateModal"
                        class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 min-h-[42px] rounded-xl bg-[var(--accent-primary)] text-white text-sm font-semibold shadow-sm hover:opacity-95 transition"
                    >
                        <Plus class="w-4 h-4 shrink-0" />
                        Host New Session
                    </button>
                </div>
            </div>

            <!-- Loading Skeleton -->
            <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                <div v-for="i in 4" :key="i" class="h-44 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] animate-pulse" />
            </div>

            <!-- Empty State -->
            <div
                v-else-if="sessions.length === 0"
                class="rounded-2xl border border-dashed border-[var(--border-subtle)] bg-[var(--bg-surface)] p-8 sm:p-12 text-center space-y-3"
            >
                <div class="w-12 h-12 rounded-2xl bg-[var(--accent-primary)]/10 text-[var(--accent-primary)] flex items-center justify-center mx-auto">
                    <Radio class="w-6 h-6" />
                </div>
                <h2 class="text-base sm:text-lg font-semibold text-[var(--text-primary)]">No hosted sessions yet</h2>
                <p class="text-xs sm:text-sm text-[var(--text-secondary)] max-w-md mx-auto leading-relaxed">
                    Host any private or public quiz or flashcard deck. Students join using a 6-character code without needing public marketplace access.
                </p>
                <div class="pt-2">
                    <button
                        type="button"
                        @click="openCreateModal"
                        class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 min-h-[42px] rounded-xl bg-[var(--accent-primary)] text-white text-sm font-semibold"
                    >
                        <Plus class="w-4 h-4 shrink-0" />
                        Create Your First Room
                    </button>
                </div>
            </div>

            <!-- Sessions Grid -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                <div
                    v-for="item in sessions"
                    :key="item.id"
                    class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 sm:p-5 flex flex-col justify-between gap-4 hover:border-[var(--accent-primary)]/50 transition min-w-0"
                >
                    <div class="space-y-3 min-w-0">
                        <div class="flex items-start justify-between gap-2.5 sm:gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                                    <span
                                        class="px-2 sm:px-2.5 py-0.5 text-[11px] sm:text-xs font-semibold uppercase tracking-wide rounded-full border"
                                        :class="statusBadgeClass(item.status)"
                                    >
                                        {{ item.status }}
                                    </span>
                                    <span class="px-2 sm:px-2.5 py-0.5 text-[11px] sm:text-xs font-medium rounded-full bg-[var(--bg-primary)] text-[var(--text-secondary)] border border-[var(--border-subtle)] capitalize">
                                        {{ item.mode }} · {{ item.pacing === 'live' ? 'Live Lobby' : 'Self-Paced' }}
                                    </span>
                                </div>
                                <h3 class="text-base font-bold text-[var(--text-primary)] mt-2 line-clamp-1">
                                    {{ item.title }}
                                </h3>
                            </div>

                            <!-- Join Code Pill -->
                            <button
                                type="button"
                                @click="copyJoinInfo(item.join_code)"
                                title="Copy join code"
                                class="shrink-0 inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 min-h-[38px] rounded-xl bg-[var(--bg-primary)] border border-[var(--border-subtle)] hover:border-[var(--accent-primary)] transition"
                            >
                                <span class="font-mono text-xs sm:text-sm font-bold tracking-widest text-[var(--accent-primary)]">
                                    {{ item.join_code }}
                                </span>
                                <Check v-if="copiedCode === item.join_code" class="w-3.5 h-3.5 text-emerald-500 shrink-0" />
                                <Copy v-else class="w-3.5 h-3.5 text-[var(--text-secondary)] shrink-0" />
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-[var(--text-secondary)]">
                            <span class="inline-flex items-center gap-1.5">
                                <Users class="w-3.5 h-3.5 shrink-0" />
                                {{ item.participants_count ?? 0 }} joined
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <CheckCircle2 class="w-3.5 h-3.5 text-emerald-500 shrink-0" />
                                {{ item.completed_count ?? 0 }} completed
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <Eye v-if="item.show_answers_after" class="w-3.5 h-3.5 text-emerald-500 shrink-0" />
                                <EyeOff v-else class="w-3.5 h-3.5 shrink-0" />
                                {{ item.show_answers_after ? 'Answers Shown' : 'Answers Hidden' }}
                            </span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs text-[var(--text-secondary)]">
                            Created {{ new Date(item.created_at).toLocaleDateString() }}
                        </span>
                        <Link
                            :href="route('host.show', item.id)"
                            class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-[var(--accent-primary)] hover:underline py-1"
                        >
                            Open Room & Leaderboard
                            <ExternalLink class="w-3.5 h-3.5 shrink-0" />
                        </Link>
                    </div>
                </div>
            </div>

            <PaginationBar
                v-if="pagination.last_page > 1"
                :current-page="pagination.current_page"
                :total-items="pagination.total"
                :per-page="pagination.per_page"
                :show-per-page="false"
                @update:current-page="fetchHostedSessions"
            />
        </div>

        <!-- Create Hosted Session Modal -->
        <PopupPanel
            :show="showCreateModal"
            title="Host a Private / Live Session"
            @update:show="showCreateModal = $event"
        >
            <form @submit.prevent="submitCreate" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                        Session Title
                    </label>
                    <input
                        v-model="form.title"
                        type="text"
                        required
                        placeholder="e.g., Week 4 Biology Quiz — Section B"
                        class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] px-3.5 py-2.5 min-h-[42px] text-sm text-[var(--text-primary)] focus:border-[var(--accent-primary)] focus:outline-none"
                    />
                    <p v-if="formErrors.title" class="text-xs text-red-500 mt-1">{{ formErrors.title[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                        Select Deck(s) (Same Mode)
                    </label>

                    <SearchableSelectList
                        v-model="form.deck_ids"
                        :items="availableDecks"
                        :loading="loadingDecks"
                        :search-keys="['title', 'tags', 'category']"
                        search-placeholder="Search decks by title, tag, or category..."
                        :filter-configs="deckFilterConfigs"
                        :sort-config="deckSortConfig"
                        lock-same-key="mode"
                        empty-text="You have no active private or public decks yet. Save a deck as Private or Public in the Editor first."
                        @select="handleDeckSelect"
                    >
                        <template #item="{ item }">
                            <div class="font-medium truncate">{{ item.title }}</div>
                            <div v-if="item.folder?.name" class="text-[11px] opacity-65 truncate">
                                Folder: {{ item.folder.name }}
                            </div>
                        </template>
                        <template #badge="{ item }">
                            <span class="text-[11px] sm:text-xs uppercase font-semibold px-2 py-0.5 rounded bg-[var(--bg-surface)]">
                                {{ item.mode }} · {{ item.entries_count }}
                            </span>
                        </template>
                    </SearchableSelectList>

                    <p v-if="formErrors.deck_ids" class="text-xs text-red-500 mt-1">{{ formErrors.deck_ids[0] }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                            Room Pacing
                        </label>
                        <select
                            v-model="form.pacing"
                            class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] px-3 py-2.5 min-h-[42px] text-sm text-[var(--text-primary)]"
                        >
                            <option value="self_paced">Self-Paced (Join & Start Immediately)</option>
                            <option value="live">Live Lobby (Wait for Host Start)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                            Max Attempts / Student
                        </label>
                        <input
                            v-model.number="form.max_attempts_per_user"
                            type="number"
                            min="1"
                            max="10"
                            class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] px-3 py-2.5 min-h-[42px] text-sm text-[var(--text-primary)]"
                        />
                    </div>
                </div>

                <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] cursor-pointer">
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-[var(--text-primary)]">Reveal Answer Key After Submission</div>
                        <div class="text-xs text-[var(--text-secondary)] leading-relaxed">
                            Keep off during live exams so early finishers cannot share answers.
                        </div>
                    </div>
                    <input
                        v-model="form.show_answers_after"
                        type="checkbox"
                        class="w-4 h-4 shrink-0 rounded border-[var(--border-subtle)] text-[var(--accent-primary)] focus:ring-[var(--accent-primary)]"
                    />
                </label>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="showCreateModal = false"
                        class="w-full sm:w-auto justify-center px-4 py-2.5 min-h-[42px] rounded-xl border border-[var(--border-subtle)] text-sm font-medium text-[var(--text-secondary)]"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="creating || form.deck_ids.length === 0"
                        class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 min-h-[42px] rounded-xl bg-[var(--accent-primary)] text-white text-sm font-semibold disabled:opacity-50"
                    >
                        <Sparkles class="w-4 h-4 shrink-0" />
                        {{ creating ? 'Creating...' : 'Generate Join Code' }}
                    </button>
                </div>
            </form>
        </PopupPanel>
    </AuthenticatedLayout>
</template>