<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';

const page = usePage();

const goBack = () => {
    if (window.history.length > 1) {
        window.history.back();
        return;
    }
    router.visit(page.props.auth?.user ? '/dashboard' : '/');
};
</script>

<template>
    <div class="min-h-screen py-12 px-4" style="background: var(--bg-primary); color: var(--text-primary);">
        <div class="max-w-3xl mx-auto p-8 border rounded-lg space-y-5" style="background: var(--bg-surface); border-color: var(--border-color);">
            <button
                type="button"
                @click="goBack"
                class="text-xs font-semibold inline-flex items-center gap-1.5 opacity-75 hover:opacity-100"
            >
                <ArrowLeft class="w-4 h-4" /> Back
            </button>

            <h1 class="text-2xl font-bold">StudyPlane User Guide &amp; Help</h1>

            <div class="space-y-4 text-sm leading-relaxed opacity-90">
                <div>
                    <h2 class="font-bold">Spaced Repetition (SM-2 Flashcards)</h2>
                    <p class="mt-1">
                        During flashcard sessions, press <kbd class="px-1.5 py-0.5 border rounded text-xs">Space</kbd> to flip a card and keys <kbd class="px-1.5 py-0.5 border rounded text-xs">1</kbd>–<kbd class="px-1.5 py-0.5 border rounded text-xs">4</kbd> to rate recall (Again, Hard, Good, Easy). StudyPlane automatically computes your next review interval.
                    </p>
                </div>

                <div>
                    <h2 class="font-bold">Quiz Mode &amp; Assessment</h2>
                    <p class="mt-1">
                        Quiz decks support multiple-choice and typed-answer prompts with optional per-question countdown timers and instant accuracy feedback.
                    </p>
                </div>

                <div>
                    <h2 class="font-bold">Account Verification Tiers</h2>
                    <p class="mt-1">
                        Unverified accounts (Tier 1) can create private decks and run study sessions. Verifying your email address unlocks Tier 2 privileges: publishing to the Community Marketplace, cloning public decks, voting, commenting, and exporting decks.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>