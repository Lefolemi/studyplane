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

            <h1 class="text-2xl font-bold">Terms of Service</h1>
            <p class="text-xs opacity-70">Effective Date: December 2026</p>

            <div class="space-y-4 text-sm leading-relaxed opacity-90">
                <p>
                    <strong>1. Account Tiers &amp; Acceptable Use.</strong> StudyPlane provides personal spaced-repetition and quiz authoring tools. Verified accounts (Tier 2) may publish decks to the Community Marketplace and post discussion comments.
                </p>
                <p>
                    <strong>2. User-Generated Study Materials.</strong> You retain ownership of original decks you author. By setting a deck's visibility to Public, you grant other StudyPlane learners a non-exclusive license to study and clone that deck into their personal libraries.
                </p>
                <p>
                    <strong>3. Content Moderation &amp; Enforcement.</strong> Copyright infringement, spam, harassment, or intentionally corrupted study decks are subject to quarantine, removal, and account suspension by Tier 3 platform administrators.
                </p>
            </div>
        </div>
    </div>
</template>