<script setup>
defineProps({
    form: Object,
});
</script>

<template>
    <div class="space-y-4">
        <div>
            <label class="block text-xs font-semibold mb-1">Front Content *</label>
            <textarea
                v-model="form.prompt"
                rows="3"
                placeholder="Term, concept, or question on the front of the card..."
                class="w-full px-3 py-2 border rounded text-sm"
                style="background: var(--bg-primary); border-color: var(--border-color);"
            />
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Back Content *</label>
            <textarea
                v-model="form.back_content"
                rows="3"
                placeholder="Definition, translation, or answer on the back..."
                class="w-full px-3 py-2 border rounded text-sm"
                style="background: var(--bg-primary); border-color: var(--border-color);"
            />
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Hint / Explanation (Optional)</label>
            <input
                v-model="form.explanation"
                type="text"
                placeholder="Memory cue or extra context shown after flipping"
                class="w-full px-3 py-2 border rounded text-sm"
                style="background: var(--bg-primary); border-color: var(--border-color);"
            />
        </div>
    </div>
</template>