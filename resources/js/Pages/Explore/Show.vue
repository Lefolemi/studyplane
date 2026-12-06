<script setup>
import { ref, onMounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ArrowLeft, ThumbsUp, ThumbsDown, Copy, Flag,
    MessageSquare, Trash2, Send, Play, AlertTriangle
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    deckId: { type: Number, required: true },
});

const page = usePage();
const user = page.props.auth?.user;

const deck = ref(null);
const comments = ref([]);
const loading = ref(true);
const userVote = ref(null); // 'like' | 'dislike' | null
const voting = ref(false);
const cloning = ref(false);

// Comments state
const newComment = ref('');
const postingComment = ref(false);
const commentError = ref('');

// Report modal state
const reportTarget = ref(null); // { type: 'deck' | 'comment', id: number, label: string }
const reportReason = ref('spam');
const reportDetails = ref('');
const reporting = ref(false);
const statusBanner = ref('');

const fetchDeckDetails = async () => {
    loading.value = true;
    try {
        const [deckRes, commentsRes] = await Promise.all([
            axios.get(`/api/v1/explore/${props.deckId}`),
            axios.get(`/api/v1/explore/${props.deckId}/comments`),
        ]);

        deck.value = deckRes.data.deck || deckRes.data;
        userVote.value = deckRes.data.user_vote ?? deck.value.user_vote ?? null;

        const rawComments = commentsRes.data.data || commentsRes.data.comments || commentsRes.data;
        comments.value = Array.isArray(rawComments) ? rawComments : [];
    } finally {
        loading.value = false;
    }
};

const handleVote = async (type) => {
    if (!user?.is_verified) {
        statusBanner.value = 'Verify your email (Tier 2) to vote on decks.';
        return;
    }
    if (voting.value) return;

    voting.value = true;
    try {
        const { data } = await axios.post(`/api/v1/explore/${props.deckId}/vote`, {
            vote: type,
            type: type,
        });

        if (data.deck) {
            deck.value.likes_count = data.deck.likes_count;
            deck.value.dislikes_count = data.deck.dislikes_count;
        } else if (typeof data.likes_count !== 'undefined') {
            deck.value.likes_count = data.likes_count;
            deck.value.dislikes_count = data.dislikes_count;
        } else {
            await fetchDeckDetails();
        }
        userVote.value = data.user_vote !== undefined ? data.user_vote : (userVote.value === type ? null : type);
    } catch (err) {
        statusBanner.value = err.response?.data?.message || 'Unable to register vote.';
    } finally {
        voting.value = false;
    }
};

const handleClone = async () => {
    if (!user?.is_verified) {
        statusBanner.value = 'Verify your email (Tier 2) to clone decks.';
        return;
    }
    if (cloning.value) return;

    cloning.value = true;
    try {
        const { data } = await axios.post(`/api/v1/explore/${props.deckId}/clone`);
        const clonedId = data.deck?.id || data.id;
        if (clonedId) {
            router.visit(route('decks.show', clonedId));
        } else {
            statusBanner.value = 'Deck cloned to your personal library!';
        }
    } catch (err) {
        statusBanner.value = err.response?.data?.message || 'Unable to clone deck.';
    } finally {
        cloning.value = false;
    }
};

const submitComment = async () => {
    if (!newComment.value.trim() || postingComment.value) return;
    postingComment.value = true;
    commentError.value = '';

    try {
        const { data } = await axios.post(`/api/v1/explore/${props.deckId}/comments`, {
            body: newComment.value.trim(),
            content: newComment.value.trim(),
        });

        const created = data.comment || data;
        comments.value.unshift(created);
        newComment.value = '';
    } catch (err) {
        commentError.value =
            err.response?.data?.errors?.body?.[0] ||
            err.response?.data?.errors?.content?.[0] ||
            err.response?.data?.message ||
            'Unable to post comment.';
    } finally {
        postingComment.value = false;
    }
};

const deleteComment = async (commentId) => {
    try {
        await axios.delete(`/api/v1/comments/${commentId}`);
        comments.value = comments.value.filter(c => c.id !== commentId);
    } catch (err) {
        statusBanner.value = err.response?.data?.message || 'Unable to delete comment.';
    }
};

const openReportModal = (type, id, label) => {
    if (!user?.is_verified) {
        statusBanner.value = 'Verify your email (Tier 2) to submit moderation reports.';
        return;
    }
    reportTarget.value = { type, id, label };
    reportReason.value = 'spam';
    reportDetails.value = '';
};

