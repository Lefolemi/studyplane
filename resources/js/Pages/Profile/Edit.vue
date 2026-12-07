<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdateAvatarForm from './Partials/UpdateAvatarForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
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
    <Head title="Profile" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight">
                Profile
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-4xl space-y-6">
                <div
                    class="p-4 border shadow-sm sm:rounded-lg sm:p-8"
                    style="background: var(--bg-surface); border-color: var(--border-color);"
                >
                    <UpdateAvatarForm class="max-w-xl" />
                </div>

                <div
                    class="p-4 border shadow-sm sm:rounded-lg sm:p-8"
                    style="background: var(--bg-surface); border-color: var(--border-color);"
                >
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        :pending-email-change="pendingEmailChange"
                        :next-username-change-at="nextUsernameChangeAt"
                        class="max-w-xl"
                    />
                </div>

                <div
                    class="p-4 border shadow-sm sm:rounded-lg sm:p-8"
                    style="background: var(--bg-surface); border-color: var(--border-color);"
                >
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <div
                    class="p-4 border shadow-sm sm:rounded-lg sm:p-8"
                    style="background: var(--bg-surface); border-color: var(--border-color);"
                >
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>