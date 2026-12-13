<script setup>
import { Head } from '@inertiajs/vue3';
import { UserCog } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UpdateAvatarForm from './Partials/UpdateAvatarForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';

defineProps({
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
</script>

<template>
    <Head title="Profile & Account" />

    <AuthenticatedLayout>
        <div class="max-w-3xl mx-auto space-y-6">
            <div>
                <h1 class="text-2xl font-bold flex items-center gap-2">
                    <UserCog class="w-6 h-6" /> Profile &amp; Account
                </h1>
                <p class="text-xs opacity-75 mt-1">
                    Manage your avatar, public username, email verification status, and account security.
                </p>
            </div>

            <div
                class="p-5 sm:p-6 border rounded-xl"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <UpdateAvatarForm />
            </div>

            <div
                class="p-5 sm:p-6 border rounded-xl"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    :pending-email-change="pendingEmailChange"
                    :next-username-change-at="nextUsernameChangeAt"
                />
            </div>

            <div
                class="p-5 sm:p-6 border rounded-xl"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <UpdatePasswordForm />
            </div>

            <div
                class="p-5 sm:p-6 border rounded-xl"
                style="background: var(--bg-surface); border-color: var(--border-color);"
            >
                <DeleteUserForm />
            </div>
        </div>
    </AuthenticatedLayout>
</template>