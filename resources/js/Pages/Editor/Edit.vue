<script setup>
import { ref, computed, watch } from 'vue';
import { useForm, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BulkImportModal from './Partials/BulkImportModal.vue';
import DataFilterBar from '@/Components/DataFilterBar.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { Plus, Upload, Pencil, Trash2, Lock, ArrowUp, ArrowDown, Eye } from 'lucide-vue-next';

const props = defineProps({
    deck: Object,
    folders: Array,
    categories: Array,
    canPublishPublic: Boolean,
});

const tagInput = ref('');
const showBulkModal = ref(false);

// Search, Filter & Pagination State
const searchQuery = ref('');
const filterValues = ref({
    entry_type: '',
    extra: '',
});
const sortBy = ref('order_asc');
const currentPage = ref(1);
const perPage = ref(10);

// Centered Delete Confirmation Modal State
const entryToDelete = ref(null);
const deletingEntry = ref(false);

const filterConfigs = computed(() => {
    const list = [];
    if (props.deck.mode === 'quiz') {
        list.push({
            key: 'entry_type',
            label: 'Question Type',
            allLabel: 'All Question Types',
            value: filterValues.value.entry_type,
            options: [
                { value: 'mcq', label: 'Multiple Choice (MCQ)' },
                { value: 'multi_select', label: 'Multi-Select' },
                { value: 'true_false', label: 'True / False' },
                { value: 'short_answer', label: 'Short Answer' },
            ],
        });
    }
    list.push({
        key: 'extra',
        label: 'Attributes',
        allLabel: 'All Entries',
        value: filterValues.value.extra,
        options: props.deck.mode === 'quiz'
            ? [
                { value: 'has_explanation', label: 'Has Explanation' },
                { value: 'no_explanation', label: 'Missing Explanation' },
                { value: 'has_timer', label: 'Timed Question' },
            ]
            : [
                { value: 'has_explanation', label: 'Has Hint / Explanation' },
                { value: 'no_explanation', label: 'No Hint / Explanation' },
            ],
    });
    return list;
});

const sortConfig = computed(() => ({
    label: 'Sort Order',
    value: sortBy.value,
    defaultValue: 'order_asc',
    options: [
        { value: 'order_asc', label: 'Deck Order: 1 → N' },
        { value: 'order_desc', label: 'Deck Order: N → 1' },
        { value: 'prompt_asc', label: 'Prompt: A → Z' },
        { value: 'prompt_desc', label: 'Prompt: Z → A' },
    ],
}));

const isDefaultOrder = computed(() =>
    searchQuery.value.trim() === '' &&
    filterValues.value.entry_type === '' &&
    filterValues.value.extra === '' &&
    sortBy.value === 'order_asc'
);

const indexedEntries = computed(() =>
    (props.deck.entries || []).map((entry, idx) => ({
        ...entry,
        _originalIndex: idx,
    }))
);

const filteredEntries = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    let result = indexedEntries.value.filter((entry) => {
        if (filterValues.value.entry_type && entry.entry_type !== filterValues.value.entry_type) {
            return false;
        }
        if (filterValues.value.extra === 'has_explanation' && !entry.explanation) return false;
        if (filterValues.value.extra === 'no_explanation' && entry.explanation) return false;
        if (filterValues.value.extra === 'has_timer' && !entry.time_limit_seconds) return false;

        if (q) {
            const haystack = [
                entry.prompt,
                entry.back_content,
                entry.explanation,
                ...(Array.isArray(entry.options) ? entry.options : []),
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            if (!haystack.includes(q)) return false;
        }
        return true;
    });

    if (sortBy.value === 'order_desc') {
        result = [...result].reverse();
    } else if (sortBy.value === 'prompt_asc') {
        result = [...result].sort((a, b) => a.prompt.localeCompare(b.prompt));
    } else if (sortBy.value === 'prompt_desc') {
        result = [...result].sort((a, b) => b.prompt.localeCompare(a.prompt));
    }

    return result;
});

const paginatedEntries = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    return filteredEntries.value.slice(start, start + perPage.value);
});

watch([searchQuery, filterValues, sortBy, perPage], () => {
    currentPage.value = 1;
}, { deep: true });

const handleFilterUpdate = ({ key, value }) => {
    filterValues.value[key] = value;
};

const resetFilters = () => {
    searchQuery.value = '';
    filterValues.value = { entry_type: '', extra: '' };
    sortBy.value = 'order_asc';
    currentPage.value = 1;
};

// Deck Metadata Form
const form = useForm({
    title: props.deck.title ?? '',
    description: props.deck.description ?? '',
    category: props.deck.category ?? 'computer_science',
    folder_id: props.deck.folder_id ?? '',
    tags: props.deck.tags ?? [],
    visibility: props.deck.visibility ?? 'draft',
});

const addTag = () => {
    const t = tagInput.value.trim().toLowerCase();
    if (t.length >= 2 && !form.tags.includes(t) && form.tags.length < 8) {
        form.tags.push(t);
    }
    tagInput.value = '';
};