const submitReport = async () => {
    if (!reportTarget.value || reporting.value) return;
    reporting.value = true;

    try {
        await axios.post('/api/v1/reports', {
            reportable_type: reportTarget.value.type,
            reportable_id: reportTarget.value.id,
            reason: reportReason.value,
            details: reportDetails.value.trim() || null,
        });

        statusBanner.value = 'Report submitted to moderators for review.';
        reportTarget.value = null;
    } catch (err) {
        statusBanner.value = err.response?.data?.message || 'Unable to submit report.';
    } finally {
        reporting.value = false;
    }
};

onMounted(fetchDeckDetails);
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <Link :href="route('explore.index')" class="text-xs font-semibold flex items-center gap-1.5 opacity-80 hover:opacity-100">
                    <ArrowLeft class="w-4 h-4" /> Back to Marketplace
                </Link>
            </div>

            <div v-if="statusBanner" class="p-3 border rounded text-xs font-semibold flex items-center justify-between" style="background: var(--bg-surface); border-color: var(--accent-primary);">
                <span>{{ statusBanner }}</span>
                <button @click="statusBanner = ''" class="underline ml-4">Dismiss</button>
            </div>

            <div v-if="loading" class="p-10 border rounded-lg text-center text-sm opacity-70" style="background: var(--bg-surface); border-color: var(--border-color);">
                Loading community deck...
            </div>

            <template v-else-if="deck">
                <!-- Deck Header Card -->
                <section class="p-6 border rounded-lg space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-1">
                            <div class="text-xs uppercase opacity-75">
                                {{ deck.mode }} · {{ deck.category || 'General' }} · {{ deck.entries?.length ?? deck.entries_count ?? 0 }} items
                            </div>
                            <h1 class="text-2xl font-bold">{{ deck.title }}</h1>
                            <div class="text-xs opacity-75">
                                Published by <strong>@{{ deck.user?.username || deck.user?.name || 'student' }}</strong>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Link
                                :href="route('study.session', { decks: deck.id })"
                                class="px-3.5 py-2 border rounded text-xs font-semibold flex items-center gap-1.5"
                                style="border-color: var(--border-color);"
                            >
                                <Play class="w-3.5 h-3.5" /> Practice Now
                            </Link>

                            <button
                                type="button"
                                @click="handleClone"
                                :disabled="cloning"
                                class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5 disabled:opacity-50"
                                style="background: var(--accent-primary); color: var(--accent-text);"
                            >
                                <Copy class="w-3.5 h-3.5" />
                                {{ cloning ? 'Cloning...' : `Clone Deck (${deck.saves_count ?? 0})` }}
                            </button>
                        </div>
                    </div>

                    <p v-if="deck.description" class="text-sm opacity-85">{{ deck.description }}</p>

                    <div v-if="deck.tags?.length" class="flex flex-wrap gap-1.5">
                        <span
                            v-for="tag in deck.tags"
                            :key="tag"
                            class="px-2.5 py-0.5 text-xs rounded border opacity-80"
                            style="border-color: var(--border-color);"
                        >
                            #{{ tag }}
                        </span>
                    </div>

                    <!-- Vote & Report Actions -->
                    <div class="pt-4 border-t flex flex-wrap items-center justify-between gap-3" style="border-color: var(--border-color);">
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="handleVote('like')"
                                class="px-3 py-1.5 border rounded text-xs font-semibold flex items-center gap-1.5 transition"
                                :style="userVote === 'like' ? 'border-color: var(--accent-primary); background: var(--bg-subtle);' : 'border-color: var(--border-color);'"
                            >
                                <ThumbsUp class="w-3.5 h-3.5" /> {{ deck.likes_count ?? 0 }}
                            </button>

                            <button
                                type="button"
                                @click="handleVote('dislike')"
                                class="px-3 py-1.5 border rounded text-xs font-semibold flex items-center gap-1.5 transition"
                                :style="userVote === 'dislike' ? 'border-color: var(--accent-primary); background: var(--bg-subtle);' : 'border-color: var(--border-color);'"
                            >
                                <ThumbsDown class="w-3.5 h-3.5" /> {{ deck.dislikes_count ?? 0 }}
                            </button>
                        </div>

                        <button
                            type="button"
                            @click="openReportModal('deck', deck.id, deck.title)"
                            class="px-3 py-1.5 border rounded text-xs opacity-75 hover:opacity-100 flex items-center gap-1.5"
                            style="border-color: var(--border-color);"
                        >
                            <Flag class="w-3.5 h-3.5" /> Report Deck
                        </button>
                    </div>
                </section>

                <!-- Entries Preview -->
                <section class="space-y-3">
                    <h2 class="text-sm font-bold uppercase opacity-75">Deck Contents Preview</h2>
                    <div
                        v-for="(entry, idx) in deck.entries || []"
                        :key="entry.id"
                        class="p-4 border rounded-lg space-y-2"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="text-[11px] font-bold uppercase opacity-65">Item {{ idx + 1 }} · {{ entry.entry_type }}</div>
                        <div class="text-sm font-medium whitespace-pre-line">{{ entry.prompt }}</div>
                        <div v-if="entry.back_content" class="text-sm opacity-80 border-t pt-2 whitespace-pre-line" style="border-color: var(--border-color);">
                            {{ entry.back_content }}
                        </div>
                        <div v-if="entry.options?.length" class="text-xs space-y-1 opacity-80 pt-1">
                            <div v-for="(opt, i) in entry.options" :key="i">• {{ opt }}</div>
                        </div>
                    </div>
                </section>

                <!-- Comments Thread -->
                <section class="p-6 border rounded-lg space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <h2 class="text-sm font-bold uppercase opacity-75 flex items-center gap-2">
                        <MessageSquare class="w-4 h-4" /> Discussion ({{ comments.length }})
                    </h2>

                    <form v-if="user?.is_verified" @submit.prevent="submitComment" class="space-y-2">
                        <textarea
                            v-model="newComment"
                            rows="2"
                            placeholder="Share feedback, study tips, or errata..."
                            class="w-full p-3 text-sm border rounded"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        />
                        <div v-if="commentError" class="text-xs text-red-500">{{ commentError }}</div>
                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="postingComment || !newComment.trim()"
                                class="px-4 py-2 rounded text-xs font-semibold flex items-center gap-1.5 disabled:opacity-50"
                                style="background: var(--accent-primary); color: var(--accent-text);"
                            >
                                <Send class="w-3.5 h-3.5" /> {{ postingComment ? 'Posting...' : 'Post Comment' }}
                            </button>
                        </div>
                    </form>
                    <p v-else class="text-xs opacity-75">
                        Verify your email (Tier 2) to post comments on community decks.
                    </p>

                    <div v-if="comments.length === 0" class="text-xs opacity-70 py-4 text-center">
                        No comments yet. Start the discussion!
                    </div>

                    <div v-else class="divide-y" style="border-color: var(--border-color);">
                        <div v-for="c in comments" :key="c.id" class="py-3 flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="text-xs font-semibold">
                                    @{{ c.user?.username || c.user?.name || 'student' }}
                                    <span class="font-normal opacity-60 ml-2">{{ c.created_at ? new Date(c.created_at).toLocaleDateString() : '' }}</span>
                                </div>
                                <p class="text-sm opacity-90 whitespace-pre-line">{{ c.body ?? c.content }}</p>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    v-if="user && (user.id === c.user_id || user.tier === 3)"
                                    type="button"
                                    @click="deleteComment(c.id)"
                                    class="p-1.5 text-red-500 hover:opacity-80"
                                    title="Delete comment"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                                <button
                                    v-else-if="user?.is_verified"
                                    type="button"
                                    @click="openReportModal('comment', c.id, 'Comment')"
                                    class="p-1.5 opacity-60 hover:opacity-100"
                                    title="Report comment"
                                >
                                    <Flag class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </template>

            <!-- Report Modal -->
            <div v-if="reportTarget" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-md p-6 border rounded-lg space-y-4" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex items-center gap-2 font-bold text-base">
                        <AlertTriangle class="w-5 h-5 text-amber-500" />
                        <span>Report {{ reportTarget.label }}</span>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase opacity-75">Reason</label>
                        <select
                            v-model="reportReason"
                            class="w-full px-3 py-2 text-sm border rounded"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        >
                            <option value="spam">Spam or misleading content</option>
                            <option value="inaccurate">Factually inaccurate / broken answers</option>
                            <option value="copyright">Copyright / unauthorized upload</option>
                            <option value="harassment">Harassment or abusive language</option>
                            <option value="other">Other policy violation</option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase opacity-75">Additional Details (Optional)</label>
                        <textarea
                            v-model="reportDetails"
                            rows="3"
                            placeholder="Explain what needs moderator attention..."
                            class="w-full p-2.5 text-sm border rounded"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="reportTarget = null" class="px-4 py-2 border rounded text-xs">Cancel</button>
                        <button
                            type="button"
                            @click="submitReport"
                            :disabled="reporting"
                            class="px-4 py-2 rounded text-xs font-semibold"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            {{ reporting ? 'Submitting...' : 'Submit Report' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>