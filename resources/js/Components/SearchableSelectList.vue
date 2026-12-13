<script setup>
import { ref, computed, watch } from 'vue';
import DataFilterBar from '@/Components/DataFilterBar.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Check } from 'lucide-vue-next';

const props = defineProps({
    items: { type: Array, default: () => [] },
    modelValue: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    multiple: { type: Boolean, default: true },
    itemKey: { type: String, default: 'id' },
    searchKeys: { type: Array, default: () => ['title'] },
    searchPlaceholder: { type: String, default: 'Search items...' },
    /**
     * [{ key: 'mode', label: 'Mode', allLabel: 'All Modes', options: [{ value: 'quiz', label: 'Quiz' }] }]
     */
    filterConfigs: { type: Array, default: () => [] },
    /**
     * { label: 'Sort By', defaultValue: 'recent', options: [{ value: 'recent', label: 'Recently Updated' }], comparators: { recent: (a, b) => ... } }
     */
    sortConfig: { type: Object, default: null },
    /**
     * Optional property name (e.g. 'mode') that locks subsequent selections to match the first selected item's value.
     */
    lockSameKey: { type: String, default: null },
    perPageDefault: { type: Number, default: 8 },
    perPageOptions: { type: Array, default: () => [8, 15, 30, 50] },
    emptyText: { type: String, default: 'No items available.' },
    noResultsText: { type: String, default: 'No items match your search or filters.' },
});

const emit = defineEmits(['update:modelValue', 'select']);

const search = ref('');
const filterValues = ref({});
const sortValue = ref(props.sortConfig?.defaultValue || '');
const currentPage = ref(1);
const perPage = ref(props.perPageDefault);

const activeFilters = computed(() =>
    props.filterConfigs.map((cfg) => ({
        ...cfg,
        value: filterValues.value[cfg.key] ?? '',
    }))
);

const activeSort = computed(() => {
    if (!props.sortConfig) return null;
    return {
        label: props.sortConfig.label || 'Sort By',
        value: sortValue.value,
        defaultValue: props.sortConfig.defaultValue || '',
        options: props.sortConfig.options || [],
    };
});

const onUpdateFilter = ({ key, value }) => {
    filterValues.value = { ...filterValues.value, [key]: value };
    currentPage.value = 1;
};

const onReset = () => {
    filterValues.value = {};
    if (props.sortConfig?.defaultValue) {
        sortValue.value = props.sortConfig.defaultValue;
    }
    currentPage.value = 1;
};

watch(search, () => {
    currentPage.value = 1;
});

const filteredItems = computed(() => {
    const term = search.value.trim().toLowerCase();

    let result = props.items.filter((item) => {
        if (term) {
            const matchesSearch = props.searchKeys.some((key) => {
                const val = item?.[key];
                if (Array.isArray(val)) {
                    return val.some((v) => String(v).toLowerCase().includes(term));
                }
                return String(val ?? '').toLowerCase().includes(term);
            });
            if (!matchesSearch) return false;
        }

        for (const cfg of props.filterConfigs) {
            const selectedVal = filterValues.value[cfg.key];
            if (selectedVal !== '' && selectedVal !== null && selectedVal !== undefined) {
                if (String(item?.[cfg.key] ?? '') !== String(selectedVal)) {
                    return false;
                }
            }
        }

        return true;
    });

    if (props.sortConfig?.comparators && sortValue.value && props.sortConfig.comparators[sortValue.value]) {
        result = [...result].sort(props.sortConfig.comparators[sortValue.value]);
    }

    return result;
});

const paginatedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    return filteredItems.value.slice(start, start + perPage.value);
});

const lockedValue = computed(() => {
    if (!props.lockSameKey || props.modelValue.length === 0) return null;
    const firstSelected = props.items.find((i) => i[props.itemKey] === props.modelValue[0]);
    return firstSelected ? firstSelected[props.lockSameKey] : null;
});

const isSelected = (item) => props.modelValue.includes(item[props.itemKey]);

const isDisabled = (item) => {
    if (isSelected(item)) return false;
    if (lockedValue.value !== null && item[props.lockSameKey] !== lockedValue.value) {
        return true;
    }
    return false;
};

const toggleItem = (item) => {
    if (isDisabled(item)) return;
    const id = item[props.itemKey];
    const exists = props.modelValue.includes(id);

    let next;
    if (!props.multiple) {
        next = exists ? [] : [id];
    } else {
        next = exists
            ? props.modelValue.filter((v) => v !== id)
            : [...props.modelValue, id];
    }

    emit('update:modelValue', next);
    emit('select', { item, selected: !exists, selectedIds: next });
};
</script>

<template>
    <div class="space-y-3">
        <DataFilterBar
            v-if="!loading && items.length > 0"
            :search="search"
            :search-placeholder="searchPlaceholder"
            :filters="activeFilters"
            :sort="activeSort"
            :total-count="items.length"
            :filtered-count="filteredItems.length"
            @update:search="search = $event"
            @update:filter="onUpdateFilter"
            @update:sort="sortValue = $event; currentPage = 1"
            @reset="onReset"
        >
            <template v-if="modelValue.length > 0" #meta>
                <span class="font-semibold" style="color: var(--accent-primary);">
                    {{ modelValue.length }} selected
                </span>
            </template>
        </DataFilterBar>

        <div v-if="loading" class="text-xs opacity-70 py-4 text-center">
            Loading items...
        </div>

        <div v-else-if="items.length === 0" class="text-xs text-amber-500 py-2">
            {{ emptyText }}
        </div>

        <div v-else-if="filteredItems.length === 0" class="text-xs opacity-70 py-4 text-center border rounded-lg" style="border-color: var(--border-color);">
            {{ noResultsText }}
        </div>

        <div v-else class="max-h-56 overflow-y-auto space-y-1.5 pr-1">
            <button
                v-for="item in paginatedItems"
                :key="item[itemKey]"
                type="button"
                :disabled="isDisabled(item)"
                @click="toggleItem(item)"
                class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl border text-left text-sm transition disabled:opacity-40"
                :style="isSelected(item)
                    ? { borderColor: 'var(--accent-primary)', background: 'var(--bg-subtle)' }
                    : { borderColor: 'var(--border-color)', background: 'var(--bg-primary)' }"
            >
                <div class="min-w-0 flex-1">
                    <slot name="item" :item="item" :selected="isSelected(item)" :disabled="isDisabled(item)">
                        <div class="font-medium truncate">{{ item.title || item.name }}</div>
                    </slot>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <slot name="badge" :item="item" :selected="isSelected(item)" />
                    <span
                        class="w-4 h-4 rounded border flex items-center justify-center transition"
                        :style="isSelected(item)
                            ? { background: 'var(--accent-primary)', borderColor: 'var(--accent-primary)', color: 'var(--accent-text)' }
                            : { borderColor: 'var(--border-color)' }"
                    >
                        <Check v-if="isSelected(item)" class="w-3 h-3" />
                    </span>
                </div>
            </button>
        </div>

        <PaginationBar
            v-if="!loading && filteredItems.length > perPage"
            :current-page="currentPage"
            :total-items="filteredItems.length"
            :per-page="perPage"
            :per-page-options="perPageOptions"
            @update:current-page="currentPage = $event"
            @update:per-page="perPage = $event; currentPage = 1"
        />
    </div>
</template>