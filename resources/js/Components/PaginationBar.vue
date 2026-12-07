<script setup>
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
    currentPage: { type: Number, required: true },
    totalItems: { type: Number, required: true },
    perPage: { type: Number, default: 15 },
    perPageOptions: { type: Array, default: () => [10, 25, 50, 100] },
    showPerPage: { type: Boolean, default: true },
});

const emit = defineEmits(['update:currentPage', 'update:perPage']);

const totalPages = computed(() => Math.max(1, Math.ceil(props.totalItems / props.perPage)));

const startItem = computed(() => (props.totalItems === 0 ? 0 : (props.currentPage - 1) * props.perPage + 1));
const endItem = computed(() => Math.min(props.totalItems, props.currentPage * props.perPage));

const visiblePages = computed(() => {
    const total = totalPages.value;
    const current = props.currentPage;
    if (total <= 7) {
        return Array.from({ length: total }, (_, i) => i + 1);
    }
    const pages = [1];
    if (current > 3) pages.push('...');
    for (let p = Math.max(2, current - 1); p <= Math.min(total - 1, current + 1); p++) {
        pages.push(p);
    }
    if (current < total - 2) pages.push('...');
    pages.push(total);
    return pages;
});

const goTo = (page) => {
    if (typeof page !== 'number' || page < 1 || page > totalPages.value || page === props.currentPage) return;
    emit('update:currentPage', page);
};
</script>

<template>
    <div v-if="totalItems > 0" class="flex flex-wrap items-center justify-between gap-3 pt-2 text-xs">
        <div class="flex items-center gap-3 opacity-75">
            <span>{{ startItem }}–{{ endItem }} of {{ totalItems }}</span>
            <label v-if="showPerPage" class="inline-flex items-center gap-1.5">
                <span>Per page:</span>
                <select
                    :value="perPage"
                    @change="emit('update:perPage', Number($event.target.value))"
                    class="px-2 py-1 border rounded text-xs"
                    style="background: var(--bg-surface); border-color: var(--border-color);"
                >
                    <option v-for="opt in perPageOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
            </label>
        </div>

        <div v-if="totalPages > 1" class="flex items-center gap-1">
            <button
                type="button"
                @click="goTo(currentPage - 1)"
                :disabled="currentPage <= 1"
                class="p-1.5 border rounded disabled:opacity-30"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <ChevronLeft class="w-4 h-4" />
            </button>

            <template v-for="(p, idx) in visiblePages" :key="idx">
                <span v-if="p === '...'" class="px-2 opacity-50">…</span>
                <button
                    v-else
                    type="button"
                    @click="goTo(p)"
                    class="min-w-[32px] h-8 px-2 border rounded font-medium"
                    :style="p === currentPage
                        ? { background: 'var(--accent-primary)', color: 'var(--accent-text)', borderColor: 'var(--accent-primary)' }
                        : { background: 'var(--bg-surface)', borderColor: 'var(--border-color)' }"
                >
                    {{ p }}
                </button>
            </template>

            <button
                type="button"
                @click="goTo(currentPage + 1)"
                :disabled="currentPage >= totalPages"
                class="p-1.5 border rounded disabled:opacity-30"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <ChevronRight class="w-4 h-4" />
            </button>
        </div>
    </div>
</template>