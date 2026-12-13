<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, ArrowRight, Sparkles } from 'lucide-vue-next';

defineProps({
    canResetPassword: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
});

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Log in" />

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
                <h1 class="text-2xl font-bold tracking-tight pt-2">Welcome back</h1>
                <p class="text-xs text-[var(--text-secondary)]">
                    Sign in to access your decks, study sessions, and hosted rooms.
                </p>
            </div>

            <!-- Card -->
            <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-6 sm:p-8 shadow-sm space-y-5">
                <div
                    v-if="status"
                    class="p-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-xs font-medium text-emerald-500"
                >
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-4">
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
                            autofocus
                            autocomplete="username"
                            placeholder="you@example.com"
                            class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-primary)] px-3.5 py-2.5 text-sm text-[var(--text-primary)] placeholder:opacity-40 focus:border-[var(--accent-primary)] focus:outline-none transition"
                        />
                        <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-red-500">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Password with Show/Hide Toggle -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
                                Password
                            </label>
                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="text-xs font-medium text-[var(--accent-primary)] hover:underline"
                            >
                                Forgot password?
                            </Link>
                        </div>

                        <div class="relative">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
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

                        <p v-if="form.errors.password" class="mt-1.5 text-xs font-medium text-red-500">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                name="remember"
                                class="rounded border-[var(--border-subtle)] bg-[var(--bg-primary)] text-[var(--accent-primary)] focus:ring-[var(--accent-primary)]"
                            />
                            <span class="text-xs text-[var(--text-secondary)]">Remember me on this device</span>
                        </label>
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-[var(--accent-primary)] text-white text-sm font-semibold shadow-sm hover:opacity-95 disabled:opacity-50 transition"
                    >
                        <span>{{ form.processing ? 'Signing in...' : 'Log in' }}</span>
                        <ArrowRight class="w-4 h-4" />
                    </button>
                </form>
            </div>

            <!-- Footer Switch -->
            <p class="text-center text-xs text-[var(--text-secondary)]">
                Don't have an account yet?
                <Link :href="route('register')" class="font-semibold text-[var(--accent-primary)] hover:underline">
                    Create an account
                </Link>
            </p>
        </div>
    </div>
</template>