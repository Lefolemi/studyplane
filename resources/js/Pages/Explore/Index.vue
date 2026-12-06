<script setup>
import { ref, onMounted, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Search, Compass, ThumbsUp, ThumbsDown, Copy,
    Layers, Sparkles, Filter, Eye, CheckCircle2
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    initialQuery: { type: String, default: '' },
    initialCategory: { type: String, default: '' },
    initialMode: { type: String, default: '' },
});

const page = usePage();
const user = page.props.auth?.user;

const search = ref(props.initialQuery);
const category = ref(props.initialCategory);
const mode = ref(props.initialMode);
const sort = ref('popular');

const decks = ref([]);
const recommended = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(true);
const cloningId = ref(null);
const toastMessage = ref('');

const showToast = (msg) => {
    toastMessage.value = msg;
    setTimeout(() => {
        if (toastMessage.value === msg) toastMessage.value = '';
    }, 3500);
};

const fetchDecks = async (pageNum = 1) => {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/v1/explore', {
            params: {
                q: search.value || undefined,
                search: search.value || undefined,
                category: category.value || undefined,
                mode: mode.value || undefined,
                sort: sort.value || undefined,
                page: pageNum,
            },
        });

        if (Array.isArray(data)) {
            decks.value = data;
            pagination.value = { current_page: 1, last_page: 1, total: data.length };
        } else if (Array.isArray(data.data)) {
            decks.value = data.data;
            pagination.value = {
                current_page: data.current_page ?? 1,
                last_page: data.last_page ?? 1,
                total: data.total ?? data.data.length,
            };
        } else if (data.decks) {
            const list = Array.isArray(data.decks) ? data.decks : data.decks.data || [];
            decks.value = list;
            pagination.value = {
                current_page: data.decks.current_page ?? 1,
                last_page: data.decks.last_page ?? 1,
                total: data.decks.total ?? list.length,
            };
        }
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

const applyFilters = () => {
    fetchDecks(1);
};

const cloneDeck = async (deck) => {
    if (!user?.is_verified) {
        showToast('Verify your email (Tier 2) to clone community decks.');
        return;
    }
    if (cloningId.value) return;

    cloningId.value = deck.id;
    try {
        const { data } = await axios.post(`/api/v1/explore/${deck.id}/clone`);
        deck.saves_count = (deck.saves_count || 0) + 1;
        const clonedId = data.deck?.id || data.id;
        showToast(`Cloned "${deck.title}" to your library!`);
        if (clonedId) {
            router.visit(route('decks.show', clonedId));
        }
    } catch (err) {
        showToast(err.response?.data?.message || 'Unable to clone deck.');
    } finally {
        cloningId.value = null;
    }
};

watch(() => props.initialQuery, (val) => {
    search.value = val;
    fetchDecks(1);
});

