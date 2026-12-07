<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    heatmap: { type: Array, default: () => [] },
    days: { type: Number, default: 30 },
});

const emit = defineEmits(['update:days']);
const hoveredIdx = ref(null);

const series = computed(() => {
    const map = new Map();
    for (const item of props.heatmap || []) {
        map.set(item.date, item);
    }

    const result = [];
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    for (let i = props.days - 1; i >= 0; i--) {
        const d = new Date(today);
        d.setDate(today.getDate() - i);
        const iso = [
            d.getFullYear(),
            String(d.getMonth() + 1).padStart(2, '0'),
            String(d.getDate()).padStart(2, '0'),
        ].join('-');
        const entry = map.get(iso);
        result.push({
            date: iso,
            shortDate: `${d.getMonth() + 1}/${d.getDate()}`,
            entries: entry?.entries_reviewed ?? 0,
            minutes: Math.round((entry?.study_seconds ?? 0) / 60),
            sessions: entry?.sessions_completed ?? 0,
        });
    }
    return result;
});

const width = 760;
const height = 210;
const pad = { top: 18, right: 18, bottom: 28, left: 38 };
const plotW = width - pad.left - pad.right;
const plotH = height - pad.top - pad.bottom;

const maxVal = computed(() => {
    const m = Math.max(...series.value.map(s => s.entries), 5);
    return Math.ceil(m / 5) * 5;
});

const yTicks = computed(() => [0, Math.round(maxVal.value / 2), maxVal.value]);

const points = computed(() => {
    const n = series.value.length;
    return series.value.map((d, idx) => {
        const x = pad.left + (n > 1 ? (idx / (n - 1)) * plotW : plotW / 2);
        const y = pad.top + plotH - (d.entries / maxVal.value) * plotH;
        return { ...d, x, y, idx };
    });
});

const linePath = computed(() =>
    points.value.map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`).join(' ')
);

const areaPath = computed(() => {
    if (!points.value.length) return '';
    const first = points.value[0];
    const last = points.value[points.value.length - 1];
    const base = pad.top + plotH;
    return `${linePath.value} L ${last.x.toFixed(1)} ${base} L ${first.x.toFixed(1)} ${base} Z`;
});

const activePoint = computed(() =>
    hoveredIdx.value !== null ? points.value[hoveredIdx.value] : null
);
</script>

<template>
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="text-xs opacity-80 min-h-[1.25rem]">
                <span v-if="activePoint">
                    <strong>{{ activePoint.date }}</strong> ·
                    <strong>{{ activePoint.entries }}</strong> entries reviewed ·
                    {{ activePoint.sessions }} sessions ({{ activePoint.minutes }}m)
                </span>
                <span v-else class="opacity-65">Hover any dot to inspect daily review velocity</span>
            </div>

            <div class="flex items-center gap-1 text-[11px]">
                <button
                    v-for="opt in [14, 30, 60]"
                    :key="opt"
                    type="button"
                    @click="emit('update:days', opt)"
                    class="px-2.5 py-1 border rounded font-medium"
                    :style="days === opt
                        ? { background: 'var(--accent-primary)', color: 'var(--accent-text)', borderColor: 'var(--accent-primary)' }
                        : { borderColor: 'var(--border-color)' }"
                >
                    {{ opt }}D
                </button>
            </div>
        </div>

        <div class="w-full overflow-x-auto">
            <svg :viewBox="`0 0 ${width} ${height}`" class="w-full h-52 min-w-[520px] select-none">
                <defs>
                    <linearGradient id="studyDotArea" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="var(--accent-primary)" stop-opacity="0.28" />
                        <stop offset="100%" stop-color="var(--accent-primary)" stop-opacity="0.0" />
                    </linearGradient>
                </defs>

                <!-- Horizontal Gridlines & Y Labels -->
                <g v-for="tick in yTicks" :key="tick">
                    <line
                        :x1="pad.left"
                        :x2="width - pad.right"
                        :y1="pad.top + plotH - (tick / maxVal) * plotH"
                        :y2="pad.top + plotH - (tick / maxVal) * plotH"
                        stroke="var(--border-color)"
                        stroke-dasharray="3 3"
                    />
                    <text
                        :x="pad.left - 8"
                        :y="pad.top + plotH - (tick / maxVal) * plotH + 4"
                        text-anchor="end"
                        fill="currentColor"
                        opacity="0.6"
                        font-size="10"
                    >
                        {{ tick }}
                    </text>
                </g>

                <!-- Area Fill -->
                <path :d="areaPath" fill="url(#studyDotArea)" />

                <!-- Progression Line -->
                <path
                    :d="linePath"
                    fill="none"
                    stroke="var(--accent-primary)"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />

                <!-- X-Axis Date Labels -->
                <template v-for="p in points" :key="'lbl-' + p.date">
                    <text
                        v-if="p.idx === 0 || p.idx === points.length - 1 || p.idx % Math.ceil(points.length / 6) === 0"
                        :x="p.x"
                        :y="height - 6"
                        text-anchor="middle"
                        fill="currentColor"
                        opacity="0.6"
                        font-size="10"
                    >
                        {{ p.shortDate }}
                    </text>
                </template>

                <!-- Hover Guide Line -->
                <line
                    v-if="activePoint"
                    :x1="activePoint.x"
                    :x2="activePoint.x"
                    :y1="pad.top"
                    :y2="pad.top + plotH"
                    stroke="var(--accent-primary)"
                    stroke-opacity="0.45"
                    stroke-width="1"
                />

                <!-- Data Dots -->
                <g v-for="p in points" :key="p.date">
                    <circle
                        :cx="p.x"
                        :cy="p.y"
                        :r="hoveredIdx === p.idx ? 5.5 : (p.entries > 0 ? 3.5 : 2)"
                        :fill="p.entries > 0 ? 'var(--accent-primary)' : 'var(--bg-surface)'"
                        stroke="var(--accent-primary)"
                        stroke-width="1.5"
                    />
                    <!-- Wide invisible hit target for effortless hovering -->
                    <rect
                        :x="p.x - plotW / points.length / 2"
                        :y="pad.top"
                        :width="Math.max(10, plotW / points.length)"
                        :height="plotH"
                        fill="transparent"
                        class="cursor-pointer"
                        @mouseenter="hoveredIdx = p.idx"
                        @mouseleave="hoveredIdx = null"
                    />
                </g>
            </svg>
        </div>
    </div>
</template>