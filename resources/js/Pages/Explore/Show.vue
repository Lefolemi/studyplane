<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ArrowLeft, ThumbsUp, ThumbsDown, Copy, Flag,
    MessageSquare, Trash2, Send, Play, AlertTriangle
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PopupPanel from '@/Components/PopupPanel.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

const props = defineProps({
    deckId: { type: Number, required: true },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);

const deck = ref(null);
const comments = ref([]);
const loading = ref(true);
const userVote = ref(0); // 1 | -1 | 0
const voting = ref(false);

// Clone confirmation modal state
const showCloneConfirm = ref(false);
const cloning = ref(false);

// Entries preview pagination
const entriesPage = ref(1);
const entriesPerPage = ref(10);

// Comments state & pagination
const newComment = ref('');
const postingComment = ref(false);
const commentError = ref('');
const commentsPage = ref(1);
const commentsPerPage = ref(10);
const commentToDelete = ref(null);
const deletingComment = ref(false);

// Report modal state (PopupPanel)
const reportTarget = ref(null); // { type: 'deck' | 'comment', id: number, label: string }
const reportReason = ref('spam');
const reportDetails = ref('');
const reporting = ref(false);
const statusBanner = ref('');

const normalizeVote = (raw) => {
    if (raw === 1 || raw === '1' || raw === 'like') return 1;
    if (raw === -1 || raw === '-1' || raw === 'dislike') return -1;
    return 0;
};

const formatCategoryLabel = (slug) =>
    String(slug || 'general')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());

const allEntries = computed(() => deck.value?.entries || []);
const paginatedEntries = computed(() => {
    const start = (entriesPage.value - 1) * entriesPerPage.value;
    return allEntries.value.slice(start, start + entriesPerPage.value);
});

const paginatedComments = computed(() => {
    const start = (commentsPage.value - 1) * commentsPerPage.value;
    return comments.value.slice(start, start + commentsPerPage.value);
});

const fetchDeckDetails = async () => {
    loading.value = true;
    try {
        const [deckRes, commentsRes] = await Promise.all([
            axios.get(`/api/v1/explore/${props.deckId}`),
            axios.get(`/api/v1/explore/${props.deckId}/comments`),
        ]);

        deck.value = deckRes.data.deck || deckRes.data;
        userVote.value = normalizeVote(deckRes.data.user_vote ?? deck.value.user_vote ?? 0);

        const rawComments = commentsRes.data.data || commentsRes.data.comments || commentsRes.data;
        comments.value = Array.isArray(rawComments) ? rawComments : [];
    } finally {
        loading.value = false;
    }
};

