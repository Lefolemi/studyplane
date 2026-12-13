<script setup>
import { nextTick, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Trash2, AlertTriangle } from 'lucide-vue-next';
import PopupPanel from '@/Components/PopupPanel.vue';
import InputError from '@/Components/InputError.vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-4">
        <header>
            <h2 class="text-base font-bold text-red-500 flex items-center gap-2">
                <AlertTriangle class="w-4 h-4" /> Delete Account
            </h2>
            <p class="text-xs opacity-75 mt-1">
                Permanently delete your StudyPlane account, private decks, study logs, and session history. This action cannot be undone.
            </p>
        </header>

        <button
            type="button"
            @click="confirmUserDeletion"
            class="px-4 py-2 rounded-lg bg-red-600 text-white text-xs font-semibold inline-flex items-center gap-1.5 hover:bg-red-500 transition"
        >
            <Trash2 class="w-3.5 h-3.5" /> Delete Account
        </button>

        <PopupPanel
            :show="confirmingUserDeletion"
            title="Permanently Delete Your Account?"
            @close="closeModal"
        >
            <form @submit.prevent="deleteUser" class="space-y-4 text-xs">
                <p class="opacity-85 leading-relaxed">
                    Once your account is deleted, all decks, progress records, and hosted session data will be permanently erased. Enter your current password to confirm.
                </p>

                <div>
                    <label for="delete_account_password" class="block font-semibold mb-1">
                        Current Password
                    </label>
                    <input
                        id="delete_account_password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        required
                        placeholder="Enter your password"
                        class="w-full px-3 py-2 text-sm border rounded-xl"
                        style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                    />
                    <InputError :message="form.errors.password" class="mt-1.5" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="closeModal"
                        class="px-4 py-2 border rounded-xl font-semibold"
                        style="border-color: var(--border-color);"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing || !form.password"
                        class="px-4 py-2 rounded-xl bg-red-600 text-white font-semibold disabled:opacity-50"
                    >
                        {{ form.processing ? 'Deleting...' : 'Confirm Permanent Deletion' }}
                    </button>
                </div>
            </form>
        </PopupPanel>
    </section>
</template>