<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Search, Edit3, Ban, Unlock } from 'lucide-vue-next';
import PopupPanel from '@/Components/PopupPanel.vue';
import PaginationBar from '@/Components/PaginationBar.vue';

const props = defineProps({
    currentAdminId: { type: Number, default: null },
});

const emit = defineEmits(['notify']);

const userSearch = ref('');
const roleFilter = ref('');
const users = ref([]);
const usersMeta = ref({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(false);

// Edit Modal
const editingUser = ref(null);
const editForm = ref({ name: '', username: '', role: 'student', is_verified: false });
const savingUser = ref(false);

// Ban Modal
const banningUser = ref(null);
const banForm = ref({ type: 'temporary', banned_until: '', ban_reason: '' });
const submittingBan = ref(false);

const fetchUsers = async (pageNum = 1) => {
    loading.value = true;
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
        loading.value = false;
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
        emit('notify', data.message || 'User updated.');
        editingUser.value = null;
        await fetchUsers(usersMeta.value.current_page);
    } catch (err) {
        const firstErr = Object.values(err.response?.data?.errors || {})[0]?.[0];
        emit('notify', firstErr || err.response?.data?.message || 'Unable to update user.');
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
        emit('notify', data.message || 'User banned.');
        banningUser.value = null;
        await fetchUsers(usersMeta.value.current_page);
    } catch (err) {
        const firstErr = Object.values(err.response?.data?.errors || {})[0]?.[0];
        emit('notify', firstErr || err.response?.data?.message || 'Unable to issue ban.');
    } finally {
        submittingBan.value = false;
    }
};

const handleUnban = async (user) => {
    try {
        const { data } = await axios.post(`/api/v1/admin/users/${user.id}/unban`);
        emit('notify', data.message || 'Ban lifted.');
        await fetchUsers(usersMeta.value.current_page);
    } catch (err) {
        emit('notify', err.response?.data?.message || 'Unable to unban user.');
    }
};

const isUserBanned = (user) =>
    Boolean(user.is_permanently_banned || (user.banned_until && new Date(user.banned_until) > new Date()));

onMounted(() => fetchUsers(1));
</script>

<template>
    <section class="space-y-4">
        <form @submit.prevent="fetchUsers(1)" class="flex flex-wrap gap-3">
            <div class="relative flex-1 min-w-[220px]">
                <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 opacity-60" />
                <input
                    v-model="userSearch"
                    type="search"
                    placeholder="Search by ID, username, name, or email..."
                    class="w-full pl-9 pr-3 py-2 text-xs border rounded-lg"
                    style="background: var(--bg-surface); border-color: var(--border-color); color: var(--text-primary);"
                />
            </div>

            <select
                v-model="roleFilter"
                class="px-3 py-2 text-xs border rounded-lg"
                style="background: var(--bg-surface); border-color: var(--border-color); color: var(--text-primary);"
            >
                <option value="">All Roles</option>
                <option value="student">Student</option>
                <option value="admin">Admin</option>
            </select>

            <button
                type="submit"
                class="px-4 py-2 rounded-lg text-xs font-semibold"
                style="background: var(--accent-primary); color: var(--accent-text);"
            >
                Search Users
            </button>
        </form>

        <div class="overflow-x-auto border rounded-xl" style="background: var(--bg-surface); border-color: var(--border-color);">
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
                    <tr v-if="loading">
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
                                type="button"
                                @click="openEditModal(u)"
                                class="px-2.5 py-1 border rounded-lg inline-flex items-center gap-1"
                                style="border-color: var(--border-color);"
                            >
                                <Edit3 class="w-3 h-3" /> Edit
                            </button>

                            <button
                                v-if="isUserBanned(u)"
                                type="button"
                                @click="handleUnban(u)"
                                class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white inline-flex items-center gap-1"
                            >
                                <Unlock class="w-3 h-3" /> Unban
                            </button>

                            <button
                                v-else-if="u.id !== currentAdminId"
                                type="button"
                                @click="openBanModal(u)"
                                class="px-2.5 py-1 rounded-lg bg-red-600 text-white inline-flex items-center gap-1"
                            >
                                <Ban class="w-3 h-3" /> Ban
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <PaginationBar
            v-if="usersMeta.last_page > 1"
            :current-page="usersMeta.current_page"
            :last-page="usersMeta.last_page"
            @page-change="fetchUsers"
        />

        <!-- Edit User PopupPanel -->
        <PopupPanel :show="Boolean(editingUser)" :title="editingUser ? `Edit User #${editingUser.id}` : ''" @close="editingUser = null">
            <form @submit.prevent="saveUserChanges" class="space-y-4 text-xs">
                <div>
                    <label class="block font-semibold mb-1">Full Name</label>
                    <input v-model="editForm.name" type="text" required class="w-full px-3 py-2 border rounded-xl" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);" />
                </div>

                <div>
                    <label class="block font-semibold mb-1">Username</label>
                    <input v-model="editForm.username" type="text" required class="w-full px-3 py-2 border rounded-xl" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);" />
                </div>

                <div>
                    <label class="block font-semibold mb-1">System Role</label>
                    <select v-model="editForm.role" class="w-full px-3 py-2 border rounded-xl" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);">
                        <option value="student">Student</option>
                        <option value="admin">Admin (Tier 3)</option>
                    </select>
                </div>

                <label class="flex items-center gap-2 pt-1 cursor-pointer">
                    <input v-model="editForm.is_verified" type="checkbox" class="rounded" />
                    <span>Email Verified (Grants Tier 2 Community &amp; Export Privileges)</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editingUser = null" class="px-4 py-2 border rounded-xl">Cancel</button>
                    <button
                        type="submit"
                        :disabled="savingUser"
                        class="px-4 py-2 rounded-xl font-semibold"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        {{ savingUser ? 'Saving...' : 'Save Changes' }}
                    </button>
                </div>
            </form>
        </PopupPanel>

        <!-- Ban User PopupPanel -->
        <PopupPanel
            :show="Boolean(banningUser)"
            :title="banningUser ? `Suspend Account: @${banningUser.username || banningUser.name}` : ''"
            @close="banningUser = null"
        >
            <form @submit.prevent="submitBan" class="space-y-4 text-xs">
                <div>
                    <label class="block font-semibold mb-1">Ban Duration Type</label>
                    <select v-model="banForm.type" class="w-full px-3 py-2 border rounded-xl" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);">
                        <option value="temporary">Temporary Suspension</option>
                        <option value="permanent">Permanent Ban</option>
                    </select>
                </div>

                <div v-if="banForm.type === 'temporary'">
                    <label class="block font-semibold mb-1">Banned Until</label>
                    <input v-model="banForm.banned_until" type="datetime-local" required class="w-full px-3 py-2 border rounded-xl" style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);" />
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="font-semibold">Reason (Visible on ban screen)</label>
                        <span :class="banForm.ban_reason.trim().length >= 10 ? 'text-emerald-500' : 'text-amber-500'">
                            {{ banForm.ban_reason.trim().length }}/10 min chars
                        </span>
                    </div>
                    <textarea
                        v-model="banForm.ban_reason"
                        rows="3"
                        required
                        placeholder="Specify terms violated (minimum 10 characters)..."
                        class="w-full p-2.5 border rounded-xl"
                        style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="banningUser = null" class="px-4 py-2 border rounded-xl">Cancel</button>
                    <button
                        type="submit"
                        :disabled="submittingBan || banForm.ban_reason.trim().length < 10"
                        class="px-4 py-2 rounded-xl font-semibold bg-red-600 text-white disabled:opacity-50"
                    >
                        {{ submittingBan ? 'Revoking Access...' : 'Confirm Ban & Revoke Tokens' }}
                    </button>
                </div>
            </form>
        </PopupPanel>
    </section>
</template>