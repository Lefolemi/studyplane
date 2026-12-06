<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Play, RotateCcw, CheckCircle2, XCircle, Flag, Clock,
    Flame, ChevronLeft, ChevronRight, Sparkles, Tag, Layers
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    initialDeckIds: { type: Array, default: () => [] },
    initialShuffle: { type: Boolean, default: true },
    initialDueOnly: { type: Boolean, default: false },
    initialMarkIds: { type: Array, default: () => [] },
    availableDecks: { type: Array, default: () => [] },
});

const page = usePage();
const userMarks = computed(() => page.props.auth?.user?.marks || []);

// Setup state
const selectedDeckIds = ref([...props.initialDeckIds]);
const shuffle = ref(props.initialShuffle);
const dueOnly = ref(props.initialDueOnly);
const selectedMarkIds = ref([...props.initialMarkIds]);
const setupError = ref('');
const starting = ref(false);

// Active session state
const session = ref(null);
const entries = ref([]);
const currentIndex = ref(0);
const isFlipped = ref(false);
const submitting = ref(false);
const sessionStartTime = ref(Date.now());
const cardStartTime = ref(Date.now());

// Quiz-specific state
const quizAnswers = ref({}); // { [entryId]: value }
const flaggedIds = ref(new Set());
const convertFlagMarkId = ref('');
const quizSummary = ref(null);
const timeLeft = ref(null);
let timerInterval = null;

// Flashcard completion state
const flashcardDone = ref(false);
const lastStreak = ref(null);

const currentEntry = computed(() => entries.value[currentIndex.value] || null);

const selectedMode = computed(() => {
    if (selectedDeckIds.value.length === 0) return null;
    const first = props.availableDecks.find(d => d.id === selectedDeckIds.value[0]);
    return first?.mode || null;
});

const toggleDeckSelection = (deck) => {
    setupError.value = '';
    const idx = selectedDeckIds.value.indexOf(deck.id);
    if (idx > -1) {
        selectedDeckIds.value.splice(idx, 1);
    } else {
        if (selectedMode.value && selectedMode.value !== deck.mode) {
            setupError.value = 'Cannot mix Flashcard and Quiz decks in the same session.';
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

const startSession = async () => {
    if (selectedDeckIds.value.length === 0) {
        setupError.value = 'Select at least one deck to start.';
        return;
    }

    starting.value = true;
    setupError.value = '';

    try {
        const { data } = await axios.post('/api/v1/study/sessions', {
            deck_ids: selectedDeckIds.value,
            shuffle: shuffle.value,
            due_only: dueOnly.value,
            mark_ids: selectedMarkIds.value.length ? selectedMarkIds.value : undefined,
        });

        session.value = data.session;
        entries.value = data.entries;
        currentIndex.value = 0;
        isFlipped.value = false;
        quizAnswers.value = {};
        flaggedIds.value = new Set();
        quizSummary.value = null;
        flashcardDone.value = false;
        sessionStartTime.value = Date.now();
        cardStartTime.value = Date.now();
        setupCardTimer();
    } catch (err) {
        setupError.value =
            err.response?.data?.errors?.deck_ids?.[0] ||
            err.response?.data?.message ||
            'Unable to start study session.';
    } finally {
        starting.value = false;
    }
};

// Per-question timer for Quiz mode
const clearCardTimer = () => {
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
};

const setupCardTimer = () => {
    clearCardTimer();
    if (!session.value || session.value.mode !== 'quiz' || !currentEntry.value) {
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
                nextCard();
            } else {
                submitQuizSession();
            }
        }
    }, 1000);
};

watch(currentIndex, () => {
    isFlipped.value = false;
    cardStartTime.value = Date.now();
    setupCardTimer();
});

// Toggle persistent UserMark on current entry
const entryHasMark = (entry, markId) => entry?.marks?.includes(markId);

const togglePersistentMark = async (markId) => {
    const entry = currentEntry.value;
    if (!entry) return;

    const exists = entry.marks.includes(markId);
    if (exists) {
        entry.marks = entry.marks.filter(id => id !== markId);
    } else {
        entry.marks.push(markId);
    }

    try {
        await axios.post(`/api/v1/entries/${entry.id}/marks/toggle`, {
            user_mark_id: markId,
        });
    } catch {
        // Revert on failure
        if (exists) entry.marks.push(markId);
        else entry.marks = entry.marks.filter(id => id !== markId);
    }
};

