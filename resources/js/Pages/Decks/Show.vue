<script setup>
import { ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PopupPanel from '@/Components/PopupPanel.vue';
import { Radio, Sparkles } from 'lucide-vue-next';

const props = defineProps({
    deck: Object,
    folders: Array,
});

const page = usePage();
const marks = () => page.props.auth.user.marks;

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
        <div class="max-w-4xl mx-auto space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs uppercase opacity-75">{{ deck.mode }} · {{ deck.visibility }} · {{ deck.category }}</div>
                    <h1 class="text-2xl font-bold">{{ deck.title }}</h1>
                    <p v-if="deck.description" class="text-sm opacity-80 mt-1">{{ deck.description }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select
                        :value="deck.folder_id || ''"
                        @change="router.patch(route('decks.folder', deck.id), { folder_id: $event.target.value || null })"
                        class="px-2.5 py-2 border rounded text-xs"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <option value="">Unfiled</option>
                        <option v-for="f in folders" :key="f.id" :value="f.id">{{ f.name }}</option>
                    </select>

                    <Link :href="route('editor.entries.create', deck.id)" class="px-3 py-2 border rounded text-xs font-semibold">+ Add Entry</Link>
                    <Link :href="route('editor.edit', deck.id)" class="px-3 py-2 border rounded text-xs font-semibold">Edit Deck</Link>

                    <button
                        type="button"
                        @click="openHostModal"
                        :disabled="deck.visibility === 'draft' || !deck.entries?.length"
                        :title="deck.visibility === 'draft' ? 'Publish or save deck as Private before hosting' : 'Generate a 6-character join code for students'"
                        class="inline-flex items-center gap-1.5 px-3 py-2 border rounded text-xs font-semibold disabled:opacity-40"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <Radio class="w-3.5 h-3.5" style="color: var(--accent-primary);" />
                        Host Session
                    </button>

                    <Link
                        :href="route('study.session', { decks: deck.id })"
                        class="px-3 py-2 rounded text-xs font-semibold"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        Study Now
                    </Link>
                </div>
            </div>

            <div class="space-y-3">
                <div v-for="(entry, idx) in deck.entries" :key="entry.id" class="p-4 border rounded space-y-2" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold">Entry {{ idx + 1 }} ({{ entry.entry_type }})</span>
                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="m in marks()"
                                :key="m.id"
                                @click="toggleMark(entry.id, m.id)"
                                class="px-2 py-0.5 rounded text-xs border flex items-center gap-1"
                                :style="hasMark(entry, m.id) ? { borderColor: m.color, fontWeight: 'bold' } : { opacity: 0.5 }"
                            >
                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: m.color }" />
                                {{ m.name }}
                            </button>
                        </div>
                    </div>

                    <div class="text-sm font-medium">{{ entry.prompt }}</div>
                    <div v-if="entry.back_content" class="text-sm opacity-80 border-t pt-2" style="border-color: var(--border-color);">{{ entry.back_content }}</div>
                    <div v-if="entry.options" class="text-xs space-y-1 opacity-80">
                        <div v-for="(opt, i) in entry.options" :key="i">• {{ opt }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Host Session Launch Modal -->
        <PopupPanel :show="showHostModal" title="Host Private / Live Session" @close="showHostModal = false">
            <form @submit.prevent="submitHostSession" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1.5">
                        Room Title
                    </label>
                    <input
                        v-model="hostForm.title"
                        type="text"
                        required
                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm"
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
                            class="w-full rounded-xl border px-3 py-2 text-sm"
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
                            class="w-full rounded-xl border px-3 py-2 text-sm"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        />
                    </div>
                </div>

                <label
                    class="flex items-center justify-between p-3 rounded-xl border cursor-pointer"
                    style="background: var(--bg-primary); border-color: var(--border-color);"
                >
                    <div>
                        <div class="text-sm font-medium">Reveal Answer Key After Submission</div>
                        <div class="text-xs opacity-75">
                            Keep disabled during live assessments so early finishers cannot share answers.
                        </div>
                    </div>
                    <input v-model="hostForm.show_answers_after" type="checkbox" class="rounded" />
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="showHostModal = false"
                        class="px-4 py-2 rounded-xl border text-sm font-medium"
                        style="border-color: var(--border-color);"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="hosting"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold disabled:opacity-50"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Sparkles class="w-4 h-4" />
                        {{ hosting ? 'Creating...' : 'Generate Join Code' }}
                    </button>
                </div>
            </form>
        </PopupPanel>
    </AuthenticatedLayout>
</template>