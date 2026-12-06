<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { CheckCircle2, XCircle, Flame, Trophy, RotateCcw, BarChart3, RefreshCw, FolderPlus } from 'lucide-vue-next';

const props = defineProps({
    mode: { type: String, required: true },
    session: { type: Object, default: () => ({}) },
    entriesCount: { type: Number, default: 0 },
    quizSummary: { type: Object, default: null },
    streak: { type: Object, default: null },
    savingMix: { type: Boolean, default: false },
    mixNotice: { type: String, default: '' },
});

const emit = defineEmits(['restart', 'retry-missed', 'materialize-mix']);

const showSaveMix = ref(false);
const mixTitle = ref('');

const isMixedSession = computed(() => (props.session?.source_deck_ids?.length ?? 0) >= 2);
const missedIds = computed(() => props.quizSummary?.missed_entry_ids || []);

const flashcardAccuracy = computed(() => {
    if (!props.entriesCount) return 0;
    return Math.round(((props.session?.correct_count ?? 0) / props.entriesCount) * 100);
});

const handleSaveMix = () => {
    if (mixTitle.value.trim().length < 3) return;
    emit('materialize-mix', {
        title: mixTitle.value.trim(),
        deck_ids: props.session.source_deck_ids,
    });
    showSaveMix.value = false;
    mixTitle.value = '';
};
</script>

