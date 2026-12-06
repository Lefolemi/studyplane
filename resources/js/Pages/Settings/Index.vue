<script setup>
import { ref } from 'vue';
import { useForm, usePage, router, Link } from '@inertiajs/vue3';
import {
    Settings, Palette, BellRing, FolderPlus, Tag,
    Trash2, Save, CheckCircle2, UserCheck
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useTheme } from '@/Composables/useTheme';

const props = defineProps({
    folders: { type: Array, default: () => [] },
    marks: { type: Array, default: () => [] },
});

const page = usePage();
const user = page.props.auth.user;
const { theme, setTheme } = useTheme();

const commonTimezones = [
    'UTC',
    'America/New_York',
    'America/Chicago',
    'America/Denver',
    'America/Los_Angeles',
    'Europe/London',
    'Europe/Berlin',
    'Asia/Jakarta',
    'Asia/Tokyo',
    'Australia/Sydney',
];

const prefForm = useForm({
    theme_preference: user.theme_preference || theme.value || 'light',
    timezone: user.timezone || 'UTC',
    email_reminders_enabled: Boolean(user.email_reminders_enabled ?? true),
    reminder_hour: Number(user.reminder_hour ?? 9),
});

const savedBanner = ref('');

const savePreferences = () => {
    setTheme(prefForm.theme_preference);
    prefForm.patch(route('user.preferences.update'), {
        preserveScroll: true,
        onSuccess: () => {
            savedBanner.value = 'Preferences saved.';
            setTimeout(() => (savedBanner.value = ''), 3000);
        },
    });
};

// Folder management
const folderForm = useForm({ name: '' });
const createFolder = () => {
    if (!folderForm.name.trim()) return;
    folderForm.post(route('folders.store'), {
        preserveScroll: true,
        onSuccess: () => folderForm.reset(),
    });
};
const deleteFolder = (id) => {
    router.delete(route('folders.destroy', id), { preserveScroll: true });
};

