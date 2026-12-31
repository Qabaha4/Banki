<script setup lang="ts">
/** Asks before an account is made inactive, or active again. */
import PasscodeInput from '@/components/PasscodeInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useFormatting } from '@/composables/useFormatting';
import { usePasscodeError } from '@/composables/usePasscodeError';
import { usePasscodeLength } from '@/composables/usePasscodeLength';
import { useTick } from '@/composables/useTick';
import { active } from '@/routes/accounts';
import type { Account } from '@/types/ledger';
import { router } from '@inertiajs/vue3';
import { ArrowRightLeft } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    account: Account;
    hasPasscode: boolean;
    /** Its balance is covered on the page, so it is not given away here. */
    covered?: boolean;
    canTransfer?: boolean;
}>();

const emit = defineEmits<{ transfer: [] }>();

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();
const { formatCurrency } = useFormatting();

const passcode = ref('');
const { needed } = usePasscodeLength();
const saving = ref(false);
const { error, wait, refuse, clear } = usePasscodeError();
const { ticked, tick } = useTick(open);

const read = () => ({
    active: !props.account.is_active,
    balance: Number(props.account.balance),
});

// As things stood on opening, so the question does not turn round once answered.
const asked = ref(read());

watch(
    open,
    (isOpen) => {
        if (isOpen) {
            asked.value = read();
            passcode.value = '';
            clear();
        }
    },
    { immediate: true },
);

const holds = computed(() => !asked.value.active && asked.value.balance !== 0);

const message = computed(() => {
    if (asked.value.active) {
        return t('accounts.back_in_total');
    }

    if (!holds.value) {
        return t('accounts.nothing_new');
    }

    if (props.covered) {
        return t('accounts.still_holds_hidden');
    }

    return t(
        asked.value.balance > 0
            ? 'accounts.still_holds'
            : 'accounts.still_owes',
        {
            amount: formatCurrency(asked.value.balance, props.account.currency),
        },
    );
});

const offersTransfer = computed(
    () => holds.value && asked.value.balance > 0 && props.canTransfer,
);

const incomplete = computed(
    () =>
        props.hasPasscode &&
        (passcode.value.length < needed.value || wait.value > 0),
);

const save = (): void => {
    if (saving.value || ticked.value || incomplete.value) {
        return;
    }

    saving.value = true;
    clear();

    router.put(
        active(props.account.id).url,
        { is_active: asked.value.active, passcode: passcode.value },
        {
            preserveScroll: true,
            onSuccess: () => tick(() => (open.value = false)),
            onError: (errors) => {
                passcode.value = '';
                refuse(errors);
            },
            onFinish: () => (saving.value = false),
        },
    );
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md" data-test="account-status">
            <div class="pe-10">
                <DialogTitle class="text-lg leading-snug font-semibold">
                    {{
                        t(
                            asked.active
                                ? 'accounts.ask_active'
                                : 'accounts.ask_inactive',
                        )
                    }}
                </DialogTitle>
                <DialogDescription class="mt-2 text-sm">
                    {{ message }}
                </DialogDescription>
            </div>
            <form class="grid gap-3" @submit.prevent="save">
                <PasscodeInput
                    v-if="hasPasscode"
                    v-model="passcode"
                    class="mb-2"
                    :label="t('passcode.edit_passcode_label')"
                    :error="error"
                    :disabled="wait > 0"
                    autofocus
                    centered
                />
                <Button
                    v-if="offersTransfer"
                    type="button"
                    :disabled="saving || ticked"
                    data-test="transfer-first"
                    @click="emit('transfer')"
                >
                    <ArrowRightLeft aria-hidden="true" />
                    {{ t('accounts.transfer_first') }}
                </Button>
                <Button
                    type="submit"
                    :variant="offersTransfer ? 'secondary' : 'default'"
                    :loading="saving"
                    :done="ticked"
                    :disabled="saving || ticked || incomplete"
                    data-test="save-status"
                >
                    {{
                        t(
                            asked.active
                                ? 'accounts.make_active'
                                : holds
                                  ? 'accounts.inactive_anyway'
                                  : 'accounts.make_inactive',
                        )
                    }}
                </Button>
                <Button type="button" variant="ghost" @click="open = false">
                    {{ t('common.cancel') }}
                </Button>
            </form>
        </DialogContent>
    </Dialog>
</template>
