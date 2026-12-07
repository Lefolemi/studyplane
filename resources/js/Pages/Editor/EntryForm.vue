<script setup>
import { ref, watch, onMounted } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FlashcardEntryFields from './Partials/FlashcardEntryFields.vue';
import QuizEntryFields from './Partials/QuizEntryFields.vue';
import { ArrowLeft, Plus, Check } from 'lucide-vue-next';

const props = defineProps({
    deck: Object,
    entry: Object,
});

const isEdit = Boolean(props.entry);
const draftKey = `studyplane_entry_draft_${props.deck.id}_${props.entry?.id ?? 'new'}`;
const hasLocalRecovery = ref(false);
const localSnapshot = ref(null);
const lastLocalSaveTime = ref(null);

const form = useForm({
    entry_type: props.entry?.entry_type ?? (props.deck.mode === 'flashcard' ? 'flashcard' : 'mcq'),
    prompt: props.entry?.prompt ?? '',
    back_content: props.entry?.back_content ?? '',
    options: props.entry?.options ?? (props.deck.mode === 'quiz' ? ['', ''] : null),
    correct_answer: props.entry?.correct_answer ?? (props.deck.mode === 'quiz' ? 0 : null),
    explanation: props.entry?.explanation ?? '',
    time_limit_seconds: props.entry?.time_limit_seconds ?? '',
    add_another: false,
});

onMounted(() => {
    const raw = localStorage.getItem(draftKey);
    if (raw) {
        try {
            const parsed = JSON.parse(raw);
            if (!props.entry || new Date(parsed.saved_at) > new Date(props.entry.updated_at)) {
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
        const nowIso = new Date().toISOString();
        localStorage.setItem(draftKey, JSON.stringify({ ...val, saved_at: nowIso }));
        lastLocalSaveTime.value = new Date(nowIso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }, 3000);
}, { deep: true });

const restoreLocalDraft = () => {
    if (!localSnapshot.value) return;
    const { saved_at, add_another, ...fields } = localSnapshot.value;
    Object.assign(form, fields);
    hasLocalRecovery.value = false;
};

const discardLocalDraft = () => {
    localStorage.removeItem(draftKey);
    hasLocalRecovery.value = false;
};

const submit = (addAnother = false) => {
    form.add_another = addAnother;
    const options = {
        onSuccess: () => {
            localStorage.removeItem(draftKey);
            if (addAnother) {
                form.reset('prompt', 'back_content', 'explanation', 'time_limit_seconds');
                if (props.deck.mode === 'quiz') {
                    form.options = form.entry_type === 'mcq' || form.entry_type === 'multi_select' ? ['', ''] : null;
                    form.correct_answer = form.entry_type === 'multi_select' ? [0] : (form.entry_type === 'true_false' ? true : (form.entry_type === 'short_answer' ? [''] : 0));
                }
            }
        },
    };

    if (isEdit) {
        form.put(route('editor.entries.update', [props.deck.id, props.entry.id]), options);
    } else {
        form.post(route('editor.entries.store', props.deck.id), options);
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <Link :href="route('editor.edit', deck.id)" class="text-xs underline inline-flex items-center gap-1 opacity-80">
                        <ArrowLeft class="w-3.5 h-3.5" /> Back to {{ deck.title }}
                    </Link>
                    <h1 class="text-xl font-bold mt-1">{{ isEdit ? 'Edit Entry' : 'Add Entry' }}</h1>
                    <p v-if="lastLocalSaveTime" class="text-xs opacity-60">Local draft auto-saved at {{ lastLocalSaveTime }}</p>
                </div>
                <span class="text-xs px-2.5 py-1 border rounded uppercase font-semibold" style="border-color: var(--border-color);">
                    {{ deck.mode }} Mode · {{ deck.entries_count }} entries
                </span>
            </div>

            <!-- Local Draft Recovery Prompt (FR-EDIT-02) -->
            <div v-if="hasLocalRecovery" class="p-3 border rounded flex items-center justify-between text-sm" style="border-color: var(--accent-primary); background: var(--bg-surface);">
                <span>Unsaved entry draft found in browser storage.</span>
                <div class="flex gap-2">
                    <button type="button" @click="restoreLocalDraft" class="px-3 py-1 rounded text-xs font-semibold" style="background: var(--accent-primary); color: var(--accent-text);">Restore</button>
                    <button type="button" @click="discardLocalDraft" class="px-3 py-1 border rounded text-xs">Discard</button>
                </div>
            </div>

            <!-- Validation Errors -->
            <div v-if="Object.keys(form.errors).length" class="p-3 border border-red-500 rounded text-xs text-red-600 space-y-1">
                <div v-for="(err, key) in form.errors" :key="key">{{ err }}</div>
            </div>

            <!-- Modular Entry Form -->
            <div class="p-5 border rounded space-y-5" style="background: var(--bg-surface); border-color: var(--border-color);">
                <FlashcardEntryFields v-if="deck.mode === 'flashcard'" :form="form" />
                <QuizEntryFields v-else :form="form" />

                <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t" style="border-color: var(--border-color);">
                    <Link :href="route('editor.edit', deck.id)" class="px-4 py-2 border rounded text-xs font-medium min-h-[44px] inline-flex items-center">
                        Cancel
                    </Link>

                    <button
                        v-if="!isEdit"
                        type="button"
                        @click="submit(true)"
                        :disabled="form.processing"
                        class="px-4 py-2 border rounded text-xs font-semibold inline-flex items-center gap-1.5 min-h-[44px]"
                        style="border-color: var(--border-color);"
                    >
                        <Plus class="w-4 h-4" /> Save & Add Another
                    </button>

                    <button
                        type="button"
                        @click="submit(false)"
                        :disabled="form.processing"
                        class="px-5 py-2 rounded text-xs font-semibold inline-flex items-center gap-1.5 min-h-[44px]"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Check class="w-4 h-4" /> {{ isEdit ? 'Update Entry' : 'Save & Return to Deck' }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>