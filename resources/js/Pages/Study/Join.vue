<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import QuizPlayer from '@/Pages/Study/Partials/QuizPlayer.vue';
import FlashcardPlayer from '@/Pages/Study/Partials/FlashcardPlayer.vue';
import StudyResult from '@/Pages/Study/Partials/StudyResult.vue';
import { KeyRound, Users, Loader2, ArrowRight, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    initialCode: {
        type: String,
        default: '',
    },
});

const page = usePage();
const joinCode = ref(props.initialCode || '');
const participantLabel = ref(page.props.auth?.user?.name || '');
const joining = ref(false);
const errorMessage = ref('');

// Active Session State
const stage = ref('enter_code'); // 'enter_code' | 'lobby' | 'playing' | 'result'
const hostedMeta = ref(null);
const sessionData = ref(null);
const entriesData = ref([]);
const lobbyParticipants = ref(1);
const resultPayload = ref(null);
let lobbyTimer = null;

// Player State (Orchestrates QuizPlayer & FlashcardPlayer)
const currentIndex = ref(0);
const answers = ref({});
const flaggedIds = ref(new Set());
const submitting = ref(false);
const startedAtMs = ref(null);

// Flashcard queue & counters
const flashcardQueue = ref([]);
const flashcardRatings = ref({ again: 0, hard: 0, good: 0, easy: 0 });

const currentQuizEntry = computed(() => entriesData.value[currentIndex.value] || null);
const currentFlashcardEntry = computed(() => flashcardQueue.value[0] || null);

const resetPlayerState = (entries) => {
    currentIndex.value = 0;
    answers.value = {};
    flaggedIds.value = new Set();
    submitting.value = false;
    startedAtMs.value = Date.now();
    flashcardQueue.value = [...entries];
    flashcardRatings.value = { again: 0, hard: 0, good: 0, easy: 0 };
};

const submitJoin = async () => {
    if (!joinCode.value.trim()) return;
    joining.value = true;
    errorMessage.value = '';

    try {
        const { data } = await window.axios.post('/api/v1/hosted-sessions/join', {
            join_code: joinCode.value.trim().toUpperCase(),
            participant_label: participantLabel.value.trim(),
        });

        hostedMeta.value = data.hosted_session;
        sessionData.value = data.session;
        entriesData.value = data.entries || [];
        resetPlayerState(entriesData.value);

        if (data.hosted_session.pacing === 'live' && data.hosted_session.status === 'lobby') {
            stage.value = 'lobby';
            startLobbyPolling();
        } else {
            stage.value = 'playing';
            startedAtMs.value = Date.now();
        }
    } catch (e) {
        errorMessage.value = e.response?.data?.errors?.join_code?.[0]
            || e.response?.data?.message
            || 'Unable to join session.';
    } finally {
        joining.value = false;
    }
};

const startLobbyPolling = () => {
    stopLobbyPolling();
    lobbyTimer = setInterval(async () => {
        if (!hostedMeta.value) return;
        try {
            const { data } = await window.axios.get(`/api/v1/hosted-sessions/${hostedMeta.value.id}/lobby-status`);
            lobbyParticipants.value = data.participants_count || 1;
            if (data.status === 'active') {
                stopLobbyPolling();
                startedAtMs.value = Date.now();
                stage.value = 'playing';
            } else if (data.status === 'ended') {
                stopLobbyPolling();
                errorMessage.value = 'The host ended this session before starting.';
                stage.value = 'enter_code';
            }
        } catch (e) {
            console.error('Lobby poll failed', e);
        }
    }, 2500);
};

const stopLobbyPolling = () => {
    if (lobbyTimer) {
        clearInterval(lobbyTimer);
        lobbyTimer = null;
    }
};

const toggleFlag = () => {
    const id = currentQuizEntry.value?.id;
    if (!id) return;
    const next = new Set(flaggedIds.value);
    if (next.has(id)) next.delete(id);
    else next.add(id);
    flaggedIds.value = next;
};

