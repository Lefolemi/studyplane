<script setup>
import { ref } from 'vue';
import { useForm, usePage, router } from '@inertiajs/vue3';
import { Camera, Trash2, Upload, CheckCircle2 } from 'lucide-vue-next';
import UserAvatar from '@/Components/UserAvatar.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';

const page = usePage();
const user = page.props.auth.user;

const fileInput = ref(null);
const previewUrl = ref(null);
const confirmRemoveOpen = ref(false);
const removing = ref(false);

const form = useForm({
    avatar: null,
});

const triggerFilePicker = () => {
    fileInput.value?.click();
};

const handleFileChange = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    form.avatar = file;
    form.clearErrors('avatar');

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
    previewUrl.value = URL.createObjectURL(file);
};

const submitAvatar = () => {
    if (!form.avatar) return;

    form.post(route('profile.avatar.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset('avatar');
            if (previewUrl.value) {
                URL.revokeObjectURL(previewUrl.value);
                previewUrl.value = null;
            }
            if (fileInput.value) fileInput.value.value = '';
        },
    });
};

const removeAvatar = () => {
    removing.value = true;
    router.delete(route('profile.avatar.destroy'), {
        preserveScroll: true,
        onFinish: () => {
            removing.value = false;
            confirmRemoveOpen.value = false;
            if (previewUrl.value) {
                URL.revokeObjectURL(previewUrl.value);
                previewUrl.value = null;
            }
        },
    });
};
</script>

<template>
    <section class="space-y-4">
        <header>
            <h2 class="text-base font-bold">Profile Picture</h2>
            <p class="text-xs opacity-75 mt-1">
                Upload a square avatar (JPG, PNG, or WebP up to 2 MB). Displayed in your navigation bar and on public decks you publish.
            </p>
        </header>

        <div class="flex flex-wrap items-center gap-5">
            <!-- Avatar Preview -->
            <div class="relative">
                <div
                    v-if="previewUrl"
                    class="w-20 h-20 rounded-full overflow-hidden border"
                    style="border-color: var(--accent-primary);"
                >
                    <img :src="previewUrl" alt="New avatar preview" class="w-full h-full object-cover" />
                </div>
                <UserAvatar v-else :user="page.props.auth.user" size="xl" />
            </div>

            <!-- Controls -->
            <div class="space-y-2.5">
                <input
                    ref="fileInput"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    @change="handleFileChange"
                />

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="triggerFilePicker"
                        class="px-3.5 py-2 border rounded text-xs font-semibold inline-flex items-center gap-1.5 hover:opacity-85"
                        style="border-color: var(--border-color); background: var(--bg-primary);"
                    >
                        <Camera class="w-3.5 h-3.5" />
                        {{ page.props.auth.user?.avatar_url ? 'Change Photo' : 'Choose Photo' }}
                    </button>

                    <button
                        v-if="form.avatar"
                        type="button"
                        :disabled="form.processing"
                        @click="submitAvatar"
                        class="px-4 py-2 rounded text-xs font-semibold inline-flex items-center gap-1.5 disabled:opacity-50"
                        style="background: var(--accent-primary); color: var(--accent-text);"
                    >
                        <Upload class="w-3.5 h-3.5" />
                        {{ form.processing ? 'Uploading...' : 'Save Avatar' }}
                    </button>

                    <button
                        v-if="page.props.auth.user?.avatar_url && !form.avatar"
                        type="button"
                        @click="confirmRemoveOpen = true"
                        class="px-3 py-2 border rounded text-xs font-semibold text-red-500 inline-flex items-center gap-1.5 hover:opacity-85"
                        style="border-color: var(--border-color);"
                    >
                        <Trash2 class="w-3.5 h-3.5" /> Remove
                    </button>
                </div>

                <p v-if="form.errors.avatar" class="text-xs text-red-500 font-medium">
                    {{ form.errors.avatar }}
                </p>

                <p
                    v-if="form.recentlySuccessful"
                    class="text-xs text-emerald-500 font-semibold inline-flex items-center gap-1"
                >
                    <CheckCircle2 class="w-3.5 h-3.5" /> Profile picture updated.
                </p>
            </div>
        </div>

        <ConfirmModal
            :show="confirmRemoveOpen"
            title="Remove Profile Picture"
            message="Are you sure you want to remove your profile picture and revert to your default initials?"
            confirm-label="Remove Picture"
            :danger="true"
            :processing="removing"
            @update:show="!$event && !removing && (confirmRemoveOpen = false)"
            @confirm="removeAvatar"
        />
    </section>
</template>