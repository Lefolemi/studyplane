<script setup>
import { ref, computed, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataFilterBar from '@/Components/DataFilterBar.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { Plus, Pin, Trash2, FolderPlus, Tag, Play } from 'lucide-vue-next';

const props = defineProps({
    decks: Array,
    folders: Array,
    markedEntries: Array,
    filters: Object,
});

const page = usePage();
const marks = () => page.props.auth.user.marks || [];

const folderForm = useForm({ name: '', color: '#4F46E5' });
const markForm = useForm({ name: '', color: '#3B82F6' });

// Search, Filter & Pagination State (synced with any server-passed props.filters)
const searchQuery = ref(props.filters?.q || '');
const filterValues = ref({
    folder_id: props.filters?.folder_id ? String(props.filters.folder_id) : '',
    mark_id: props.filters?.mark_id ? String(props.filters.mark_id) : '',
    mode: props.filters?.mode || '',
    visibility: props.filters?.visibility || '',
    status: '',
});
const sortBy = ref('pinned_default');
const currentPage = ref(1);
const perPage = ref(12);

// Centered Confirmation Modal State
const confirmState = ref({
    show: false,
    title: '',
    message: '',
    confirmLabel: 'Delete',
    processing: false,
    onConfirm: null,
});

const openConfirm = ({ title, message, confirmLabel = 'Delete', onConfirm }) => {
    confirmState.value = {
        show: true,
        title,
        message,
        confirmLabel,
        processing: false,
        onConfirm,
    };
};

const closeConfirm = () => {
    if (confirmState.value.processing) return;
    confirmState.value.show = false;
};

const executeConfirm = () => {
    if (!confirmState.value.onConfirm || confirmState.value.processing) return;
    confirmState.value.processing = true;
    confirmState.value.onConfirm(() => {
        confirmState.value.processing = false;
        confirmState.value.show = false;
    });
};

const filterConfigs = computed(() => [
    {
        key: 'folder_id',
        label: 'Folder',
        allLabel: 'All Folders',
        value: filterValues.value.folder_id,
        options: [
            { value: 'unfiled', label: 'Unfiled' },
            ...(props.folders || []).map(f => ({ value: String(f.id), label: f.name })),
        ],
    },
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
        key: 'visibility',
        label: 'Visibility',
        allLabel: 'All Visibilities',
        value: filterValues.value.visibility,
        options: [
            { value: 'draft', label: 'Draft' },
            { value: 'private', label: 'Private' },
            { value: 'public', label: 'Public' },
        ],
    },
    {
        key: 'status',
        label: 'Study Status',
        allLabel: 'Any Status',
        value: filterValues.value.status,
        options: [
            { value: 'has_due', label: 'Has Due Cards' },
            { value: 'pinned_only', label: 'Pinned Only' },
            { value: 'empty', label: 'Empty Decks (0 entries)' },
        ],
    },
    {
        key: 'mark_id',
        label: 'Persistent Mark',
        allLabel: 'All Marks',
        value: filterValues.value.mark_id,
        options: marks().map(m => ({ value: String(m.id), label: m.name })),
    },
]);

const sortConfig = computed(() => ({
    label: 'Sort Decks',
    value: sortBy.value,
    defaultValue: 'pinned_default',
    options: [
        { value: 'pinned_default', label: 'Pinned & Library Order' },
        { value: 'due_desc', label: 'Most Due First' },
        { value: 'mastery_asc', label: 'Lowest Mastery First' },
        { value: 'mastery_desc', label: 'Highest Mastery First' },
        { value: 'title_asc', label: 'Title: A → Z' },
        { value: 'title_desc', label: 'Title: Z → A' },
    ],
}));

// Sync quick-bar pills with DataFilterBar state (and server mark_id filter if needed)
const setFilter = (key, value) => {
    const strVal = value === null || value === undefined ? '' : String(value);
    filterValues.value[key] = strVal;

    if (key === 'mark_id') {
        router.get(
            route('decks.index'),
            { ...props.filters, mark_id: strVal || undefined },
            { preserveState: true, preserveScroll: true }
        );
    }
};

const handleFilterUpdate = ({ key, value }) => {
    setFilter(key, value);
};

const resetFilters = () => {
    const hadMark = filterValues.value.mark_id !== '';
    searchQuery.value = '';
    filterValues.value = {
        folder_id: '',
        mark_id: '',
        mode: '',
        visibility: '',
        status: '',
    };
    sortBy.value = 'pinned_default';
    currentPage.value = 1;

    if (hadMark) {
        router.get(route('decks.index'), {}, { preserveState: true, preserveScroll: true });
    }
};

