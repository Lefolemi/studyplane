<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    show: { type: Boolean, default: undefined }, // Optional controlled mode
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    maxWidthClass: { type: String, default: 'max-w-md' },
    closeOnBackdrop: { type: Boolean, default: true },
    hideCloseButton: { type: Boolean, default: false },
});

const emit = defineEmits(['update:show', 'open', 'close']);

const internalOpen = ref(false);

const isOpen = computed(() =>
    props.show !== undefined ? props.show : internalOpen.value
);

const open = () => {
    if (props.show !== undefined) {
        emit('update:show', true);
    } else {
        internalOpen.value = true;
    }
    emit('open');
};

const close = () => {
    if (!isOpen.value) return;
    if (props.show !== undefined) {
        emit('update:show', false);
    } else {
        internalOpen.value = false;
    }
    emit('close');
};

const toggle = () => {
    isOpen.value ? close() : open();
};

const handleKeydown = (event) => {
    if (event.key === 'Escape' && isOpen.value) {
        close();
    }
};

watch(isOpen, (val) => {
    document.body.style.overflow = val ? 'hidden' : '';
});

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleKeydown);
    document.body.style.overflow = '';
});

defineExpose({ open, close, toggle, isOpen });
</script>

<template>
    <div class="inline-block">
        <!-- Optional Trigger Slot -->
        <div v-if="$slots.trigger" @click="toggle">
            <slot name="trigger" :is-open="isOpen" :toggle="toggle" />
        </div>

        <!-- Centered Screen Modal -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition ease-out duration-150"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition ease-in duration-100"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="isOpen"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/55 backdrop-blur-[1px]"
                    @mousedown.self="closeOnBackdrop && close()"
                >
                    <div
                        class="w-full rounded-lg border shadow-2xl overflow-hidden max-h-[90vh] flex flex-col"
                        :class="maxWidthClass"
                        style="background: var(--bg-surface); border-color: var(--border-color); color: var(--text-primary);"
                    >
                        <!-- Header -->
                        <div
                            v-if="title || $slots.header || !hideCloseButton"
                            class="px-5 py-3.5 border-b flex items-start justify-between gap-3 shrink-0"
                            style="border-color: var(--border-color);"
                        >
                            <slot name="header">
                                <div>
                                    <h3 v-if="title" class="text-sm font-bold leading-snug">{{ title }}</h3>
                                    <p v-if="subtitle" class="text-xs opacity-70 mt-0.5">{{ subtitle }}</p>
                                </div>
                            </slot>
                            <button
                                v-if="!hideCloseButton"
                                type="button"
                                @click="close"
                                title="Close"
                                class="p-1 rounded opacity-60 hover:opacity-100 shrink-0"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Scrollable Body -->
                        <div class="p-5 space-y-4 overflow-y-auto">
                            <slot :close="close" />
                        </div>

                        <!-- Footer -->
                        <div
                            v-if="$slots.footer"
                            class="px-5 py-3 border-t flex items-center justify-end gap-2 shrink-0"
                            style="background: var(--bg-primary); border-color: var(--border-color);"
                        >
                            <slot name="footer" :close="close" />
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>