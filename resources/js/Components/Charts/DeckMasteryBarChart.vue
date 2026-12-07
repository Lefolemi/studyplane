<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    decks: { type: Array, default: () => [] },
});

const pct = (part, total) => {
    if (!total || total <= 0) return 0;
    return Math.min(100, Math.round((part / total) * 100));
};
</script>

<template>
    <div class="space-y-3">
        <div
            v-for="item in decks"
            :key="item.deck_id"
            class="space-y-1.5"
        >
            <div class="flex items-center justify-between gap-2 text-xs">
                <div class="min-w-0 flex items-center gap-2">
                    <Link :href="route('decks.show', item.deck_id)" class="font-semibold hover:underline truncate">
                        {{ item.title }}
                    </Link>
                    <span class="text-[10px] uppercase opacity-65 shrink-0">
                        {{ item.mode }} · {{ item.entries_count }}
                    </span>
                </div>
                <span class="font-bold shrink-0 text-emerald-500">{{ item.mastery_percent }}%</span>
            </div>

            <!-- Horizontal Stacked Bar -->
            <div class="w-full h-3 rounded overflow-hidden flex" style="background: var(--bg-subtle);">
                <div
                    class="bg-emerald-500 h-full transition-all duration-300"
                    :style="{ width: `${pct(item.mastery.mastered, item.entries_count)}%` }"
                    :title="`Mastered: ${item.mastery.mastered}`"
                />
                <div
                    class="bg-sky-500 h-full transition-all duration-300"
                    :style="{ width: `${pct(item.mastery.learning, item.entries_count)}%` }"
                    :title="`Learning: ${item.mastery.learning}`"
                />
                <div
                    class="bg-amber-500 h-full transition-all duration-300"
                    :style="{ width: `${pct(item.mastery.lapsed, item.entries_count)}%` }"
                    :title="`Lapsed: ${item.mastery.lapsed}`"
                />
            </div>
        </div>
    </div>
</template>