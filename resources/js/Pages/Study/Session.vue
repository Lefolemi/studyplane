<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { Clock, Tag } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SessionSetup from './Partials/SessionSetup.vue';
import FlashcardPlayer from './Partials/FlashcardPlayer.vue';
import QuizPlayer from './Partials/QuizPlayer.vue';
import StudyResult from './Partials/StudyResult.vue';

const props = defineProps({
    initialDeckIds: { type: Array, default: () => [] },
    initialShuffle: { type: Boolean, default: true },
    initialDueOnly: { type: Boolean, default: false },
    initialMarkIds: { type: Array, default: () => [] },
    availableDecks: { type: Array, default: () => [] },
});

const page = usePage();
const userMarks = computed(() => page.props.auth?.user?.marks || []);

const starting = ref(false);
const savingMix = ref(false);
const setupError = ref('');
const sessionError = ref('');
const mixNotice = ref('');

const session = ref(null);
const entries = ref([]);
const currentIndex = ref(0);
const submitting = ref(false);
const sessionStartTime = ref(Date.now());
const cardStartTime = ref(Date.now());

const quizAnswers = ref({});
const flaggedIds = ref(new Set());
const convertFlagMarkId = ref('');
const quizSummary = ref(null);
const flashcardDone = ref(false);
const lastStreak = ref(null);
const timeLeft = ref(null);
let timerInterval = null;

const currentEntry = computed(() => entries.value[currentIndex.value] || null);
const isCompleted = computed(() => flashcardDone.value || quizSummary.value !== null);

const extractErrorMessage = (err, fallback) => {
    const errors = err.response?.data?.errors;
    if (errors) {
        const firstKey = Object.keys(errors)[0];
        if (firstKey && errors[firstKey]?.[0]) return errors[firstKey][0];
    }
    return err.response?.data?.message || fallback;
};

const clearCardTimer = () => {
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
};

const setupCardTimer = () => {
    clearCardTimer();
    if (!session.value || session.value.mode !== 'quiz' || !currentEntry.value || isCompleted.value) {
        timeLeft.value = null;
        return;
    }

    const limit = currentEntry.value.time_limit_seconds;
    if (!limit || limit <= 0) {
        timeLeft.value = null;
        return;
    }

    timeLeft.value = limit;
    timerInterval = setInterval(() => {
        if (timeLeft.value > 1) {
            timeLeft.value -= 1;
        } else {
            clearCardTimer();
            timeLeft.value = 0;
            if (currentIndex.value < entries.value.length - 1) {
                currentIndex.value += 1;
            } else {
                submitQuizSession();
            }
        }
    }, 1000);
};

watch(currentIndex, () => {
    cardStartTime.value = Date.now();
    setupCardTimer();
});

const startSession = async (payload) => {
    starting.value = true;
    setupError.value = '';
    sessionError.value = '';
    mixNotice.value = '';

    try {
        const { data } = await axios.post('/api/v1/study/sessions', payload);
        session.value = data.session;
        entries.value = data.entries;
        currentIndex.value = 0;
        quizAnswers.value = {};
        flaggedIds.value = new Set();
        convertFlagMarkId.value = '';
        quizSummary.value = null;
        flashcardDone.value = false;
        sessionStartTime.value = Date.now();
        cardStartTime.value = Date.now();
        setupCardTimer();
    } catch (err) {
        setupError.value = extractErrorMessage(err, 'Unable to start study session.');
    } finally {
        starting.value = false;
    }
};

const materializeMix = async (payload) => {
    savingMix.value = true;
    setupError.value = '';
    mixNotice.value = '';

    try {
        const { data } = await axios.post('/api/v1/decks/mix/materialize', payload);
        mixNotice.value = `Saved "${data.deck.title}" (${data.deck.entries_count} entries) to your library.`;
    } catch (err) {
        setupError.value = extractErrorMessage(err, 'Unable to save mixed deck.');
    } finally {
        savingMix.value = false;
    }
};

const retryMissedEntries = (missedEntryIds) => {
    if (!session.value || !missedEntryIds?.length) return;
    startSession({
        deck_ids: session.value.source_deck_ids,
        entry_ids: missedEntryIds,
        filter_type: 'missed_retry',
        shuffle: false,
    });
};

const togglePersistentMark = async (markId) => {
    const entry = currentEntry.value;
    if (!entry) return;

    const exists = entry.marks.includes(markId);
    entry.marks = exists
        ? entry.marks.filter(id => id !== markId)
        : [...entry.marks, markId];

    try {
        await axios.post(`/api/v1/entries/${entry.id}/marks/toggle`, { user_mark_id: markId });
    } catch {
        entry.marks = exists
            ? [...entry.marks, markId]
            : entry.marks.filter(id => id !== markId);
    }
};

const rateCard = async (rating) => {
    if (!currentEntry.value || submitting.value) return;
    submitting.value = true;
    sessionError.value = '';

    const spent = Math.max(1, Math.round((Date.now() - cardStartTime.value) / 1000));
    const activeCard = currentEntry.value;

    try {
        const { data } = await axios.post(`/api/v1/study/sessions/${session.value.id}/rate`, {
            deck_entry_id: activeCard.id,
            rating,
            seconds_spent: spent,
        });

        session.value = data.session;
        lastStreak.value = data.streak;

        if (data.requeue) {
            entries.value.push({ ...activeCard, progress: data.progress });
        }

        if (currentIndex.value < entries.value.length - 1) {
            currentIndex.value += 1;
        } else {
            flashcardDone.value = true;
        }
    } catch (err) {
        sessionError.value = extractErrorMessage(err, 'Failed to record flashcard rating.');
    } finally {
        submitting.value = false;
    }
};

