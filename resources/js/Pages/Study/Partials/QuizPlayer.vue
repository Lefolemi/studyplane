<script setup>
import { computed, onMounted, onUnmounted } from 'vue';
import { Flag, ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
    entries: { type: Array, required: true },
    entry: { type: Object, required: true },
    currentIndex: { type: Number, required: true },
    answers: { type: Object, required: true },
    flaggedIds: { type: [Object, Array], default: () => new Set() },
    userMarks: { type: Array, default: () => [] },
    convertFlagMarkId: { type: [String, Number], default: '' },
    submitting: { type: Boolean, default: false },
});

const emit = defineEmits([
    'update:answer',
    'update:convertFlagMarkId',
    'toggle-flag',
    'jump',
    'prev',
    'next',
    'submit',
]);

const isFlagged = (id) => {
    if (!props.flaggedIds) return false;
    if (typeof props.flaggedIds.has === 'function') return props.flaggedIds.has(id);
    if (Array.isArray(props.flaggedIds)) return props.flaggedIds.includes(id);
    return false;
};

const flaggedCount = computed(() => {
    if (!props.flaggedIds) return 0;
    if (typeof props.flaggedIds.size === 'number') return props.flaggedIds.size;
    if (Array.isArray(props.flaggedIds)) return props.flaggedIds.length;
    return 0;
});

const isEntryAnswered = (id) => {
    const val = props.answers[id];
    if (val === null || val === undefined || val === '') return false;
    if (Array.isArray(val)) return val.length > 0;
    return true;
};

const toggleMultiOption = (optIndex) => {
    const current = Array.isArray(props.answers[props.entry.id]) ? [...props.answers[props.entry.id]] : [];
    const pos = current.indexOf(optIndex);
    if (pos > -1) current.splice(pos, 1);
    else current.push(optIndex);
    emit('update:answer', current);
};

const handleKeydown = (e) => {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;

    if (e.key.toLowerCase() === 'f') {
        e.preventDefault();
        emit('toggle-flag');
    } else if (props.entry.entry_type === 'mcq' && ['1', '2', '3', '4', '5', '6'].includes(e.key)) {
        const idx = Number(e.key) - 1;
        if (props.entry.options && idx < props.entry.options.length) {
            emit('update:answer', idx);
        }
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div class="space-y-4">
        <!-- Question Navigator Strip -->
        <div class="p-3 border rounded-lg flex flex-wrap items-center gap-1.5" style="background: var(--bg-surface); border-color: var(--border-color);">
            <button
                v-for="(item, idx) in entries"
                :key="item.id"
                type="button"
                @click="emit('jump', idx)"
                class="w-7 h-7 rounded text-xs font-bold border flex items-center justify-center transition"
                :class="{
                    'ring-2 ring-offset-1': idx === currentIndex,
                    'border-amber-500 text-amber-500': isFlagged(item.id),
                    'bg-emerald-500/15 border-emerald-500 text-emerald-500': !isFlagged(item.id) && isEntryAnswered(item.id),
                }"
                :style="!isFlagged(item.id) && !isEntryAnswered(item.id) ? 'border-color: var(--border-color); opacity: 0.7;' : ''"
            >
                {{ idx + 1 }}
            </button>
        </div>

        <div class="p-6 border rounded-xl space-y-5" style="background: var(--bg-surface); border-color: var(--border-color);">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs uppercase font-bold opacity-70">{{ (entry.entry_type || 'question').replace('_', ' ') }}</span>
                <button
                    type="button"
                    @click="emit('toggle-flag')"
                    class="px-2.5 py-1 rounded text-xs border flex items-center gap-1"
                    :class="isFlagged(entry.id) ? 'border-amber-500 text-amber-500 font-bold' : 'opacity-70'"
                >
                    <Flag class="w-3.5 h-3.5" />
                    {{ isFlagged(entry.id) ? 'Flagged (F)' : 'Flag question (F)' }}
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
                    :style="answers[entry.id] === idx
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
                    :style="(Array.isArray(answers[entry.id]) ? answers[entry.id] : []).includes(idx)
                        ? 'border-color: var(--accent-primary); background: var(--bg-subtle); font-weight: 600;'
                        : 'border-color: var(--border-color);'"
                >
                    <input
                        type="checkbox"
                        :checked="(Array.isArray(answers[entry.id]) ? answers[entry.id] : []).includes(idx)"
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
                    :style="answers[entry.id] === val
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
                    :value="answers[entry.id] || ''"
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

                <div v-if="flaggedCount > 0 && userMarks.length > 0 && currentIndex === entries.length - 1" class="flex items-center gap-2 text-xs">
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
                    v-if="currentIndex < entries.length - 1"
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
    </div>
</template>