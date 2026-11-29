<script setup>
import { ref, watch, onMounted } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Trash2, Lock } from 'lucide-vue-next';

const props = defineProps({
    deck: Object,
    folders: Array,
    categories: Array,
});

const draftKey = `studyplane_draft_${props.deck?.id ?? 'new'}`;
const hasLocalRecovery = ref(false);
const localSnapshot = ref(null);
const tagInput = ref('');

const form = useForm({
    title: props.deck?.title ?? '',
    description: props.deck?.description ?? '',
    category: props.deck?.category ?? 'computer_science',
    folder_id: props.deck?.folder_id ?? '',
    tags: props.deck?.tags ?? [],
    mode: props.deck?.mode ?? 'quiz',
    visibility: props.deck?.visibility ?? 'draft',
    entries: props.deck?.entries?.length
        ? props.deck.entries.map(e => ({ ...e }))
        : [],
});

onMounted(() => {
    const raw = localStorage.getItem(draftKey);
    if (raw) {
        try {
            const parsed = JSON.parse(raw);
            if (!props.deck || new Date(parsed.saved_at) > new Date(props.deck.updated_at)) {
                localSnapshot.value = parsed;
                hasLocalRecovery.value = true;
            }
        } catch {}
    }
});

let saveTimer = null;
watch(() => form.data(), (val) => {
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
        localStorage.setItem(draftKey, JSON.stringify({ ...val, saved_at: new Date().toISOString() }));
    }, 3000);
}, { deep: true });

const restoreLocalDraft = () => {
    if (!localSnapshot.value) return;
    Object.assign(form, localSnapshot.value);
    hasLocalRecovery.value = false;
};

const discardLocalDraft = () => {
    localStorage.removeItem(draftKey);
    hasLocalRecovery.value = false;
};

const addTag = () => {
    const t = tagInput.value.trim().toLowerCase();
    if (t.length >= 2 && !form.tags.includes(t) && form.tags.length < 8) {
        form.tags.push(t);
    }
    tagInput.value = '';
};

const addEntry = () => {
    if (form.mode === 'flashcard') {
        form.entries.push({ entry_type: 'flashcard', prompt: '', back_content: '', explanation: '' });
    } else {
        form.entries.push({
            entry_type: 'mcq',
            prompt: '',
            options: ['', ''],
            correct_answer: 0,
            explanation: '',
            time_limit_seconds: '',
        });
    }
};

const onQuizTypeChange = (entry) => {
    if (entry.entry_type === 'mcq') {
        entry.options = entry.options?.length >= 2 ? entry.options : ['', ''];
        entry.correct_answer = 0;
    } else if (entry.entry_type === 'multi_select') {
        entry.options = entry.options?.length >= 2 ? entry.options : ['', ''];
        entry.correct_answer = [0];
    } else if (entry.entry_type === 'true_false') {
        entry.options = null;
        entry.correct_answer = true;
    } else if (entry.entry_type === 'short_answer') {
        entry.options = null;
        entry.correct_answer = [''];
    }
};

const toggleMultiCorrect = (entry, idx) => {
    const arr = Array.isArray(entry.correct_answer) ? [...entry.correct_answer] : [];
    const pos = arr.indexOf(idx);
    if (pos === -1) arr.push(idx);
    else arr.splice(pos, 1);
    entry.correct_answer = arr;
};

