<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Compass, ThumbsUp, ThumbsDown, Copy,
    Layers, Sparkles, Eye, CheckCircle2
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataFilterBar from '@/Components/DataFilterBar.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

const props = defineProps({
    initialQuery: { type: String, default: '' },
    initialCategory: { type: String, default: '' },
    initialMode: { type: String, default: '' },
    categories: {
        type: Array,
        default: () => [
            'computer_science',
            'mathematics',
            'biology',
            'chemistry',
            'physics',
            'history',
            'languages',
            'medicine',
            'law',
            'economics',
            'general',
        ],
    },
});

const page = usePage();
const user = page.props.auth?.user;

// Search, Filter & Pagination State
const searchQuery = ref(props.initialQuery);
const filterValues = ref({
    category: props.initialCategory,
    mode: props.initialMode,
});
const sortBy = ref('popular');
const currentPage = ref(1);
const perPage = ref(12);

const decks = ref([]);
const recommended = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(true);
const toastMessage = ref('');

// Clone Confirmation Modal State
const deckToClone = ref(null);
const cloning = ref(false);

const formatCategoryLabel = (slug) =>
    String(slug)
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());

const categoryOptions = computed(() => {
    const merged = new Set([
        ...props.categories,
        ...decks.value.map((d) => d.category).filter(Boolean),
    ]);
    return Array.from(merged).map((cat) => ({
        value: cat,
        label: formatCategoryLabel(cat),
    }));
});

const filterConfigs = computed(() => [
    {
        key: 'category',
        label: 'Category',
        allLabel: 'All Categories',
        value: filterValues.value.category,
        options: categoryOptions.value,
    },
    {
        key: 'mode',
        label: 'Study Mode',
        allLabel: 'All Modes',
        value: filterValues.value.mode,
        options: [
            { value: 'flashcard', label: 'Flashcards' },
            { value: 'quiz', label: 'Quizzes' },
        ],
    },
]);

const sortConfig = computed(() => ({
    label: 'Sort By',
    value: sortBy.value,
    defaultValue: 'popular',
    options: [
        { value: 'popular', label: 'Most Popular' },
        { value: 'newest', label: 'Newest First' },
        { value: 'top_rated', label: 'Top Rated' },
    ],
}));

const showToast = (msg) => {
    toastMessage.value = msg;
    setTimeout(() => {
        if (toastMessage.value === msg) toastMessage.value = '';
    }, 3500);
};

const fetchDecks = async (pageNum = currentPage.value) => {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/v1/explore', {
            params: {
                q: searchQuery.value.trim() || undefined,
                search: searchQuery.value.trim() || undefined,
                category: filterValues.value.category || undefined,
                mode: filterValues.value.mode || undefined,
                sort: sortBy.value || undefined,
                page: pageNum,
                per_page: perPage.value,
            },
        });

        if (Array.isArray(data)) {
            decks.value = data;
            pagination.value = { current_page: 1, last_page: 1, total: data.length };
        } else if (Array.isArray(data.data)) {
            decks.value = data.data;
            pagination.value = {
                current_page: data.current_page ?? pageNum,
                last_page: data.last_page ?? 1,
                total: data.total ?? data.data.length,
            };
        } else if (data.decks) {
            const list = Array.isArray(data.decks) ? data.decks : data.decks.data || [];
            decks.value = list;
            pagination.value = {
                current_page: data.decks.current_page ?? pageNum,
                last_page: data.decks.last_page ?? 1,
                total: data.decks.total ?? list.length,
            };
        }
        currentPage.value = pagination.value.current_page;
    } finally {
        loading.value = false;
    }
};

const fetchRecommended = async () => {
    if (!user) return;
    try {
        const { data } = await axios.get('/api/v1/explore/recommended');
        recommended.value = Array.isArray(data) ? data : (data.data || data.decks || []);
    } catch {
        // Optional strip; fail silently
    }
};

const handleFilterUpdate = ({ key, value }) => {
    filterValues.value[key] = value;
};

const resetFilters = () => {
    searchQuery.value = '';
    filterValues.value = { category: '', mode: '' };
    sortBy.value = 'popular';
    currentPage.value = 1;
};

const promptCloneDeck = (deck) => {
    if (!user?.is_verified && !user?.email_verified_at) {
        showToast('Verify your email (Tier 2) to clone community decks.');
        return;
    }
    deckToClone.value = deck;
};