// Flashcard SM-2 rating
const rateCard = async (rating) => {
    if (!currentEntry.value || submitting.value) return;
    submitting.value = true;

    const spent = Math.max(1, Math.round((Date.now() - cardStartTime.value) / 1000));

    try {
        const { data } = await axios.post(`/api/v1/study/sessions/${session.value.id}/rate`, {
            deck_entry_id: currentEntry.value.id,
            rating,
            seconds_spent: spent,
        });

        session.value = data.session;
        lastStreak.value = data.streak;

        if (currentIndex.value < entries.value.length - 1) {
            currentIndex.value += 1;
        } else {
            flashcardDone.value = true;
        }
    } finally {
        submitting.value = false;
    }
};

// Quiz answer helpers
const setSingleAnswer = (val) => {
    quizAnswers.value[currentEntry.value.id] = val;
};

const toggleMultiOption = (optIndex) => {
    const id = currentEntry.value.id;
    const current = Array.isArray(quizAnswers.value[id]) ? [...quizAnswers.value[id]] : [];
    const pos = current.indexOf(optIndex);
    if (pos > -1) current.splice(pos, 1);
    else current.push(optIndex);
    quizAnswers.value[id] = current;
};

const toggleFlag = () => {
    const id = currentEntry.value.id;
    const next = new Set(flaggedIds.value);
    if (next.has(id)) next.delete(id);
    else next.add(id);
    flaggedIds.value = next;
};

const prevCard = () => {
    if (currentIndex.value > 0) currentIndex.value -= 1;
};

const nextCard = () => {
    if (currentIndex.value < entries.value.length - 1) currentIndex.value += 1;
};

const submitQuizSession = async () => {
    if (submitting.value) return;
    submitting.value = true;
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
};

