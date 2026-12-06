<script setup>
import { Flag, ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
    entry: { type: Object, required: true },
    currentIndex: { type: Number, required: true },
    totalCount: { type: Number, required: true },
    answer: { default: null },
    isFlagged: { type: Boolean, default: false },
    flaggedCount: { type: Number, default: 0 },
    userMarks: { type: Array, default: () => [] },
    convertFlagMarkId: { type: [String, Number], default: '' },
    submitting: { type: Boolean, default: false },
});

const emit = defineEmits([
    'update:answer',
    'update:convertFlagMarkId',
    'toggle-flag',
    'prev',
    'next',
    'submit',
]);

const toggleMultiOption = (optIndex) => {
    const current = Array.isArray(props.answer) ? [...props.answer] : [];
    const pos = current.indexOf(optIndex);
    if (pos > -1) current.splice(pos, 1);
    else current.push(optIndex);
    emit('update:answer', current);
};
</script>

<template>
    <div class="p-6 border rounded-xl space-y-5" style="background: var(--bg-surface); border-color: var(--border-color);">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs uppercase font-bold opacity-70">{{ (entry.entry_type || 'question').replace('_', ' ') }}</span>
            <button
                type="button"
                @click="emit('toggle-flag')"
                class="px-2.5 py-1 rounded text-xs border flex items-center gap-1"
                :class="isFlagged ? 'border-amber-500 text-amber-500 font-bold' : 'opacity-70'"
            >
                <Flag class="w-3.5 h-3.5" />
                {{ isFlagged ? 'Flagged for review' : 'Flag question' }}
            </button>
        </div>

        <div class="text-lg font-semibold whitespace-pre-line">{{ entry.prompt }}</div>

        <!-- MCQ -->
        <div v-if="entry.entry_type === 'mcq'" class="space-y-2">
            <button
                v-for="(opt, idx) in entry.options"
                :key="idx"
                type="button"
                @click="emit('update:answer', idx)"
                class="w-full p-3 border rounded-lg text-left text-sm flex items-center gap-3 transition"
                :style="answer === idx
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
        <div v-else-if="entry.entry_type === 'multi_select'" class="space-y-2">
            <div class="text-xs opacity-70">Select all that apply:</div>
            <button
                v-for="(opt, idx) in entry.options"
                :key="idx"
                type="button"
                @click="toggleMultiOption(idx)"
                class="w-full p-3 border rounded-lg text-left text-sm flex items-center gap-3 transition"
                :style="(Array.isArray(answer) ? answer : []).includes(idx)
                    ? 'border-color: var(--accent-primary); background: var(--bg-subtle); font-weight: 600;'
                    : 'border-color: var(--border-color);'"
            >
                <input
                    type="checkbox"
                    :checked="(Array.isArray(answer) ? answer : []).includes(idx)"
                    class="rounded pointer-events-none"
                />
                <span>{{ opt }}</span>
            </button>
        </div>

        <!-- True / False -->
        <div v-else-if="entry.entry_type === 'true_false'" class="grid grid-cols-2 gap-3">
            <button
                v-for="val in [true, false]"
                :key="String(val)"
                type="button"
                @click="emit('update:answer', val)"
                class="p-4 border rounded-lg text-center font-semibold text-sm transition"
                :style="answer === val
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
                :value="answer || ''"
                @input="emit('update:answer', $event.target.value)"
                placeholder="Type your answer..."
                class="w-full px-3 py-2.5 border rounded-md text-sm"
                style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
            />
        </div>

        <!-- Footer Navigation & Submit -->
        <div class="pt-4 border-t flex flex-wrap items-center justify-between gap-3" style="border-color: var(--border-color);">
            <button
                type="button"
                @click="emit('prev')"
                :disabled="currentIndex === 0"
                class="px-3 py-2 border rounded text-xs font-medium flex items-center gap-1 disabled:opacity-40"
            >
                <ChevronLeft class="w-4 h-4" /> Previous
            </button>

            <div v-if="flaggedCount > 0 && userMarks.length > 0 && currentIndex === totalCount - 1" class="flex items-center gap-2 text-xs">
                <span>Save {{ flaggedCount }} flagged to:</span>
                <select
                    :value="convertFlagMarkId"
                    @change="emit('update:convertFlagMarkId', $event.target.value)"
                    class="px-2 py-1 border rounded text-xs"
                    style="background: var(--bg-primary); border-color: var(--border-color);"
                >
                    <option value="">Don't save</option>
                    <option v-for="m in userMarks" :key="m.id" :value="m.id">{{ m.name }}</option>
                </select>
            </div>

            <button
                v-if="currentIndex < totalCount - 1"
                type="button"
                @click="emit('next')"
                class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1"
                style="background: var(--accent-primary); color: var(--accent-text);"
            >
                Next <ChevronRight class="w-4 h-4" />
            </button>

            <button
                v-else
                type="button"
                @click="emit('submit')"
                :disabled="submitting"
                class="px-5 py-2 rounded text-xs font-semibold disabled:opacity-50"
                style="background: var(--accent-primary); color: var(--accent-text);"
            >
                {{ submitting ? 'Grading...' : 'Submit Quiz' }}
            </button>
        </div>
    </div>
</template>