const confirmCloneDeck = async () => {
    if (!deckToClone.value || cloning.value) return;
    const target = deckToClone.value;
    cloning.value = true;

    try {
        const { data } = await axios.post(`/api/v1/explore/${target.id}/clone`);
        target.saves_count = (target.saves_count || 0) + 1;
        const clonedId = data.deck?.id || data.id;
        deckToClone.value = null;
        showToast(`Cloned "${target.title}" to your library!`);
        if (clonedId) {
            router.visit(route('decks.show', clonedId));
        }
    } catch (err) {
        showToast(err.response?.data?.message || 'Unable to clone deck.');
    } finally {
        cloning.value = false;
    }
};

watch([searchQuery, filterValues, sortBy, perPage], () => {
    currentPage.value = 1;
    fetchDecks(1);
}, { deep: true });

watch(currentPage, (newPage, oldPage) => {
    if (newPage !== oldPage && newPage !== pagination.value.current_page) {
        fetchDecks(newPage);
    }
});

watch(() => props.initialQuery, (val) => {
    searchQuery.value = val;
});

onMounted(() => {
    fetchDecks(1);
    fetchRecommended();
});
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto px-3 sm:px-6 py-4 sm:py-6 space-y-5 sm:space-y-6">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-2xl font-bold flex items-center gap-2">
                        <Compass class="w-5 h-5 sm:w-6 sm:h-6 shrink-0" /> Community Marketplace
                    </h1>
                    <p class="text-xs opacity-75 mt-1 leading-relaxed">
                        Browse, preview, vote on, and clone public Flashcard and Quiz decks shared by verified students.
                    </p>
                </div>

                <div
                    v-if="toastMessage"
                    class="w-full md:w-auto px-3.5 py-2.5 rounded-lg border text-xs font-semibold flex items-center gap-2"
                    style="background: var(--bg-surface); border-color: var(--accent-primary);"
                >
                    <CheckCircle2 class="w-4 h-4 shrink-0" />
                    <span class="break-words">{{ toastMessage }}</span>
                </div>
            </div>

            <!-- Reusable Search & Centered Filter/Sort Modal Bar -->
            <DataFilterBar
                :search="searchQuery"
                search-placeholder="Search public decks by title, topic, or #tag..."
                :filters="filterConfigs"
                :sort="sortConfig"
                :total-count="pagination.total"
                :filtered-count="decks.length"
                @update:search="searchQuery = $event"
                @update:filter="handleFilterUpdate"
                @update:sort="sortBy = $event"
                @reset="resetFilters"
            />

            <!-- Recommended Strip -->
            <section
                v-if="recommended.length > 0 && !searchQuery && !filterValues.category && !filterValues.mode"
                class="space-y-3"
            >
                <h2 class="text-xs font-bold uppercase tracking-wider opacity-75 flex items-center gap-1.5">
                    <Sparkles class="w-3.5 h-3.5 shrink-0" /> Recommended For You
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    <div
                        v-for="deck in recommended.slice(0, 3)"
                        :key="'rec-' + deck.id"
                        class="p-4 border rounded-lg flex flex-col justify-between gap-3 min-w-0"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="min-w-0">
                            <div class="text-[11px] uppercase opacity-70 truncate">
                                {{ deck.mode }} · {{ formatCategoryLabel(deck.category || 'general') }}
                            </div>
                            <Link :href="route('explore.show', deck.id)" class="font-bold text-base hover:underline line-clamp-1 mt-0.5 block">
                                {{ deck.title }}
                            </Link>
                            <p class="text-xs opacity-75 line-clamp-2 mt-1">{{ deck.description || 'No description provided.' }}</p>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs pt-2 border-t" style="border-color: var(--border-color);">
                            <div class="flex items-center gap-1.5 min-w-0 opacity-75">
                                <UserAvatar :user="deck.user" size="xs" />
                                <span class="truncate">{{ deck.entries_count ?? 0 }} items · @{{ deck.user?.username || 'author' }}</span>
                            </div>
                            <Link :href="route('explore.show', deck.id)" class="font-semibold underline shrink-0 py-1">Preview</Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Main Public Decks Grid -->
            <section class="space-y-4">
                <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    <div v-for="n in 6" :key="n" class="h-44 border rounded-lg animate-pulse" style="background: var(--bg-surface); border-color: var(--border-color);" />
                </div>

                <div v-else-if="decks.length === 0" class="p-8 sm:p-10 border rounded-lg text-center space-y-3" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <Layers class="w-8 h-8 mx-auto opacity-50" />
                    <div class="font-semibold text-sm">No matching public decks found</div>
                    <p class="text-xs opacity-70">Try clearing your search or filter criteria.</p>
                    <button
                        v-if="searchQuery || filterValues.category || filterValues.mode"
                        type="button"
                        @click="resetFilters"
                        class="px-4 py-2 min-h-[40px] border rounded text-xs font-medium"
                        style="border-color: var(--border-color);"
                    >
                        Clear Filters
                    </button>
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    <article
                        v-for="deck in decks"
                        :key="deck.id"
                        class="p-4 border rounded-lg flex flex-col justify-between gap-4 transition min-w-0"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="space-y-2 min-w-0">
                            <div class="flex items-center justify-between gap-2 text-[11px] uppercase opacity-75">
                                <span class="truncate">{{ deck.mode }} · {{ formatCategoryLabel(deck.category || 'general') }}</span>
                                <span class="shrink-0">{{ deck.entries_count ?? 0 }} cards</span>
                            </div>

                            <Link :href="route('explore.show', deck.id)" class="block font-bold text-base hover:underline line-clamp-1">
                                {{ deck.title }}
                            </Link>

                            <p class="text-xs opacity-80 line-clamp-2 min-h-[2rem]">
                                {{ deck.description || 'No description provided.' }}
                            </p>

                            <div v-if="deck.tags?.length" class="flex flex-wrap gap-1 pt-1">
                                <span
                                    v-for="tag in deck.tags.slice(0, 4)"
                                    :key="tag"
                                    class="px-2 py-0.5 text-[10px] rounded border opacity-75"
                                    style="border-color: var(--border-color);"
                                >
                                    #{{ tag }}
                                </span>
                            </div>
                        </div>

                        <div class="space-y-3 pt-3 border-t" style="border-color: var(--border-color);">
                            <div class="flex items-center justify-between gap-2 text-xs opacity-75">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <UserAvatar :user="deck.user" size="xs" />
                                    <span class="truncate">@{{ deck.user?.username || deck.user?.name || 'student' }}</span>
                                </div>
                                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                                    <span class="flex items-center gap-1"><ThumbsUp class="w-3.5 h-3.5" /> {{ deck.likes_count ?? 0 }}</span>
                                    <span class="flex items-center gap-1"><ThumbsDown class="w-3.5 h-3.5" /> {{ deck.dislikes_count ?? 0 }}</span>
                                    <span class="flex items-center gap-1"><Copy class="w-3.5 h-3.5" /> {{ deck.saves_count ?? 0 }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <Link
                                    :href="route('explore.show', deck.id)"
                                    class="flex-1 py-2.5 sm:py-2 px-3 min-h-[40px] border rounded text-xs font-semibold text-center flex items-center justify-center gap-1.5"
                                    style="border-color: var(--border-color);"
                                >
                                    <Eye class="w-3.5 h-3.5 shrink-0" /> Preview
                                </Link>

                                <button
                                    type="button"
                                    @click="promptCloneDeck(deck)"
                                    class="flex-1 py-2.5 sm:py-2 px-3 min-h-[40px] rounded text-xs font-semibold flex items-center justify-center gap-1.5"
                                    style="background: var(--accent-primary); color: var(--accent-text);"
                                >
                                    <Copy class="w-3.5 h-3.5 shrink-0" /> Clone
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Reusable Pagination Bar -->
                <PaginationBar
                    v-if="!loading && pagination.total > 0"
                    :current-page="currentPage"
                    :total-items="pagination.total"
                    :per-page="perPage"
                    :per-page-options="[12, 24, 48]"
                    @update:current-page="currentPage = $event"
                    @update:per-page="perPage = $event"
                />
            </section>
        </div>

        <!-- Centered Clone Confirmation Modal -->
        <ConfirmModal
            :show="Boolean(deckToClone)"
            title="Clone Community Deck"
            :message="`Clone &quot;${deckToClone?.title}&quot; (${deckToClone?.entries_count ?? 0} entries) into your personal library? You will receive an independent editable copy.`"
            confirm-label="Clone to Library"
            :danger="false"
            :processing="cloning"
            @update:show="!$event && !cloning && (deckToClone = null)"
            @confirm="confirmCloneDeck"
        />
    </AuthenticatedLayout>
</template>