<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Play, CheckCircle2, Sparkles, FolderPlus } from 'lucide-vue-next';

const props = defineProps({
    availableDecks: { type: Array, default: () => [] },
    userMarks: { type: Array, default: () => [] },
    initialDeckIds: { type: Array, default: () => [] },
    initialShuffle: { type: Boolean, default: true },
    initialDueOnly: { type: Boolean, default: false },
    initialMarkIds: { type: Array, default: () => [] },
    starting: { type: Boolean, default: false },
    savingMix: { type: Boolean, default: false },
    serverError: { type: String, default: '' },
    mixNotice: { type: String, default: '' },
});

const emit = defineEmits(['start', 'materialize-mix']);

const selectedDeckIds = ref([...props.initialDeckIds]);
const shuffle = ref(props.initialShuffle);
const dueOnly = ref(props.initialDueOnly);
const selectedMarkIds = ref([...props.initialMarkIds]);
const localError = ref('');
const showSaveMix = ref(false);
const mixTitle = ref('');

const selectedMode = computed(() => {
    if (selectedDeckIds.value.length === 0) return null;
    const first = props.availableDecks.find(d => d.id === selectedDeckIds.value[0]);
    return first?.mode || null;
});

const toggleDeckSelection = (deck) => {
    localError.value = '';
    const idx = selectedDeckIds.value.indexOf(deck.id);
    if (idx > -1) {
        selectedDeckIds.value.splice(idx, 1);
    } else {
        if (selectedMode.value && selectedMode.value !== deck.mode) {
            localError.value = 'Cannot mix Flashcard and Quiz decks in the same session.';
            return;
        }
        selectedDeckIds.value.push(deck.id);
    }
};

const toggleFilterMark = (markId) => {
    const idx = selectedMarkIds.value.indexOf(markId);
    if (idx > -1) selectedMarkIds.value.splice(idx, 1);
    else selectedMarkIds.value.push(markId);
};

const buildPayload = () => ({
    deck_ids: [...selectedDeckIds.value],
    shuffle: shuffle.value,
    due_only: dueOnly.value,
    mark_ids: selectedMarkIds.value.length ? [...selectedMarkIds.value] : undefined,
});

const handleStart = () => {
    if (selectedDeckIds.value.length === 0) {
        localError.value = 'Select at least one deck to start.';
        return;
    }
    localError.value = '';
    emit('start', buildPayload());
};

const handleSaveMix = () => {
    if (mixTitle.value.trim().length < 3) {
        localError.value = 'Enter a title of at least 3 characters for your mixed deck.';
        return;
    }
    localError.value = '';
    emit('materialize-mix', {
        ...buildPayload(),
        title: mixTitle.value.trim(),
    });
    showSaveMix.value = false;
    mixTitle.value = '';
};
</script>