<template>
    <!-- A. QUIZ RESULT SCREEN -->
    <div v-if="mode === 'quiz' && quizSummary" class="space-y-6">
        <div class="p-6 border rounded-xl text-center space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
            <Trophy class="w-10 h-10 mx-auto text-amber-500" />
            <div>
                <h2 class="text-2xl font-bold">Quiz Results</h2>
                <p class="text-xs opacity-75 mt-1">Session graded and recorded to your telemetry history.</p>
            </div>

            <div class="text-5xl font-extrabold">{{ quizSummary.score?.percent ?? 0 }}%</div>

            <div class="grid grid-cols-3 gap-3 max-w-md mx-auto text-xs">
                <div class="p-3 border rounded" style="border-color: var(--border-color);">
                    <div class="opacity-70">Score</div>
                    <div class="text-base font-bold">{{ quizSummary.score?.correct ?? 0 }} / {{ quizSummary.score?.total ?? 0 }}</div>
                </div>
                <div class="p-3 border rounded" style="border-color: var(--border-color);">
                    <div class="opacity-70">Points</div>
                    <div class="text-base font-bold">+{{ quizSummary.score?.score_points ?? 0 }}</div>
                </div>
                <div class="p-3 border rounded" style="border-color: var(--border-color);">
                    <div class="opacity-70">Daily Streak</div>
                    <div class="text-base font-bold flex items-center justify-center gap-1">
                        <Flame class="w-4 h-4 text-orange-500" /> {{ streak?.current_streak ?? 1 }}d
                    </div>
                </div>
            </div>

            <p v-if="quizSummary.converted_flags_count > 0" class="text-xs font-semibold text-amber-500">
                {{ quizSummary.converted_flags_count }} flagged item(s) saved to your selected Mark.
            </p>

            <p v-if="mixNotice" class="text-xs font-semibold text-emerald-500">
                {{ mixNotice }}
            </p>

            <div v-if="showSaveMix" class="max-w-md mx-auto p-3 border rounded-lg flex items-center gap-2" style="background: var(--bg-subtle); border-color: var(--border-color);">
                <input
                    v-model="mixTitle"
                    type="text"
                    placeholder="New deck title..."
                    class="flex-1 px-3 py-1.5 border rounded text-xs"
                    style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                />
                <button type="button" @click="handleSaveMix" :disabled="savingMix" class="px-3 py-1.5 rounded text-xs font-semibold" style="background: var(--accent-primary); color: var(--accent-text);">
                    Save
                </button>
            </div>

            <div class="flex flex-wrap justify-center gap-3 pt-2">
                <button
                    v-if="missedIds.length > 0"
                    type="button"
                    @click="emit('retry-missed', missedIds)"
                    class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5 border border-amber-500 text-amber-500"
                >
                    <RefreshCw class="w-3.5 h-3.5" /> Retry Missed Entries ({{ missedIds.length }})
                </button>
                <button
                    v-if="isMixedSession && !showSaveMix"
                    type="button"
                    @click="showSaveMix = true"
                    class="px-4 py-2 border rounded text-xs font-semibold flex items-center gap-1.5"
                    style="border-color: var(--border-color);"
                >
                    <FolderPlus class="w-3.5 h-3.5" /> Save Mix as New Deck
                </button>
                <button
                    type="button"
                    @click="emit('restart')"
                    class="px-4 py-2 border rounded text-xs font-semibold flex items-center gap-1.5"
                    style="border-color: var(--border-color);"
                >
                    <RotateCcw class="w-3.5 h-3.5" /> Study Again
                </button>
                <Link
                    :href="route('statistics.index')"
                    class="px-4 py-2 border rounded text-xs font-semibold flex items-center gap-1.5"
                    style="border-color: var(--border-color);"
                >
                    <BarChart3 class="w-3.5 h-3.5" /> View Analytics
                </Link>
                <Link
                    :href="route('decks.index')"
                    class="px-5 py-2 rounded text-xs font-semibold"
                    style="background: var(--accent-primary); color: var(--accent-text);"
                >
                    Back to Library
                </Link>
            </div>
        </div>

        <!-- Question-by-Question Breakdown -->
        <div v-if="quizSummary.results?.length" class="space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider opacity-75">Question Review</h3>
            <div
                v-for="(item, i) in quizSummary.results"
                :key="item.deck_entry_id"
                class="p-4 border rounded-lg space-y-2"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold">Question {{ i + 1 }}</span>
                    <div class="flex items-center gap-2">
                        <span v-if="item.was_flagged" class="text-[11px] px-2 py-0.5 rounded bg-amber-500/20 text-amber-500 font-semibold">Flagged</span>
                        <span v-if="item.is_correct" class="text-xs text-emerald-500 font-bold flex items-center gap-1">
                            <CheckCircle2 class="w-4 h-4" /> Correct
                        </span>
                        <span v-else class="text-xs text-red-500 font-bold flex items-center gap-1">
                            <XCircle class="w-4 h-4" /> Incorrect
                        </span>
                    </div>
                </div>
                <div class="font-medium text-sm">{{ item.prompt }}</div>
                <div class="text-xs opacity-85">
                    <strong>Your answer:</strong> {{ item.user_answer ?? 'No answer' }} ·
                    <strong>Correct:</strong> {{ item.correct_answer }}
                </div>
                <div v-if="item.explanation" class="text-xs opacity-75 border-t pt-2" style="border-color: var(--border-color);">
                    {{ item.explanation }}
                </div>
            </div>
        </div>
    </div>

    <!-- B. FLASHCARD RESULT SCREEN -->
    <div v-else class="p-8 border rounded-xl text-center space-y-5" style="background: var(--bg-surface); border-color: var(--border-color);">
        <CheckCircle2 class="w-12 h-12 mx-auto text-emerald-500" />
        <div>
            <h2 class="text-2xl font-bold">Flashcard Session Complete!</h2>
            <p class="text-xs opacity-75 mt-1">All SM-2 spaced-repetition intervals have been updated.</p>
        </div>

        <div class="grid grid-cols-3 gap-3 max-w-md mx-auto">
            <div class="p-3 border rounded" style="border-color: var(--border-color);">
                <div class="text-xs opacity-70">Reviewed</div>
                <div class="text-xl font-bold">{{ entriesCount }}</div>
            </div>
            <div class="p-3 border rounded" style="border-color: var(--border-color);">
                <div class="text-xs opacity-70">Recalled</div>
                <div class="text-xl font-bold text-emerald-500">{{ session?.correct_count ?? 0 }} ({{ flashcardAccuracy }}%)</div>
            </div>
            <div class="p-3 border rounded" style="border-color: var(--border-color);">
                <div class="text-xs opacity-70">Streak</div>
                <div class="text-xl font-bold flex items-center justify-center gap-1">
                    <Flame class="w-4 h-4 text-orange-500" /> {{ streak?.current_streak ?? 1 }}d
                </div>
            </div>
        </div>

        <p v-if="mixNotice" class="text-xs font-semibold text-emerald-500">
            {{ mixNotice }}
        </p>

        <div v-if="showSaveMix" class="max-w-md mx-auto p-3 border rounded-lg flex items-center gap-2" style="background: var(--bg-subtle); border-color: var(--border-color);">
            <input
                v-model="mixTitle"
                type="text"
                placeholder="New deck title..."
                class="flex-1 px-3 py-1.5 border rounded text-xs"
                style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
            />
            <button type="button" @click="handleSaveMix" :disabled="savingMix" class="px-3 py-1.5 rounded text-xs font-semibold" style="background: var(--accent-primary); color: var(--accent-text);">
                Save
            </button>
        </div>

        <div class="flex flex-wrap justify-center gap-3 pt-2">
            <button
                v-if="isMixedSession && !showSaveMix"
                type="button"
                @click="showSaveMix = true"
                class="px-4 py-2 border rounded text-xs font-semibold flex items-center gap-1.5"
                style="border-color: var(--border-color);"
            >
                <FolderPlus class="w-3.5 h-3.5" /> Save Mix as New Deck
            </button>
            <button
                type="button"
                @click="emit('restart')"
                class="px-4 py-2 border rounded text-xs font-semibold flex items-center gap-1.5"
                style="border-color: var(--border-color);"
            >
                <RotateCcw class="w-3.5 h-3.5" /> New Session
            </button>
            <Link
                :href="route('statistics.index')"
                class="px-4 py-2 border rounded text-xs font-semibold flex items-center gap-1.5"
                style="border-color: var(--border-color);"
            >
                <BarChart3 class="w-3.5 h-3.5" /> View Analytics
            </Link>
            <Link
                :href="route('decks.index')"
                class="px-5 py-2 rounded text-xs font-semibold"
                style="background: var(--accent-primary); color: var(--accent-text);"
            >
                Back to Library
            </Link>
        </div>
    </div>
</template>