<script setup>
import { ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ShieldAlert, Flag, Users, FileText, CheckCircle2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ModerationReportsTab from './Partials/ModerationReportsTab.vue';
import UserDirectoryTab from './Partials/UserDirectoryTab.vue';
import AuditLogsTab from './Partials/AuditLogsTab.vue';

const page = usePage();
const currentAdmin = page.props.auth?.user;

const activeTab = ref('reports');
const statusBanner = ref('');

const notify = (msg) => {
    statusBanner.value = msg;
    setTimeout(() => {
        if (statusBanner.value === msg) statusBanner.value = '';
    }, 4000);
};
</script>

<template>
    <Head title="Admin Console" />

    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold flex items-center gap-2">
                        <ShieldAlert class="w-6 h-6 text-amber-500" /> Administration &amp; Moderation Console
                    </h1>
                    <p class="text-xs opacity-75 mt-1">
                        Tier 3 RBAC workspace for content moderation, user account governance, and immutable audit trails.
                    </p>
                </div>

                <div v-if="statusBanner" class="px-3 py-2 rounded-lg border text-xs font-semibold flex items-center gap-2" style="background: var(--bg-surface); border-color: var(--accent-primary);">
                    <CheckCircle2 class="w-4 h-4 shrink-0" />
                    <span>{{ statusBanner }}</span>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 border-b pb-3" style="border-color: var(--border-color);">
                <button
                    type="button"
                    @click="activeTab = 'reports'"
                    class="px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 border"
                    :style="activeTab === 'reports' ? 'background: var(--accent-primary); color: var(--accent-text); border-color: var(--accent-primary);' : 'border-color: var(--border-color);'"
                >
                    <Flag class="w-3.5 h-3.5" /> Moderation Queue
                </button>

                <button
                    type="button"
                    @click="activeTab = 'users'"
                    class="px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 border"
                    :style="activeTab === 'users' ? 'background: var(--accent-primary); color: var(--accent-text); border-color: var(--accent-primary);' : 'border-color: var(--border-color);'"
                >
                    <Users class="w-3.5 h-3.5" /> User Directory
                </button>

                <button
                    type="button"
                    @click="activeTab = 'audit'"
                    class="px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 border"
                    :style="activeTab === 'audit' ? 'background: var(--accent-primary); color: var(--accent-text); border-color: var(--accent-primary);' : 'border-color: var(--border-color);'"
                >
                    <FileText class="w-3.5 h-3.5" /> Audit Logs
                </button>
            </div>

            <ModerationReportsTab v-if="activeTab === 'reports'" @notify="notify" />
            <UserDirectoryTab v-else-if="activeTab === 'users'" :current-admin-id="currentAdmin?.id" @notify="notify" />
            <AuditLogsTab v-else-if="activeTab === 'audit'" />
        </div>
    </AuthenticatedLayout>
</template>