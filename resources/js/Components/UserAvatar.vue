<script setup>
import { computed } from 'vue';

const props = defineProps({
    user: { type: Object, default: null },
    size: { type: String, default: 'md' }, // 'xs' | 'sm' | 'md' | 'lg' | 'xl'
});

const sizeClasses = {
    xs: 'w-5 h-5 text-[10px]',
    sm: 'w-7 h-7 text-xs',
    md: 'w-9 h-9 text-xs',
    lg: 'w-14 h-14 text-base',
    xl: 'w-20 h-20 text-xl',
};

const initials = computed(() => {
    const raw = props.user?.name || props.user?.username || 'U';
    return raw
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(part => part[0]?.toUpperCase() || '')
        .join('');
});
</script>

<template>
    <div
        class="rounded-full overflow-hidden shrink-0 inline-flex items-center justify-center font-bold border select-none"
        :class="sizeClasses[size] || sizeClasses.md"
        style="border-color: var(--border-color); background: var(--bg-primary); color: var(--text-primary);"
    >
        <img
            v-if="user?.avatar_url"
            :src="user.avatar_url"
            :alt="user?.name || 'User avatar'"
            class="w-full h-full object-cover"
        />
        <span v-else>{{ initials }}</span>
    </div>
</template>