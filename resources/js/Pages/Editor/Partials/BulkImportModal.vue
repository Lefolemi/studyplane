<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { FileSpreadsheet, X, CheckCircle2, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    deckId: Number,
    mode: String,
});

const emit = defineEmits(['close']);

const bulkFormat = ref('csv');
const bulkRawText = ref('');
const bulkPreview = ref({ valid: [], errors: [] });
const submitting = ref(false);

const parseCsvLine = (line, delimiter = ',') => {
    const result = [];
    let current = '';
    let inQuotes = false;
    for (let i = 0; i < line.length; i++) {
        const ch = line[i];
        if (ch === '"') {
            if (inQuotes && line[i + 1] === '"') {
                current += '"';
                i++;
            } else {
                inQuotes = !inQuotes;
            }
        } else if (ch === delimiter && !inQuotes) {
            result.push(current.trim());
            current = '';
        } else {
            current += ch;
        }
    }
    result.push(current.trim());
    return result;
};

const parseBulkInput = () => {
    const valid = [];
    const errors = [];
    const text = bulkRawText.value.trim();
    if (!text) {
        bulkPreview.value = { valid: [], errors: [] };
        return;
    }

    if (bulkFormat.value === 'json') {
        try {
            const parsed = JSON.parse(text);
            const items = Array.isArray(parsed) ? parsed : (Array.isArray(parsed.entries) ? parsed.entries : null);
            if (!items) {
                bulkPreview.value = { valid: [], errors: ['JSON must be an array of entry objects or { "entries": [...] }.'] };
                return;
            }

            items.forEach((row, i) => {
                const rowNum = i + 1;
                if (props.mode === 'flashcard') {
                    const prompt = String(row.prompt ?? row.front ?? '').trim();
                    const back = String(row.back_content ?? row.back ?? '').trim();
                    if (!prompt || !back) {
                        errors.push(`Row ${rowNum}: Missing prompt/front or back_content/back.`);
                        return;
                    }
                    valid.push({
                        entry_type: 'flashcard',
                        prompt,
                        back_content: back,
                        explanation: String(row.explanation ?? '').trim(),
                    });
                } else {
                    const type = row.entry_type ?? 'mcq';
                    const prompt = String(row.prompt ?? row.question ?? '').trim();
                    if (!prompt) {
                        errors.push(`Row ${rowNum}: Missing prompt.`);
                        return;
                    }
                    if (type === 'true_false') {
                        const ans = typeof row.correct_answer === 'boolean'
                            ? row.correct_answer
                            : String(row.correct_answer).toLowerCase() === 'true';
                        valid.push({
                            entry_type: 'true_false',
                            prompt,
                            options: null,
                            correct_answer: ans,
                            explanation: String(row.explanation ?? '').trim(),
                            time_limit_seconds: row.time_limit_seconds ?? '',
                        });
                    } else if (type === 'short_answer') {
                        const accepted = Array.isArray(row.correct_answer)
                            ? row.correct_answer.map(String)
                            : String(row.correct_answer ?? '').split(',').map(s => s.trim()).filter(Boolean);
                        if (!accepted.length) {
                            errors.push(`Row ${rowNum}: Short answer requires at least one accepted answer.`);
                            return;
                        }
                        valid.push({
                            entry_type: 'short_answer',
                            prompt,
                            options: null,
                            correct_answer: accepted.slice(0, 5),
                            explanation: String(row.explanation ?? '').trim(),
                            time_limit_seconds: row.time_limit_seconds ?? '',
                        });
                    } else if (type === 'mcq' || type === 'multi_select') {
                        const opts = Array.isArray(row.options) ? row.options.map(o => String(o).trim()).filter(Boolean) : [];
                        if (opts.length < 2 || opts.length > 6) {
                            errors.push(`Row ${rowNum}: MCQ/Multi-Select requires 2 to 6 options.`);
                            return;
                        }
                        valid.push({
                            entry_type: type,
                            prompt,
                            options: opts,
                            correct_answer: type === 'multi_select'
                                ? (Array.isArray(row.correct_answer) ? row.correct_answer.map(Number) : [0])
                                : Number(row.correct_answer ?? 0),
                            explanation: String(row.explanation ?? '').trim(),
                            time_limit_seconds: row.time_limit_seconds ?? '',
                        });
                    } else {
                        errors.push(`Row ${rowNum}: Unsupported entry_type "${type}".`);
                    }
                }
            });
        } catch (e) {
            errors.push(`Invalid JSON syntax: ${e.message}`);
        }
    } else {
        const lines = text.split(/\r?\n/).filter(l => l.trim() !== '');
        const delimiter = lines[0]?.includes('\t') && !lines[0]?.includes(',') ? '\t' : ',';

        lines.forEach((line, i) => {
            const cols = parseCsvLine(line, delimiter);
            if (i === 0 && ['prompt', 'front', 'question', 'type'].includes(cols[0]?.toLowerCase())) {
                return;
            }
            const rowNum = i + 1;

            if (props.mode === 'flashcard') {
                if (!cols[0] || !cols[1]) {
                    errors.push(`Line ${rowNum}: Requires at least 2 columns (front, back).`);
                    return;
                }
                valid.push({
                    entry_type: 'flashcard',
                    prompt: cols[0],
                    back_content: cols[1],
                    explanation: cols[2] ?? '',
                });
            } else {
                const type = (cols[0] || '').toLowerCase();
                const prompt = cols[1] || '';
                if (!prompt) {
                    errors.push(`Line ${rowNum}: Missing question prompt in column 2.`);
                    return;
                }

                if (type === 'true_false') {
                    const rawBool = (cols[3] || cols[2] || '').toLowerCase();
                    if (!['true', 'false', '1', '0'].includes(rawBool)) {
                        errors.push(`Line ${rowNum}: True/False requires "true" or "false" as answer.`);
                        return;
                    }
                    valid.push({
                        entry_type: 'true_false',
                        prompt,
                        options: null,
                        correct_answer: rawBool === 'true' || rawBool === '1',
                        explanation: cols[4] ?? '',
                        time_limit_seconds: '',
                    });
                } else if (type === 'short_answer') {
                    const accepted = (cols[3] || cols[2] || '').split('|').map(s => s.trim()).filter(Boolean);
                    if (!accepted.length) {
                        errors.push(`Line ${rowNum}: Short answer requires at least one accepted answer.`);
                        return;
                    }
                    valid.push({
                        entry_type: 'short_answer',
                        prompt,
                        options: null,
                        correct_answer: accepted.slice(0, 5),
                        explanation: cols[4] ?? '',
                        time_limit_seconds: '',
                    });
                } else if (type === 'mcq' || type === 'multi_select') {
                    const opts = (cols[2] || '').split('|').map(s => s.trim()).filter(Boolean);
                    if (opts.length < 2 || opts.length > 6) {
                        errors.push(`Line ${rowNum}: Provide 2-6 pipe-separated options in column 3.`);
                        return;
                    }
                    if (type === 'mcq') {
                        const ansIdx = parseInt(cols[3], 10);
                        if (isNaN(ansIdx) || ansIdx < 0 || ansIdx >= opts.length) {
                            errors.push(`Line ${rowNum}: Column 4 must be a 0-based index (0 to ${opts.length - 1}).`);
                            return;
                        }
                        valid.push({
                            entry_type: 'mcq',
                            prompt,
                            options: opts,
                            correct_answer: ansIdx,
                            explanation: cols[4] ?? '',
                            time_limit_seconds: '',
                        });
                    } else {
                        const indices = (cols[3] || '').split('|').map(n => parseInt(n.trim(), 10)).filter(n => !isNaN(n) && n >= 0 && n < opts.length);
                        if (!indices.length) {
                            errors.push(`Line ${rowNum}: Column 4 must contain 0-based indices separated by |.`);
                            return;
                        }
                        valid.push({
                            entry_type: 'multi_select',
                            prompt,
                            options: opts,
                            correct_answer: [...new Set(indices)],
                            explanation: cols[4] ?? '',
                            time_limit_seconds: '',
                        });
                    }
                } else {
                    errors.push(`Line ${rowNum}: Column 1 must be mcq, multi_select, true_false, or short_answer.`);
                }
            }
        });
    }

    bulkPreview.value = { valid, errors };
};

