<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { UserCog, ShieldCheck, AlertCircle, Settings } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps({
    mustVerifyEmail: { type: Boolean },
    status: { type: String },
});

const user = usePage().props.auth.user;
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto space-y-6">
            <!-- Header & Tier Badge -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold flex items-center gap-2">
                        <UserCog class="w-6 h-6" /> Account &amp; Security Profile
                    </h1>
                    <p class="text-xs opacity-75 mt-1">
                        Manage your identity, username handle, email verification status, and password credentials.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span
                        class="px-3 py-1.5 border rounded text-xs font-semibold flex items-center gap-1.5"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <ShieldCheck v-if="user.role === 'admin' || user.email_verified_at" class="w-3.5 h-3.5 text-emerald-500" />
                        <AlertCircle v-else class="w-3.5 h-3.5 text-amber-500" />
                        <span v-if="user.role === 'admin'">Tier 3 · Administrator</span>
                        <span v-else-if="user.email_verified_at">Tier 2 · Verified Student</span>
                        <span v-else>Tier 1 · Unverified Student</span>
                    </span>

                    <Link
                        :href="route('settings.index')"
                        class="px-3 py-1.5 border rounded text-xs font-semibold flex items-center gap-1.5"
                        style="background: var(--bg-surface); border-color: var(--border-color);"
                    >
                        <Settings class="w-3.5 h-3.5" /> Preferences
                    </Link>
                </div>
            </div>

            <div class="p-6 border rounded-lg" style="background: var(--bg-surface); border-color: var(--border-color);">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    class="max-w-xl"
                />
            </div>

            <div class="p-6 border rounded-lg" style="background: var(--bg-surface); border-color: var(--border-color);">
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <div class="p-6 border rounded-lg" style="background: var(--bg-surface); border-color: var(--border-color);">
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>