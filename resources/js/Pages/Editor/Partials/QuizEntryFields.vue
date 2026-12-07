<script setup>
const props = defineProps({
    form: Object,
});

const onTypeChange = () => {
    if (props.form.entry_type === 'mcq') {
        props.form.options = props.form.options?.length >= 2 ? props.form.options : ['', ''];
        props.form.correct_answer = 0;
    } else if (props.form.entry_type === 'multi_select') {
        props.form.options = props.form.options?.length >= 2 ? props.form.options : ['', ''];
        props.form.correct_answer = [0];
    } else if (props.form.entry_type === 'true_false') {
        props.form.options = null;
        props.form.correct_answer = true;
    } else if (props.form.entry_type === 'short_answer') {
        props.form.options = null;
        props.form.correct_answer = [''];
    }
};

const toggleMultiCorrect = (idx) => {
    const arr = Array.isArray(props.form.correct_answer) ? [...props.form.correct_answer] : [];
    const pos = arr.indexOf(idx);
    if (pos === -1) arr.push(idx);
    else arr.splice(pos, 1);
    props.form.correct_answer = arr;
};
</script>

<template>
    <div class="space-y-4">
        <div>
            <label class="block text-xs font-semibold mb-1">Question Type *</label>
            <select
                v-model="form.entry_type"
                @change="onTypeChange"
                class="w-full sm:w-64 px-3 py-2 border rounded text-sm"
                style="background: var(--bg-primary); border-color: var(--border-color);"
            >
                <option value="mcq">Multiple Choice (MCQ)</option>
                <option value="multi_select">Multi-Select (Checkboxes)</option>
                <option value="true_false">True / False</option>
                <option value="short_answer">Short Answer</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Question Prompt *</label>
            <textarea
                v-model="form.prompt"
                rows="3"
                placeholder="Write your question here..."
                class="w-full px-3 py-2 border rounded text-sm"
                style="background: var(--bg-primary); border-color: var(--border-color);"
            />
        </div>

        <!-- MCQ & Multi-Select Options -->
        <div v-if="form.entry_type === 'mcq' || form.entry_type === 'multi_select'" class="space-y-2">
            <label class="block text-xs font-semibold">
                Options * <span class="font-normal opacity-70">({{ form.entry_type === 'mcq' ? 'Select 1 correct answer' : 'Check all correct answers' }})</span>
            </label>
            <div v-for="(opt, oIdx) in form.options" :key="oIdx" class="flex items-center gap-2">
                <input
                    v-if="form.entry_type === 'mcq'"
                    type="radio"
                    name="mcq_correct"
                    :checked="form.correct_answer === oIdx"
                    @change="form.correct_answer = oIdx"
                />
                <input
                    v-else
                    type="checkbox"
                    :checked="Array.isArray(form.correct_answer) && form.correct_answer.includes(oIdx)"
                    @change="toggleMultiCorrect(oIdx)"
                />
                <input
                    v-model="form.options[oIdx]"
                    type="text"
                    :placeholder="`Option ${oIdx + 1}`"
                    class="flex-1 px-3 py-1.5 border rounded text-sm"
                    style="background: var(--bg-primary); border-color: var(--border-color);"
                />
                <button v-if="form.options.length > 2" type="button" @click="form.options.splice(oIdx, 1)" class="text-xs text-red-500 px-2">Remove</button>
            </div>
            <button v-if="form.options.length < 6" type="button" @click="form.options.push('')" class="text-xs underline font-medium">+ Add Option (max 6)</button>
        </div>

        <!-- True / False -->
        <div v-else-if="form.entry_type === 'true_false'" class="space-y-1">
            <label class="block text-xs font-semibold">Correct Answer *</label>
            <div class="flex gap-6 text-sm pt-1">
                <label class="flex items-center gap-2 cursor-pointer"><input type="radio" :value="true" v-model="form.correct_answer" /> True</label>
                <label class="flex items-center gap-2 cursor-pointer"><input type="radio" :value="false" v-model="form.correct_answer" /> False</label>
            </div>
        </div>

        <!-- Short Answer -->
        <div v-else-if="form.entry_type === 'short_answer'">
            <label class="block text-xs font-semibold mb-1">Accepted Answers * (comma-separated, max 5)</label>
            <input
                :value="Array.isArray(form.correct_answer) ? form.correct_answer.join(', ') : form.correct_answer"
                @input="form.correct_answer = $event.target.value.split(',')"
                type="text"
                placeholder="e.g. Tokyo, Tōkyō"
                class="w-full px-3 py-2 border rounded text-sm"
                style="background: var(--bg-primary); border-color: var(--border-color);"
            />
        </div>

        <div class="grid sm:grid-cols-2 gap-4 pt-1">
            <div>
                <label class="block text-xs font-semibold mb-1">Explanation (Optional)</label>
                <input
                    v-model="form.explanation"
                    type="text"
                    placeholder="Shown during quiz review"
                    class="w-full px-3 py-2 border rounded text-sm"
                    style="background: var(--bg-primary); border-color: var(--border-color);"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Per-Question Timer (Optional, 5–300s)</label>
                <input
                    v-model="form.time_limit_seconds"
                    type="number"
                    min="5"
                    max="300"
                    placeholder="Leave blank for untimed"
                    class="w-full px-3 py-2 border rounded text-sm"
                    style="background: var(--bg-primary); border-color: var(--border-color);"
                />
            </div>
        </div>
    </div>
</template>