const handleBulkFileUpload = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;
    bulkFormat.value = file.name.toLowerCase().endsWith('.json') ? 'json' : 'csv';
    const reader = new FileReader();
    reader.onload = (e) => {
        bulkRawText.value = String(e.target?.result ?? '');
        parseBulkInput();
    };
    reader.readAsText(file);
};

const submitImport = () => {
    if (!bulkPreview.value.valid.length || submitting.value) return;
    submitting.value = true;
    router.post(
        route('editor.entries.bulk', props.deckId),
        { entries: bulkPreview.value.valid },
        {
            onSuccess: () => {
                bulkRawText.value = '';
                bulkPreview.value = { valid: [], errors: [] };
                emit('close');
            },
            onFinish: () => {
                submitting.value = false;
            },
        }
    );
};
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-2xl rounded-lg border p-5 space-y-4 max-h-[90vh] overflow-y-auto" style="background: var(--bg-surface); border-color: var(--border-color);">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <FileSpreadsheet class="w-5 h-5" />
                    <h3 class="font-bold text-base">Bulk Import {{ mode === 'flashcard' ? 'Flashcards' : 'Quiz Questions' }}</h3>
                </div>
                <button type="button" @click="emit('close')" class="p-1"><X class="w-5 h-5" /></button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex gap-2">
                    <button type="button" @click="bulkFormat = 'csv'; parseBulkInput()" :class="bulkFormat === 'csv' ? 'font-bold underline' : 'opacity-70'">CSV / TSV</button>
                    <span>|</span>
                    <button type="button" @click="bulkFormat = 'json'; parseBulkInput()" :class="bulkFormat === 'json' ? 'font-bold underline' : 'opacity-70'">JSON</button>
                </div>
                <label class="cursor-pointer px-3 py-1.5 border rounded font-medium" style="border-color: var(--border-color);">
                    Upload .csv / .json File
                    <input type="file" accept=".csv,.tsv,.txt,.json" @change="handleBulkFileUpload" class="hidden" />
                </label>
            </div>

            <div class="p-2.5 rounded border text-xs opacity-80 space-y-1" style="background: var(--bg-primary); border-color: var(--border-color);">
                <template v-if="mode === 'flashcard'">
                    <p class="font-semibold">Expected {{ bulkFormat.toUpperCase() }} Format:</p>
                    <pre v-if="bulkFormat === 'csv'" class="overflow-x-auto">front,back,explanation
