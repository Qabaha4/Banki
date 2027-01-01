<script setup lang="ts">
import DeleteTransactionDialog from '@/components/DeleteTransactionDialog.vue';
import Fold from '@/components/Fold.vue';
import SlidingHighlight from '@/components/SlidingHighlight.vue';
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import DateTimePicker from '@/components/ui/date-time-picker/DateTimePicker.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useDeleteTransaction } from '@/composables/useDeleteTransaction';
import { useTick } from '@/composables/useTick';
import type { AccountChoice } from '@/composables/useQuickAdd';
import { focusFirstError, focusOnOpen } from '@/lib/focus';
import { currencyDecimals } from '@/lib/money';
import transactionRoutes from '@/routes/transactions';
import type { Transaction } from '@/types/ledger';
import { useForm } from '@inertiajs/vue3';
import {
    ArrowDownLeft,
    ArrowRightLeft,
    ArrowUpRight,
    Trash2,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = withDefaults(
    defineProps<{
        accounts: AccountChoice[];
        /** The entry to change; a new one is added without it. */
        transaction?: Transaction | null;
        defaultAccountId?: string;
        allowAccountChange?: boolean;
        /** What a new entry starts as. */
        defaultType?: string;
        defaultAmount?: number;
    }>(),
    {
        transaction: null,
        defaultAccountId: undefined,
        allowAccountChange: true,
        defaultType: 'expense',
        defaultAmount: undefined,
    },
);

const emit = defineEmits<{ success: [] }>();

const isOpen = defineModel<boolean>('isOpen', { required: true });

const { t } = useI18n();

type Figure = string | number;

const blank = () => ({
    account_id: props.defaultAccountId ?? '',
    type: props.defaultType,
    amount: (props.defaultAmount ?? '') as Figure,
    description: '',
    transaction_date: new Date().toISOString(),
    transfer_to_account_id: '',
    exchange_rate: '' as Figure,
    converted_amount: '' as Figure,
    exchange_rate_source: 'manual',
});

const form = useForm(blank());

// The moment filled in for a new entry, to tell it from one that was chosen.
const filledIn = ref('');
const isEditing = computed(() => props.transaction !== null);

/** "20.2500" as stored becomes "20.25". */
const plain = (value: string | null | undefined): Figure =>
    value ? Number(value) : '';

watch(
    [isOpen, () => props.transaction],
    () => {
        if (!isOpen.value) {
            return;
        }

        const entry = props.transaction;

        form.clearErrors();
        Object.assign(
            form,
            entry
                ? {
                      account_id: entry.account.id,
                      type: entry.type,
                      amount: plain(entry.amount),
                      description: entry.description ?? '',
                      transaction_date: entry.transaction_date,
                      transfer_to_account_id:
                          entry.transfer_to_account?.id ?? '',
                      exchange_rate: plain(entry.exchange_rate),
                      converted_amount: plain(entry.converted_amount),
                      exchange_rate_source:
                          entry.exchange_rate_source ?? 'manual',
                  }
                : blank(),
        );
        filledIn.value = form.transaction_date;
    },
    { immediate: true },
);

const types = [
    { value: 'expense', icon: ArrowUpRight, tone: 'text-[var(--expense)]' },
    { value: 'income', icon: ArrowDownLeft, tone: 'text-[var(--income)]' },
    { value: 'transfer', icon: ArrowRightLeft, tone: 'text-primary' },
];

const chooseType = (type: string): void => {
    form.type = type;

    if (type !== 'transfer') {
        form.transfer_to_account_id = '';
        form.exchange_rate = '';
        form.converted_amount = '';
    }
};

const currencyOf = (id: string) =>
    props.accounts.find((account) => account.id === id)?.currency;

const source = computed(() => currencyOf(form.account_id));
const destination = computed(() => currencyOf(form.transfer_to_account_id));

const destinations = computed(() =>
    props.accounts.filter(({ id }) => id !== form.account_id),
);

const converts = computed(
    () =>
        form.type === 'transfer' &&
        source.value !== undefined &&
        destination.value !== undefined &&
        source.value.id !== destination.value.id,
);

const rounded = (value: number, decimals: number): number =>
    Number(value.toFixed(decimals));

// The rate and the amount received follow each other. Only the other field is
// filled in, never the one being typed in.
const setAmount = (value: Figure): void => {
    form.amount = value;

    if (converts.value) {
        setRate(form.exchange_rate);
    }
};

const setRate = (value: Figure): void => {
    form.exchange_rate = value;

    const received = Number(form.amount) * Number(value);

    if (received > 0) {
        form.converted_amount = rounded(
            received,
            currencyDecimals(destination.value?.code),
        );
    }
};

const setReceived = (value: Figure): void => {
    form.converted_amount = value;

    const rate = Number(value) / Number(form.amount);

    if (rate > 0 && Number.isFinite(rate)) {
        form.exchange_rate = rounded(rate, 6);
    }
};

const { ticked, tick } = useTick(isOpen);

const done = (): void => {
    isOpen.value = false;
    emit('success');
};

/** Clears what differs from one entry to the next; the rest is kept. */
const startNext = (): void => {
    form.amount = '';
    form.converted_amount = '';
    form.description = '';

    if (form.transaction_date === filledIn.value) {
        form.transaction_date = filledIn.value = new Date().toISOString();
    }

    emit('success');
    void nextTick(() => document.getElementById('amount')?.focus());
};

const addingMore = ref(false);

const submit = (event: SubmitEvent): void => {
    if (
        form.processing ||
        deleting.value ||
        (ticked.value && !addingMore.value)
    ) {
        return;
    }

    addingMore.value =
        (event.submitter as HTMLButtonElement | null)?.value === 'more';

    form.transform((data) => ({
        ...data,
        transaction_date: new Date(data.transaction_date)
            .toISOString()
            .slice(0, 19)
            .replace('T', ' '),
    }));

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            if (addingMore.value) {
                tick();
                startNext();
            } else {
                tick(done);
            }
        },
        onError: () => void nextTick(focusFirstError),
    };

    if (props.transaction) {
        form.put(transactionRoutes.update(props.transaction.id).url, options);
    } else {
        form.post(transactionRoutes.store().url, options);
    }
};