const getDurationSeconds = () => {
    if (!startedAtMs.value) return 0;
    return Math.max(1, Math.round((Date.now() - startedAtMs.value) / 1000));
};

const submitQuiz = async () => {
    if (!sessionData.value || submitting.value) return;
    submitting.value = true;
    errorMessage.value = '';

    const formattedAnswers = entriesData.value.map((entry) => ({
        deck_entry_id: entry.id,
        answer: answers.value[entry.id] ?? null,
    }));

    try {
        const { data } = await window.axios.post(`/api/v1/study/sessions/${sessionData.value.id}/submit-quiz`, {
            answers: formattedAnswers,
            duration_seconds: getDurationSeconds(),
        });
        resultPayload.value = data;
        stage.value = 'result';
    } catch (e) {
        errorMessage.value = e.response?.data?.message || 'Failed to submit quiz.';
    } finally {
        submitting.value = false;
    }
};

const handleFlashcardRate = async (rating) => {
    const card = currentFlashcardEntry.value;
    if (!card || !sessionData.value || submitting.value) return;
    submitting.value = true;
    errorMessage.value = '';

    try {
        const { data } = await window.axios.post(`/api/v1/study/sessions/${sessionData.value.id}/rate`, {
            entry_id: card.id,
            rating,
            duration_seconds: getDurationSeconds(),
        });

        flashcardRatings.value[rating] = (flashcardRatings.value[rating] || 0) + 1;
        const remaining = flashcardQueue.value.slice(1);
        if (rating === 'again') {
            remaining.push(card);
        }
        flashcardQueue.value = remaining;

        if (remaining.length === 0) {
            resultPayload.value = data;
            stage.value = 'result';
        }
    } catch (e) {
        errorMessage.value = e.response?.data?.message || 'Failed to record card rating.';
    } finally {
        submitting.value = false;
    }
};

onMounted(() => {
    if (props.initialCode) {
        submitJoin();
    }
});

onUnmounted(() => stopLobbyPolling());
</script>

