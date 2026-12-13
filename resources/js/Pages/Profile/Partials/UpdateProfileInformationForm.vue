<script setup>
import { computed } from 'vue';
import { useForm, usePage, router } from '@inertiajs/vue3';
import { CheckCircle2, Mail, ShieldCheck, AlertCircle, Send, Clock } from 'lucide-vue-next';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
    pendingEmailChange: {
        type: Object,
        default: null,
    },
    nextUsernameChangeAt: {
        type: String,
        default: null,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const form = useForm({
    name: user.value.name || '',
    username: user.value.username || '',
});

const usernameLocked = computed(() => {
    if (!props.nextUsernameChangeAt) return false;
    return new Date(props.nextUsernameChangeAt) > new Date();
});

const isVerified = computed(() => Boolean(user.value?.email_verified_at || user.value?.is_verified));

const resendVerification = () => {
    router.post(route('verification.send'), {}, { preserveScroll: true });
};
</script>

<template>
    <section class="space-y-5">
        <header>
            <h2 class="text-base font-bold">Profile &amp; Account Identity</h2>
            <p class="text-xs opacity-75 mt-1">
                Manage your display name, public @username, and email verification tier.
            </p>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'), { preserveScroll: true })" class="space-y-4">
            <!-- Full Name -->
            <div>
                <label for="name" class="block text-xs font-semibold mb-1">Display Name</label>
                <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    required
                    autocomplete="name"
                    class="w-full px-3 py-2 text-sm border rounded-lg"
                    style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                />
                <InputError class="mt-1" :message="form.errors.name" />
            </div>

            <!-- Username -->
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="username" class="block text-xs font-semibold">Username</label>
                    <span v-if="usernameLocked" class="text-[11px] text-amber-500 inline-flex items-center gap-1">
                        <Clock class="w-3 h-3" />
                        Next change available {{ new Date(nextUsernameChangeAt).toLocaleDateString() }}
                    </span>
                </div>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm opacity-60">@</span>
                    <input
                        id="username"
                        v-model="form.username"
                        type="text"
                        required
                        :disabled="usernameLocked"
                        autocomplete="username"
                        class="w-full pl-7 pr-3 py-2 text-sm border rounded-lg disabled:opacity-60"
                        style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                    />
                </div>
                <InputError class="mt-1" :message="form.errors.username" />
            </div>

            <!-- Email Address (Read-Only) & Verification Status -->
            <div class="space-y-2 pt-1">
                <div class="flex items-center justify-between">
                    <label for="email" class="block text-xs font-semibold">Email Address</label>
                    <span
                        v-if="isVerified"
                        class="text-[11px] font-semibold text-emerald-500 inline-flex items-center gap-1"
                    >
                        <ShieldCheck class="w-3.5 h-3.5" /> Verified (Tier 2+)
                    </span>
                    <span
                        v-else
                        class="text-[11px] font-semibold text-amber-500 inline-flex items-center gap-1"
                    >
                        <AlertCircle class="w-3.5 h-3.5" /> Unverified (Tier 1)
                    </span>
                </div>

                <div class="relative">
                    <Mail class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 opacity-50" />
                    <input
                        id="email"
                        :value="user.email"
                        type="email"
                        disabled
                        class="w-full pl-9 pr-3 py-2 text-sm border rounded-lg opacity-70 cursor-not-allowed"
                        style="background: var(--bg-subtle); border-color: var(--border-color); color: var(--text-primary);"
                    />
                </div>

                <p v-if="pendingEmailChange" class="text-xs text-amber-500">
                    Pending email change to <strong>{{ pendingEmailChange.new_email }}</strong> — check your inbox to confirm.
                </p>

                <!-- Inline Email Verification Card -->
                <div
                    v-if="!isVerified"
                    class="p-3.5 rounded-lg border space-y-2.5"
                    style="background: var(--bg-subtle); border-color: var(--border-color);"
                >
                    <p class="text-xs opacity-85">
                        Verify your email address to unlock Tier 2 privileges: publishing decks to Explore, cloning community decks, voting, and posting comments.
                    </p>

                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            @click="resendVerification"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            <Send class="w-3.5 h-3.5" /> Send Verification Email
                        </button>

                        <span
                            v-if="status === 'verification-link-sent'"
                            class="text-xs text-emerald-500 font-semibold inline-flex items-center gap-1"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5" /> Verification link sent! Check your inbox.
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="px-4 py-2 rounded-lg text-xs font-semibold disabled:opacity-50"
                    style="background: var(--accent-primary); color: var(--accent-text);"
                >
                    {{ form.processing ? 'Saving...' : 'Save Profile' }}
                </button>

                <span
                    v-if="form.recentlySuccessful"
                    class="text-xs text-emerald-500 font-semibold inline-flex items-center gap-1"
                >
                    <CheckCircle2 class="w-3.5 h-3.5" /> Profile saved.
                </span>
            </div>
        </form>
    </section>
</template>