const { deleting, destroy } = useDeleteTransaction();
const confirming = ref(false);

const passcodeError = computed(
    () => (form.errors as Record<string, string>).passcode,
);
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent
            class="sm:max-w-md"
            data-test="transaction-form"
            @open-auto-focus="
                focusOnOpen($event, isEditing ? undefined : '#amount')
            "
        >
            <DialogTitle class="pe-8 text-lg font-semibold">
                {{
                    isEditing
                        ? t('transactions.edit_transaction')
                        : t('transactions.add_transaction')
                }}
            </DialogTitle>
            <DialogDescription class="sr-only">
                {{
                    isEditing
                        ? t('transactions.edit_description')
                        : t('transactions.create_description')
                }}
            </DialogDescription>

            <form
                class="flex flex-col gap-3.5"
                @submit.prevent="submit($event as SubmitEvent)"
            >
                <div
                    class="relative isolate grid grid-cols-3 gap-1 rounded-full bg-muted p-1"
                    role="group"
                    :aria-label="t('transactions.type')"
                >
                    <SlidingHighlight
                        class="rounded-full bg-card shadow-soft"
                        :current="form.type"
                    />
                    <button
                        v-for="{ value, icon, tone } in types"
                        :key="value"
                        type="button"
                        class="press flex min-h-10 min-w-0 cursor-pointer items-center justify-center gap-1.5 rounded-full px-1 text-sm font-medium"
                        :class="
                            form.type === value
                                ? tone
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        :aria-pressed="form.type === value"
                        :data-current="form.type === value"
                        @click="chooseType(value)"
                    >
                        <component
                            :is="icon"
                            class="size-4 shrink-0 rtl:-scale-x-100"
                            aria-hidden="true"
                        />
                        <span class="truncate">
                            {{ t(`transactions.${value}`) }}
                        </span>
                    </button>
                </div>

                <FormField
                    for="amount"
                    :label="
                        source
                            ? t('transactions.amount_in', { code: source.code })
                            : t('transactions.amount')
                    "
                    :error="form.errors.amount"
                >
                    <Input
                        id="amount"
                        :model-value="form.amount"
                        type="number"
                        inputmode="decimal"
                        step="any"
                        min="0.01"
                        placeholder="0.00"
                        dir="ltr"
                        required
                        class="h-12 text-xl font-semibold rtl:text-right pointer-coarse:h-12 md:pointer-fine:text-xl"
                        :aria-invalid="form.errors.amount ? true : undefined"
                        @update:model-value="setAmount"
                    />
                </FormField>

                <FormField
                    v-if="allowAccountChange && !isEditing"
                    for="account_id"
                    :label="
                        form.type === 'transfer'
                            ? t('transactions.from')
                            : t('transactions.account')
                    "
                    :error="form.errors.account_id"
                >
                    <Select v-model="form.account_id" required>
                        <SelectTrigger
                            id="account_id"
                            class="w-full"
                            :aria-invalid="
                                form.errors.account_id ? true : undefined
                            "
                        >
                            <SelectValue
                                :placeholder="t('accounts.select_account')"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="account in accounts"
                                :key="account.id"
                                :value="account.id"
                            >
                                {{ account.name }} ({{ account.currency.code }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </FormField>

                <Fold>
                    <FormField
                        v-if="form.type === 'transfer'"
                        for="transfer_to_account_id"
                        :label="t('transactions.transfer_to_account')"
                        :error="form.errors.transfer_to_account_id"
                    >
                        <Select v-model="form.transfer_to_account_id" required>
                            <SelectTrigger
                                id="transfer_to_account_id"
                                class="w-full"
                                :aria-invalid="
                                    form.errors.transfer_to_account_id
                                        ? true
                                        : undefined
                                "
                            >
                                <SelectValue
                                    :placeholder="
                                        t(
                                            'transactions.select_destination_account',
                                        )
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="account in destinations"
                                    :key="account.id"
                                    :value="account.id"
                                >
                                    {{ account.name }} ({{
                                        account.currency.code
                                    }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                </Fold>
                <Fold>
                    <div v-if="converts" class="grid grid-cols-2 gap-3">
                        <FormField
                            for="exchange_rate"
                            :label="
                                t('transactions.rate_label', {
                                    from: source?.code,
                                    to: destination?.code,
                                })
                            "
                            :error="form.errors.exchange_rate"
                        >
                            <Input
                                id="exchange_rate"
                                :aria-invalid="
                                    form.errors.exchange_rate ? true : undefined
                                "
                                :model-value="form.exchange_rate"
                                type="number"
                                inputmode="decimal"
                                step="any"
                                min="0.000001"
                                placeholder="1.00"
                                dir="ltr"
                                required
                                class="rtl:text-right"
                                @update:model-value="setRate"
                            />
                        </FormField>
                        <FormField
                            for="converted_amount"
                            :label="
                                t('transactions.received_in', {
                                    code: destination?.code,
                                })
                            "
                            :error="form.errors.converted_amount"
                        >
                            <Input
                                id="converted_amount"
                                :aria-invalid="
                                    form.errors.converted_amount
                                        ? true
                                        : undefined
                                "
                                :model-value="form.converted_amount"
                                type="number"
                                inputmode="decimal"
                                step="any"
                                min="0.01"
                                placeholder="0.00"
                                dir="ltr"
                                required
                                class="rtl:text-right"
                                @update:model-value="setReceived"
                            />
                        </FormField>
                    </div>
                </Fold>
                <FormField
                    for="description"
                    :label="`${t('transactions.description')} (${t('common.optional')})`"
                    :error="form.errors.description"
                >
                    <Input
                        id="description"
                        v-model="form.description"
                        type="text"
                        dir="auto"
                        maxlength="255"
                        class="rtl:text-right"
                        :placeholder="t('transactions.description_placeholder')"
                    />
                </FormField>

                <FormField
                    :label="t('transactions.date')"
                    :error="form.errors.transaction_date"
                >
                    <DateTimePicker
                        :label="t('transactions.date')"
                        v-model="form.transaction_date"
                        :placeholder="t('transactions.select_date_time')"
                    />
                </FormField>

                <p
                    v-if="passcodeError"
                    class="text-[0.8125rem] text-destructive"
                    role="alert"
                >
                    {{ passcodeError }}
                </p>

                <div class="flex flex-wrap gap-2 pt-1">
                    <Button
                        :loading="deleting"
                        v-if="isEditing"
                        type="button"
                        variant="outline"
                        class="text-destructive hover:text-destructive"
                        :disabled="form.processing || deleting"
                        @click="confirming = true"
                    >
                        <Trash2 aria-hidden="true" />
                        {{ t('common.delete') }}
                    </Button>
                    <Button
                        :loading="form.processing && !addingMore"
                        :done="ticked && !addingMore"
                        type="submit"
                        class="flex-1"
                        :disabled="form.processing || deleting"
                        data-test="save-transaction"
                    >
                        {{
                            isEditing
                                ? t('common.save_changes')
                                : t('transactions.add_transaction')
                        }}
                    </Button>
                    <!-- Second in the form, so Enter saves and closes. -->
                    <Button
                        :loading="form.processing && addingMore"
                        :done="ticked && addingMore"
                        v-if="!isEditing"
                        type="submit"
                        value="more"
                        variant="outline"
                        class="w-full"
                        :disabled="form.processing"
                        data-test="save-and-add"
                    >
                        {{ t('transactions.save_and_add') }}
                    </Button>
                </div>
            </form>

            <DeleteTransactionDialog
                v-if="transaction"
                v-model:open="confirming"
                :transaction="transaction"
                :deleting="deleting"
                @confirm="destroy(transaction.id, done)"
            />
        </DialogContent>
    </Dialog>
</template>
