<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { Bell, CheckCheck, Check, Inbox } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const loading = ref(true);
const notifications = ref([]);
const unreadCount = ref(0);
const pagination = ref({ current_page: 1, last_page: 1 });
const filterUnreadOnly = ref(false);

const fetchNotifications = async (pageNum = 1) => {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/v1/notifications', {
            params: { page: pageNum },
        });
        unreadCount.value = data.unread_count ?? 0;
        notifications.value = data.notifications?.data || [];
        pagination.value = {
            current_page: data.notifications?.current_page ?? 1,
            last_page: data.notifications?.last_page ?? 1,
        };
    } finally {
        loading.value = false;
    }
};

const markRead = async (item) => {
    if (item.read_at) return;
    try {
        const { data } = await axios.patch(`/api/v1/notifications/${item.id}/read`);
        item.read_at = new Date().toISOString();
        unreadCount.value = data.unread_count ?? Math.max(0, unreadCount.value - 1);
    } catch {
        // Ignore transient failure
    }
};

const markAllRead = async () => {
    if (unreadCount.value === 0) return;
    try {
        await axios.post('/api/v1/notifications/read-all');
        const now = new Date().toISOString();
        notifications.value.forEach((n) => {
            if (!n.read_at) n.read_at = now;
        });
        unreadCount.value = 0;
    } catch {
        // Ignore transient failure
    }
};

const visibleNotifications = computed(() => {
    if (!filterUnreadOnly.value) return notifications.value;
    return notifications.value.filter((n) => !n.read_at);
});

onMounted(() => fetchNotifications(1));
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-3xl mx-auto space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold flex items-center gap-2">
                        <Bell class="w-6 h-6" /> Notifications
                        <span
                            v-if="unreadCount > 0"
                            class="px-2 py-0.5 text-xs rounded-full"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            {{ unreadCount }} unread
                        </span>
                    </h1>
                    <p class="text-xs opacity-75 mt-1">
                        Community deck activity, comment replies, and moderation alerts.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="filterUnreadOnly = !filterUnreadOnly"
                        class="px-3 py-1.5 border rounded text-xs font-semibold"
                        :style="filterUnreadOnly ? 'border-color: var(--accent-primary); background: var(--bg-subtle);' : 'border-color: var(--border-color);'"
                    >
                        {{ filterUnreadOnly ? 'Showing Unread' : 'All Notifications' }}
                    </button>

                    <button
                        type="button"
                        @click="markAllRead"
                        :disabled="unreadCount === 0"
                        class="px-3 py-1.5 rounded text-xs font-semibold flex items-center gap-1.5 disabled:opacity-50"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <CheckCheck class="w-3.5 h-3.5" /> Mark All Read
                    </button>
                </div>
            </div>

            <div v-if="loading" class="p-8 border rounded-lg text-center text-xs opacity-70" style="background: var(--bg-surface); border-color: var(--border-color);">
                Loading notifications...
            </div>

            <div v-else-if="visibleNotifications.length === 0" class="p-10 border rounded-lg text-center space-y-2" style="background: var(--bg-surface); border-color: var(--border-color);">
                <Inbox class="w-8 h-8 mx-auto opacity-50" />
                <div class="text-sm font-semibold">You're all caught up</div>
                <p class="text-xs opacity-70">No notifications to display in this view.</p>
            </div>

            <div v-else class="divide-y border rounded-lg overflow-hidden" style="background: var(--bg-surface); border-color: var(--border-color);">
                <div
                    v-for="item in visibleNotifications"
                    :key="item.id"
                    class="p-4 flex items-start justify-between gap-4 transition"
                    :style="!item.read_at ? 'background: var(--bg-subtle);' : ''"
                >
                    <div class="space-y-1">
                        <div class="text-sm font-semibold flex items-center gap-2">
                            <span v-if="!item.read_at" class="w-2 h-2 rounded-full inline-block" style="background: var(--accent-primary);" />
                            <span>{{ item.data?.title || 'StudyPlane Notification' }}</span>
                        </div>
                        <p class="text-xs opacity-85">
                            {{ item.data?.message || item.data?.body || 'You have a new update.' }}
                        </p>
                        <div class="flex items-center gap-3 text-[11px] opacity-65 pt-0.5">
                            <span>{{ new Date(item.created_at).toLocaleString() }}</span>
                            <Link
                                v-if="item.data?.url || item.data?.deck_id"
                                :href="item.data.url || route('explore.show', item.data.deck_id)"
                                @click="markRead(item)"
                                class="underline font-semibold"
                            >
                                View
                            </Link>
                        </div>
                    </div>

                    <button
                        v-if="!item.read_at"
                        type="button"
                        @click="markRead(item)"
                        class="px-2.5 py-1 border rounded text-xs flex items-center gap-1 shrink-0"
                        style="border-color: var(--border-color);"
                        title="Mark as read"
                    >
                        <Check class="w-3.5 h-3.5" /> Read
                    </button>
                </div>
            </div>

            <div v-if="pagination.last_page > 1" class="flex justify-center gap-2">
                <button
                    v-for="p in pagination.last_page"
                    :key="p"
                    @click="fetchNotifications(p)"
                    class="px-3 py-1.5 border rounded text-xs font-semibold"
                    :style="p === pagination.current_page ? 'background: var(--accent-primary); color: var(--accent-text);' : 'border-color: var(--border-color);'"
                >
                    {{ p }}
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>