<template>
    <Head title="Join Hosted Session" />

    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-10">
            <!-- Stage 1: Join Code Form -->
            <div v-if="stage === 'enter_code'" class="max-w-md mx-auto">
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-6 sm:p-8 shadow-sm space-y-6">
                    <div class="text-center space-y-2">
                        <div class="w-12 h-12 rounded-2xl bg-[var(--accent-primary)]/10 text-[var(--accent-primary)] flex items-center justify-center mx-auto">
                            <KeyRound class="w-6 h-6" />
                        </div>
                        <h1 class="text-xl font-bold text-[var(--text-primary)]">Join a Hosted Session</h1>
                        <p class="text-xs text-[var(--text-secondary)]">
                            Enter the 6-character room code shared by your teacher or host.
                        </p>
                    </div>

                    <form @submit.prevent="submitJoin" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                                Room Join Code
                            </label>
                            <input
                                v-model="joinCode"
                                type="text"
                                maxlength="8"
                                required
                                placeholder="K7M2P9"
                                class="w-full text-center font-mono text-2xl font-extrabold uppercase tracking-[0.25em] rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] py-3 text-[var(--text-primary)] focus:border-[var(--accent-primary)] focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                                Display Name on Leaderboard
                            </label>
                            <input
                                v-model="participantLabel"
                                type="text"
                                maxlength="80"
                                required
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] px-3.5 py-2.5 text-sm text-[var(--text-primary)] focus:border-[var(--accent-primary)] focus:outline-none"
                            />
                        </div>

                        <p v-if="errorMessage" class="text-xs font-medium text-red-500 text-center">
                            {{ errorMessage }}
                        </p>

                        <button
                            type="submit"
                            :disabled="joining || !joinCode.trim()"
                            class="w-full inline-flex items-center justify-center gap-2 py-3 rounded-xl bg-[var(--accent-primary)] text-white text-sm font-semibold shadow-sm hover:opacity-95 disabled:opacity-50 transition"
                        >
                            <span>{{ joining ? 'Joining Room...' : 'Enter Session' }}</span>
                            <ArrowRight class="w-4 h-4" />
                        </button>
                    </form>
                </div>
            </div>

            <!-- Stage 2: Live Lobby Waiting Room -->
            <div v-else-if="stage === 'lobby'" class="max-w-md mx-auto">
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-8 text-center space-y-5">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 text-amber-500 text-xs font-bold uppercase">
                        <Loader2 class="w-3.5 h-3.5 animate-spin" />
                        Waiting for Host to Start
                    </div>

                    <div>
                        <h2 class="text-xl font-bold text-[var(--text-primary)]">{{ hostedMeta?.title }}</h2>
                        <p class="text-xs text-[var(--text-secondary)] mt-1">
                            Room Code: <span class="font-mono font-bold text-[var(--accent-primary)]">{{ hostedMeta?.join_code }}</span>
                        </p>
                    </div>

                    <div class="p-4 rounded-xl bg-[var(--bg-primary)] border border-[var(--border-subtle)] flex items-center justify-center gap-2 text-sm font-semibold text-[var(--text-primary)]">
                        <Users class="w-4 h-4 text-[var(--accent-primary)]" />
                        {{ lobbyParticipants }} participant(s) in lobby
                    </div>

                    <p class="text-xs text-[var(--text-secondary)]">
                        Your session will start automatically as soon as the host clicks <strong>Start Session</strong>.
                    </p>
                </div>
            </div>

            <!-- Stage 3: Active Study Player -->
            <div v-else-if="stage === 'playing' && sessionData">
                <div class="mb-4 px-4 py-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-center justify-between text-xs">
                    <span class="font-semibold text-[var(--text-primary)]">{{ hostedMeta?.title }}</span>
                    <div class="flex items-center gap-3">
                        <span v-if="sessionData.mode === 'quiz'" class="opacity-70">
                            Question {{ currentIndex + 1 }} / {{ entriesData.length }}
                        </span>
                        <span v-else class="opacity-70">
                            {{ flashcardQueue.length }} card(s) left
                        </span>
                        <span class="font-mono font-bold text-[var(--accent-primary)]">Code: {{ hostedMeta?.join_code }}</span>
                    </div>
                </div>

                <p v-if="errorMessage" class="mb-3 text-xs font-medium text-red-500">
                    {{ errorMessage }}
                </p>

                <QuizPlayer
                    v-if="sessionData.mode === 'quiz' && currentQuizEntry"
                    :entries="entriesData"
                    :entry="currentQuizEntry"
                    :current-index="currentIndex"
                    :answers="answers"
                    :flagged-ids="flaggedIds"
                    :submitting="submitting"
                    @update:answer="(val) => (answers[currentQuizEntry.id] = val)"
                    @toggle-flag="toggleFlag"
                    @jump="(idx) => (currentIndex = idx)"
                    @prev="currentIndex = Math.max(0, currentIndex - 1)"
                    @next="currentIndex = Math.min(entriesData.length - 1, currentIndex + 1)"
                    @submit="submitQuiz"
                />

                <FlashcardPlayer
                    v-else-if="currentFlashcardEntry"
                    :entry="currentFlashcardEntry"
                    :submitting="submitting"
                    @rate="handleFlashcardRate"
                />

                <div
                    v-else
                    class="p-8 text-center rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-sm text-[var(--text-secondary)]"
                >
                    No questions or flashcards found in this hosted session.
                </div>
            </div>

            <!-- Stage 4: Result Summary -->
            <div v-else-if="stage === 'result' && resultPayload">
                <div
                    v-if="resultPayload.answers_revealed === false"
                    class="mb-4 p-3.5 rounded-xl border border-amber-500/30 bg-amber-500/10 text-amber-500 text-xs flex items-center gap-2"
                >
                    <ShieldCheck class="w-4 h-4 shrink-0" />
                    Your score has been recorded on the host's leaderboard. The answer key is currently hidden by the host.
                </div>

                <StudyResult
                    :result="resultPayload"
                    :mode="sessionData?.mode || 'quiz'"
                    @restart="stage = 'enter_code'"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>