// Keyboard shortcuts for Flashcard mode
const handleKeydown = (e) => {
    if (!session.value || session.value.mode !== 'flashcard' || flashcardDone.value) return;
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;

    if (e.code === 'Space') {
        e.preventDefault();
        isFlipped.value = !isFlipped.value;
    } else if (isFlipped.value) {
        if (e.key === '1') rateCard('again');
        if (e.key === '2') rateCard('hard');
        if (e.key === '3') rateCard('good');
        if (e.key === '4') rateCard('easy');
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
    if (props.initialDeckIds.length > 0) {
        startSession();
    }
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    clearCardTimer();
});
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-3xl mx-auto space-y-6">
            <!-- 1. SESSION SETUP / LAUNCHER -->
            <div v-if="!session" class="p-6 border rounded-lg space-y-6" style="background: var(--bg-surface); border-color: var(--border-color);">
                <div>
                    <h1 class="text-xl font-bold flex items-center gap-2">
                        <Sparkles class="w-5 h-5" /> Start Study Session
                    </h1>
                    <p class="text-xs opacity-75 mt-1">
                        Select one or more decks of the same mode (Flashcard or Quiz) to launch a focused session.
                    </p>
                </div>

                <div v-if="setupError" class="p-3 text-xs rounded border border-red-500 text-red-500">
                    {{ setupError }}
                </div>

                <!-- Deck Picker -->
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
                            class="p-3 border rounded text-left transition flex items-start justify-between gap-2"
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

                <!-- Filters & Options -->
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

                <div class="flex justify-end gap-2">
                    <Link :href="route('decks.index')" class="px-4 py-2 border rounded text-sm">Back to Decks</Link>
                    <button
                        type="button"
                        @click="startSession"
                        :disabled="starting || selectedDeckIds.length === 0"
                        class="px-5 py-2 rounded text-sm font-semibold flex items-center gap-2 disabled:opacity-50"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Play class="w-4 h-4" />
                        {{ starting ? 'Preparing...' : 'Begin Session' }}
                    </button>
                </div>
            </div>

            <!-- 2. FLASHCARD COMPLETION SCREEN -->
            <div v-else-if="flashcardDone" class="p-8 border rounded-lg text-center space-y-5" style="background: var(--bg-surface); border-color: var(--border-color);">
                <CheckCircle2 class="w-12 h-12 mx-auto text-emerald-500" />
                <div>
                    <h2 class="text-2xl font-bold">Flashcard Session Complete!</h2>
                    <p class="text-sm opacity-75 mt-1">All spaced-repetition intervals have been updated.</p>
                </div>

                <div class="grid grid-cols-3 gap-3 max-w-md mx-auto">
                    <div class="p-3 border rounded" style="border-color: var(--border-color);">
                        <div class="text-xs opacity-70">Reviewed</div>
                        <div class="text-xl font-bold">{{ entries.length }}</div>
                    </div>
                    <div class="p-3 border rounded" style="border-color: var(--border-color);">
                        <div class="text-xs opacity-70">Recalled</div>
                        <div class="text-xl font-bold text-emerald-500">{{ session.correct_count }}</div>
                    </div>
                    <div class="p-3 border rounded" style="border-color: var(--border-color);">
                        <div class="text-xs opacity-70">Streak</div>
                        <div class="text-xl font-bold flex items-center justify-center gap-1">
                            <Flame class="w-4 h-4 text-orange-500" /> {{ lastStreak?.current_streak ?? 1 }}d
                        </div>
                    </div>
                </div>

                <div class="flex justify-center gap-3 pt-2">
                    <button @click="resetToSetup" class="px-4 py-2 border rounded text-sm font-medium">New Session</button>
                    <Link :href="route('decks.index')" class="px-4 py-2 rounded text-sm font-semibold" style="background: var(--accent-primary); color: var(--accent-text);">
                        Back to Library
                    </Link>
                </div>
            </div>

            <!-- 3. QUIZ RESULTS BREAKDOWN -->
            <div v-else-if="quizSummary" class="space-y-6">
                <div class="p-6 border rounded-lg text-center space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <h2 class="text-2xl font-bold">Quiz Results</h2>
                    <div class="text-4xl font-extrabold">{{ quizSummary.score.percent }}%</div>
                    <p class="text-sm opacity-80">
                        {{ quizSummary.score.correct }} / {{ quizSummary.score.total }} correct · Max Streak: {{ quizSummary.score.max_streak }} · +{{ quizSummary.score.score_points }} pts
                    </p>
                    <p v-if="quizSummary.converted_flags_count > 0" class="text-xs font-semibold text-amber-500">
                        {{ quizSummary.converted_flags_count }} flagged item(s) saved to your selected Mark.
                    </p>
                    <div class="flex justify-center gap-3 pt-2">
                        <button @click="resetToSetup" class="px-4 py-2 border rounded text-sm font-medium">Study Again</button>
                        <Link :href="route('decks.index')" class="px-4 py-2 rounded text-sm font-semibold" style="background: var(--accent-primary); color: var(--accent-text);">
                            Done
                        </Link>
                    </div>
                </div>

                <div class="space-y-3">
                    <h3 class="text-sm font-bold uppercase opacity-75">Question Review</h3>
                    <div
                        v-for="(item, i) in quizSummary.results"
                        :key="item.deck_entry_id"
                        class="p-4 border rounded space-y-2"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold">Q{{ i + 1 }}</span>
                            <div class="flex items-center gap-2">
                                <span v-if="item.was_flagged" class="text-xs px-2 py-0.5 rounded bg-amber-500/20 text-amber-500 font-semibold">Flagged</span>
                                <span v-if="item.is_correct" class="text-xs text-emerald-500 font-bold flex items-center gap-1">
                                    <CheckCircle2 class="w-4 h-4" /> Correct
                                </span>
                                <span v-else class="text-xs text-red-500 font-bold flex items-center gap-1">
                                    <XCircle class="w-4 h-4" /> Incorrect
                                </span>
                            </div>
                        </div>
                        <div class="font-medium text-sm">{{ item.prompt }}</div>
                        <div class="text-xs opacity-80">
                            <strong>Your answer:</strong> {{ item.user_answer ?? 'No answer' }} ·
                            <strong>Correct:</strong> {{ item.correct_answer }}
                        </div>
                        <div v-if="item.explanation" class="text-xs opacity-75 border-t pt-2" style="border-color: var(--border-color);">
                            {{ item.explanation }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. ACTIVE PLAYER (FLASHCARD & QUIZ) -->
            <div v-else-if="currentEntry" class="space-y-4">
                <!-- Top Progress & Meta Bar -->
                <div class="flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2">
                        <button @click="resetToSetup" class="px-2.5 py-1.5 border rounded hover:opacity-80">Exit</button>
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
                        :style="entryHasMark(currentEntry, m.id) ? { borderColor: m.color, fontWeight: 'bold' } : { opacity: 0.5 }"
                    >
                        <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: m.color }" />
                        {{ m.name }}
                    </button>
                </div>

                <!-- A. FLASHCARD STAGE -->
                <div v-if="session.mode === 'flashcard'" class="space-y-4">
                    <div
                        @click="isFlipped = !isFlipped"
                        class="min-h-[280px] p-8 border rounded-xl flex flex-col justify-between cursor-pointer select-none transition"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="flex items-center justify-between text-[11px] uppercase opacity-60">
                            <span>{{ isFlipped ? 'Answer' : 'Prompt' }}</span>
                            <span>Click or press Space to flip</span>
                        </div>

                        <div class="my-auto py-6 text-center space-y-4">
                            <div class="text-xl font-semibold whitespace-pre-line">{{ currentEntry.prompt }}</div>

                            <div v-if="isFlipped" class="pt-5 border-t space-y-3" style="border-color: var(--border-color);">
                                <div class="text-lg font-medium whitespace-pre-line" style="color: var(--accent-primary);">
                                    {{ currentEntry.back_content }}
                                </div>
                                <div v-if="currentEntry.explanation" class="text-xs opacity-75 max-w-xl mx-auto">
                                    {{ currentEntry.explanation }}
                                </div>
                            </div>
                        </div>

                        <div class="text-center text-xs opacity-50">
                            <span v-if="currentEntry.progress">
                                Mastery: {{ currentEntry.progress.mastery_level }} · Interval: {{ currentEntry.progress.interval_days }}d
                            </span>
                            <span v-else>New Card</span>
                        </div>
                    </div>

                    <!-- SM-2 Rating Controls -->
                    <div v-if="!isFlipped" class="flex justify-center">
                        <button
                            @click="isFlipped = true"
                            class="px-6 py-2.5 rounded-md text-sm font-semibold"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            Show Answer
                        </button>
                    </div>

                    <div v-else class="grid grid-cols-4 gap-2">
                        <button
                            @click="rateCard('again')"
                            :disabled="submitting"
                            class="p-3 border rounded-lg text-center hover:border-red-500 transition"
                            style="background: var(--bg-surface); border-color: var(--border-color);"
                        >
                            <div class="text-xs font-bold text-red-500">1 · Again</div>
                            <div class="text-[11px] opacity-70">&lt; 1 day</div>
                        </button>
                        <button
                            @click="rateCard('hard')"
                            :disabled="submitting"
                            class="p-3 border rounded-lg text-center hover:border-amber-500 transition"
                            style="background: var(--bg-surface); border-color: var(--border-color);"
                        >
                            <div class="text-xs font-bold text-amber-500">2 · Hard</div>
                            <div class="text-[11px] opacity-70">0.8× interval</div>
                        </button>
                        <button
                            @click="rateCard('good')"
                            :disabled="submitting"
                            class="p-3 border rounded-lg text-center hover:border-emerald-500 transition"
                            style="background: var(--bg-surface); border-color: var(--border-color);"
                        >
                            <div class="text-xs font-bold text-emerald-500">3 · Good</div>
                            <div class="text-[11px] opacity-70">Standard</div>
                        </button>
                        <button
                            @click="rateCard('easy')"
                            :disabled="submitting"
                            class="p-3 border rounded-lg text-center hover:border-sky-500 transition"
                            style="background: var(--bg-surface); border-color: var(--border-color);"
                        >
                            <div class="text-xs font-bold text-sky-500">4 · Easy</div>
                            <div class="text-[11px] opacity-70">1.3× boost</div>
                        </button>
                    </div>
                </div>

                <!-- B. QUIZ ASSESSMENT STAGE -->
                <div v-else class="p-6 border rounded-xl space-y-5" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs uppercase font-bold opacity-70">{{ currentEntry.entry_type.replace('_', ' ') }}</span>
                        <button
                            type="button"
                            @click="toggleFlag"
                            class="px-2.5 py-1 rounded text-xs border flex items-center gap-1"
                            :class="flaggedIds.has(currentEntry.id) ? 'border-amber-500 text-amber-500 font-bold' : 'opacity-70'"
                        >
                            <Flag class="w-3.5 h-3.5" />
                            {{ flaggedIds.has(currentEntry.id) ? 'Flagged for review' : 'Flag question' }}
                        </button>
                    </div>

                    <div class="text-lg font-semibold whitespace-pre-line">{{ currentEntry.prompt }}</div>

                    <!-- MCQ -->
                    <div v-if="currentEntry.entry_type === 'mcq'" class="space-y-2">
                        <button
                            v-for="(opt, idx) in currentEntry.options"
                            :key="idx"
                            type="button"
                            @click="setSingleAnswer(idx)"
                            class="w-full p-3 border rounded-lg text-left text-sm flex items-center gap-3 transition"
                            :style="quizAnswers[currentEntry.id] === idx
                                ? 'border-color: var(--accent-primary); background: var(--bg-subtle); font-weight: 600;'
                                : 'border-color: var(--border-color);'"
                        >
                            <span class="w-6 h-6 rounded-full border flex items-center justify-center text-xs shrink-0">
                                {{ String.fromCharCode(65 + idx) }}
                            </span>
                            <span>{{ opt }}</span>
                        </button>
                    </div>

                    <!-- Multi Select -->
                    <div v-else-if="currentEntry.entry_type === 'multi_select'" class="space-y-2">
                        <div class="text-xs opacity-70">Select all that apply:</div>
                        <button
                            v-for="(opt, idx) in currentEntry.options"
                            :key="idx"
                            type="button"
                            @click="toggleMultiOption(idx)"
                            class="w-full p-3 border rounded-lg text-left text-sm flex items-center gap-3 transition"
                            :style="(quizAnswers[currentEntry.id] || []).includes(idx)
                                ? 'border-color: var(--accent-primary); background: var(--bg-subtle); font-weight: 600;'
                                : 'border-color: var(--border-color);'"
                        >
                            <input
                                type="checkbox"
                                :checked="(quizAnswers[currentEntry.id] || []).includes(idx)"
                                class="rounded pointer-events-none"
                            />
                            <span>{{ opt }}</span>
                        </button>
                    </div>

                    <!-- True / False -->
                    <div v-else-if="currentEntry.entry_type === 'true_false'" class="grid grid-cols-2 gap-3">
                        <button
                            v-for="val in [true, false]"
                            :key="String(val)"
                            type="button"
                            @click="setSingleAnswer(val)"
                            class="p-4 border rounded-lg text-center font-semibold text-sm transition"
                            :style="quizAnswers[currentEntry.id] === val
                                ? 'border-color: var(--accent-primary); background: var(--bg-subtle);'
                                : 'border-color: var(--border-color);'"
                        >
                            {{ val ? 'True' : 'False' }}
                        </button>
                    </div>

                    <!-- Short Answer -->
                    <div v-else class="space-y-2">
                        <input
                            type="text"
                            :value="quizAnswers[currentEntry.id] || ''"
                            @input="setSingleAnswer($event.target.value)"
                            placeholder="Type your answer..."
                            class="w-full px-3 py-2.5 border rounded-md text-sm"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        />
                    </div>

                    <!-- Quiz Footer Controls -->
                    <div class="pt-4 border-t flex flex-wrap items-center justify-between gap-3" style="border-color: var(--border-color);">
                        <button
                            type="button"
                            @click="prevCard"
                            :disabled="currentIndex === 0"
                            class="px-3 py-2 border rounded text-xs font-medium flex items-center gap-1 disabled:opacity-40"
                        >
                            <ChevronLeft class="w-4 h-4" /> Previous
                        </button>

                        <div v-if="flaggedIds.size > 0 && userMarks.length > 0 && currentIndex === entries.length - 1" class="flex items-center gap-2 text-xs">
                            <span>Save {{ flaggedIds.size }} flagged to:</span>
                            <select
                                v-model="convertFlagMarkId"
                                class="px-2 py-1 border rounded text-xs"
                                style="background: var(--bg-primary); border-color: var(--border-color);"
                            >
                                <option value="">Don't save</option>
                                <option v-for="m in userMarks" :key="m.id" :value="m.id">{{ m.name }}</option>
                            </select>
                        </div>

                        <button
                            v-if="currentIndex < entries.length - 1"
                            type="button"
                            @click="nextCard"
                            class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            Next <ChevronRight class="w-4 h-4" />
                        </button>

                        <button
                            v-else
                            type="button"
                            @click="submitQuizSession"
                            :disabled="submitting"
                            class="px-5 py-2 rounded text-xs font-semibold"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            {{ submitting ? 'Grading...' : 'Submit Quiz' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>