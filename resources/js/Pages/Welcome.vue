<script setup>
import { Head, Link } from '@inertiajs/vue3';
import {
    Layers, CheckSquare, Brain, Compass, Tag, FolderKanban,
    ArrowRight, Sparkles, ShieldCheck, BarChart3, Play
} from 'lucide-vue-next';

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
});

const features = [
    {
        icon: Brain,
        title: 'SM-2 Spaced Repetition',
        badge: 'Flashcard Mode',
        description:
            'Adaptive review intervals schedule cards right before forgetting occurs, tracking ease factors, lapses, and daily review queues.',
    },
    {
        icon: CheckSquare,
        title: 'Polymorphic Quiz Engine',
        badge: 'Quiz Mode',
        description:
            'Author and practice Multiple Choice (MCQ), Multi-Select, True/False, and Short Answer assessments with optional per-question timers and explanations.',
    },
    {
        icon: FolderKanban,
        title: 'Folders & Persistent Marks',
        badge: 'Library Organization',
        description:
            'Group decks into color-coded folders and flag individual entries across decks with up to 15 custom marks like "Exam Trap" or "High Yield".',
    },
    {
        icon: Compass,
        title: 'Community Marketplace',
        badge: 'Tier 2 Publishing',
        description:
            'Browse public decks shared by verified students, preview entries before cloning independent copies, and upvote top study sets.',
    },
    {
        icon: Sparkles,
        title: 'Modular Authoring & Bulk Import',
        badge: 'Deck Editor',
        description:
            'Build decks entry-by-entry or import hundreds of flashcards and quiz questions in seconds via structured CSV or JSON.',
    },
    {
        icon: BarChart3,
        title: '365-Day Telemetry & Streaks',
        badge: 'Progress Analytics',
        description:
            'Monitor daily review consistency, mastery percentages per deck, and long-term retention heatmaps in your personal timezone.',
    },
];
</script>

