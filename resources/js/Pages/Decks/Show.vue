<script setup>
import { ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PopupPanel from '@/Components/PopupPanel.vue';
import { ArrowLeft, Radio, Sparkles, Plus, Edit3, Play } from 'lucide-vue-next';

const props = defineProps({
    deck: Object,
    folders: Array,
});

const page = usePage();
const marks = () => page.props.auth.user.marks || [];

const hasMark = (entry, markId) =>
    entry.mark_assignments?.some(a => a.user_mark_id === markId);

const toggleMark = (entryId, markId) => {
    router.post(route('entries.marks.toggle', entryId), { user_mark_id: markId }, { preserveScroll: true });
};

// Host Session Modal State
const showHostModal = ref(false);
const hosting = ref(false);
const hostErrors = ref({});
const hostForm = ref({
    title: '',
    pacing: 'self_paced',
    show_answers_after: false,
    max_attempts_per_user: 1,
});

const openHostModal = () => {
    hostErrors.value = {};
    hostForm.value = {
        title: `${props.deck.title} — Class Session`,
        pacing: 'self_paced',
        show_answers_after: false,
        max_attempts_per_user: 1,
    };
    showHostModal.value = true;
};

const submitHostSession = async () => {
    hosting.value = true;
    hostErrors.value = {};
    try {
        const { data } = await window.axios.post('/api/v1/hosted-sessions', {
            title: hostForm.value.title,
            deck_ids: [props.deck.id],
            pacing: hostForm.value.pacing,
            show_answers_after: hostForm.value.show_answers_after,
            max_attempts_per_user: hostForm.value.max_attempts_per_user,
        });
        showHostModal.value = false;
        router.visit(route('host.show', data.hosted_session.id));
    } catch (e) {
        if (e.response?.status === 422) {
            hostErrors.value = e.response.data.errors || {};
        } else {
            hostErrors.value = { title: [e.response?.data?.message || 'Unable to create hosted session.'] };
        }
    } finally {
        hosting.value = false;
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto space-y-5 sm:space-y-6">
            <div>
                <Link
                    :href="route('decks.index')"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold opacity-80 hover:opacity-100 py-1"
                >
                    <ArrowLeft class="w-4 h-4 shrink-0" /> Back to My Decks
                </Link>
            </div>

            <!-- Deck Header & Action Cluster -->
            <div class="p-4 sm:p-5 border rounded-xl flex flex-col lg:flex-row lg:items-start justify-between gap-4 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                <div class="space-y-1.5 min-w-0">
                    <div class="text-[11px] sm:text-xs uppercase opacity-75">
                        {{ deck.mode }} · {{ deck.visibility }} · {{ deck.category || 'general' }}
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold break-words">{{ deck.title }}</h1>
                    <p v-if="deck.description" class="text-xs sm:text-sm opacity-80 leading-relaxed break-words">
                        {{ deck.description }}
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full lg:w-auto shrink-0">
                    <select
                        :value="deck.folder_id || ''"
                        @change="router.patch(route('decks.folder', deck.id), { folder_id: $event.target.value || null })"
                        aria-label="Assign folder"
                        class="w-full sm:w-auto px-3 py-2 min-h-[42px] border rounded-lg text-xs font-medium"
                        style="background: var(--bg-primary); border-color: var(--border-color);"
                    >
                        <option value="">Unfiled</option>
                        <option v-for="f in folders" :key="f.id" :value="f.id">{{ f.name }}</option>
                    </select>

                    <Link
                        :href="route('editor.entries.create', deck.id)"
                        class="w-full sm:w-auto justify-center inline-flex items-center gap-1.5 px-3 py-2 min-h-[42px] border rounded-lg text-xs font-semibold"
                        style="background: var(--bg-primary); border-color: var(--border-color);"
                    >
                        <Plus class="w-3.5 h-3.5 shrink-0" /> Add Entry
                    </Link>

                    <Link
                        :href="route('editor.edit', deck.id)"
                        class="w-full sm:w-auto justify-center inline-flex items-center gap-1.5 px-3 py-2 min-h-[42px] border rounded-lg text-xs font-semibold"
                        style="background: var(--bg-primary); border-color: var(--border-color);"
                    >
                        <Edit3 class="w-3.5 h-3.5 shrink-0" /> Edit Deck
                    </Link>

                    <button
                        type="button"
                        @click="openHostModal"
                        :disabled="deck.visibility === 'draft' || !deck.entries?.length"
                        :title="deck.visibility === 'draft' ? 'Publish or save deck as Private before hosting' : 'Generate a 6-character join code for students'"
                        class="w-full sm:w-auto justify-center inline-flex items-center gap-1.5 px-3 py-2 min-h-[42px] border rounded-lg text-xs font-semibold disabled:opacity-40"
                        style="background: var(--bg-primary); border-color: var(--border-color);"
                    >
                        <Radio class="w-3.5 h-3.5 shrink-0" style="color: var(--accent-primary);" />
                        Host Session
                    </button>

                    <Link
                        :href="route('study.session', { decks: deck.id })"
                        class="col-span-2 sm:w-auto justify-center inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-lg text-xs font-semibold"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Play class="w-3.5 h-3.5 shrink-0" /> Study Now
                    </Link>
                </div>
            </div>

            <!-- Entries List -->
            <div class="space-y-3">
                <div class="text-xs font-bold uppercase tracking-wider opacity-75">
                    Deck Entries ({{ deck.entries?.length || 0 }})
                </div>

                <div
                    v-if="!deck.entries?.length"
                    class="p-8 border rounded-lg text-center space-y-3"
                    style="background: var(--bg-surface); border-color: var(--border-color);"
                >
                    <p class="text-sm opacity-75">This deck has no entries yet.</p>
                    <Link
                        :href="route('editor.entries.create', deck.id)"
                        class="w-full sm:w-auto justify-center inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-lg text-xs font-semibold"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Plus class="w-4 h-4 shrink-0" /> Add First Entry
                    </Link>
                </div>

                <div
                    v-for="(entry, idx) in deck.entries"
                    :key="entry.id"
                    class="p-4 border rounded-lg space-y-2.5 min-w-0"
                    style="background: var(--bg-surface); border-color: var(--border-color);"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold opacity-80">Entry {{ idx + 1 }} ({{ entry.entry_type }})</span>
                        <div v-if="marks().length" class="flex flex-wrap gap-1.5">
                            <button
                                v-for="m in marks()"
                                :key="m.id"
                                type="button"
                                @click="toggleMark(entry.id, m.id)"
                                class="px-2.5 py-1 min-h-[34px] rounded text-xs border inline-flex items-center gap-1.5 transition"
                                :style="hasMark(entry, m.id) ? { borderColor: m.color, fontWeight: 'bold' } : { borderColor: 'var(--border-color)', opacity: 0.6 }"
                            >
                                <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: m.color }" />
                                <span>{{ m.name }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="text-sm font-medium whitespace-pre-line break-words">{{ entry.prompt }}</div>
                    <div v-if="entry.back_content" class="text-sm opacity-80 border-t pt-2.5 whitespace-pre-line break-words" style="border-color: var(--border-color);">
                        {{ entry.back_content }}
                    </div>
                    <div v-if="entry.options?.length" class="text-xs space-y-1 opacity-80 pt-1">
                        <div v-for="(opt, i) in entry.options" :key="i" class="break-words">• {{ opt }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Host Session Launch Modal -->
        <PopupPanel
            :show="showHostModal"
            title="Host Private / Live Session"
            @update:show="!$event && (showHostModal = false)"
        >
            <form @submit.prevent="submitHostSession" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1.5">
                        Room Title
                    </label>
                    <input
                        v-model="hostForm.title"
                        type="text"
                        required
                        class="w-full rounded-xl border px-3.5 py-2.5 min-h-[42px] text-sm"
                        style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                    />
                    <p v-if="hostErrors.title" class="text-xs text-red-500 mt-1">{{ hostErrors.title[0] }}</p>
                    <p v-if="hostErrors.deck_ids" class="text-xs text-red-500 mt-1">{{ hostErrors.deck_ids[0] }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1.5">
                            Room Pacing
                        </label>
                        <select
                            v-model="hostForm.pacing"
                            class="w-full rounded-xl border px-3 py-2.5 min-h-[42px] text-sm"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        >
                            <option value="self_paced">Self-Paced (Start Immediately)</option>
                            <option value="live">Live Lobby (Wait for Host)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1.5">
                            Max Attempts / Student
                        </label>
                        <input
                            v-model.number="hostForm.max_attempts_per_user"
                            type="number"
                            min="1"
                            max="10"
                            class="w-full rounded-xl border px-3 py-2.5 min-h-[42px] text-sm"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        />
                    </div>
                </div>

                <label
                    class="flex items-center justify-between gap-3 p-3 rounded-xl border cursor-pointer"
                    style="background: var(--bg-primary); border-color: var(--border-color);"
                >
                    <div class="min-w-0">
                        <div class="text-sm font-medium">Reveal Answer Key After Submission</div>
                        <div class="text-xs opacity-75 leading-relaxed">
                            Keep disabled during live assessments so early finishers cannot share answers.
                        </div>
                    </div>
                    <input v-model="hostForm.show_answers_after" type="checkbox" class="w-4 h-4 shrink-0 rounded" />
                </label>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="showHostModal = false"
                        class="w-full sm:w-auto justify-center px-4 py-2.5 min-h-[42px] rounded-xl border text-sm font-medium"
                        style="border-color: var(--border-color);"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="hosting"
                        class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 min-h-[42px] rounded-xl text-sm font-semibold disabled:opacity-50"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Sparkles class="w-4 h-4 shrink-0" />
                        {{ hosting ? 'Creating...' : 'Generate Join Code' }}
                    </button>
                </div>
            </form>
        </PopupPanel>
    </AuthenticatedLayout>
</template>