<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, ArrowRight, Sparkles } from 'lucide-vue-next';

const showPassword = ref(false);
const showConfirmPassword = ref(false);

const form = useForm({
    name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
});

const submit = () => {
    form.username = form.username.toLowerCase().trim();
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Create Account" />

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
                <h1 class="text-2xl font-bold tracking-tight pt-2">Create your account</h1>
                <p class="text-xs text-[var(--text-secondary)]">
                    Build study decks, join live rooms, and track your mastery.
                </p>
            </div>

            <!-- Card -->
            <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-6 sm:p-8 shadow-sm">
                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Display Name -->
                    <div>
                        <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                            Display Name
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            autofocus
                            autocomplete="name"
                            placeholder="Alex Rivera"
                            class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] px-3.5 py-2.5 text-sm text-[var(--text-primary)] placeholder:opacity-40 focus:border-[var(--accent-primary)] focus:outline-none transition"
                        />
                        <p v-if="form.errors.name" class="mt-1.5 text-xs font-medium text-red-500">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <!-- Username -->
                    <div>
                        <label for="username" class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                            Username
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-3.5 flex items-center text-sm text-[var(--text-secondary)] select-none">
                                @
                            </span>
                            <input
                                id="username"
                                v-model="form.username"
                                type="text"
                                required
                                autocomplete="username"
                                placeholder="alex_learns"
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] pl-8 pr-3.5 py-2.5 text-sm text-[var(--text-primary)] placeholder:opacity-40 focus:border-[var(--accent-primary)] focus:outline-none transition"
                            />
                        </div>
                        <p class="mt-1 text-[11px] text-[var(--text-secondary)]">
                            3–24 characters: lowercase letters, numbers, and underscores only.
                        </p>
                        <p v-if="form.errors.username" class="mt-1 text-xs font-medium text-red-500">
                            {{ form.errors.username }}
                        </p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                            Email Address
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autocomplete="email"
                            placeholder="you@example.com"
                            class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] px-3.5 py-2.5 text-sm text-[var(--text-primary)] placeholder:opacity-40 focus:border-[var(--accent-primary)] focus:outline-none transition"
                        />
                        <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-red-500">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Password with Show/Hide Toggle -->
                    <div>
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                            Password
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="new-password"
                                placeholder="••••••••"
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] pl-3.5 pr-11 py-2.5 text-sm text-[var(--text-primary)] placeholder:opacity-40 focus:border-[var(--accent-primary)] focus:outline-none transition"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition"
                            >
                                <EyeOff v-if="showPassword" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                        <p class="mt-1 text-[11px] text-[var(--text-secondary)]">
                            Min. 8 characters with uppercase, lowercase, and a number.
                        </p>
                        <p v-if="form.errors.password" class="mt-1 text-xs font-medium text-red-500">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Confirm Password with Show/Hide Toggle -->
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)] mb-1.5">
                            Confirm Password
                        </label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showConfirmPassword ? 'text' : 'password'"
                                required
                                autocomplete="new-password"
                                placeholder="••••••••"
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] pl-3.5 pr-11 py-2.5 text-sm text-[var(--text-primary)] placeholder:opacity-40 focus:border-[var(--accent-primary)] focus:outline-none transition"
                            />
                            <button
                                type="button"
                                @click="showConfirmPassword = !showConfirmPassword"
                                :aria-label="showConfirmPassword ? 'Hide confirm password' : 'Show confirm password'"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition"
                            >
                                <EyeOff v-if="showConfirmPassword" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.password_confirmation" class="mt-1.5 text-xs font-medium text-red-500">
                            {{ form.errors.password_confirmation }}
                        </p>
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-[var(--accent-primary)] text-white text-sm font-semibold shadow-sm hover:opacity-95 disabled:opacity-50 transition"
                    >
                        <span>{{ form.processing ? 'Creating account...' : 'Create Account' }}</span>
                        <ArrowRight class="w-4 h-4" />
                    </button>
                </form>
            </div>

            <!-- Footer Switch -->
            <p class="text-center text-xs text-[var(--text-secondary)]">
                Already have an account?
                <Link :href="route('login')" class="font-semibold text-[var(--accent-primary)] hover:underline">
                    Log in
                </Link>
            </p>
        </div>
    </div>
</template>