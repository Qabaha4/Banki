<script setup lang="ts">
import BrandMark from '@/components/public/BrandMark.vue';
import LedgerDemo from '@/components/public/LedgerDemo.vue';
import PublicControls from '@/components/public/PublicControls.vue';
import { dashboard, login, register } from '@/routes';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    FileText,
    History,
    KeyRound,
    ListChecks,
    Search,
    ShieldCheck,
    WalletCards,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const page = usePage();
const isSignedIn = computed(() => !!page.props.auth?.user);
const currentYear = new Date().getFullYear();
const repository = 'https://github.com/Qabaha4/Banki';

const features = [
    { key: 'accounts', icon: WalletCards },
    { key: 'transactions', icon: ListChecks },
    { key: 'transfers', icon: ArrowLeftRight },
    { key: 'reports', icon: FileText },
    { key: 'search', icon: Search },
    { key: 'activity', icon: History },
];

const transfer = [
    { key: 'from', value: '$200.00' },
    { key: 'rate', value: '1 USD = 0.709 JOD' },
    { key: 'to', value: 'JOD 141.800' },
];

const privacy = [
    { key: 'passcode', icon: KeyRound },
    { key: 'two_factor', icon: ShieldCheck },
];
</script>

<template>
    <Head :title="t('public.meta.home')" />

    <div class="public-theme min-h-svh">
        <header
            class="mx-auto flex h-14 max-w-5xl items-center justify-between gap-2 px-4 sm:h-16 sm:px-6"
        >
            <BrandMark compact />

            <nav
                class="flex items-center gap-1 sm:gap-2"
                :aria-label="t('public.nav.label')"
            >
                <PublicControls />
                <Link
                    v-if="isSignedIn"
                    :href="dashboard()"
                    class="pub-btn pub-btn-primary px-3"
                >
                    {{ t('public.nav.open_dashboard') }}
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        view-transition
                        class="pub-btn pub-btn-quiet px-2.5 whitespace-nowrap"
                        data-test="nav-sign-in"
                    >
                        {{ t('public.nav.sign_in') }}
                    </Link>
                    <Link
                        :href="register()"
                        view-transition
                        class="pub-btn pub-btn-primary max-sm:hidden"
                    >
                        {{ t('public.nav.create_account') }}
                    </Link>
                </template>
            </nav>
        </header>

        <main>
            <section
                class="mx-auto grid max-w-5xl items-center gap-7 px-4 py-6 sm:px-6 sm:py-10 lg:grid-cols-[1fr_22rem] lg:gap-14 lg:py-14"
            >
                <div class="min-w-0">
                    <h1
                        class="max-w-xl text-[1.625rem] leading-tight font-semibold text-balance sm:text-3xl lg:text-4xl ltr:tracking-[-0.015em] rtl:leading-normal"
                    >
                        {{ t('public.hero.title') }}
                    </h1>
                    <p
                        class="mt-3 max-w-md text-[0.9375rem] leading-relaxed text-muted-foreground sm:mt-4 sm:text-base"
                    >
                        {{ t('public.hero.body') }}
                    </p>

                    <div class="mt-5 flex flex-wrap gap-2.5 sm:mt-6">
                        <Link
                            v-if="isSignedIn"
                            :href="dashboard()"
                            class="pub-btn pub-btn-primary"
                        >
                            {{ t('public.nav.open_dashboard') }}
                        </Link>
                        <template v-else>
                            <Link
                                :href="register()"
                                view-transition
                                class="pub-btn pub-btn-primary"
                                data-test="hero-create-account"
                            >
                                {{ t('public.nav.create_account') }}
                            </Link>
                            <Link
                                :href="login()"
                                view-transition
                                class="pub-btn pub-btn-secondary"
                            >
                                {{ t('public.nav.sign_in') }}
                            </Link>
                        </template>
                    </div>
                </div>

                <LedgerDemo class="w-full max-w-md min-w-0 lg:max-w-none" />
            </section>

            <section class="border-t border-border">
                <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-12">
                    <h2
                        class="max-w-md text-lg font-semibold text-balance sm:text-xl"
                    >
                        {{ t('public.features.title') }}
                    </h2>
                    <dl
                        class="mt-6 grid gap-x-10 gap-y-5 sm:mt-7 sm:grid-cols-2 sm:gap-y-7 lg:grid-cols-3"
                    >
                        <div
                            v-for="feature in features"
                            :key="feature.key"
                            class="flex gap-3"
                        >
                            <component
                                :is="feature.icon"
                                class="mt-0.5 size-[1.125rem] shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <div class="min-w-0">
                                <dt class="text-[0.9375rem] font-medium">
                                    {{ t(`public.features.${feature.key}`) }}
                                </dt>
                                <dd
                                    class="mt-1 text-sm leading-relaxed text-muted-foreground"
                                >
                                    {{
                                        t(`public.features.${feature.key}_body`)
                                    }}
                                </dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </section>

            <section
                class="mx-auto grid max-w-5xl gap-3 px-4 sm:gap-5 sm:px-6 lg:grid-cols-2"
            >
                <div
                    class="rounded-2xl border border-border bg-card p-4 sm:p-6"
                >
                    <h2 class="text-base font-semibold text-balance">
                        {{ t('public.currency.title') }}
                    </h2>
                    <p
                        class="mt-2 text-sm leading-relaxed text-muted-foreground"
                    >
                        {{ t('public.currency.body') }}
                    </p>
                    <dl
                        class="mt-4 divide-y divide-border border-t border-border"
                    >
                        <div
                            v-for="row in transfer"
                            :key="row.key"
                            class="flex items-baseline justify-between gap-3 py-2.5 text-sm"
                        >
                            <dt class="text-muted-foreground">
                                {{ t(`public.currency.${row.key}`) }}
                            </dt>
                            <dd class="shrink-0 font-medium tabular-nums">
                                <bdi dir="ltr">{{ row.value }}</bdi>
                            </dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="rounded-2xl border border-border bg-card p-4 sm:p-6"
                >
                    <h2 class="text-base font-semibold text-balance">
                        {{ t('public.privacy.title') }}
                    </h2>
                    <ul class="mt-4 grid gap-5">
                        <li
                            v-for="item in privacy"
                            :key="item.key"
                            class="flex gap-3"
                        >
                            <component
                                :is="item.icon"
                                class="mt-0.5 size-[1.125rem] shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <div class="min-w-0">
                                <h3 class="text-[0.9375rem] font-medium">
                                    {{ t(`public.privacy.${item.key}`) }}
                                </h3>
                                <p
                                    class="mt-1 text-sm leading-relaxed text-muted-foreground"
                                >
                                    {{ t(`public.privacy.${item.key}_body`) }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>

            <section
                class="mx-auto max-w-5xl px-4 py-9 text-center sm:px-6 sm:py-14"
            >
                <h2 class="text-lg font-semibold text-balance sm:text-xl">
                    {{ t('public.cta.title') }}
                </h2>
                <p class="mt-2 text-sm text-muted-foreground sm:text-base">
                    {{ t('public.cta.body') }}
                </p>
                <Link
                    :href="isSignedIn ? dashboard() : register()"
                    view-transition
                    class="pub-btn pub-btn-primary mt-5"
                >
                    {{
                        isSignedIn
                            ? t('public.nav.open_dashboard')
                            : t('public.nav.create_account')
                    }}
                </Link>
            </section>
        </main>

        <footer class="border-t border-border">
            <div
                class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-6 text-[0.8125rem] text-muted-foreground sm:px-6"
            >
                <p>
                    © {{ currentYear }} <bdi>{{ page.props.name }}</bdi>
                </p>
                <ul class="flex flex-wrap items-center gap-x-5">
                    <li>
                        <a
                            :href="repository"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-10 items-center hover:text-foreground"
                        >
                            {{ t('public.footer.source') }}
                        </a>
                    </li>
                    <li>
                        <a
                            :href="`${repository}/issues`"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-10 items-center hover:text-foreground"
                        >
                            {{ t('public.footer.report_issue') }}
                        </a>
                    </li>
                </ul>
            </div>
        </footer>
    </div>
</template>