const toggleFlag = () => {
    const id = currentEntry.value.id;
    const next = new Set(flaggedIds.value);
    if (next.has(id)) next.delete(id);
    else next.add(id);
    flaggedIds.value = next;
};

const submitQuizSession = async () => {
    if (submitting.value || !session.value) return;
    submitting.value = true;
    sessionError.value = '';
    clearCardTimer();

    const totalSeconds = Math.max(1, Math.round((Date.now() - sessionStartTime.value) / 1000));
    const answersPayload = entries.value.map(e => ({
        deck_entry_id: e.id,
        answer: quizAnswers.value[e.id] ?? null,
    }));

    try {
        const { data } = await axios.post(`/api/v1/study/sessions/${session.value.id}/submit-quiz`, {
            answers: answersPayload,
            flagged_entry_ids: Array.from(flaggedIds.value),
            convert_flags_to_mark_id: convertFlagMarkId.value ? Number(convertFlagMarkId.value) : null,
            seconds_spent: totalSeconds,
        });

        quizSummary.value = data;
        lastStreak.value = data.streak;
    } catch (err) {
        sessionError.value = extractErrorMessage(err, 'Failed to submit quiz. Please try again.');
    } finally {
        submitting.value = false;
    }
};

const resetToSetup = () => {
    clearCardTimer();
    session.value = null;
    entries.value = [];
    quizSummary.value = null;
    flashcardDone.value = false;
    sessionError.value = '';
    mixNotice.value = '';
};

onMounted(() => {
    if (props.initialDeckIds.length > 0) {
        startSession({
            deck_ids: props.initialDeckIds,
            shuffle: props.initialShuffle,
            due_only: props.initialDueOnly,
            mark_ids: props.initialMarkIds.length ? props.initialMarkIds : undefined,
        });
    }
});

onUnmounted(() => clearCardTimer());
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-3xl mx-auto space-y-6">
            <SessionSetup
                v-if="!session"
                :available-decks="availableDecks"
                :user-marks="userMarks"
                :initial-deck-ids="initialDeckIds"
                :initial-shuffle="initialShuffle"
                :initial-due-only="initialDueOnly"
                :initial-mark-ids="initialMarkIds"
                :starting="starting"
                :saving-mix="savingMix"
                :server-error="setupError"
                :mix-notice="mixNotice"
                @start="startSession"
                @materialize-mix="materializeMix"
            />

            <StudyResult
                v-else-if="isCompleted"
                :mode="session.mode"
                :session="session"
                :entries-count="entries.length"
                :quiz-summary="quizSummary"
                :streak="lastStreak"
                :saving-mix="savingMix"
                :mix-notice="mixNotice"
                @restart="resetToSetup"
                @retry-missed="retryMissedEntries"
                @materialize-mix="materializeMix"
            />

            <div v-else-if="currentEntry" class="space-y-4">
                <div v-if="sessionError" class="p-3 text-xs rounded border border-red-500 text-red-500">
                    {{ sessionError }}
                </div>

                <!-- Top Progress & Meta Bar -->
                <div class="flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2">
                        <button type="button" @click="resetToSetup" class="px-2.5 py-1.5 border rounded hover:opacity-80">Exit</button>
                        <span class="font-semibold">{{ currentEntry.deck_title }}</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span v-if="timeLeft !== null" class="flex items-center gap-1 font-mono font-bold text-amber-500">
                            <Clock class="w-3.5 h-3.5" /> {{ timeLeft }}s
                        </span>
                        <span class="font-bold">{{ currentIndex + 1 }} / {{ entries.length }}</span>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="w-full h-1.5 rounded-full overflow-hidden" style="background: var(--bg-subtle);">
                    <div
                        class="h-full transition-all duration-300"
                        :style="{
                            width: `${((currentIndex + 1) / entries.length) * 100}%`,
                            background: 'var(--accent-primary)'
                        }"
                    />
                </div>

                <!-- Persistent Mark Bar -->
                <div v-if="userMarks.length > 0" class="flex flex-wrap items-center gap-1.5">
                    <Tag class="w-3.5 h-3.5 opacity-60 mr-1" />
                    <button
                        v-for="m in userMarks"
                        :key="m.id"
                        type="button"
                        @click="togglePersistentMark(m.id)"
                        class="px-2 py-0.5 rounded text-xs border flex items-center gap-1 transition"
                        :style="currentEntry.marks?.includes(m.id) ? { borderColor: m.color, fontWeight: 'bold' } : { opacity: 0.5 }"
                    >
                        <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: m.color }" />
                        {{ m.name }}
                    </button>
                </div>

                <FlashcardPlayer
                    v-if="session.mode === 'flashcard'"
                    :entry="currentEntry"
                    :submitting="submitting"
                    @rate="rateCard"
                />

                <QuizPlayer
                    v-else
                    :entries="entries"
                    :entry="currentEntry"
                    :current-index="currentIndex"
                    :answers="quizAnswers"
                    :flagged-ids="flaggedIds"
                    :user-marks="userMarks"
                    v-model:convert-flag-mark-id="convertFlagMarkId"
                    :submitting="submitting"
                    @update:answer="val => (quizAnswers[currentEntry.id] = val)"
                    @toggle-flag="toggleFlag"
                    @jump="idx => (currentIndex = idx)"
                    @prev="currentIndex > 0 && (currentIndex -= 1)"
                    @next="currentIndex < entries.length - 1 && (currentIndex += 1)"
                    @submit="submitQuizSession"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>