<script setup>
import { ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Layers, HelpCircle, ArrowRight } from 'lucide-vue-next';

const props = defineProps({
    folders: Array,
    categories: Array,
});

const tagInput = ref('');

const form = useForm({
    title: '',
    description: '',
    category: 'computer_science',
    folder_id: '',
    tags: [],
    mode: 'flashcard',
});

const addTag = () => {
    const t = tagInput.value.trim().toLowerCase();
    if (t.length >= 2 && !form.tags.includes(t) && form.tags.length < 8) {
        form.tags.push(t);
    }
    tagInput.value = '';
};

const submit = () => {
    form.post(route('editor.store'));
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-bold">Create New Deck</h1>
                    <p class="text-xs opacity-70 mt-0.5">Step 1 of 2: Set up your deck details, then add cards or questions.</p>
                </div>
                <Link :href="route('decks.index')" class="text-xs underline">Cancel</Link>
            </div>

            <div v-if="Object.keys(form.errors).length" class="p-3 border border-red-500 rounded text-xs text-red-600 space-y-1">
                <div v-for="(err, key) in form.errors" :key="key">{{ err }}</div>
            </div>

            <form @submit.prevent="submit" class="p-5 border rounded space-y-5" style="background: var(--bg-surface); border-color: var(--border-color);">
                <!-- Mode Picker -->
                <div>
                    <label class="block text-xs font-semibold mb-2">Study Mode * <span class="font-normal opacity-70">(Locked permanently after creation)</span></label>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="form.mode = 'flashcard'"
                            class="p-3.5 border rounded text-left transition space-y-1"
                            :style="form.mode === 'flashcard' ? { borderColor: 'var(--accent-primary)', background: 'var(--bg-primary)' } : { borderColor: 'var(--border-color)', opacity: 0.75 }"
                        >
                            <div class="flex items-center gap-2 font-bold text-sm">
                                <Layers class="w-4 h-4" /> Flashcard Deck
                            </div>
                            <p class="text-xs opacity-75">Front & back cards graded with SM-2 spaced repetition.</p>
                        </button>

                        <button
                            type="button"
                            @click="form.mode = 'quiz'"
                            class="p-3.5 border rounded text-left transition space-y-1"
                            :style="form.mode === 'quiz' ? { borderColor: 'var(--accent-primary)', background: 'var(--bg-primary)' } : { borderColor: 'var(--border-color)', opacity: 0.75 }"
                        >
                            <div class="flex items-center gap-2 font-bold text-sm">
                                <HelpCircle class="w-4 h-4" /> Quiz Deck
                            </div>
                            <p class="text-xs opacity-75">MCQ, Multi-Select, True/False, and Short Answer questions.</p>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Deck Title *</label>
                    <input v-model="form.title" type="text" placeholder="e.g. Operating Systems Midterm" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Category *</label>
                        <select v-model="form.category" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);">
                            <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Folder</label>
                        <select v-model="form.folder_id" class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);">
                            <option value="">Unfiled</option>
                            <option v-for="f in folders" :key="f.id" :value="f.id">{{ f.name }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Description</label>
                    <textarea v-model="form.description" rows="2" placeholder="Optional overview of what this deck covers..." class="w-full px-3 py-2 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Tags (max 8, press Enter)</label>
                    <div class="flex gap-2">
                        <input v-model="tagInput" @keydown.enter.prevent="addTag" type="text" placeholder="e.g. algorithms" class="flex-1 px-3 py-1.5 border rounded text-sm" style="background: var(--bg-primary); border-color: var(--border-color);" />
                        <button type="button" @click="addTag" class="px-3 py-1.5 border rounded text-xs">Add Tag</button>
                    </div>
                    <div v-if="form.tags.length" class="flex flex-wrap gap-1.5 mt-2">
                        <span v-for="(t, i) in form.tags" :key="t" class="px-2 py-0.5 text-xs rounded border flex items-center gap-1">
                            #{{ t }} <button type="button" @click="form.tags.splice(i, 1)">x</button>
                        </span>
                    </div>
                </div>

                <div class="flex justify-end pt-3 border-t" style="border-color: var(--border-color);">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-5 py-2.5 rounded text-sm font-semibold flex items-center gap-2 min-h-[44px]"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        Create Deck & Add Entries <ArrowRight class="w-4 h-4" />
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>