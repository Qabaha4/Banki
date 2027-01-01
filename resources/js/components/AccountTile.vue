<script setup lang="ts">
/** An account as a card: what it holds, then its name. */
import { useAccountType } from '@/composables/useAccountType';
import { useCoveredBalance } from '@/composables/useCoveredBalance';
import { useFormatting } from '@/composables/useFormatting';
import { show } from '@/routes/accounts';
import { onDemand } from '@/lib/onDemand';
import type { Account } from '@/types/ledger';
import { Link } from '@inertiajs/vue3';
import { Eye, EyeOff, Lock } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const PasscodeModal = onDemand(() => import('@/components/PasscodeModal.vue'));

const props = defineProps<{ account: Account }>();

const { t } = useI18n();
const { formatCurrency } = useFormatting();
const { getAccountTypeStyle } = useAccountType();
const { covered, shown, canUncover, asking, toggle } = useCoveredBalance(
    () => props.account,
);

const figure = computed(() =>
    formatCurrency(shown.value, props.account.currency),
);
</script>

<template>
    <div
        class="press relative flex min-w-0 flex-col rounded-tile bg-tint p-3.5 hover:bg-[color-mix(in_srgb,var(--tint),var(--ink)_8%)]"
        :class="getAccountTypeStyle(account.type).hue"
    >
        <div class="mb-3 flex items-start justify-between">
            <span
                class="flex size-8.5 items-center justify-center rounded-full bg-background text-ink"
            >
                <component
                    :is="getAccountTypeStyle(account.type).icon"
                    class="size-4.5"
                    aria-hidden="true"
                />
            </span>
            <button
                v-if="canUncover"
                type="button"
                class="press relative z-10 -me-2 flex size-10 cursor-pointer items-center justify-center rounded-full text-foreground/75 hover:text-foreground"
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
            <Lock
                v-else-if="account.is_locked"
                class="size-4 text-foreground/75"
                :aria-label="t('accounts.locked')"
            />
        </div>
        <bdi
            class="stat-value truncate leading-6 font-semibold rtl:text-right"
            :class="[
                figure.length > 12 ? 'text-sm md:text-base' : 'text-base',
                shown !== null && Number(shown) < 0 && 'text-destructive',
            ]"
        >
            {{ figure }}
        </bdi>
        <!-- The link covers the whole card. -->
        <Link
            :href="show(account.id).url"
            class="after:absolute after:inset-0 after:rounded-tile focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:outline-offset-2 focus-visible:after:outline-ring"
        >
            <span
                dir="auto"
                class="block truncate text-left text-[0.8125rem] text-foreground/75 rtl:text-right"
            >
                {{ account.name }}
            </span>
        </Link>
        <PasscodeModal v-if="asking" v-model:open="asking" />
    </div>
</template>