// Custom Mark management
const markForm = useForm({
    name: '',
    color: '#10b981',
});
const createMark = () => {
    if (!markForm.name.trim()) return;
    markForm.post(route('marks.store'), {
        preserveScroll: true,
        onSuccess: () => markForm.reset('name'),
    });
};
const deleteMark = (id) => {
    router.delete(route('marks.destroy', id), { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold flex items-center gap-2">
                        <Settings class="w-6 h-6" /> Workspace Settings
                    </h1>
                    <p class="text-xs opacity-75 mt-1">
                        Configure visual themes, study reminder schedules, library folders, and custom entry marks.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <span v-if="savedBanner" class="text-xs font-semibold text-emerald-500 flex items-center gap-1">
                        <CheckCircle2 class="w-4 h-4" /> {{ savedBanner }}
                    </span>
                    <Link
                        :href="route('profile.edit')"
                        class="px-3 py-1.5 border rounded text-xs font-semibold flex items-center gap-1.5"
                        style="border-color: var(--border-color);"
                    >
                        <UserCheck class="w-3.5 h-3.5" /> Account &amp; Security
                    </Link>
                </div>
            </div>

            <!-- Appearance & Reminder Schedule (UserPreferenceController) -->
            <form @submit.prevent="savePreferences" class="p-6 border rounded-lg space-y-5" style="background: var(--bg-surface); border-color: var(--border-color);">
                <div class="space-y-2">
                    <h2 class="text-sm font-bold flex items-center gap-2">
                        <Palette class="w-4 h-4 opacity-75" /> Appearance Theme
                    </h2>
                    <div class="grid grid-cols-3 gap-3 pt-1">
                        <button
                            v-for="mode in ['light', 'dark', 'sepia']"
                            :key="mode"
                            type="button"
                            @click="prefForm.theme_preference = mode; setTheme(mode)"
                            class="p-3 border rounded text-xs font-semibold capitalize text-center transition"
                            :style="prefForm.theme_preference === mode
                                ? 'border-color: var(--accent-primary); background: var(--bg-subtle);'
                                : 'border-color: var(--border-color);'"
                        >
                            {{ mode }}
                        </button>
                    </div>
                </div>

                <div class="border-t pt-5 space-y-4" style="border-color: var(--border-color);">
                    <h2 class="text-sm font-bold flex items-center gap-2">
                        <BellRing class="w-4 h-4 opacity-75" /> Daily Study Reminders &amp; Timezone
                    </h2>

                    <div class="grid sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold mb-1">Local Timezone (Streak Boundary)</label>
                            <select
                                v-model="prefForm.timezone"
                                class="w-full px-3 py-2 border rounded"
                                style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                            >
                                <option v-if="!commonTimezones.includes(prefForm.timezone)" :value="prefForm.timezone">
                                    {{ prefForm.timezone }}
                                </option>
                                <option v-for="tz in commonTimezones" :key="tz" :value="tz">{{ tz }}</option>
                            </select>
                            <div v-if="prefForm.errors.timezone" class="text-red-500 mt-1">{{ prefForm.errors.timezone }}</div>
                        </div>

                        <div>
                            <label class="block font-semibold mb-1">Preferred Reminder Hour (0–23)</label>
                            <select
                                v-model.number="prefForm.reminder_hour"
                                :disabled="!prefForm.email_reminders_enabled"
                                class="w-full px-3 py-2 border rounded disabled:opacity-50"
                                style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                            >
                                <option v-for="h in 24" :key="h - 1" :value="h - 1">
                                    {{ String(h - 1).padStart(2, '0') }}:00
                                </option>
                            </select>
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 text-xs cursor-pointer">
                        <input v-model="prefForm.email_reminders_enabled" type="checkbox" />
                        <span>Enable daily email reminders when flashcards are due for review</span>
                    </label>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        :disabled="prefForm.processing"
                        class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Save class="w-3.5 h-3.5" /> {{ prefForm.processing ? 'Saving...' : 'Save Preferences' }}
                    </button>
                </div>
            </form>

            <!-- Folders & Custom Entry Marks -->
            <div class="grid md:grid-cols-2 gap-6">
                <!-- Library Folders -->
                <section class="p-5 border rounded-lg space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <h2 class="text-sm font-bold flex items-center gap-2">
                        <FolderPlus class="w-4 h-4 opacity-75" /> Library Folders
                    </h2>

                    <form @submit.prevent="createFolder" class="flex gap-2">
                        <input
                            v-model="folderForm.name"
                            type="text"
                            placeholder="New folder name..."
                            class="flex-1 px-3 py-1.5 text-xs border rounded"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        />
                        <button
                            type="submit"
                            :disabled="folderForm.processing || !folderForm.name.trim()"
                            class="px-3 py-1.5 rounded text-xs font-semibold disabled:opacity-50"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            Add
                        </button>
                    </form>

                    <div v-if="folders.length === 0" class="text-xs opacity-65 py-3">No custom folders created yet.</div>
                    <ul v-else class="divide-y text-xs" style="border-color: var(--border-color);">
                        <li v-for="folder in folders" :key="folder.id" class="py-2 flex items-center justify-between">
                            <span>
                                <strong>{{ folder.name }}</strong>
                                <span class="opacity-65 ml-1.5">({{ folder.decks_count ?? 0 }} decks)</span>
                            </span>
                            <button @click="deleteFolder(folder.id)" class="text-red-500 p-1 hover:opacity-80" title="Delete folder">
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </li>
                    </ul>
                </section>

                <!-- Custom Entry Marks -->
                <section class="p-5 border rounded-lg space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <h2 class="text-sm font-bold flex items-center gap-2">
                        <Tag class="w-4 h-4 opacity-75" /> Custom Study Marks
                    </h2>

                    <form @submit.prevent="createMark" class="flex gap-2">
                        <input
                            v-model="markForm.color"
                            type="color"
                            class="w-9 h-8 p-0.5 border rounded cursor-pointer"
                            style="border-color: var(--border-color);"
                        />
                        <input
                            v-model="markForm.name"
                            type="text"
                            placeholder="Mark label (e.g. Exam Priority)..."
                            class="flex-1 px-3 py-1.5 text-xs border rounded"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        />
                        <button
                            type="submit"
                            :disabled="markForm.processing || !markForm.name.trim()"
                            class="px-3 py-1.5 rounded text-xs font-semibold disabled:opacity-50"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            Add
                        </button>
                    </form>

                    <div v-if="marks.length === 0" class="text-xs opacity-65 py-3">No custom marks created yet.</div>
                    <ul v-else class="divide-y text-xs" style="border-color: var(--border-color);">
                        <li v-for="mark in marks" :key="mark.id" class="py-2 flex items-center justify-between">
                            <span class="flex items-center gap-2 font-medium">
                                <span class="w-3 h-3 rounded-full inline-block" :style="{ backgroundColor: mark.color || '#10b981' }" />
                                {{ mark.name }}
                            </span>
                            <button @click="deleteMark(mark.id)" class="text-red-500 p-1 hover:opacity-80" title="Delete mark">
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>