onMounted(() => {
    fetchDecks(1);
    fetchRecommended();
});
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto space-y-6">
            <!-- Header & Search Controls -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold flex items-center gap-2">
                        <Compass class="w-6 h-6" /> Community Marketplace
                    </h1>
                    <p class="text-xs opacity-75 mt-1">
                        Browse, preview, vote on, and clone public Flashcard and Quiz decks shared by verified students.
                    </p>
                </div>

                <div v-if="toastMessage" class="px-3 py-2 rounded border text-xs font-semibold flex items-center gap-2" style="background: var(--bg-surface); border-color: var(--accent-primary);">
                    <CheckCircle2 class="w-4 h-4 shrink-0" />
                    <span>{{ toastMessage }}</span>
                </div>
            </div>

            <!-- Filter Bar -->
            <form @submit.prevent="applyFilters" class="p-4 border rounded-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3" style="background: var(--bg-surface); border-color: var(--border-color);">
                <div class="relative lg:col-span-2">
                    <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 opacity-60" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search by title, topic, or tag..."
                        class="w-full pl-9 pr-3 py-2 text-sm rounded border"
                        style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                    />
                </div>

                <input
                    v-model="category"
                    type="text"
                    placeholder="Category (e.g. CS, Biology)"
                    class="px-3 py-2 text-sm rounded border"
                    style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                />

                <select
                    v-model="mode"
                    class="px-3 py-2 text-sm rounded border"
                    style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                >
                    <option value="">All Modes</option>
                    <option value="flashcard">Flashcards</option>
                    <option value="quiz">Quizzes</option>
                </select>

                <div class="flex gap-2">
                    <select
                        v-model="sort"
                        class="flex-1 px-3 py-2 text-sm rounded border"
                        style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                    >
                        <option value="popular">Most Popular</option>
                        <option value="newest">Newest</option>
                        <option value="top_rated">Top Rated</option>
                    </select>
                    <button
                        type="submit"
                        class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Filter class="w-3.5 h-3.5" /> Filter
                    </button>
                </div>
            </form>

            <!-- Recommended Strip -->
            <section v-if="recommended.length > 0 && !search && !category && !mode" class="space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider opacity-75 flex items-center gap-1.5">
                    <Sparkles class="w-3.5 h-3.5" /> Recommended For You
                </h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div
                        v-for="deck in recommended.slice(0, 3)"
                        :key="'rec-' + deck.id"
                        class="p-4 border rounded-lg flex flex-col justify-between gap-3"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div>
                            <div class="text-[11px] uppercase opacity-70">{{ deck.mode }} · {{ deck.category || 'General' }}</div>
                            <Link :href="route('explore.show', deck.id)" class="font-bold text-base hover:underline line-clamp-1 mt-0.5">
                                {{ deck.title }}
                            </Link>
                            <p class="text-xs opacity-75 line-clamp-2 mt-1">{{ deck.description || 'No description provided.' }}</p>
                        </div>
                        <div class="flex items-center justify-between text-xs pt-2 border-t" style="border-color: var(--border-color);">
                            <span class="opacity-75">{{ deck.entries_count ?? 0 }} items · @{{ deck.user?.username || 'author' }}</span>
                            <Link :href="route('explore.show', deck.id)" class="font-semibold underline">Preview</Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Main Public Decks Grid -->
            <section class="space-y-3">
                <div class="flex items-center justify-between text-xs opacity-75">
                    <span>Showing {{ decks.length }} of {{ pagination.total }} public decks</span>
                </div>

                <div v-if="loading" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div v-for="n in 6" :key="n" class="h-44 border rounded-lg animate-pulse" style="background: var(--bg-surface); border-color: var(--border-color);" />
                </div>

                <div v-else-if="decks.length === 0" class="p-10 border rounded-lg text-center space-y-2" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <Layers class="w-8 h-8 mx-auto opacity-50" />
                    <div class="font-semibold text-sm">No matching public decks found</div>
                    <p class="text-xs opacity-70">Try clearing your search filters or check back later.</p>
                </div>

                <div v-else class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <article
                        v-for="deck in decks"
                        :key="deck.id"
                        class="p-4 border rounded-lg flex flex-col justify-between gap-4 transition"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2 text-[11px] uppercase opacity-75">
                                <span>{{ deck.mode }} · {{ deck.category || 'General' }}</span>
                                <span>{{ deck.entries_count ?? 0 }} cards</span>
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
                            <div class="flex items-center justify-between text-xs opacity-75">
                                <span class="truncate">by @{{ deck.user?.username || deck.user?.name || 'student' }}</span>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="flex items-center gap-1"><ThumbsUp class="w-3.5 h-3.5" /> {{ deck.likes_count ?? 0 }}</span>
                                    <span class="flex items-center gap-1"><ThumbsDown class="w-3.5 h-3.5" /> {{ deck.dislikes_count ?? 0 }}</span>
                                    <span class="flex items-center gap-1"><Copy class="w-3.5 h-3.5" /> {{ deck.saves_count ?? 0 }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <Link
                                    :href="route('explore.show', deck.id)"
                                    class="flex-1 py-2 px-3 border rounded text-xs font-semibold text-center flex items-center justify-center gap-1.5"
                                    style="border-color: var(--border-color);"
                                >
                                    <Eye class="w-3.5 h-3.5" /> Preview
                                </Link>

                                <button
                                    type="button"
                                    @click="cloneDeck(deck)"
                                    :disabled="cloningId === deck.id"
                                    class="flex-1 py-2 px-3 rounded text-xs font-semibold flex items-center justify-center gap-1.5 disabled:opacity-50"
                                    style="background: var(--accent-primary); color: var(--accent-text);"
                                >
                                    <Copy class="w-3.5 h-3.5" />
                                    {{ cloningId === deck.id ? 'Cloning...' : 'Clone' }}
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Pagination -->
                <div v-if="pagination.last_page > 1" class="flex justify-center gap-2 pt-4">
                    <button
                        v-for="p in pagination.last_page"
                        :key="p"
                        @click="fetchDecks(p)"
                        class="px-3 py-1.5 border rounded text-xs font-semibold"
                        :style="p === pagination.current_page ? 'background: var(--accent-primary); color: var(--accent-text);' : 'border-color: var(--border-color);'"
                    >
                        {{ p }}
                    </button>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>