<template>
    <Head title="StudyPlane — Modular Flashcards & Polymorphic Quizzes" />

    <div
        class="min-h-screen flex flex-col justify-between"
        style="background: var(--bg-primary, #f8fafc); color: var(--text-primary, #0f172a);"
    >
        <!-- Top Navigation -->
        <header
            class="border-b sticky top-0 z-30 backdrop-blur-sm"
            style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
        >
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <Link href="/" class="flex items-center gap-2.5 font-extrabold text-lg tracking-tight">
                    <span
                        class="w-8 h-8 rounded-lg flex items-center justify-center"
                        style="background: var(--accent-primary, #4f46e5); color: var(--accent-text, #ffffff);"
                    >
                        <Layers class="w-4 h-4" />
                    </span>
                    <span>StudyPlane</span>
                </Link>

                <nav v-if="canLogin" class="flex items-center gap-2 sm:gap-3 text-xs sm:text-sm font-semibold">
                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="px-4 py-2 rounded-lg inline-flex items-center gap-1.5"
                        style="background: var(--accent-primary, #4f46e5); color: var(--accent-text, #ffffff);"
                    >
                        Go to Dashboard <ArrowRight class="w-4 h-4" />
                    </Link>

                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="px-3.5 py-2 rounded-lg border transition hover:opacity-80"
                            style="border-color: var(--border-color, #e2e8f0); background: var(--bg-surface, #ffffff);"
                        >
                            Log in
                        </Link>

                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="px-4 py-2 rounded-lg transition hover:opacity-90"
                            style="background: var(--accent-primary, #4f46e5); color: var(--accent-text, #ffffff);"
                        >
                            Create Free Account
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1">
            <!-- Hero Section -->
            <section class="max-w-6xl mx-auto px-4 sm:px-6 pt-14 pb-12 md:pt-20 md:pb-16">
                <div class="max-w-3xl space-y-6">
                    <div
                        class="inline-flex items-center gap-2 px-3 py-1 rounded-full border text-xs font-semibold"
                        style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
                    >
                        <Sparkles class="w-3.5 h-3.5" />
                        <span>Active Recall · SM-2 Spaced Repetition · Polymorphic Quizzes</span>
                    </div>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                        Master complex subjects with structured flashcards and adaptive quizzes.
                    </h1>

                    <p class="text-sm sm:text-base opacity-80 leading-relaxed max-w-2xl">
                        StudyPlane combines an SM-2 flashcard scheduler, multi-format quiz authoring, persistent cross-deck entry marks, and a peer-reviewed community library in one distraction-free workspace.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <template v-if="$page.props.auth?.user">
                            <Link
                                :href="route('dashboard')"
                                class="px-5 py-3 rounded-lg text-sm font-semibold inline-flex items-center gap-2"
                                style="background: var(--accent-primary, #4f46e5); color: var(--accent-text, #ffffff);"
                            >
                                <Play class="w-4 h-4" /> Open Dashboard
                            </Link>
                            <Link
                                :href="route('decks.index')"
                                class="px-5 py-3 rounded-lg border text-sm font-semibold inline-flex items-center gap-2"
                                style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
                            >
                                My Library
                            </Link>
                        </template>

                        <template v-else>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="px-5 py-3 rounded-lg text-sm font-semibold inline-flex items-center gap-2"
                                style="background: var(--accent-primary, #4f46e5); color: var(--accent-text, #ffffff);"
                            >
                                Start Studying Free <ArrowRight class="w-4 h-4" />
                            </Link>
                            <Link
                                v-if="canLogin"
                                :href="route('login')"
                                class="px-5 py-3 rounded-lg border text-sm font-semibold inline-flex items-center gap-2"
                                style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
                            >
                                Sign In to Account
                            </Link>
                        </template>
                    </div>
                </div>

                <!-- Quick Workflow Strip -->
                <div class="grid sm:grid-cols-3 gap-4 mt-12">
                    <div
                        class="p-4 rounded-lg border space-y-1"
                        style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
                    >
                        <div class="text-xs font-bold uppercase opacity-65">01 · Author or Import</div>
                        <div class="text-sm font-bold">Build Flashcard or Quiz Decks</div>
                        <p class="text-xs opacity-75">Create up to 500 entries per deck manually or via CSV/JSON bulk upload.</p>
                    </div>

                    <div
                        class="p-4 rounded-lg border space-y-1"
                        style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
                    >
                        <div class="text-xs font-bold uppercase opacity-65">02 · Tag & Filter</div>
                        <div class="text-sm font-bold">Pinpoint Weak Concepts</div>
                        <p class="text-xs opacity-75">Attach persistent marks across any deck to launch targeted cram or due queues.</p>
                    </div>

                    <div
                        class="p-4 rounded-lg border space-y-1"
                        style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
                    >
                        <div class="text-xs font-bold uppercase opacity-65">03 · Retain & Share</div>
                        <div class="text-sm font-bold">Track Mastery Over Time</div>
                        <p class="text-xs opacity-75">Maintain daily study streaks and clone or publish decks in the community marketplace.</p>
                    </div>
                </div>
            </section>

            <!-- Core Capabilities Grid -->
            <section
                class="border-t py-14"
                style="border-color: var(--border-color, #e2e8f0);"
            >
                <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-8">
                    <div class="space-y-1.5">
                        <h2 class="text-xl sm:text-2xl font-bold">Built for Serious Study Workflows</h2>
                        <p class="text-xs sm:text-sm opacity-75">
                            Every tool is designed around fast keyboard-friendly sessions and structured knowledge retention.
                        </p>
                    </div>

                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div
                            v-for="item in features"
                            :key="item.title"
                            class="p-5 rounded-lg border flex flex-col justify-between gap-3"
                            style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
                        >
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <div
                                        class="w-9 h-9 rounded-lg border flex items-center justify-center"
                                        style="border-color: var(--border-color, #e2e8f0); background: var(--bg-primary, #f8fafc);"
                                    >
                                        <component :is="item.icon" class="w-4 h-4" />
                                    </div>
                                    <span class="text-[11px] font-semibold uppercase opacity-65">
                                        {{ item.badge }}
                                    </span>
                                </div>

                                <h3 class="font-bold text-base">{{ item.title }}</h3>
                                <p class="text-xs leading-relaxed opacity-80">
                                    {{ item.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Account Tiers Callout -->
            <section class="max-w-6xl mx-auto px-4 sm:px-6 pb-16">
                <div
                    class="p-6 sm:p-8 rounded-lg border flex flex-col md:flex-row items-start md:items-center justify-between gap-6"
                    style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
                >
                    <div class="space-y-1.5 max-w-2xl">
                        <div class="flex items-center gap-2 text-xs font-bold uppercase opacity-75">
                            <ShieldCheck class="w-4 h-4" /> Instant Local Study · Verified Community Access
                        </div>
                        <h3 class="text-lg font-bold">Start studying immediately after sign-up</h3>
                        <p class="text-xs opacity-80 leading-relaxed">
                            New accounts get immediate access to private deck authoring, folders, marks, and SM-2 study sessions. Verify your email anytime to unlock public deck publishing, marketplace cloning, and voting.
                        </p>
                    </div>

                    <div class="shrink-0">
                        <Link
                            :href="$page.props.auth?.user ? route('dashboard') : route('register')"
                            class="px-5 py-2.5 rounded-lg text-xs sm:text-sm font-semibold inline-flex items-center gap-1.5"
                            style="background: var(--accent-primary, #4f46e5); color: var(--accent-text, #ffffff);"
                        >
                            {{ $page.props.auth?.user ? 'Continue Studying' : 'Get Started' }}
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer
            class="border-t py-6"
            style="background: var(--bg-surface, #ffffff); border-color: var(--border-color, #e2e8f0);"
        >
            <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4 text-xs opacity-75">
                <div class="flex items-center gap-2 font-semibold">
                    <Tag class="w-3.5 h-3.5" />
                    <span>StudyPlane</span>
                </div>

                <div class="flex items-center gap-5">
                    <Link :href="route('help')" class="hover:underline">Help &amp; Docs</Link>
                    <Link :href="route('terms')" class="hover:underline">Terms of Service</Link>
                    <Link :href="route('privacy')" class="hover:underline">Privacy Policy</Link>
                </div>
            </div>
        </footer>
    </div>
</template>