"What is HTTP 403?","Forbidden","Server understood request but refuses it"</pre>
                    <pre v-else class="overflow-x-auto">[{"prompt": "What is HTTP 403?", "back_content": "Forbidden", "explanation": ""}]</pre>
                </template>
                <template v-else>
                    <p class="font-semibold">Expected {{ bulkFormat.toUpperCase() }} Format:</p>
                    <pre v-if="bulkFormat === 'csv'" class="overflow-x-auto">type,prompt,options,correct_answer,explanation
mcq,"2 + 2 = ?","3|4|5",1,"Basic arithmetic"
true_false,"Earth is flat","",false,"Oblate spheroid"</pre>
                    <pre v-else class="overflow-x-auto">[{"entry_type": "mcq", "prompt": "2 + 2 = ?", "options": ["3", "4", "5"], "correct_answer": 1}]</pre>
                </template>
            </div>

            <textarea
                v-model="bulkRawText"
                @input="parseBulkInput"
                rows="6"
                placeholder="Paste CSV or JSON rows here..."
                class="w-full px-3 py-2 border rounded text-xs font-mono"
                style="background: var(--bg-primary); border-color: var(--border-color);"
            />

            <div v-if="bulkPreview.valid.length || bulkPreview.errors.length" class="space-y-2 text-xs">
                <div v-if="bulkPreview.valid.length" class="flex items-center gap-1.5 text-emerald-600 font-semibold">
                    <CheckCircle2 class="w-4 h-4" /> {{ bulkPreview.valid.length }} valid entr{{ bulkPreview.valid.length === 1 ? 'y' : 'ies' }} ready to import.
                </div>
                <div v-if="bulkPreview.errors.length" class="p-2 border border-red-400 rounded text-red-600 space-y-1 max-h-28 overflow-y-auto">
                    <div class="font-semibold flex items-center gap-1"><AlertCircle class="w-4 h-4" /> {{ bulkPreview.errors.length }} row(s) skipped:</div>
                    <div v-for="(err, idx) in bulkPreview.errors" :key="idx">{{ err }}</div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t" style="border-color: var(--border-color);">
                <button type="button" @click="emit('close')" class="px-4 py-2 border rounded text-xs">Cancel</button>
                <button
                    type="button"
                    @click="submitImport"
                    :disabled="!bulkPreview.valid.length || submitting"
                    class="px-4 py-2 rounded text-xs font-semibold disabled:opacity-40"
                    style="background: var(--accent-primary); color: var(--accent-text);"
                >
                    Import {{ bulkPreview.valid.length }} Entr{{ bulkPreview.valid.length === 1 ? 'y' : 'ies' }}
                </button>
            </div>
        </div>
    </div>
</template>