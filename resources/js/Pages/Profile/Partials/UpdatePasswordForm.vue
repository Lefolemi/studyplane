<script setup>
import { ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { KeyRound, Mail, CheckCircle2, ExternalLink } from 'lucide-vue-next';

const page = usePage();
const user = page.props.auth.user;
const sent = ref(false);

const form = useForm({
    email: user.email,
});

const sendResetLink = () => {
    form.post(route('password.email'), {
        preserveScroll: true,
        onSuccess: () => {
            sent.value = true;
        },
    });
};
</script>

<template>
    <section class="space-y-4">
        <header>
            <h2 class="text-base font-bold flex items-center gap-2">
                <KeyRound class="w-4 h-4" /> Password &amp; Account Security
            </h2>
            <p class="text-xs opacity-75 mt-1">
                Password updates use StudyPlane's verified email reset flow to protect your account against unauthorized session changes.
            </p>
        </header>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button
                type="button"
                :disabled="form.processing"
                @click="sendResetLink"
                class="px-4 py-2 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 disabled:opacity-50"
                style="background: var(--accent-primary); color: var(--accent-text);"
            >
                <Mail class="w-3.5 h-3.5" />
                {{ form.processing ? 'Sending Link...' : 'Email Me a Password Reset Link' }}
            </button>

            <Link
                :href="route('password.request')"
                class="px-3.5 py-2 border rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 hover:opacity-85"
                style="border-color: var(--border-color);"
            >
                Open Reset Page <ExternalLink class="w-3.5 h-3.5" />
            </Link>
        </div>

        <p v-if="form.errors.email" class="text-xs text-red-500">
            {{ form.errors.email }}
        </p>

        <p
            v-if="sent"
            class="text-xs text-emerald-500 font-semibold inline-flex items-center gap-1.5"
        >
            <CheckCircle2 class="w-4 h-4" />
            We've emailed a password reset link to {{ user.email }}.
        </p>
    </section>
</template>