<template>
    <div class="p-6 border rounded-lg space-y-6" style="background: var(--bg-surface); border-color: var(--border-color);">
        <div>
            <h1 class="text-xl font-bold flex items-center gap-2">
                <Sparkles class="w-5 h-5" /> Start Study Session &amp; Deck Mixer
            </h1>
            <p class="text-xs opacity-75 mt-1">
                Select one deck or combine multiple decks of the same mode (Flashcard or Quiz).
            </p>
        </div>

        <div v-if="localError || serverError" class="p-3 text-xs rounded border border-red-500 text-red-500">
            {{ localError || serverError }}
        </div>

        <div v-if="mixNotice" class="p-3 text-xs rounded border border-emerald-500 text-emerald-500">
            {{ mixNotice }}
        </div>

        <div class="space-y-2">
            <label class="text-xs font-semibold uppercase opacity-75">Your Decks ({{ selectedDeckIds.length }} selected)</label>
            <div v-if="availableDecks.length === 0" class="p-4 border rounded text-sm opacity-75">
                You don't have any decks yet. <Link :href="route('editor.create')" class="underline font-semibold">Create one first</Link>.
            </div>
            <div v-else class="grid sm:grid-cols-2 gap-2 max-h-64 overflow-y-auto pr-1">
                <button
                    v-for="deck in availableDecks"
                    :key="deck.id"
                    type="button"
                    @click="toggleDeckSelection(deck)"
                    :disabled="selectedMode && selectedMode !== deck.mode"
                    class="p-3 border rounded text-left transition flex items-start justify-between gap-2 disabled:opacity-40"
                    :style="selectedDeckIds.includes(deck.id)
                        ? 'border-color: var(--accent-primary); background: var(--bg-subtle);'
                        : 'border-color: var(--border-color);'"
                >
                    <div class="min-w-0">
                        <div class="font-semibold text-sm truncate">{{ deck.title }}</div>
                        <div class="text-[11px] opacity-70 uppercase">{{ deck.mode }} · {{ deck.entries_count }} cards</div>
                    </div>
                    <CheckCircle2 v-if="selectedDeckIds.includes(deck.id)" class="w-4 h-4 shrink-0 mt-0.5" />
                </button>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t" style="border-color: var(--border-color);">
            <div class="space-y-2">
                <div class="text-xs font-semibold uppercase opacity-75">Options</div>
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input v-model="shuffle" type="checkbox" class="rounded" />
                    <span>Shuffle entry order</span>
                </label>
                <label v-if="!selectedMode || selectedMode === 'flashcard'" class="flex items-center gap-2 text-sm cursor-pointer">
                    <input v-model="dueOnly" type="checkbox" class="rounded" />
                    <span>Due cards only (SM-2)</span>
                </label>
            </div>

            <div v-if="userMarks.length > 0" class="space-y-2">
                <div class="text-xs font-semibold uppercase opacity-75">Filter by Mark (Optional)</div>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="m in userMarks"
                        :key="m.id"
                        type="button"
                        @click="toggleFilterMark(m.id)"
                        class="px-2.5 py-1 rounded text-xs border flex items-center gap-1.5"
                        :style="selectedMarkIds.includes(m.id) ? { borderColor: m.color, fontWeight: 'bold' } : { opacity: 0.65 }"
                    >
                        <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: m.color }" />
                        {{ m.name }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Materialize Mix Inline Form -->
        <div v-if="showSaveMix && selectedDeckIds.length >= 2" class="p-3 border rounded-lg flex flex-wrap items-center gap-2" style="background: var(--bg-subtle); border-color: var(--border-color);">
            <input
                v-model="mixTitle"
                type="text"
                placeholder="New standalone deck title..."
                class="flex-1 min-w-[200px] px-3 py-1.5 border rounded text-xs"
                style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
            />
            <button
                type="button"
                @click="handleSaveMix"
                :disabled="savingMix"
                class="px-3 py-1.5 rounded text-xs font-semibold"
                style="background: var(--accent-primary); color: var(--accent-text);"
            >
                {{ savingMix ? 'Saving...' : 'Save Deck' }}
            </button>
            <button type="button" @click="showSaveMix = false" class="px-2.5 py-1.5 border rounded text-xs">
                Cancel
            </button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <button
                    v-if="selectedDeckIds.length >= 2 && !showSaveMix"
                    type="button"
                    @click="showSaveMix = true"
                    class="px-3.5 py-2 border rounded text-xs font-semibold flex items-center gap-1.5"
                    style="border-color: var(--border-color);"
                >
                    <FolderPlus class="w-4 h-4" /> Save Mix as New Deck
                </button>
            </div>

            <div class="flex gap-2">
                <Link :href="route('decks.index')" class="px-4 py-2 border rounded text-sm">Back to Decks</Link>
                <button
                    type="button"
                    @click="handleStart"
                    :disabled="starting || selectedDeckIds.length === 0"
                    class="px-5 py-2 rounded text-sm font-semibold flex items-center gap-2 disabled:opacity-50"
                    style="background: var(--accent-primary); color: var(--accent-text);"
                >
                    <Play class="w-4 h-4" />
                    {{ starting ? 'Preparing...' : 'Begin Session' }}
                </button>
            </div>
        </div>
    </div>
</template>