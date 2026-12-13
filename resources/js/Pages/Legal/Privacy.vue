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

            <h1 class="text-2xl font-bold">Privacy Policy</h1>
            <p class="text-xs opacity-70">Effective Date: December 2026</p>

            <div class="space-y-4 text-sm leading-relaxed opacity-90">
                <p>
                    <strong>1. Data We Collect.</strong> StudyPlane stores your account credentials (hashed passwords), email verification status, personal decks, SM-2 review intervals, quiz accuracy telemetry, and theme/timezone preferences.
                </p>
                <p>
                    <strong>2. How Telemetry Is Used.</strong> Daily study logs and entry progress records are used solely to schedule spaced-repetition reviews and render your personal 365-day activity analytics.
                </p>
                <p>
                    <strong>3. Account Deletion.</strong> You may permanently delete your account and associated personal library records at any time from your Profile settings page.
                </p>
            </div>
        </div>
    </div>
</template>