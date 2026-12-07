<script setup>
import { computed } from 'vue';

const props = defineProps({
    metrics: {
        type: Array,
        required: true, // [{ label: 'Mastery', value: 78, detail: '78% mastered' }]
    },
});

const size = 270;
const cx = size / 2;
const cy = size / 2;
const radius = 84;
const rings = [25, 50, 75, 100];

const axes = computed(() => {
    const count = props.metrics.length;
    return props.metrics.map((m, idx) => {
        const angle = (Math.PI * 2 * idx) / count - Math.PI / 2;
        const clamped = Math.max(0, Math.min(100, Number(m.value) || 0));
        const r = (clamped / 100) * radius;
        const labelR = radius + 24;

        return {
            ...m,
            value: Math.round(clamped),
            outerX: cx + radius * Math.cos(angle),
            outerY: cy + radius * Math.sin(angle),
            pointX: cx + r * Math.cos(angle),
            pointY: cy + r * Math.sin(angle),
            labelX: cx + labelR * Math.cos(angle),
            labelY: cy + labelR * Math.sin(angle),
        };
    });
});

const ringPolygon = (pct) => {
    const count = props.metrics.length;
    const r = (pct / 100) * radius;
    return Array.from({ length: count }, (_, idx) => {
        const angle = (Math.PI * 2 * idx) / count - Math.PI / 2;
        return `${(cx + r * Math.cos(angle)).toFixed(1)},${(cy + r * Math.sin(angle)).toFixed(1)}`;
    }).join(' ');
};

const dataPolygon = computed(() =>
    axes.value.map(a => `${a.pointX.toFixed(1)},${a.pointY.toFixed(1)}`).join(' ')
);
</script>

<template>
    <div class="flex flex-col sm:flex-row items-center gap-4">
        <svg :viewBox="`0 0 ${size} ${size}`" class="w-60 h-60 shrink-0 select-none">
            <!-- Concentric Web Rings -->
            <polygon
                v-for="ring in rings"
                :key="ring"
                :points="ringPolygon(ring)"
                fill="none"
                stroke="var(--border-color)"
                stroke-width="1"
            />

            <!-- Axis Spokes -->
            <line
                v-for="axis in axes"
                :key="'spoke-' + axis.label"
                :x1="cx"
                :y1="cy"
                :x2="axis.outerX"
                :y2="axis.outerY"
                stroke="var(--border-color)"
                stroke-width="1"
            />

            <!-- Filled Radar Shape -->
            <polygon
                :points="dataPolygon"
                fill="var(--accent-primary)"
                fill-opacity="0.24"
                stroke="var(--accent-primary)"
                stroke-width="2"
            />

            <!-- Vertex Dots -->
            <circle
                v-for="axis in axes"
                :key="'dot-' + axis.label"
                :cx="axis.pointX"
                :cy="axis.pointY"
                r="3.5"
                fill="var(--accent-primary)"
            />

            <!-- Axis Labels -->
            <text
                v-for="axis in axes"
                :key="'lbl-' + axis.label"
                :x="axis.labelX"
                :y="axis.labelY"
                text-anchor="middle"
                dominant-baseline="middle"
                fill="currentColor"
                font-size="10"
                font-weight="600"
            >
                {{ axis.label }}
            </text>
        </svg>

        <!-- Metric Breakdown List -->
        <div class="flex-1 w-full space-y-2 text-xs">
            <div
                v-for="axis in axes"
                :key="'row-' + axis.label"
                class="flex items-center justify-between gap-2 py-1 border-b last:border-b-0"
                style="border-color: var(--border-color);"
            >
                <div>
                    <div class="font-semibold">{{ axis.label }}</div>
                    <div v-if="axis.detail" class="text-[11px] opacity-70">{{ axis.detail }}</div>
                </div>
                <span class="font-extrabold">{{ axis.value }}%</span>
            </div>
        </div>
    </div>
</template>