const submit = (targetVisibility) => {
    form.visibility = targetVisibility;
    const options = {
        onSuccess: () => localStorage.removeItem(draftKey),
    };
    if (props.deck) {
        form.put(route('editor.update', props.deck.id), options);
    } else {
        form.post(route('editor.store'), options);
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-bold">{{ deck ? `Edit Deck #${deck.id}` : 'Create New Deck' }}</h1>
                <Link v-if="deck" :href="route('decks.show', deck.id)" class="text-sm underline">View Deck</Link>
            </div>

            <!-- Local Draft Recovery Prompt -->
            <div v-if="hasLocalRecovery" class="p-3 border rounded flex items-center justify-between text-sm" style="border-color: var(--accent-primary); background: var(--bg-surface);">
                <span>Newer unsaved local draft found in browser storage.</span>
                <div class="flex gap-2">
                    <button type="button" @click="restoreLocalDraft" class="px-3 py-1 rounded text-xs font-semibold" style="background: var(--accent-primary); color: var(--accent-text);">Restore</button>
                    <button type="button" @click="discardLocalDraft" class="px-3 py-1 border rounded text-xs">Discard</button>
                </div>
            </div>

            <!-- Validation Errors -->
            <div v-if="Object.keys(form.errors).length" class="p-3 border border-red-500 rounded text-xs text-red-600 space-y-1">
                <div v-for="(err, key) in form.errors" :key="key">{{ err }}</div>
            </div>

            <!-- Deck Metadata -->
            <div class="p-4 border rounded space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Title *</label>
                        <input v-model="form.title" type="text" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Mode (Immutable)</label>
                        <div v-if="deck" class="px-3 py-2 border rounded text-sm flex items-center gap-2 opacity-75" style="border-color: var(--border-color);">
                            <Lock class="w-4 h-4" />
                            <span class="uppercase font-semibold">{{ form.mode }}</span>
                        </div>
                        <select v-else v-model="form.mode" @change="form.entries = []" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);">
                            <option value="quiz">Quiz Mode</option>
                            <option value="flashcard">Flashcard Mode</option>
                        </select>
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
                    <label class="block text-xs font-semibold mb-1">Tags (max 8, press Enter)</label>
                    <div class="flex gap-2">
                        <input v-model="tagInput" @keydown.enter.prevent="addTag" type="text" placeholder="e.g. biology" class="px-3 py-1.5 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                        <button type="button" @click="addTag" class="px-3 py-1.5 border rounded text-xs">Add Tag</button>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <span v-for="(t, i) in form.tags" :key="t" class="px-2 py-0.5 text-xs rounded border flex items-center gap-1">
                            #{{ t }} <button type="button" @click="form.tags.splice(i, 1)">x</button>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Entries List -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Entries ({{ form.entries.length }})</h2>
                    <button type="button" @click="addEntry" class="px-3 py-2 rounded text-xs font-semibold flex items-center gap-1 min-h-[44px]" style="background: var(--accent-primary); color: var(--accent-text);">
                        <Plus class="w-4 h-4" /> Add Entry
                    </button>
                </div>

                <div v-for="(entry, idx) in form.entries" :key="idx" class="p-4 border rounded space-y-3" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold">Entry {{ idx + 1 }}</span>
                        <div class="flex items-center gap-2">
                            <select v-if="form.mode === 'quiz'" v-model="entry.entry_type" @change="onQuizTypeChange(entry)" class="px-2 py-1 border rounded text-xs" style="background: var(--bg-primary); border-color: var(--border-color);">
                                <option value="mcq">Multiple Choice (MCQ)</option>
                                <option value="multi_select">Multi-Select</option>
                                <option value="true_false">True / False</option>
                                <option value="short_answer">Short Answer</option>
                            </select>
                            <button type="button" @click="form.entries.splice(idx, 1)" class="p-1 text-red-500">
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <!-- Flashcard Fields -->
                    <template v-if="form.mode === 'flashcard'">
                        <textarea v-model="entry.prompt" placeholder="Front content *" rows="2" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                        <textarea v-model="entry.back_content" placeholder="Back content *" rows="2" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                        <input v-model="entry.explanation" type="text" placeholder="Optional hint / explanation" class="w-full px-3 py-1.5 border rounded text-xs" style="background: var(--bg-primary); border-color: var(--border-color);" />
                    </template>

                    <!-- Quiz Fields -->
                    <template v-else>
                        <textarea v-model="entry.prompt" placeholder="Question prompt *" rows="2" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />

                        <div v-if="entry.entry_type === 'mcq' || entry.entry_type === 'multi_select'" class="space-y-2">
                            <div v-for="(opt, oIdx) in entry.options" :key="oIdx" class="flex items-center gap-2">
                                <input
                                    v-if="entry.entry_type === 'mcq'"
                                    type="radio"
                                    :name="`correct_${idx}`"
                                    :checked="entry.correct_answer === oIdx"
                                    @change="entry.correct_answer = oIdx"
                                />
                                <input
                                    v-else
                                    type="checkbox"
                                    :checked="Array.isArray(entry.correct_answer) && entry.correct_answer.includes(oIdx)"
                                    @change="toggleMultiCorrect(entry, oIdx)"
                                />
                                <input v-model="entry.options[oIdx]" type="text" :placeholder="`Option ${oIdx + 1}`" class="flex-1 px-2 py-1 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                                <button v-if="entry.options.length > 2" type="button" @click="entry.options.splice(oIdx, 1)" class="text-xs text-red-500">Remove</button>
                            </div>
                            <button v-if="entry.options.length < 6" type="button" @click="entry.options.push('')" class="text-xs underline">+ Add Option</button>
                        </div>

                        <div v-else-if="entry.entry_type === 'true_false'" class="flex gap-4 text-sm">
                            <label class="flex items-center gap-1"><input type="radio" :value="true" v-model="entry.correct_answer" /> True</label>
                            <label class="flex items-center gap-1"><input type="radio" :value="false" v-model="entry.correct_answer" /> False</label>
                        </div>

                        <div v-else-if="entry.entry_type === 'short_answer'">
                            <input
                                :value="Array.isArray(entry.correct_answer) ? entry.correct_answer.join(', ') : entry.correct_answer"
                                @input="entry.correct_answer = $event.target.value.split(',')"
                                type="text"
                                placeholder="Accepted answers (comma-separated, max 5)"
                                class="w-full px-3 py-1.5 border rounded text-sm"
                                style="background: var(--bg-primary); border-color: var(--border-color);"
                            />
                        </div>

                        <div class="grid sm:grid-cols-2 gap-2">
                            <input v-model="entry.explanation" type="text" placeholder="Optional explanation" class="px-3 py-1.5 border rounded text-xs" style="background: var(--bg-primary); border-color: var(--border-color);" />
                            <input v-model="entry.time_limit_seconds" type="number" min="5" max="300" placeholder="Timer seconds (optional, 5-300)" class="px-3 py-1.5 border rounded text-xs" style="background: var(--bg-primary); border-color: var(--border-color);" />
                        </div>
                    </template>
                </div>
            </div>

            <!-- Save Actions -->
            <div class="flex flex-wrap gap-3 pt-4 border-t" style="border-color: var(--border-color);">
                <button type="button" @click="submit('draft')" :disabled="form.processing" class="px-4 py-2 border rounded text-sm font-medium min-h-[44px]">Save Draft</button>
                <button type="button" @click="submit('private')" :disabled="form.processing" class="px-4 py-2 border rounded text-sm font-medium min-h-[44px]">Save Private (≥1 entry)</button>
                <button type="button" @click="submit('public')" :disabled="form.processing" class="px-4 py-2 rounded text-sm font-semibold min-h-[44px]" style="background: var(--accent-primary); color: var(--accent-text);">Publish Public (Tier 2, ≥3 entries)</button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>