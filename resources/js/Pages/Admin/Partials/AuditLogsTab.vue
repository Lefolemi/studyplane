<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import PaginationBar from '@/Components/PaginationBar.vue';

const auditLogs = ref([]);
const auditMeta = ref({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(false);

const fetchAuditLogs = async (pageNum = 1) => {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/v1/admin/audit-logs', {
            params: { page: pageNum },
        });
        auditLogs.value = data.data || [];
        auditMeta.value = {
            current_page: data.current_page ?? 1,
            last_page: data.last_page ?? 1,
            total: data.total ?? auditLogs.value.length,
        };
    } finally {
        loading.value = false;
    }
};

onMounted(() => fetchAuditLogs(1));
</script>

<template>
    <section class="space-y-4">
        <div class="overflow-x-auto border rounded-xl" style="background: var(--bg-surface); border-color: var(--border-color);">
            <table class="w-full text-left text-xs">
                <thead class="border-b uppercase opacity-75" style="border-color: var(--border-color);">
                    <tr>
                        <th class="p-3">Timestamp</th>
                        <th class="p-3">Administrator</th>
                        <th class="p-3">Action</th>
                        <th class="p-3">Target</th>
                        <th class="p-3">Metadata</th>
                    </tr>
                </thead>
                <tbody class="divide-y" style="border-color: var(--border-color);">
                    <tr v-if="loading">
                        <td colspan="5" class="p-6 text-center opacity-70">Loading audit logs...</td>
                    </tr>
                    <tr v-else-if="auditLogs.length === 0">
                        <td colspan="5" class="p-6 text-center opacity-70">No audit records logged yet.</td>
                    </tr>
                    <tr v-else v-for="log in auditLogs" :key="log.id">
                        <td class="p-3 whitespace-nowrap opacity-75">{{ new Date(log.created_at).toLocaleString() }}</td>
                        <td class="p-3 font-semibold">@{{ log.admin?.username || log.admin?.name || `Admin #${log.admin_id}` }}</td>
                        <td class="p-3"><code class="px-1.5 py-0.5 rounded border" style="border-color: var(--border-color);">{{ log.action }}</code></td>
                        <td class="p-3 opacity-80">{{ log.target_type?.split('\\').pop() }} #{{ log.target_id }}</td>
                        <td class="p-3 font-mono text-[11px] opacity-75">{{ log.metadata ? JSON.stringify(log.metadata) : '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <PaginationBar
            v-if="auditMeta.last_page > 1"
            :current-page="auditMeta.current_page"
            :last-page="auditMeta.last_page"
            @page-change="fetchAuditLogs"
        />
    </section>
</template>