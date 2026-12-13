<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Mail, Send, Sparkles } from 'lucide-vue-next';

defineProps({
    status: {
        type: String,
        default: '',
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Forgot Password" />

    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-12 bg-[var(--bg-primary)] text-[var(--text-primary)]">
        <div class="w-full max-w-md space-y-6">
            <!-- Brand Header -->
            <div class="text-center space-y-2">
                <Link
                    href="/"
                    class="inline-flex items-center gap-2 text-lg font-extrabold tracking-tight text-[var(--text-primary)]"
                >
                    <span class="w-8 h-8 rounded-xl bg-[var(--accent-primary)] text-white flex items-center justify-center shadow-sm">
                        <Sparkles class="w-4 h-4" />
                    </span>
                    <span>StudyPlane</span>
                </Link>
                <h1 class="text-2xl font-bold tracking-tight pt-2">Reset your password</h1>
                <p class="text-xs text-[var(--text-secondary)] max-w-sm mx-auto">
                    Enter the email address linked to your account and we'll send you a secure password reset link.
                </p>
            </div>

            <!-- Card -->
            <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-6 sm:p-8 shadow-sm space-y-5">
                <div
                    v-if="status"
                    class="p-3.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-xs font-medium text-emerald-500 flex items-start gap-2.5"
                >
                    <Mail class="w-4 h-4 shrink-0 mt-0.5" />
                    <span>{{ status }}</span>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                            Email Address
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="you@example.com"
                            class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] px-3.5 py-2.5 text-sm text-[var(--text-primary)] placeholder:opacity-40 focus:border-[var(--accent-primary)] focus:outline-none transition"
                        />
                        <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-red-500">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-[var(--accent-primary)] text-white text-sm font-semibold shadow-sm hover:opacity-95 disabled:opacity-50 transition"
                    >
                        <Send class="w-4 h-4" />
                        <span>{{ form.processing ? 'Sending reset link...' : 'Email Password Reset Link' }}</span>
                    </button>
                </form>
            </div>

            <!-- Back to Login -->
            <p class="text-center text-xs text-[var(--text-secondary)]">
                <Link
                    :href="route('login')"
                    class="inline-flex items-center gap-1.5 font-semibold text-[var(--accent-primary)] hover:underline"
                >
                    <ArrowLeft class="w-3.5 h-3.5" />
                    <span>Back to log in</span>
                </Link>
            </p>
        </div>
    </div>
</template>