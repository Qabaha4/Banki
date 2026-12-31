<script setup lang="ts">
import { onDemand } from '@/lib/onDemand';
import { useAccountType } from '@/composables/useAccountType';
import { useCoveredBalance } from '@/composables/useCoveredBalance';
import { useFormatting } from '@/composables/useFormatting';
import type { Account } from '@/types/ledger';
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Eye, EyeOff, Lock } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const PasscodeModal = onDemand(() => import('@/components/PasscodeModal.vue'));

const props = defineProps<{
    account: Account;
    href: string;
}>();

const { t, te } = useI18n();
const { formatCurrency } = useFormatting();
const { getAccountTypeStyle } = useAccountType();

const { covered, shown, canUncover, asking, toggle } = useCoveredBalance(
    () => props.account,
);

const typeLabel = computed(() =>
    te(`accounts.${props.account.type}`)
        ? t(`accounts.${props.account.type}`)
        : props.account.type,
);
</script>

<template>
    <div
        class="press-wide relative flex min-h-14 items-center gap-3 rounded-xl px-2.5 py-1.5 hover:bg-muted"
    >
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full"
            :class="
                account.is_active
                    ? [
                          'bg-tint text-ink',
                          getAccountTypeStyle(account.type).hue,
                      ]
                    : 'bg-muted text-muted-foreground'
            "
        >
            <component
                :is="getAccountTypeStyle(account.type).icon"
                class="size-4.5"
                aria-hidden="true"
            />
        </span>

        <div class="min-w-0 flex-1">
            <!-- The link covers the whole row. -->
            <Link
                :href="href"
                class="block after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:rounded-xl focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-ring"
            >
                <span
                    dir="auto"
                    class="block truncate text-left text-[0.9375rem] font-medium md:text-sm rtl:text-right"
                    :class="{ 'text-muted-foreground': !account.is_active }"
                >
                    {{ account.name }}
                </span>
            </Link>
            <p class="flex items-center gap-1.5 text-xs text-muted-foreground">
                <Lock
                    v-if="account.is_locked"
                    class="size-3 shrink-0"
                    :aria-label="t('accounts.locked')"
                />
                <span class="truncate">{{ typeLabel }}</span>
                <span v-if="!account.is_active" class="shrink-0">
                    ({{ t('accounts.inactive') }})
                </span>
            </p>
        </div>

        <div class="flex shrink-0 items-center gap-1">
            <span
                class="stat-value text-[0.9375rem] font-semibold md:text-sm"
                :class="{
                    'text-muted-foreground':
                        shown === null || !account.is_active,
                    'text-destructive':
                        account.is_active &&
                        shown !== null &&
                        Number(shown) < 0,
                }"
            >
                <bdi>{{ formatCurrency(shown, account.currency) }}</bdi>
            </span>
            <button
                v-if="canUncover"
                type="button"
                class="press relative -me-2 flex size-10 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:text-foreground"
                :aria-label="
                    t(
                        covered
                            ? 'accounts.show_balance'
                            : 'passcode.hide_balance',
                    )
                "
                @click="toggle"
            >
                <Eye v-if="covered" class="size-5" aria-hidden="true" />
                <EyeOff v-else class="size-5" aria-hidden="true" />
            </button>
            <ChevronRight
                v-else
                class="size-4 text-muted-foreground/60 max-sm:hidden"
                aria-hidden="true"
            />
        </div>
        <PasscodeModal v-if="asking" v-model:open="asking" />
    </div>
</template>
