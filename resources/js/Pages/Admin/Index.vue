<script setup>
import { ref, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ShieldAlert, Flag, Users, FileText, Search,
    CheckCircle2, Ban, Unlock, Edit3, Trash2, EyeOff, X
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const page = usePage();
const currentAdmin = page.props.auth?.user;

const activeTab = ref('reports'); // 'reports' | 'users' | 'audit'
const statusBanner = ref('');

const notify = (msg) => {
    statusBanner.value = msg;
    setTimeout(() => {
        if (statusBanner.value === msg) statusBanner.value = '';
    }, 4000);
};

// --- TAB 1: MODERATION REPORTS (FR-ADMIN-01) ---
const reportStatus = ref('pending');
const reports = ref([]);
const reportsMeta = ref({ current_page: 1, last_page: 1, total: 0 });
const loadingReports = ref(false);
const resolvingId = ref(null);

const fetchReports = async (pageNum = 1) => {
    loadingReports.value = true;
    try {
        const { data } = await axios.get('/api/v1/admin/reports', {
            params: { status: reportStatus.value, page: pageNum },
        });
        reports.value = data.data || [];
        reportsMeta.value = {
            current_page: data.current_page ?? 1,
            last_page: data.last_page ?? 1,
            total: data.total ?? reports.value.length,
        };
    } finally {
        loadingReports.value = false;
    }
};

const handleReportAction = async (report, action) => {
    if (resolvingId.value) return;
    resolvingId.value = report.id;
    try {
        const { data } = await axios.post(`/api/v1/admin/reports/${report.id}/resolve`, { action });
        notify(data.message || 'Report action executed.');
        await fetchReports(reportsMeta.value.current_page);
    } catch (err) {
        notify(err.response?.data?.message || 'Failed to resolve report.');
    } finally {
        resolvingId.value = null;
    }
};

const isDeckReport = (report) =>
    report.reportable_type?.toLowerCase().includes('deck') &&
    !report.reportable_type?.toLowerCase().includes('comment');

const isCommentReport = (report) =>
    report.reportable_type?.toLowerCase().includes('comment');

// --- TAB 2: USER DIRECTORY & ENFORCEMENT (FR-ADMIN-02 & FR-ADMIN-03) ---
const userSearch = ref('');
const roleFilter = ref('');
const users = ref([]);
const usersMeta = ref({ current_page: 1, last_page: 1, total: 0 });
const loadingUsers = ref(false);

// Edit User Modal
const editingUser = ref(null);
const editForm = ref({ name: '', username: '', role: 'student', is_verified: false });
const savingUser = ref(false);

// Ban User Modal
const banningUser = ref(null);
const banForm = ref({ type: 'temporary', banned_until: '', ban_reason: '' });
const submittingBan = ref(false);

const fetchUsers = async (pageNum = 1) => {
    loadingUsers.value = true;
    try {
        const { data } = await axios.get('/api/v1/admin/users', {
            params: {
                q: userSearch.value || undefined,
                role: roleFilter.value || undefined,
                page: pageNum,
            },
        });
        users.value = data.data || [];
        usersMeta.value = {
            current_page: data.current_page ?? 1,
            last_page: data.last_page ?? 1,
            total: data.total ?? users.value.length,
        };
    } finally {
        loadingUsers.value = false;
    }
};

const openEditModal = (user) => {
    editingUser.value = user;
    editForm.value = {
        name: user.name,
        username: user.username || '',
        role: user.role || 'student',
        is_verified: Boolean(user.email_verified_at || user.is_verified),
    };
};

const saveUserChanges = async () => {
    if (!editingUser.value || savingUser.value) return;
    savingUser.value = true;
    try {
        const { data } = await axios.patch(`/api/v1/admin/users/${editingUser.value.id}`, editForm.value);
        notify(data.message || 'User updated.');
        editingUser.value = null;
        await fetchUsers(usersMeta.value.current_page);
    } catch (err) {
        const firstErr = Object.values(err.response?.data?.errors || {})[0]?.[0];
        notify(firstErr || err.response?.data?.message || 'Unable to update user.');
    } finally {
        savingUser.value = false;
    }
};

const openBanModal = (user) => {
    banningUser.value = user;
    const defaultExpiry = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().slice(0, 16);
    banForm.value = {
        type: 'temporary',
        banned_until: defaultExpiry,
        ban_reason: '',
    };
};

const submitBan = async () => {
    if (!banningUser.value || submittingBan.value) return;
    submittingBan.value = true;
    try {
        const payload = {
            type: banForm.value.type,
            ban_reason: banForm.value.ban_reason.trim(),
            banned_until: banForm.value.type === 'temporary' ? banForm.value.banned_until : null,
        };
        const { data } = await axios.post(`/api/v1/admin/users/${banningUser.value.id}/ban`, payload);
        notify(data.message || 'User banned.');
        banningUser.value = null;
        await fetchUsers(usersMeta.value.current_page);
    } catch (err) {
        const firstErr = Object.values(err.response?.data?.errors || {})[0]?.[0];
        notify(firstErr || err.response?.data?.message || 'Unable to issue ban.');
    } finally {
        submittingBan.value = false;
    }
};

const handleUnban = async (user) => {
    try {
        const { data } = await axios.post(`/api/v1/admin/users/${user.id}/unban`);
        notify(data.message || 'Ban lifted.');
        await fetchUsers(usersMeta.value.current_page);
    } catch (err) {
        notify(err.response?.data?.message || 'Unable to unban user.');
    }
};

const isUserBanned = (user) =>
    Boolean(user.is_permanently_banned || (user.banned_until && new Date(user.banned_until) > new Date()));

// --- TAB 3: AUDIT LOGS ---
const auditLogs = ref([]);
const auditMeta = ref({ current_page: 1, last_page: 1, total: 0 });
const loadingAudit = ref(false);

const fetchAuditLogs = async (pageNum = 1) => {
    loadingAudit.value = true;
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
        loadingAudit.value = false;
    }
};