const saveSettings = (targetVisibility = null) => {
    if (targetVisibility) {
        form.visibility = targetVisibility;
    }
    form.put(route('editor.update', props.deck.id), { preserveScroll: true });
};

const moveEntry = (originalIdx, direction) => {
    if (!isDefaultOrder.value) return;
    const target = originalIdx + direction;
    if (target < 0 || target >= props.deck.entries.length) return;
    const ids = props.deck.entries.map(e => e.id);
    const [moved] = ids.splice(originalIdx, 1);
    ids.splice(target, 0, moved);
    router.patch(route('editor.entries.reorder', props.deck.id), { ordered_ids: ids }, { preserveScroll: true });
};

const confirmDeleteEntry = () => {
    if (!entryToDelete.value || deletingEntry.value) return;
    deletingEntry.value = true;
    router.delete(route('editor.entries.destroy', [props.deck.id, entryToDelete.value.id]), {
        preserveScroll: true,
        onSuccess: () => {
            const maxPage = Math.max(1, Math.ceil((filteredEntries.value.length - 1) / perPage.value));
            if (currentPage.value > maxPage) currentPage.value = maxPage;
            entryToDelete.value = null;
        },
        onFinish: () => {
            deletingEntry.value = false;
        },
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto space-y-6">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs uppercase opacity-70">{{ deck.mode }} Mode · {{ deck.visibility }}</div>
                    <h1 class="text-xl font-bold">Manage Deck: {{ deck.title }}</h1>
                </div>
                <div class="flex items-center gap-2">
                    <Link :href="route('decks.show', deck.id)" class="px-3 py-2 border rounded text-xs font-medium inline-flex items-center gap-1.5" style="border-color: var(--border-color);">
                        <Eye class="w-3.5 h-3.5" /> View Deck
                    </Link>
                    <Link
                        :href="route('editor.entries.create', deck.id)"
                        class="px-3.5 py-2 rounded text-xs font-semibold inline-flex items-center gap-1.5"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Plus class="w-4 h-4" /> Add Entry
                    </Link>
                </div>
            </div>

            <!-- Validation Errors -->
            <div v-if="Object.keys(form.errors).length" class="p-3 border border-red-500 rounded text-xs text-red-600 space-y-1">
                <div v-for="(err, key) in form.errors" :key="key">{{ err }}</div>
            </div>

            <!-- Deck Metadata & Publishing Settings -->
            <div class="p-4 border rounded space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                <h2 class="text-sm font-bold">Deck Settings & Visibility</h2>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Title *</label>
                        <input v-model="form.title" type="text" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Mode (Locked)</label>
                        <div class="px-3 py-2 border rounded text-sm flex items-center gap-2 opacity-75" style="border-color: var(--border-color);">
                            <Lock class="w-4 h-4" />
                            <span class="uppercase font-semibold">{{ deck.mode }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Category *</label>
                        <select v-model="form.category" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);">
                            <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Folder</label>
                        <select v-model="form.folder_id" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);">
                            <option value="">Unfiled</option>
                            <option v-for="f in folders" :key="f.id" :value="f.id">{{ f.name }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Description</label>
                    <textarea v-model="form.description" rows="2" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Tags (max 8)</label>
                    <div class="flex gap-2">
                        <input v-model="tagInput" @keydown.enter.prevent="addTag" type="text" placeholder="e.g. biology" class="px-3 py-1.5 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                        <button type="button" @click="addTag" class="px-3 py-1.5 border rounded text-xs">Add Tag</button>
                    </div>
                    <div v-if="form.tags.length" class="flex flex-wrap gap-1.5 mt-2">
                        <span v-for="(t, i) in form.tags" :key="t" class="px-2 py-0.5 text-xs rounded border flex items-center gap-1">
                            #{{ t }} <button type="button" @click="form.tags.splice(i, 1)">x</button>
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-3 border-t" style="border-color: var(--border-color);">
                    <button type="button" @click="saveSettings('draft')" :disabled="form.processing" class="px-3.5 py-2 border rounded text-xs font-medium min-h-[40px]">Save as Draft</button>
                    <button type="button" @click="saveSettings('private')" :disabled="form.processing" class="px-3.5 py-2 border rounded text-xs font-medium min-h-[40px]">Save Private (≥1 entry)</button>
                    <button type="button" @click="saveSettings('public')" :disabled="form.processing" class="px-3.5 py-2 rounded text-xs font-semibold min-h-[40px]" style="background: var(--accent-primary); color: var(--accent-text);">
                        Publish Public (≥3 entries)
                    </button>
                </div>
            </div>

            <!-- Entries Overview List -->
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold text-base">Entries ({{ deck.entries.length }} / 500)</h2>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="showBulkModal = true" class="px-3 py-2 border rounded text-xs font-semibold inline-flex items-center gap-1.5 min-h-[40px]" style="border-color: var(--border-color); background: var(--bg-surface);">
                            <Upload class="w-3.5 h-3.5" /> Bulk Import (CSV / JSON)
                        </button>
                        <Link
                            :href="route('editor.entries.create', deck.id)"
                            class="px-3 py-2 rounded text-xs font-semibold inline-flex items-center gap-1.5 min-h-[40px]"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            <Plus class="w-4 h-4" /> Add Entry
                        </Link>
                    </div>
                </div>

                <!-- Reusable Search & Filter Bar -->
                <DataFilterBar
                    v-if="deck.entries.length"
                    :search="searchQuery"
                    :search-placeholder="deck.mode === 'flashcard' ? 'Search front, back, or hints...' : 'Search question prompts, options, or explanations...'"
                    :filters="filterConfigs"
                    :sort="sortConfig"
                    :total-count="deck.entries.length"
                    :filtered-count="filteredEntries.length"
                    @update:search="searchQuery = $event"
                    @update:filter="handleFilterUpdate"
                    @update:sort="sortBy = $event"
                    @reset="resetFilters"
                >
                    <template #meta>
                        <span v-if="!isDefaultOrder" class="italic">Reordering disabled while filtered/sorted</span>
                    </template>
                </DataFilterBar>

                <!-- Empty Deck State -->
                <div v-if="!deck.entries.length" class="p-8 border rounded text-center space-y-3" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <p class="text-sm opacity-75">This deck has no entries yet.</p>
                    <Link
                        :href="route('editor.entries.create', deck.id)"
                        class="px-4 py-2 rounded text-xs font-semibold inline-flex items-center gap-1.5"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Plus class="w-4 h-4" /> Add Your First Entry
                    </Link>
                </div>

                <!-- Empty Search/Filter Result State -->
                <div v-else-if="!filteredEntries.length" class="p-6 border rounded text-center space-y-2" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <p class="text-sm opacity-75">No entries match your current search or filter criteria.</p>
                    <button type="button" @click="resetFilters" class="px-3 py-1.5 border rounded text-xs font-medium">
                        Clear Filters
                    </button>
                </div>

                <!-- Paginated Entries -->
                <div v-for="entry in paginatedEntries" :key="entry.id" class="p-4 border rounded flex items-start justify-between gap-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="space-y-1 min-w-0 flex-1">
                        <div class="text-xs font-bold opacity-70">
                            #{{ entry._originalIndex + 1 }} · {{ entry.entry_type.toUpperCase() }}
                            <span v-if="entry.time_limit_seconds" class="ml-1.5 font-normal">· {{ entry.time_limit_seconds }}s</span>
                        </div>
                        <div class="text-sm font-medium break-words">{{ entry.prompt }}</div>
                        <div v-if="entry.back_content" class="text-xs opacity-75 break-words">→ {{ entry.back_content }}</div>
                        <div v-if="entry.options?.length" class="text-xs opacity-75">{{ entry.options.length }} options</div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="moveEntry(entry._originalIndex, -1)"
                            :disabled="!isDefaultOrder || entry._originalIndex === 0"
                            title="Move Up"
                            class="p-1.5 border rounded disabled:opacity-30"
                            style="border-color: var(--border-color);"
                        >
                            <ArrowUp class="w-3.5 h-3.5" />
                        </button>
                        <button
                            type="button"
                            @click="moveEntry(entry._originalIndex, 1)"
                            :disabled="!isDefaultOrder || entry._originalIndex === deck.entries.length - 1"
                            title="Move Down"
                            class="p-1.5 border rounded disabled:opacity-30"
                            style="border-color: var(--border-color);"
                        >
                            <ArrowDown class="w-3.5 h-3.5" />
                        </button>
                        <Link :href="route('editor.entries.edit', [deck.id, entry.id])" title="Edit Entry" class="p-1.5 border rounded" style="border-color: var(--border-color);">
                            <Pencil class="w-3.5 h-3.5" />
                        </Link>
                        <button type="button" @click="entryToDelete = entry" title="Delete Entry" class="p-1.5 border rounded text-red-500" style="border-color: var(--border-color);">
                            <Trash2 class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>

                <!-- Reusable Pagination Bar -->
                <PaginationBar
                    v-if="filteredEntries.length"
                    :current-page="currentPage"
                    :total-items="filteredEntries.length"
                    :per-page="perPage"
                    @update:current-page="currentPage = $event"
                    @update:per-page="perPage = $event"
                />
            </div>
        </div>

        <BulkImportModal
            :show="showBulkModal"
            :deck-id="deck.id"
            :mode="deck.mode"
            @close="showBulkModal = false"
        />

        <!-- Centered Delete Confirmation Modal -->
        <ConfirmModal
            :show="Boolean(entryToDelete)"
            title="Delete Entry"
            message="Are you sure you want to delete this entry? Any spaced-repetition progress attached to it will also be removed."
            confirm-label="Delete Entry"
            :processing="deletingEntry"
            @update:show="!$event && !deletingEntry && (entryToDelete = null)"
            @confirm="confirmDeleteEntry"
        />
    </AuthenticatedLayout>
</template>