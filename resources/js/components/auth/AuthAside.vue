<script setup lang="ts">
/** Desktop companion to the form: what waits behind the sign-in. */
import { KeyRound, Languages, ShieldCheck } from '@lucide/vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const accounts = [
    { key: 'checking', amount: '$2,480.00' },
    { key: 'savings', amount: '$6,100.00' },
    { key: 'dinar', amount: 'JOD 1,450.000' },
];

const points = [
    { key: 'point_privacy', icon: KeyRound },
    { key: 'point_security', icon: ShieldCheck },
    { key: 'point_language', icon: Languages },
];
</script>

<template>
    <aside
        class="hidden border-s border-border bg-muted/60 p-10 lg:flex lg:flex-col lg:items-center lg:justify-center xl:p-14"
    >
        <div class="w-full max-w-sm">
            <p class="text-xl leading-snug font-semibold text-balance">
                {{ t('public.auth.panel_title') }}
            </p>
            <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                {{ t('public.auth.panel_body') }}
            </p>

            <figure
                class="mt-6 rounded-2xl border border-border bg-card p-5 shadow-soft"
            >
                <figcaption class="text-xs text-muted-foreground">
                    {{ t('public.demo.title') }}
                </figcaption>
                <dl class="mt-1 divide-y divide-border">
                    <div
                        v-for="account in accounts"
                        :key="account.key"
                        class="flex items-baseline justify-between gap-3 py-2.5 text-sm"
                    >
                        <dt class="text-muted-foreground">
                            {{ t(`public.demo.${account.key}`) }}
                        </dt>
                        <dd class="font-medium tabular-nums">
                            <bdi dir="ltr">{{ account.amount }}</bdi>
                        </dd>
                    </div>
                </dl>
            </figure>

            <ul class="mt-6 grid gap-3.5">
                <li
                    v-for="point in points"
                    :key="point.key"
                    class="flex items-start gap-3 text-sm leading-relaxed"
                >
                    <component
                        :is="point.icon"
                        class="mt-0.5 size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    {{ t(`public.auth.${point.key}`) }}
                </li>
            </ul>
        </div>
    </aside>
</template>
