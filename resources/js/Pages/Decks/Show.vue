<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    deck: Object,
    folders: Array,
});

const page = usePage();
const marks = () => page.props.auth.user.marks;

const hasMark = (entry, markId) =>
    entry.mark_assignments?.some(a => a.user_mark_id === markId);

const toggleMark = (entryId, markId) => {
    router.post(route('entries.marks.toggle', entryId), { user_mark_id: markId }, { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs uppercase opacity-75">{{ deck.mode }} · {{ deck.visibility }} · {{ deck.category }}</div>
                    <h1 class="text-2xl font-bold">{{ deck.title }}</h1>
                    <p v-if="deck.description" class="text-sm opacity-80 mt-1">{{ deck.description }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <select
                        :value="deck.folder_id || ''"
                        @change="router.patch(route('decks.folder', deck.id), { folder_id: $event.target.value || null })"
                        class="px-2.5 py-2 border rounded text-xs"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <option value="">Unfiled</option>
                        <option v-for="f in folders" :key="f.id" :value="f.id">{{ f.name }}</option>
                    </select>

                    <Link :href="route('editor.entries.create', deck.id)" class="px-3 py-2 border rounded text-xs font-semibold">+ Add Entry</Link>
                    <Link :href="route('editor.edit', deck.id)" class="px-3 py-2 border rounded text-xs font-semibold">Edit Deck</Link>
                    <Link
                        :href="route('study.session', { decks: deck.id })"
                        class="px-3 py-2 rounded text-xs font-semibold"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        Study Now
                    </Link>
                </div>
            </div>

            <div class="space-y-3">
                <div v-for="(entry, idx) in deck.entries" :key="entry.id" class="p-4 border rounded space-y-2" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold">Entry {{ idx + 1 }} ({{ entry.entry_type }})</span>
                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="m in marks()"
                                :key="m.id"
                                @click="toggleMark(entry.id, m.id)"
                                class="px-2 py-0.5 rounded text-xs border flex items-center gap-1"
                                :style="hasMark(entry, m.id) ? { borderColor: m.color, fontWeight: 'bold' } : { opacity: 0.5 }"
                            >
                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: m.color }" />
                                {{ m.name }}
                            </button>
                        </div>
                    </div>

                    <div class="text-sm font-medium">{{ entry.prompt }}</div>
                    <div v-if="entry.back_content" class="text-sm opacity-80 border-t pt-2" style="border-color: var(--border-color);">{{ entry.back_content }}</div>
                    <div v-if="entry.options" class="text-xs space-y-1 opacity-80">
                        <div v-for="(opt, i) in entry.options" :key="i">• {{ opt }}</div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>