const switchTab = (tab) => {
    activeTab.value = tab;
    if (tab === 'reports') fetchReports(1);
    if (tab === 'users') fetchUsers(1);
    if (tab === 'audit') fetchAuditLogs(1);
};

onMounted(() => {
    fetchReports(1);
});
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto space-y-6">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold flex items-center gap-2">
                        <ShieldAlert class="w-6 h-6 text-amber-500" /> Administration &amp; Moderation Console
                    </h1>
                    <p class="text-xs opacity-75 mt-1">
                        Tier 3 RBAC workspace for content moderation, user account governance, and immutable audit trails.
                    </p>
                </div>

                <div v-if="statusBanner" class="px-3 py-2 rounded border text-xs font-semibold flex items-center gap-2" style="background: var(--bg-surface); border-color: var(--accent-primary);">
                    <CheckCircle2 class="w-4 h-4 shrink-0" />
                    <span>{{ statusBanner }}</span>
                </div>
            </div>

            <!-- Navigation Tabs -->
            <div class="flex flex-wrap gap-2 border-b pb-3" style="border-color: var(--border-color);">
                <button
                    @click="switchTab('reports')"
                    class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5 border"
                    :style="activeTab === 'reports' ? 'background: var(--accent-primary); color: var(--accent-text); border-color: var(--accent-primary);' : 'border-color: var(--border-color);'"
                >
                    <Flag class="w-3.5 h-3.5" /> Moderation Queue
                </button>

                <button
                    @click="switchTab('users')"
                    class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5 border"
                    :style="activeTab === 'users' ? 'background: var(--accent-primary); color: var(--accent-text); border-color: var(--accent-primary);' : 'border-color: var(--border-color);'"
                >
                    <Users class="w-3.5 h-3.5" /> User Directory
                </button>

                <button
                    @click="switchTab('audit')"
                    class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5 border"
                    :style="activeTab === 'audit' ? 'background: var(--accent-primary); color: var(--accent-text); border-color: var(--accent-primary);' : 'border-color: var(--border-color);'"
                >
                    <FileText class="w-3.5 h-3.5" /> Audit Logs
                </button>
            </div>

            <!-- ==================== TAB 1: MODERATION REPORTS ==================== -->
            <section v-if="activeTab === 'reports'" class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex gap-2">
                        <button
                            v-for="st in ['pending', 'resolved', 'dismissed']"
                            :key="st"
                            @click="reportStatus = st; fetchReports(1)"
                            class="px-3 py-1.5 border rounded text-xs capitalize font-semibold"
                            :style="reportStatus === st ? 'background: var(--bg-subtle); border-color: var(--accent-primary);' : 'border-color: var(--border-color);'"
                        >
                            {{ st }}
                        </button>
                    </div>
                    <span class="text-xs opacity-70">{{ reportsMeta.total }} total {{ reportStatus }} reports</span>
                </div>

                <div v-if="loadingReports" class="p-8 border rounded-lg text-center text-xs opacity-70" style="background: var(--bg-surface); border-color: var(--border-color);">
                    Loading moderation reports...
                </div>

                <div v-else-if="reports.length === 0" class="p-8 border rounded-lg text-center text-xs opacity-70" style="background: var(--bg-surface); border-color: var(--border-color);">
                    No {{ reportStatus }} reports in queue.
                </div>

                <div v-else class="space-y-3">
                    <div
                        v-for="report in reports"
                        :key="report.id"
                        class="p-4 border rounded-lg space-y-3"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded border mr-2" style="border-color: var(--border-color);">
                                    {{ report.reason }}
                                </span>
                                <span class="text-xs font-semibold">
                                    Target: {{ isDeckReport(report) ? 'Deck' : (isCommentReport(report) ? 'Comment' : report.reportable_type) }} #{{ report.reportable_id }}
                                </span>
                                <div class="text-[11px] opacity-70 mt-1">
                                    Reported by @{{ report.reporter?.username || 'unknown' }} on {{ new Date(report.created_at).toLocaleString() }}
                                </div>
                            </div>

                            <span class="text-xs uppercase font-bold opacity-75">{{ report.status }}</span>
                        </div>

                        <p v-if="report.details" class="text-xs p-2.5 rounded border opacity-85" style="background: var(--bg-primary); border-color: var(--border-color);">
                            "{{ report.details }}"
                        </p>

                        <!-- Target Snapshot -->
                        <div v-if="report.reportable" class="text-xs p-3 rounded border space-y-1" style="background: var(--bg-subtle); border-color: var(--border-color);">
                            <div class="font-bold">
                                {{ report.reportable.title || 'Comment Content' }}
                            </div>
                            <p class="opacity-80 line-clamp-3">
                                {{ report.reportable.description || report.reportable.body || report.reportable.content || '(No body text)' }}
                            </p>
                        </div>
                        <div v-else class="text-xs italic opacity-60">
                            Target entity was already deleted.
                        </div>

                        <!-- Resolution Controls -->
                        <div v-if="report.status === 'pending'" class="flex flex-wrap gap-2 pt-2 border-t" style="border-color: var(--border-color);">
                            <button
                                @click="handleReportAction(report, 'dismiss')"
                                :disabled="resolvingId === report.id"
                                class="px-3 py-1.5 border rounded text-xs font-semibold"
                                style="border-color: var(--border-color);"
                            >
                                Dismiss Report
                            </button>

                            <template v-if="isDeckReport(report) && report.reportable">
                                <button
                                    @click="handleReportAction(report, 'quarantine_deck')"
                                    :disabled="resolvingId === report.id"
                                    class="px-3 py-1.5 rounded text-xs font-semibold bg-amber-600 text-white flex items-center gap-1"
                                >
                                    <EyeOff class="w-3.5 h-3.5" /> Quarantine Deck
                                </button>
                                <button
                                    @click="handleReportAction(report, 'delete_deck')"
                                    :disabled="resolvingId === report.id"
                                    class="px-3 py-1.5 rounded text-xs font-semibold bg-red-600 text-white flex items-center gap-1"
                                >
                                    <Trash2 class="w-3.5 h-3.5" /> Delete Deck
                                </button>
                            </template>

                            <button
                                v-if="isCommentReport(report) && report.reportable"
                                @click="handleReportAction(report, 'delete_comment')"
                                :disabled="resolvingId === report.id"
                                class="px-3 py-1.5 rounded text-xs font-semibold bg-red-600 text-white flex items-center gap-1"
                            >
                                <Trash2 class="w-3.5 h-3.5" /> Delete Comment
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==================== TAB 2: USER DIRECTORY ==================== -->
            <section v-if="activeTab === 'users'" class="space-y-4">
                <form @submit.prevent="fetchUsers(1)" class="flex flex-wrap gap-3">
                    <div class="relative flex-1 min-w-[220px]">
                        <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 opacity-60" />
                        <input
                            v-model="userSearch"
                            type="search"
                            placeholder="Search by ID, username, name, or email..."
                            class="w-full pl-9 pr-3 py-2 text-xs border rounded"
                            style="background: var(--bg-surface); border-color: var(--border-color); color: var(--text-primary);"
                        />
                    </div>

                    <select
                        v-model="roleFilter"
                        class="px-3 py-2 text-xs border rounded"
                        style="background: var(--bg-surface); border-color: var(--border-color); color: var(--text-primary);"
                    >
                        <option value="">All Roles</option>
                        <option value="student">Student</option>
                        <option value="admin">Admin</option>
                    </select>

                    <button
                        type="submit"
                        class="px-4 py-2 rounded text-xs font-semibold"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        Search Users
                    </button>
                </form>

                <div class="overflow-x-auto border rounded-lg" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b uppercase opacity-75" style="border-color: var(--border-color);">
                            <tr>
                                <th class="p-3">User</th>
                                <th class="p-3">Role &amp; Tier</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-color);">
                            <tr v-if="loadingUsers">
                                <td colspan="4" class="p-6 text-center opacity-70">Loading users...</td>
                            </tr>
                            <tr v-else v-for="u in users" :key="u.id">
                                <td class="p-3">
                                    <div class="font-bold">{{ u.name }} <span class="opacity-65 font-normal">(@{{ u.username || 'none' }})</span></div>
                                    <div class="opacity-70">{{ u.email }} · ID #{{ u.id }}</div>
                                </td>
                                <td class="p-3">
                                    <span class="px-2 py-0.5 rounded border uppercase font-semibold mr-1.5" style="border-color: var(--border-color);">
                                        {{ u.role }}
                                    </span>
                                    <span :class="u.email_verified_at ? 'text-emerald-500 font-semibold' : 'opacity-65'">
                                        {{ u.email_verified_at ? 'Verified (Tier 2+)' : 'Unverified (Tier 1)' }}
                                    </span>
                                </td>
                                <td class="p-3">
                                    <span v-if="isUserBanned(u)" class="text-red-500 font-bold">
                                        {{ u.is_permanently_banned ? 'Permanently Banned' : `Banned until ${new Date(u.banned_until).toLocaleDateString()}` }}
                                    </span>
                                    <span v-else class="text-emerald-500">Active</span>
                                </td>
                                <td class="p-3 text-right space-x-2">
                                    <button
                                        @click="openEditModal(u)"
                                        class="px-2.5 py-1 border rounded inline-flex items-center gap-1"
                                        style="border-color: var(--border-color);"
                                    >
                                        <Edit3 class="w-3 h-3" /> Edit
                                    </button>

                                    <button
                                        v-if="isUserBanned(u)"
                                        @click="handleUnban(u)"
                                        class="px-2.5 py-1 rounded bg-emerald-600 text-white inline-flex items-center gap-1"
                                    >
                                        <Unlock class="w-3 h-3" /> Unban
                                    </button>

                                    <button
                                        v-else-if="u.id !== currentAdmin?.id"
                                        @click="openBanModal(u)"
                                        class="px-2.5 py-1 rounded bg-red-600 text-white inline-flex items-center gap-1"
                                    >
                                        <Ban class="w-3 h-3" /> Ban
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ==================== TAB 3: AUDIT LOGS ==================== -->
            <section v-if="activeTab === 'audit'" class="space-y-3">
                <div class="overflow-x-auto border rounded-lg" style="background: var(--bg-surface); border-color: var(--border-color);">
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
                            <tr v-if="loadingAudit">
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
            </section>

            <!-- ==================== EDIT USER MODAL ==================== -->
            <div v-if="editingUser" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-md p-6 border rounded-lg space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between font-bold text-base">
                        <span>Edit User #{{ editingUser.id }}</span>
                        <button @click="editingUser = null"><X class="w-4 h-4" /></button>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <label class="block font-semibold mb-1">Full Name</label>
                            <input v-model="editForm.name" type="text" class="w-full px-3 py-2 border rounded" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);" />
                        </div>

                        <div>
                            <label class="block font-semibold mb-1">Username</label>
                            <input v-model="editForm.username" type="text" class="w-full px-3 py-2 border rounded" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);" />
                        </div>

                        <div>
                            <label class="block font-semibold mb-1">System Role</label>
                            <select v-model="editForm.role" class="w-full px-3 py-2 border rounded" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);">
                                <option value="student">Student</option>
                                <option value="admin">Admin (Tier 3)</option>
                            </select>
                        </div>

                        <label class="flex items-center gap-2 pt-1 cursor-pointer">
                            <input v-model="editForm.is_verified" type="checkbox" />
                            <span>Email Verified (Grants Tier 2 Community &amp; Export Privileges)</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button @click="editingUser = null" class="px-4 py-2 border rounded text-xs">Cancel</button>
                        <button
                            @click="saveUserChanges"
                            :disabled="savingUser"
                            class="px-4 py-2 rounded text-xs font-semibold"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            {{ savingUser ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- ==================== BAN USER MODAL ==================== -->
            <div v-if="banningUser" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-md p-6 border rounded-lg space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center justify-between font-bold text-base text-red-500">
                        <span>Suspend Account: @{{ banningUser.username || banningUser.name }}</span>
                        <button @click="banningUser = null"><X class="w-4 h-4" /></button>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <label class="block font-semibold mb-1">Ban Duration Type</label>
                            <select v-model="banForm.type" class="w-full px-3 py-2 border rounded" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);">
                                <option value="temporary">Temporary Suspension</option>
                                <option value="permanent">Permanent Ban</option>
                            </select>
                        </div>

                        <div v-if="banForm.type === 'temporary'">
                            <label class="block font-semibold mb-1">Banned Until</label>
                            <input v-model="banForm.banned_until" type="datetime-local" class="w-full px-3 py-2 border rounded" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);" />
                        </div>

                        <div>
                            <label class="block font-semibold mb-1">Reason (Min 10 characters, visible on ban screen)</label>
                            <textarea v-model="banForm.ban_reason" rows="3" placeholder="Specify terms violated..." class="w-full p-2.5 border rounded" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button @click="banningUser = null" class="px-4 py-2 border rounded text-xs">Cancel</button>
                        <button
                            @click="submitBan"
                            :disabled="submittingBan || banForm.ban_reason.trim().length < 10"
                            class="px-4 py-2 rounded text-xs font-semibold bg-red-600 text-white disabled:opacity-50"
                        >
                            {{ submittingBan ? 'Revoking Access...' : 'Confirm Ban & Revoke Tokens' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>