const handleVote = async (direction) => {
    if (!user.value?.is_verified && !user.value?.email_verified_at) {
        statusBanner.value = 'Verify your email (Tier 2) to vote on decks.';
        return;
    }
    if (voting.value) return;

    const targetVote = direction === 'like' ? 1 : -1;
    const nextVote = userVote.value === targetVote ? 0 : targetVote;

    voting.value = true;
    try {
        const { data } = await axios.post(`/api/v1/explore/${props.deckId}/vote`, {
            vote: nextVote === 0 ? targetVote : nextVote,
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

        userVote.value = data.user_vote !== undefined ? normalizeVote(data.user_vote) : nextVote;
    } catch (err) {
        statusBanner.value = err.response?.data?.message || 'Unable to register vote.';
    } finally {
        voting.value = false;
    }
};

const promptClone = () => {
    if (!user.value?.is_verified && !user.value?.email_verified_at) {
        statusBanner.value = 'Verify your email (Tier 2) to clone decks.';
        return;
    }
    showCloneConfirm.value = true;
};

const confirmClone = async () => {
    if (cloning.value) return;

    cloning.value = true;
    try {
        const { data } = await axios.post(`/api/v1/explore/${props.deckId}/clone`);
        if (deck.value) {
            deck.value.saves_count = (deck.value.saves_count || 0) + 1;
        }
        showCloneConfirm.value = false;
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
        });

        const created = data.comment || data;
        if (!created.user && user.value) {
            created.user = user.value;
        }
        comments.value.unshift(created);
        commentsPage.value = 1;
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

const confirmDeleteComment = async () => {
    if (!commentToDelete.value || deletingComment.value) return;
    deletingComment.value = true;

    try {
        await axios.delete(`/api/v1/comments/${commentToDelete.value.id}`);
        comments.value = comments.value.filter(c => c.id !== commentToDelete.value.id);
        commentToDelete.value = null;
        if (paginatedComments.value.length === 0 && commentsPage.value > 1) {
            commentsPage.value -= 1;
        }
    } catch (err) {
        statusBanner.value = err.response?.data?.message || 'Unable to delete comment.';
    } finally {
        deletingComment.value = false;
    }
};

const openReportModal = (type, id, label) => {
    if (!user.value?.is_verified && !user.value?.email_verified_at) {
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
        <div class="max-w-4xl mx-auto px-3 sm:px-6 py-4 sm:py-6 space-y-5 sm:space-y-6">
            <div class="flex items-center justify-between">
                <Link :href="route('explore.index')" class="text-xs font-semibold inline-flex items-center gap-1.5 opacity-80 hover:opacity-100 py-1">
                    <ArrowLeft class="w-4 h-4 shrink-0" /> Back to Marketplace
                </Link>
            </div>

            <div
                v-if="statusBanner"
                class="p-3.5 border rounded-lg text-xs font-semibold flex items-start sm:items-center justify-between gap-3"
                style="background: var(--bg-surface); border-color: var(--accent-primary);"
            >
                <span class="break-words">{{ statusBanner }}</span>
                <button type="button" @click="statusBanner = ''" class="underline shrink-0">Dismiss</button>
            </div>

            <div v-if="loading" class="p-8 sm:p-10 border rounded-lg text-center text-sm opacity-70" style="background: var(--bg-surface); border-color: var(--border-color);">
                Loading community deck...
            </div>

            <template v-else-if="deck">
                <!-- Deck Header Card -->
                <section class="p-4 sm:p-6 border rounded-lg space-y-4 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="text-[11px] sm:text-xs uppercase opacity-75">
                                {{ deck.mode }} · {{ formatCategoryLabel(deck.category) }} · {{ allEntries.length || deck.entries_count || 0 }} items
                            </div>
                            <h1 class="text-xl sm:text-2xl font-bold break-words">{{ deck.title }}</h1>
                            <div class="flex items-center gap-2 text-xs opacity-80 pt-0.5 min-w-0">
                                <UserAvatar :user="deck.user" size="xs" class="shrink-0" />
                                <span class="truncate">Published by <strong>@{{ deck.user?.username || deck.user?.name || 'student' }}</strong></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2 w-full lg:w-auto shrink-0">
                            <Link
                                :href="route('study.session', { decks: deck.id })"
                                class="w-full sm:w-auto justify-center px-4 py-2.5 min-h-[42px] border rounded-lg text-xs font-semibold flex items-center gap-1.5"
                                style="border-color: var(--border-color);"
                            >
                                <Play class="w-3.5 h-3.5 shrink-0" /> Practice Now
                            </Link>

                            <button
                                type="button"
                                @click="promptClone"
                                :disabled="cloning"
                                class="w-full sm:w-auto justify-center px-4 py-2.5 min-h-[42px] rounded-lg text-xs font-semibold flex items-center gap-1.5 disabled:opacity-50"
                                style="background: var(--accent-primary); color: var(--accent-text);"
                            >
                                <Copy class="w-3.5 h-3.5 shrink-0" />
                                {{ cloning ? 'Cloning...' : `Clone Deck (${deck.saves_count ?? 0})` }}
                            </button>
                        </div>
                    </div>

                    <p v-if="deck.description" class="text-xs sm:text-sm opacity-85 leading-relaxed break-words">{{ deck.description }}</p>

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
                    <div class="pt-4 border-t flex flex-wrap items-center justify-between gap-2.5" style="border-color: var(--border-color);">
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="handleVote('like')"
                                :disabled="voting"
                                class="px-3.5 py-2 min-h-[38px] border rounded-lg text-xs font-semibold flex items-center gap-1.5 transition disabled:opacity-50"
                                :style="userVote === 1 ? 'border-color: var(--accent-primary); background: var(--bg-subtle);' : 'border-color: var(--border-color);'"
                            >
                                <ThumbsUp class="w-3.5 h-3.5 shrink-0" /> {{ deck.likes_count ?? 0 }}
                            </button>

                            <button
                                type="button"
                                @click="handleVote('dislike')"
                                :disabled="voting"
                                class="px-3.5 py-2 min-h-[38px] border rounded-lg text-xs font-semibold flex items-center gap-1.5 transition disabled:opacity-50"
                                :style="userVote === -1 ? 'border-color: var(--accent-primary); background: var(--bg-subtle);' : 'border-color: var(--border-color);'"
                            >
                                <ThumbsDown class="w-3.5 h-3.5 shrink-0" /> {{ deck.dislikes_count ?? 0 }}
                            </button>
                        </div>

                        <button
                            type="button"
                            @click="openReportModal('deck', deck.id, deck.title)"
                            class="px-3.5 py-2 min-h-[38px] border rounded-lg text-xs opacity-75 hover:opacity-100 flex items-center gap-1.5"
                            style="border-color: var(--border-color);"
                        >
                            <Flag class="w-3.5 h-3.5 shrink-0" /> Report Deck
                        </button>
                    </div>
                </section>

                <!-- Entries Preview -->
                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xs sm:text-sm font-bold uppercase opacity-75">
                            Deck Contents Preview ({{ allEntries.length }})
                        </h2>
                    </div>

                    <div
                        v-for="(entry, idx) in paginatedEntries"
                        :key="entry.id"
                        class="p-4 border rounded-lg space-y-2 min-w-0"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <div class="text-[11px] font-bold uppercase opacity-65">
                            Item {{ (entriesPage - 1) * entriesPerPage + idx + 1 }} · {{ entry.entry_type }}
                        </div>
                        <div class="text-sm font-medium whitespace-pre-line break-words">{{ entry.prompt }}</div>
                        <div v-if="entry.back_content" class="text-sm opacity-80 border-t pt-2 whitespace-pre-line break-words" style="border-color: var(--border-color);">
                            {{ entry.back_content }}
                        </div>
                        <div v-if="entry.options?.length" class="text-xs space-y-1 opacity-80 pt-1">
                            <div v-for="(opt, i) in entry.options" :key="i" class="break-words">• {{ opt }}</div>
                        </div>
                    </div>

                    <PaginationBar
                        v-if="allEntries.length > entriesPerPage"
                        :current-page="entriesPage"
                        :total-items="allEntries.length"
                        :per-page="entriesPerPage"
                        :per-page-options="[10, 25, 50]"
                        @update:current-page="entriesPage = $event"
                        @update:per-page="entriesPerPage = $event; entriesPage = 1"
                    />
                </section>

                <!-- Comments Thread -->
                <section class="p-4 sm:p-6 border rounded-lg space-y-4 min-w-0" style="background: var(--bg-surface); border-color: var(--border-color);">
                    <h2 class="text-xs sm:text-sm font-bold uppercase opacity-75 flex items-center gap-2">
                        <MessageSquare class="w-4 h-4 shrink-0" /> Discussion ({{ comments.length }})
                    </h2>

                    <form v-if="user?.is_verified || user?.email_verified_at" @submit.prevent="submitComment" class="space-y-2.5">
                        <textarea
                            v-model="newComment"
                            rows="2"
                            placeholder="Share feedback, study tips, or errata..."
                            class="w-full p-3 text-sm border rounded-lg"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        />
                        <div v-if="commentError" class="text-xs text-red-500">{{ commentError }}</div>
                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="postingComment || !newComment.trim()"
                                class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 min-h-[40px] rounded-lg text-xs font-semibold flex items-center gap-1.5 disabled:opacity-50"
                                style="background: var(--accent-primary); color: var(--accent-text);"
                            >
                                <Send class="w-3.5 h-3.5 shrink-0" /> {{ postingComment ? 'Posting...' : 'Post Comment' }}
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
                        <div v-for="c in paginatedComments" :key="c.id" class="py-3.5 flex items-start justify-between gap-3">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <UserAvatar :user="c.user" size="xs" class="mt-0.5 shrink-0" />
                                <div class="space-y-1 min-w-0">
                                    <div class="text-xs font-semibold flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                        <span class="truncate">@{{ c.user?.username || c.user?.name || 'student' }}</span>
                                        <span class="font-normal opacity-60">{{ c.created_at ? new Date(c.created_at).toLocaleDateString() : '' }}</span>
                                    </div>
                                    <p class="text-sm opacity-90 whitespace-pre-line break-words">{{ c.body ?? c.content }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button
                                    v-if="user && (user.id === c.user_id || user.tier === 3 || user.role === 'admin')"
                                    type="button"
                                    @click="commentToDelete = c"
                                    class="p-2 text-red-500 hover:opacity-80"
                                    title="Delete comment"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                                <button
                                    v-else-if="user?.is_verified || user?.email_verified_at"
                                    type="button"
                                    @click="openReportModal('comment', c.id, 'Comment')"
                                    class="p-2 opacity-60 hover:opacity-100"
                                    title="Report comment"
                                >
                                    <Flag class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <PaginationBar
                        v-if="comments.length > commentsPerPage"
                        :current-page="commentsPage"
                        :total-items="comments.length"
                        :per-page="commentsPerPage"
                        :per-page-options="[10, 25]"
                        @update:current-page="commentsPage = $event"
                        @update:per-page="commentsPerPage = $event; commentsPage = 1"
                    />
                </section>
            </template>

            <!-- Clone Confirmation Modal -->
            <ConfirmModal
                :show="showCloneConfirm"
                title="Clone Community Deck"
                :message="`Clone &quot;${deck?.title}&quot; (${allEntries.length || deck?.entries_count || 0} entries) into your personal library? You will receive an independent editable copy.`"
                confirm-label="Clone to Library"
                :danger="false"
                :processing="cloning"
                @update:show="!$event && !cloning && (showCloneConfirm = false)"
                @confirm="confirmClone"
            />

            <!-- Delete Comment Confirmation Modal -->
            <ConfirmModal
                :show="Boolean(commentToDelete)"
                title="Delete Comment"
                message="Are you sure you want to permanently remove this comment?"
                confirm-label="Delete Comment"
                :danger="true"
                :processing="deletingComment"
                @update:show="!$event && !deletingComment && (commentToDelete = null)"
                @confirm="confirmDeleteComment"
            />

            <!-- Centered Report Modal using PopupPanel -->
            <PopupPanel
                :show="Boolean(reportTarget)"
                :title="reportTarget ? `Report ${reportTarget.label}` : 'Report Content'"
                max-width-class="max-w-md"
                @update:show="!$event && !reporting && (reportTarget = null)"
            >
                <div class="space-y-4">
                    <div class="flex items-start gap-2.5 p-3 rounded border text-xs" style="background: var(--bg-subtle); border-color: var(--border-color);">
                        <AlertTriangle class="w-4 h-4 text-amber-500 shrink-0 mt-0.5" />
                        <span>Flag this {{ reportTarget?.type }} for moderator review under StudyPlane community guidelines.</span>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase opacity-75">Reason</label>
                        <select
                            v-model="reportReason"
                            class="w-full px-3 py-2.5 text-sm border rounded"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        >
                            <option value="spam">Spam or misleading content</option>
                            <option value="incorrect_info">Factually inaccurate / broken answers</option>
                            <option value="copyright">Copyright / unauthorized upload</option>
                            <option value="offensive">Harassment or offensive language</option>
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
                </div>

                <template #footer>
                    <button
                        type="button"
                        @click="reportTarget = null"
                        :disabled="reporting"
                        class="w-full sm:w-auto px-4 py-2.5 sm:py-2 border rounded text-xs font-medium text-center"
                        style="border-color: var(--border-color); background: var(--bg-surface);"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="submitReport"
                        :disabled="reporting"
                        class="w-full sm:w-auto px-4 py-2.5 sm:py-2 rounded text-xs font-semibold text-center disabled:opacity-50"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        {{ reporting ? 'Submitting...' : 'Submit Report' }}
                    </button>
                </template>
            </PopupPanel>
        </div>
    </AuthenticatedLayout>
</template>