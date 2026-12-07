<script setup>
import { ref, watch, computed } from 'vue';
import PopupPanel from '@/Components/PopupPanel.vue';
import { Search, SlidersHorizontal, X, RotateCcw } from 'lucide-vue-next';

const props = defineProps({
    search: { type: String, default: '' },
    searchPlaceholder: { type: String, default: 'Search...' },
    /**
     * [{ key: 'entry_type', label: 'Question Type', allLabel: 'All Types', value: '', options: [{ value: 'mcq', label: 'MCQ' }] }]
     */
    filters: { type: Array, default: () => [] },
    /**
     * { label: 'Sort By', value: 'order_asc', defaultValue: 'order_asc', options: [{ value: 'order_asc', label: 'Order: 1 → N' }] }
     */
    sort: { type: Object, default: null },
    totalCount: { type: Number, default: null },
    filteredCount: { type: Number, default: null },
    debounceMs: { type: Number, default: 200 },
});

const emit = defineEmits(['update:search', 'update:filter', 'update:sort', 'reset']);

const localSearch = ref(props.search);
let searchTimer = null;

watch(() => props.search, (val) => {
    if (val !== localSearch.value) localSearch.value = val;
});

const onSearchInput = (val) => {
    localSearch.value = val;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        emit('update:search', val);
    }, props.debounceMs);
};

const clearSearch = () => {
    clearTimeout(searchTimer);
    localSearch.value = '';
    emit('update:search', '');
};

const activeFilterCount = computed(() => {
    let count = props.filters.filter(f => f.value !== '' && f.value !== null && f.value !== undefined).length;
    if (props.sort && props.sort.defaultValue && props.sort.value !== props.sort.defaultValue) {
        count += 1;
    }
    return count;
});

const hasAnyActive = computed(() => localSearch.value.trim() !== '' || activeFilterCount.value > 0);

const resetFiltersOnly = () => {
    emit('reset');
};

const resetEverything = () => {
    clearSearch();
    emit('reset');
};
</script>

<template>
    <div class="space-y-2">
        <!-- Main Row: [ Search bar .......................... ] | [ Filter ] -->
        <div class="flex items-center gap-2">
            <!-- Full-Width Search Input -->
            <div class="relative flex-1">
                <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 opacity-50 pointer-events-none" />
                <input
                    :value="localSearch"
                    @input="onSearchInput($event.target.value)"
                    type="text"
                    :placeholder="searchPlaceholder"
                    class="w-full pl-9 pr-8 py-2 border rounded text-xs min-h-[40px]"
                    style="background: var(--bg-surface); border-color: var(--border-color);"
                />
                <button
                    v-if="localSearch"
                    type="button"
                    @click="clearSearch"
                    title="Clear search"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 opacity-60 hover:opacity-100"
                >
                    <X class="w-3.5 h-3.5" />
                </button>
            </div>

            <!-- Filter Centered Modal Trigger -->
            <PopupPanel
                v-if="filters.length || sort"
                title="Filter & Sort"
                subtitle="Narrow down results or change display order"
                max-width-class="max-w-md"
            >
                <template #trigger="{ isOpen }">
                    <button
                        type="button"
                        class="px-3.5 py-2 border rounded text-xs font-semibold inline-flex items-center gap-2 min-h-[40px] shrink-0 transition"
                        :style="(isOpen || activeFilterCount > 0)
                            ? { borderColor: 'var(--accent-primary)', background: 'var(--bg-surface)' }
                            : { borderColor: 'var(--border-color)', background: 'var(--bg-surface)' }"
                    >
                        <SlidersHorizontal class="w-3.5 h-3.5" />
                        <span>Filter</span>
                        <span
                            v-if="activeFilterCount > 0"
                            class="px-1.5 py-0.2 rounded-full text-[10px] font-bold"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            {{ activeFilterCount }}
                        </span>
                    </button>
                </template>

                <!-- Dynamic Filters inside Modal -->
                <div v-for="f in filters" :key="f.key" class="space-y-1.5">
                    <label class="block text-xs font-semibold opacity-85">{{ f.label }}</label>
                    <select
                        :value="f.value"
                        @change="emit('update:filter', { key: f.key, value: $event.target.value })"
                        class="w-full px-3 py-2 border rounded text-xs"
                        style="background: var(--bg-primary); border-color: var(--border-color);"
                    >
                        <option value="">{{ f.allLabel || `All ${f.label}` }}</option>
                        <option v-for="opt in f.options" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <!-- Optional Sort inside Modal -->
                <div v-if="sort" class="space-y-1.5">
                    <label class="block text-xs font-semibold opacity-85">{{ sort.label || 'Sort By' }}</label>
                    <select
                        :value="sort.value"
                        @change="emit('update:sort', $event.target.value)"
                        class="w-full px-3 py-2 border rounded text-xs"
                        style="background: var(--bg-primary); border-color: var(--border-color);"
                    >
                        <option v-for="opt in sort.options" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <!-- Modal Footer -->
                <template #footer="{ close }">
                    <button
                        type="button"
                        @click="resetFiltersOnly"
                        :disabled="activeFilterCount === 0"
                        class="mr-auto text-xs inline-flex items-center gap-1 opacity-80 hover:opacity-100 disabled:opacity-35"
                    >
                        <RotateCcw class="w-3.5 h-3.5" /> Reset Filters
                    </button>
                    <button
                        type="button"
                        @click="close"
                        class="px-4 py-2 rounded text-xs font-semibold"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        Apply Filters
                    </button>
                </template>
            </PopupPanel>
        </div>

        <!-- Subtle Status Line -->
        <div v-if="totalCount !== null" class="flex flex-wrap items-center justify-between gap-2 text-[11px] opacity-75 px-0.5">
            <div class="flex items-center gap-2">
                <span>
                    Showing <strong>{{ filteredCount ?? totalCount }}</strong> of <strong>{{ totalCount }}</strong>
                </span>
                <button
                    v-if="hasAnyActive"
                    type="button"
                    @click="resetEverything"
                    class="underline hover:opacity-100"
                >
                    Clear all
                </button>
            </div>
            <slot name="meta" />
        </div>
    </div>
</template>