const filteredDecks = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    let list = (props.decks || []).filter((d) => {
        if (filterValues.value.folder_id === 'unfiled' && d.folder_id) return false;
        if (
            filterValues.value.folder_id &&
            filterValues.value.folder_id !== 'unfiled' &&
            String(d.folder_id) !== filterValues.value.folder_id
        ) {
            return false;
        }

        if (filterValues.value.mode && d.mode !== filterValues.value.mode) return false;
        if (filterValues.value.visibility && d.visibility !== filterValues.value.visibility) return false;

        if (filterValues.value.status === 'has_due' && !(d.due_count > 0)) return false;
        if (filterValues.value.status === 'pinned_only' && !d.is_pinned) return false;
        if (filterValues.value.status === 'empty' && d.entries_count > 0) return false;

        if (q) {
            const haystack = [
                d.title,
                d.description,
                d.category,
                d.folder?.name,
                ...(Array.isArray(d.tags) ? d.tags : []),
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            if (!haystack.includes(q)) return false;
        }

        return true;
    });

    if (sortBy.value === 'due_desc') {
        list = [...list].sort((a, b) => (b.due_count ?? 0) - (a.due_count ?? 0));
    } else if (sortBy.value === 'mastery_asc') {
        list = [...list].sort((a, b) => (a.mastery_percent ?? 0) - (b.mastery_percent ?? 0));
    } else if (sortBy.value === 'mastery_desc') {
        list = [...list].sort((a, b) => (b.mastery_percent ?? 0) - (a.mastery_percent ?? 0));
    } else if (sortBy.value === 'title_asc') {
        list = [...list].sort((a, b) => a.title.localeCompare(b.title));
    } else if (sortBy.value === 'title_desc') {
        list = [...list].sort((a, b) => b.title.localeCompare(a.title));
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

const createFolder = () => {
    folderForm.post(route('folders.store'), { onSuccess: () => folderForm.reset() });
};

const createMark = () => {
    markForm.post(route('marks.store'), { onSuccess: () => markForm.reset() });
};

const promptDeleteDeck = (deck) => {
    openConfirm({
        title: 'Delete Deck',
        message: `Delete "${deck.title}" and all ${deck.entries_count ?? 0} of its entries? This action cannot be undone.`,
        confirmLabel: 'Delete Deck',
        onConfirm: (done) => {
            router.delete(route('decks.destroy', deck.id), {
                preserveScroll: true,
                onSuccess: () => {
                    const maxPage = Math.max(1, Math.ceil((filteredDecks.value.length - 1) / perPage.value));
                    if (currentPage.value > maxPage) currentPage.value = maxPage;
                },
                onFinish: done,
            });
        },
    });
};

const promptDeleteFolder = (folder) => {
    openConfirm({
        title: 'Delete Folder',
        message: `Delete folder "${folder.name}"? Decks inside it will be moved to Unfiled.`,
        confirmLabel: 'Delete Folder',
        onConfirm: (done) => {
            router.delete(route('folders.destroy', folder.id), {
                preserveScroll: true,
                onSuccess: () => {
                    if (filterValues.value.folder_id === String(folder.id)) {
                        filterValues.value.folder_id = '';
                    }
                },
                onFinish: done,
            });
        },
    });
};

const promptDeleteMark = (mark) => {
    openConfirm({
        title: 'Delete Persistent Mark',
        message: `Delete mark "${mark.name}"? It will be removed from all tagged entries.`,
        confirmLabel: 'Delete Mark',
        onConfirm: (done) => {
            router.delete(route('marks.destroy', mark.id), {
                preserveScroll: true,
                onSuccess: () => {
                    if (filterValues.value.mark_id === String(mark.id)) {
                        setFilter('mark_id', '');
                    }
                },
                onFinish: done,
            });
        },
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto space-y-5 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h1 class="text-xl sm:text-2xl font-bold">My Decks ({{ decks.length }})</h1>
                <Link
                    :href="route('editor.create')"
                    class="w-full sm:w-auto justify-center px-4 py-2.5 rounded-lg text-sm font-semibold flex items-center gap-1.5 min-h-[42px]"
                    style="background: var(--accent-primary); color: var(--accent-text);"
                >
                    <Plus class="w-4 h-4 shrink-0" /> New Deck
                </Link>
            </div>

            <!-- Folders & Custom Marks Quick Bar -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                <div class="p-3.5 sm:p-4 border rounded-lg space-y-2.5 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="text-xs font-bold flex items-center gap-1.5"><FolderPlus class="w-3.5 h-3.5 shrink-0" /> Folders</div>
                    <form @submit.prevent="createFolder" class="flex items-center gap-2">
                        <input
                            v-model="folderForm.name"
                            type="text"
                            placeholder="New folder name"
                            class="flex-1 min-w-0 px-2.5 py-2 min-h-[40px] border rounded text-xs"
                            style="background: var(--bg-primary); border-color: var(--border-color);"
                        />
                        <input v-model="folderForm.color" type="color" aria-label="Folder color" class="w-10 h-10 p-0.5 border rounded shrink-0 cursor-pointer" />
                        <button type="submit" class="px-3.5 py-2 min-h-[40px] border rounded text-xs font-semibold shrink-0">Add</button>
                    </form>
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <button
                            type="button"
                            @click="setFilter('folder_id', '')"
                            :class="!filterValues.folder_id ? 'font-bold underline' : ''"
                            class="px-2.5 py-1.5 min-h-[34px] border rounded"
                            style="border-color: var(--border-color);"
                        >
                            All
                        </button>
                        <button
                            type="button"
                            @click="setFilter('folder_id', 'unfiled')"
                            :class="filterValues.folder_id === 'unfiled' ? 'font-bold underline' : ''"
                            class="px-2.5 py-1.5 min-h-[34px] border rounded"
                            style="border-color: var(--border-color);"
                        >
                            Unfiled
                        </button>
                        <span
                            v-for="f in folders"
                            :key="f.id"
                            class="inline-flex items-center border rounded min-h-[34px] max-w-full overflow-hidden"
                            style="border-color: var(--border-color);"
                        >
                            <button
                                type="button"
                                @click="setFilter('folder_id', f.id)"
                                :class="filterValues.folder_id === String(f.id) ? 'font-bold underline' : ''"
                                class="px-2.5 py-1.5 truncate"
                            >
                                {{ f.name }}
                            </button>
                            <button
                                type="button"
                                @click="promptDeleteFolder(f)"
                                class="text-red-500 px-2 py-1.5 border-l hover:opacity-80 shrink-0"
                                style="border-color: var(--border-color);"
                                title="Delete folder"
                            >
                                &times;
                            </button>
                        </span>
                    </div>
                </div>

                <div class="p-3.5 sm:p-4 border rounded-lg space-y-2.5 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="text-xs font-bold flex items-center gap-1.5"><Tag class="w-3.5 h-3.5 shrink-0" /> Persistent Marks ({{ marks().length }}/15)</div>
                    <form @submit.prevent="createMark" class="flex items-center gap-2">
                        <input
                            v-model="markForm.name"
                            type="text"
                            placeholder="New mark (e.g. Exam Trap)"
                            class="flex-1 min-w-0 px-2.5 py-2 min-h-[40px] border rounded text-xs"
                            style="background: var(--bg-primary); border-color: var(--border-color);"
                        />
                        <input v-model="markForm.color" type="color" aria-label="Mark color" class="w-10 h-10 p-0.5 border rounded shrink-0 cursor-pointer" />
                        <button type="submit" class="px-3.5 py-2 min-h-[40px] border rounded text-xs font-semibold shrink-0">Add</button>
                    </form>
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <button
                            type="button"
                            @click="setFilter('mark_id', '')"
                            :class="!filterValues.mark_id ? 'font-bold underline' : ''"
                            class="px-2.5 py-1.5 min-h-[34px] border rounded"
                            style="border-color: var(--border-color);"
                        >
                            All Marks
                        </button>
                        <span
                            v-for="m in marks()"
                            :key="m.id"
                            class="inline-flex items-center border rounded min-h-[34px] max-w-full overflow-hidden"
                            style="border-color: var(--border-color);"
                        >
                            <button
                                type="button"
                                @click="setFilter('mark_id', m.id)"
                                :class="filterValues.mark_id === String(m.id) ? 'font-bold underline' : ''"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 truncate"
                            >
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: m.color }" />
                                <span class="truncate">{{ m.name }}</span>
                            </button>
                            <button
                                type="button"
                                @click="promptDeleteMark(m)"
                                class="text-red-500 px-2 py-1.5 border-l hover:opacity-80 shrink-0"
                                style="border-color: var(--border-color);"
                                title="Delete mark"
                            >
                                &times;
                            </button>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Reusable Search & Centered Popup Filter Bar -->
            <DataFilterBar
                :search="searchQuery"
                search-placeholder="Search decks by title, description, category, folder, or #tags..."
                :filters="filterConfigs"
                :sort="sortConfig"
                :total-count="decks.length"
                :filtered-count="filteredDecks.length"
                @update:search="searchQuery = $event"
                @update:filter="handleFilterUpdate"
                @update:sort="sortBy = $event"
                @reset="resetFilters"
            />

            <!-- Empty Library State -->
            <div v-if="!decks.length" class="p-8 border rounded-lg text-center space-y-3" style="background: var(--bg-surface); border-color: var(--border-color);">
                <p class="text-sm opacity-75">You haven't created or forked any decks yet.</p>
                <Link :href="route('editor.create')" class="w-full sm:w-auto justify-center px-4 py-2.5 min-h-[42px] rounded text-xs font-semibold inline-flex items-center gap-1.5" style="background: var(--accent-primary); color: var(--accent-text);">
                    <Plus class="w-4 h-4 shrink-0" /> Create Your First Deck
                </Link>
            </div>

            <!-- Empty Filter Result State -->
            <div v-else-if="!filteredDecks.length" class="p-6 border rounded-lg text-center space-y-2.5" style="background: var(--bg-surface); border-color: var(--border-color);">
                <p class="text-sm opacity-75">No decks match your current search or filter criteria.</p>
                <button type="button" @click="resetFilters" class="px-4 py-2 min-h-[40px] border rounded text-xs font-medium" style="border-color: var(--border-color);">
                    Clear Filters
                </button>
            </div>

            <!-- Paginated Deck Grid -->
            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                <div v-for="d in paginatedDecks" :key="d.id" class="p-4 border rounded-lg flex flex-col justify-between gap-3 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="min-w-0">
                        <div class="flex items-center justify-between gap-2 text-xs opacity-75 mb-1">
                            <span class="uppercase font-bold truncate">{{ d.mode }} · {{ d.visibility }}</span>
                            <button
                                type="button"
                                @click="router.patch(route('decks.pin', d.id), {}, { preserveScroll: true })"
                                :title="d.is_pinned ? 'Unpin' : 'Pin'"
                                class="p-1.5 -m-1.5 shrink-0"
                            >
                                <Pin class="w-4 h-4" :class="d.is_pinned ? 'fill-current' : 'opacity-40'" />
                            </button>
                        </div>
                        <Link :href="route('decks.show', d.id)" class="font-bold hover:underline block line-clamp-2 break-words">{{ d.title }}</Link>
                        <div class="text-xs opacity-75 mt-1">{{ d.entries_count }} entries · Mastery {{ d.mastery_percent }}% · Due {{ d.due_count }}</div>
                        <div v-if="d.folder" class="text-xs mt-1 truncate opacity-80">Folder: {{ d.folder.name }}</div>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2.5 border-t text-xs" style="border-color: var(--border-color);">
                        <div class="flex items-center gap-3">
                            <Link :href="route('study.session', { decks: d.id })" class="font-semibold underline inline-flex items-center gap-1 py-1">
                                <Play class="w-3 h-3 shrink-0" /> Study
                            </Link>
                            <Link :href="route('editor.edit', d.id)" class="underline py-1">Edit</Link>
                        </div>
                        <button type="button" @click="promptDeleteDeck(d)" class="text-red-500 flex items-center gap-1 py-1 shrink-0">
                            <Trash2 class="w-3.5 h-3.5 shrink-0" /> Delete
                        </button>
                    </div>
                </div>
            </div>

            <!-- Reusable Pagination Bar -->
            <PaginationBar
                v-if="filteredDecks.length"
                :current-page="currentPage"
                :total-items="filteredDecks.length"
                :per-page="perPage"
                :per-page-options="[12, 24, 48]"
                @update:current-page="currentPage = $event"
                @update:per-page="perPage = $event"
            />
        </div>

        <!-- Centered Confirmation Modal -->
        <ConfirmModal
            :show="confirmState.show"
            :title="confirmState.title"
            :message="confirmState.message"
            :confirm-label="confirmState.confirmLabel"
            :processing="confirmState.processing"
            @update:show="!$event && closeConfirm()"
            @confirm="executeConfirm"
        />
    </AuthenticatedLayout>
</template>