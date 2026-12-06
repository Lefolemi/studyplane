<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';
import { Lightbulb } from 'lucide-vue-next';

const props = defineProps({
    entry: { type: Object, required: true },
    submitting: { type: Boolean, default: false },
});

const emit = defineEmits(['rate']);

const isFlipped = ref(false);
const showHint = ref(false);

watch(() => props.entry.id, () => {
    isFlipped.value = false;
    showHint.value = false;
});

const handleKeydown = (e) => {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;

    if (e.code === 'Space') {
        e.preventDefault();
        isFlipped.value = !isFlipped.value;
    } else if (isFlipped.value && !props.submitting) {
        if (e.key === '1') emit('rate', 'again');
        if (e.key === '2') emit('rate', 'hard');
        if (e.key === '3') emit('rate', 'good');
        if (e.key === '4') emit('rate', 'easy');
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div class="space-y-4">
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
                <div class="text-xl font-semibold whitespace-pre-line">{{ entry.prompt }}</div>

                <div v-if="!isFlipped && entry.explanation" class="pt-2">
                    <button
                        type="button"
                        @click.stop="showHint = !showHint"
                        class="px-2.5 py-1 rounded border text-xs inline-flex items-center gap-1 opacity-75 hover:opacity-100"
                        style="border-color: var(--border-color);"
                    >
                        <Lightbulb class="w-3.5 h-3.5" /> {{ showHint ? 'Hide Hint' : 'Show Hint' }}
                    </button>
                    <div v-if="showHint" class="text-xs opacity-75 max-w-xl mx-auto mt-2">
                        {{ entry.explanation }}
                    </div>
                </div>

                <div v-if="isFlipped" class="pt-5 border-t space-y-3" style="border-color: var(--border-color);">
                    <div class="text-lg font-medium whitespace-pre-line" style="color: var(--accent-primary);">
                        {{ entry.back_content }}
                    </div>
                    <div v-if="entry.explanation" class="text-xs opacity-75 max-w-xl mx-auto">
                        {{ entry.explanation }}
                    </div>
                </div>
            </div>

            <div class="text-center text-xs opacity-50">
                <span v-if="entry.progress">
                    Mastery: {{ entry.progress.mastery_level }} · Interval: {{ entry.progress.interval_days }}d
                </span>
                <span v-else>New Card</span>
            </div>
        </div>

        <div v-if="!isFlipped" class="flex justify-center">
            <button
                type="button"
                @click="isFlipped = true"
                class="px-6 py-2.5 rounded-md text-sm font-semibold"
                style="background: var(--accent-primary); color: var(--accent-text);"
            >
                Show Answer
            </button>
        </div>

        <div v-else class="grid grid-cols-4 gap-2">
            <button
                type="button"
                @click="emit('rate', 'again')"
                :disabled="submitting"
                class="p-3 border rounded-lg text-center hover:border-red-500 transition disabled:opacity-50"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <div class="text-xs font-bold text-red-500">1 · Again</div>
                <div class="text-[11px] opacity-70">Re-queue now</div>
            </button>
            <button
                type="button"
                @click="emit('rate', 'hard')"
                :disabled="submitting"
                class="p-3 border rounded-lg text-center hover:border-amber-500 transition disabled:opacity-50"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <div class="text-xs font-bold text-amber-500">2 · Hard</div>
                <div class="text-[11px] opacity-70">1.2× interval</div>
            </button>
            <button
                type="button"
                @click="emit('rate', 'good')"
                :disabled="submitting"
                class="p-3 border rounded-lg text-center hover:border-emerald-500 transition disabled:opacity-50"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <div class="text-xs font-bold text-emerald-500">3 · Good</div>
                <div class="text-[11px] opacity-70">Standard</div>
            </button>
            <button
                type="button"
                @click="emit('rate', 'easy')"
                :disabled="submitting"
                class="p-3 border rounded-lg text-center hover:border-sky-500 transition disabled:opacity-50"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <div class="text-xs font-bold text-sky-500">4 · Easy</div>
                <div class="text-[11px] opacity-70">1.3× boost</div>
            </button>
        </div>
    </div>
</template>