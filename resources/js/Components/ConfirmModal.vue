<script setup>
import PopupPanel from '@/Components/PopupPanel.vue';
import { AlertTriangle } from 'lucide-vue-next';

defineProps({
    show: { type: Boolean, required: true },
    title: { type: String, default: 'Confirm Action' },
    message: { type: String, default: 'Are you sure you want to proceed?' },
    confirmLabel: { type: String, default: 'Delete' },
    cancelLabel: { type: String, default: 'Cancel' },
    danger: { type: Boolean, default: true },
    processing: { type: Boolean, default: false },
});

const emit = defineEmits(['update:show', 'confirm', 'cancel']);

const onCancel = () => {
    emit('update:show', false);
    emit('cancel');
};
</script>

<template>
    <PopupPanel
        :show="show"
        :title="title"
        max-width-class="max-w-sm"
        :close-on-backdrop="!processing"
        @update:show="emit('update:show', $event)"
    >
        <div class="flex items-start gap-3">
            <div
                v-if="danger"
                class="p-2 rounded-full shrink-0 bg-red-500/10 text-red-500"
            >
                <AlertTriangle class="w-5 h-5" />
            </div>
            <p class="text-xs leading-relaxed opacity-90 pt-0.5">
                {{ message }}
            </p>
        </div>

        <template #footer>
            <button
                type="button"
                @click="onCancel"
                :disabled="processing"
                class="px-3.5 py-2 border rounded text-xs font-medium min-h-[36px] disabled:opacity-40"
                style="border-color: var(--border-color); background: var(--bg-surface);"
            >
                {{ cancelLabel }}
            </button>
            <button
                type="button"
                @click="emit('confirm')"
                :disabled="processing"
                class="px-4 py-2 rounded text-xs font-semibold min-h-[36px] disabled:opacity-40"
                :class="danger ? 'bg-red-600 text-white hover:bg-red-700' : ''"
                :style="!danger ? { background: 'var(--accent-primary)', color: 'var(--accent-text)' } : {}"
            >
                {{ processing ? 'Processing...' : confirmLabel }}
            </button>
        </template>
    </PopupPanel>
</template>