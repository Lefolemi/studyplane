<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard, Compass, Layers, FileEdit,
    BarChart3, Settings, Bell, Radio, KeyRound,
    Sun, Moon, BookOpen, Menu, X, Search, ShieldAlert, LogOut
} from 'lucide-vue-next';
import { useTheme } from '@/Composables/useTheme';
import UserAvatar from '@/Components/UserAvatar.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const mobileOpen = ref(false);
const searchQuery = ref('');
const { currentTheme, initTheme, cycleTheme } = useTheme();

onMounted(() => initTheme());

const primaryNav = [
    { name: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
    { name: 'Explore', href: '/explore', icon: Compass },
    { name: 'Decks', href: '/decks', icon: Layers },
    { name: 'Editor', href: '/editor', icon: FileEdit },
    { name: 'Host Room', href: '/host', icon: Radio },
    { name: 'Join Code', href: '/join', icon: KeyRound },
    { name: 'Statistics', href: '/statistics', icon: BarChart3 },
    { name: 'Settings', href: '/settings', icon: Settings },
];

const submitSearch = () => {
    mobileOpen.value = false;
    router.get('/explore', { q: searchQuery.value });
};
</script>

<template>
    <div class="min-h-screen flex flex-col lg:flex-row" style="background: var(--bg-primary); color: var(--text-primary);">
        <!-- Mobile Drawer Backdrop -->
        <div
            v-if="mobileOpen"
            @click="mobileOpen = false"
            class="fixed inset-0 bg-black/50 backdrop-blur-[1px] z-30 lg:hidden"
        />

        <!-- Sidebar (Single continuous list on mobile, bottom-anchored account footer on desktop) -->
        <aside
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed lg:sticky top-0 left-0 z-40 h-dvh w-64 lg:w-60 flex flex-col border-r transition-transform duration-200 ease-out"
            style="background: var(--bg-surface); border-color: var(--border-color);"
        >
            <!-- Brand Header -->
            <div class="h-14 px-4 flex items-center justify-between border-b shrink-0" style="border-color: var(--border-color);">
                <Link
                    href="/dashboard"
                    @click="mobileOpen = false"
                    class="font-bold text-lg tracking-tight"
                >
                    StudyPlane
                </Link>
                <button
                    type="button"
                    @click="mobileOpen = false"
                    aria-label="Close menu"
                    class="lg:hidden p-2 -mr-2 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-md hover:opacity-80"
                >
                    <X class="w-5 h-5" />
                </button>
            </div>

            <!-- Scrollable Drawer Body -->
            <div class="flex-1 overflow-y-auto flex flex-col">
                <nav class="p-3 space-y-1">
                    <Link
                        v-for="item in primaryNav"
                        :key="item.name"
                        :href="item.href"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium min-h-[44px] transition-colors"
                        :style="$page.url.startsWith(item.href) ? 'background: var(--accent-primary); color: var(--accent-text);' : ''"
                    >
                        <component :is="item.icon" class="w-4 h-4 shrink-0" />
                        <span>{{ item.name }}</span>
                    </Link>

                    <Link
                        v-if="user?.role === 'admin' || user?.tier === 3"
                        href="/admin"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium min-h-[44px] transition-colors"
                        :style="$page.url.startsWith('/admin') ? 'background: var(--accent-primary); color: var(--accent-text);' : ''"
                    >
                        <ShieldAlert class="w-4 h-4 shrink-0" />
                        <span>Admin Console</span>
                    </Link>
                </nav>

                <!-- Account & Logout: Flows directly under nav items on mobile, pinned to bottom on desktop -->
                <div class="px-3 pb-4 pt-2 lg:mt-auto lg:p-3 border-t space-y-1" style="border-color: var(--border-color);">
                    <Link
                        href="/profile"
                        @click="mobileOpen = false"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm font-medium min-h-[44px]"
                        :style="$page.url.startsWith('/profile') ? 'background: var(--accent-primary); color: var(--accent-text);' : ''"
                    >
                        <UserAvatar :user="user" size="sm" class="shrink-0" />
                        <div class="min-w-0 truncate">
                            <div class="truncate">{{ user?.name }}</div>
                            <div class="text-xs opacity-70 truncate">@{{ user?.username }}</div>
                        </div>
                    </Link>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        @click="mobileOpen = false"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-md text-sm lg:text-xs font-medium lg:font-normal opacity-80 hover:opacity-100 min-h-[44px] text-left"
                    >
                        <LogOut class="w-4 h-4 shrink-0" />
                        <span>Log Out</span>
                    </Link>
                </div>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Header Bar -->
            <header class="sticky top-0 z-20 h-14 px-2.5 sm:px-4 flex items-center justify-between gap-2 sm:gap-3 border-b" style="background: var(--bg-surface); border-color: var(--border-color);">
                <div class="flex items-center gap-1.5 sm:gap-2 flex-1 min-w-0 max-w-md">
                    <button
                        type="button"
                        @click="mobileOpen = true"
                        aria-label="Open menu"
                        class="lg:hidden p-2 min-w-[44px] min-h-[44px] flex items-center justify-center shrink-0 rounded-md"
                    >
                        <Menu class="w-5 h-5" />
                    </button>
                    <form @submit.prevent="submitSearch" class="relative flex-1 min-w-0">
                        <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 opacity-60 pointer-events-none" />
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Search public decks..."
                            class="w-full pl-9 pr-3 py-1.5 min-h-[38px] text-sm rounded-md border"
                            style="background: var(--bg-primary); border-color: var(--border-color); color: var(--text-primary);"
                        />
                    </form>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <button
                        @click="cycleTheme"
                        type="button"
                        class="px-2.5 sm:px-3 py-2 rounded-md border text-xs font-medium flex items-center justify-center gap-1.5 min-w-[44px] min-h-[44px]"
                        style="border-color: var(--border-color);"
                        title="Switch Theme"
                    >
                        <Sun v-if="currentTheme === 'light'" class="w-4 h-4 shrink-0" />
                        <Moon v-else-if="currentTheme === 'dark'" class="w-4 h-4 shrink-0" />
                        <BookOpen v-else class="w-4 h-4 shrink-0" />
                        <span class="capitalize hidden sm:inline">{{ currentTheme }}</span>
                    </button>

                    <Link
                        href="/notifications"
                        class="relative p-2 rounded-md border min-w-[44px] min-h-[44px] flex items-center justify-center"
                        style="border-color: var(--border-color);"
                        title="Notifications"
                    >
                        <Bell class="w-4 h-4" />
                        <span
                            v-if="user?.unread_notifications_count > 0"
                            class="absolute -top-1 -right-1 px-1.5 text-[10px] font-bold rounded-full"
                            style="background: var(--accent-primary); color: var(--accent-text);"
                        >
                            {{ user.unread_notifications_count }}
                        </span>
                    </Link>

                    <Link
                        href="/profile"
                        class="hidden sm:flex p-1 rounded-full hover:opacity-85 transition min-w-[40px] min-h-[40px] items-center justify-center"
                        title="Account & Profile"
                    >
                        <UserAvatar :user="user" size="sm" />
                    </Link>
                </div>
            </header>

            <!-- Unverified Banner -->
            <div v-if="user && !user.email_verified_at && !user.is_verified" class="px-3 sm:px-4 py-2 text-xs border-b flex flex-wrap items-center justify-between gap-2" style="background: var(--bg-subtle); border-color: var(--border-color);">
                <span class="leading-relaxed">Email unverified (Tier 1): Verify your email to publish decks, clone, vote, or comment.</span>
                <Link href="/verify-email" class="underline font-semibold shrink-0">Verify now</Link>
            </div>

            <!-- Flash Messages -->
            <div v-if="$page.props.flash?.success" class="mx-3 sm:mx-4 mt-4 px-4 py-2.5 text-sm rounded border" style="background: var(--bg-surface); border-color: var(--accent-primary);">
                {{ $page.props.flash.success }}
            </div>
            <div v-if="$page.props.flash?.error" class="mx-3 sm:mx-4 mt-4 px-4 py-2.5 text-sm rounded border border-red-500 text-red-600">
                {{ $page.props.flash.error }}
            </div>

            <!-- Optional Page Header Slot -->
            <header v-if="$slots.header" class="px-3 sm:px-4 lg:px-6 py-4 border-b" style="background: var(--bg-surface); border-color: var(--border-color);">
                <slot name="header" />
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-3 sm:p-4 lg:p-6">
                <slot />
            </main>

            <!-- Global Footer -->
            <footer class="px-3 sm:px-4 py-3 border-t text-xs flex flex-wrap gap-3 sm:gap-4 justify-between opacity-75" style="border-color: var(--border-color);">
                <span>StudyPlane v1.1</span>
                <div class="flex flex-wrap gap-3 sm:gap-4">
                    <Link href="/terms" class="hover:underline py-0.5">Terms &amp; Conditions</Link>
                    <Link href="/privacy" class="hover:underline py-0.5">Privacy Policy</Link>
                    <Link href="/help" class="hover:underline py-0.5">Help &amp; Guide</Link>
                </div>
            </footer>
        </div>
    </div>
</template>