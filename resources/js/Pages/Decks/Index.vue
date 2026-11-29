<script setup>
import { ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Pin, Trash2, FolderPlus, Tag } from 'lucide-vue-next';

const props = defineProps({
    decks: Array,
    folders: Array,
    markedEntries: Array,
    filters: Object,
});

const page = usePage();
const marks = () => page.props.auth.user.marks;

const folderForm = useForm({ name: '', color: '#4F46E5' });
const markForm = useForm({ name: '', color: '#3B82F6' });

const applyFilter = (key, value) => {
    router.get(route('decks.index'), { ...props.filters, [key]: value || undefined }, { preserveState: true });
};

const createFolder = () => {
    folderForm.post(route('folders.store'), { onSuccess: () => folderForm.reset() });
};

const createMark = () => {
    markForm.post(route('marks.store'), { onSuccess: () => markForm.reset() });
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-xl font-bold">My Decks ({{ decks.length }})</h1>
                <Link :href="route('editor.create')" class="px-4 py-2 rounded text-sm font-semibold flex items-center gap-1.5 min-h-[44px]" style="background: var(--accent-primary); color: var(--accent-text);">
                    <Plus class="w-4 h-4" /> New Deck
                </Link>
            </div>

            <!-- Folders & Custom Marks Quick Bar -->
            <div class="grid md:grid-cols-2 gap-4">
                <div class="p-3 border rounded space-y-2" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="text-xs font-bold flex items-center gap-1"><FolderPlus class="w-3.5 h-3.5" /> Folders</div>
                    <form @submit.prevent="createFolder" class="flex gap-2">
                        <input v-model="folderForm.name" type="text" placeholder="New folder name" class="flex-1 px-2 py-1 border rounded text-xs" style="background: var(--bg-primary); border-color: var(--border-color);" />
                        <input v-model="folderForm.color" type="color" class="w-8 h-7 border rounded" />
                        <button type="submit" class="px-2.5 py-1 border rounded text-xs">Add</button>
                    </form>
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <button @click="applyFilter('folder_id', '')" :class="!filters.folder_id ? 'font-bold underline' : ''" class="px-2 py-1 border rounded">All</button>
                        <button @click="applyFilter('folder_id', 'unfiled')" :class="filters.folder_id === 'unfiled' ? 'font-bold underline' : ''" class="px-2 py-1 border rounded">Unfiled</button>
                        <span v-for="f in folders" :key="f.id" class="inline-flex items-center gap-1 px-2 py-1 border rounded">
                            <button @click="applyFilter('folder_id', f.id)" :class="String(filters.folder_id) === String(f.id) ? 'font-bold underline' : ''">{{ f.name }}</button>
                            <button @click="router.delete(route('folders.destroy', f.id))" class="text-red-500 ml-1">x</button>
                        </span>
                    </div>
                </div>

                <div class="p-3 border rounded space-y-2" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="text-xs font-bold flex items-center gap-1"><Tag class="w-3.5 h-3.5" /> Persistent Marks ({{ marks().length }}/15)</div>
                    <form @submit.prevent="createMark" class="flex gap-2">
                        <input v-model="markForm.name" type="text" placeholder="New mark (e.g. Exam Trap)" class="flex-1 px-2 py-1 border rounded text-xs" style="background: var(--bg-primary); border-color: var(--border-color);" />
                        <input v-model="markForm.color" type="color" class="w-8 h-7 border rounded" />
                        <button type="submit" class="px-2.5 py-1 border rounded text-xs">Add</button>
                    </form>
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <button @click="applyFilter('mark_id', '')" :class="!filters.mark_id ? 'font-bold underline' : ''" class="px-2 py-1 border rounded">All Marks</button>
                        <span v-for="m in marks()" :key="m.id" class="inline-flex items-center gap-1 px-2 py-1 border rounded">
                            <span class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: m.color }" />
                            <button @click="applyFilter('mark_id', m.id)" :class="String(filters.mark_id) === String(m.id) ? 'font-bold underline' : ''">{{ m.name }}</button>
                            <button @click="router.delete(route('marks.destroy', m.id))" class="text-red-500 ml-1">x</button>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Mode & Visibility Filters -->
            <div class="flex flex-wrap gap-2 text-xs">
                <select :value="filters.mode || ''" @change="applyFilter('mode', $event.target.value)" class="px-2.5 py-1.5 border rounded" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <option value="">All Modes</option>
                    <option value="quiz">Quiz</option>
                    <option value="flashcard">Flashcard</option>
                </select>
                <select :value="filters.visibility || ''" @change="applyFilter('visibility', $event.target.value)" class="px-2.5 py-1.5 border rounded" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <option value="">All Visibilities</option>
                    <option value="draft">Draft</option>
                    <option value="private">Private</option>
                    <option value="public">Public</option>
                </select>
            </div>

            <!-- Deck List -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div v-for="d in decks" :key="d.id" class="p-4 border rounded flex flex-col justify-between gap-3" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div>
                        <div class="flex items-center justify-between text-xs opacity-75 mb-1">
                            <span class="uppercase font-bold">{{ d.mode }} · {{ d.visibility }}</span>
                            <button @click="router.patch(route('decks.pin', d.id))" :title="d.is_pinned ? 'Unpin' : 'Pin'">
                                <Pin class="w-4 h-4" :class="d.is_pinned ? 'fill-current' : 'opacity-40'" />
                            </button>
                        </div>
                        <Link :href="route('decks.show', d.id)" class="font-bold hover:underline block">{{ d.title }}</Link>
                        <div class="text-xs opacity-75 mt-1">{{ d.entries_count }} entries · Mastery {{ d.mastery_percent }}% · Due {{ d.due_count }}</div>
                        <div v-if="d.folder" class="text-xs mt-1">Folder: {{ d.folder.name }}</div>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t text-xs" style="border-color: var(--border-color);">
                        <Link :href="route('editor.edit', d.id)" class="underline">Edit</Link>
                        <button @click="router.delete(route('decks.destroy', d.id))" class="text-red-500 flex items-center gap-1">
                            <Trash2 class="w-3.5 h-3.5" /> Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>