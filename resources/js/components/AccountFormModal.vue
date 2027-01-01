<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FormField from '@/components/FormField.vue';
import PasscodeInput from '@/components/PasscodeInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { useFormatting } from '@/composables/useFormatting';
import { usePasscodeError } from '@/composables/usePasscodeError';
import { usePasscodeLength } from '@/composables/usePasscodeLength';
import { useTick } from '@/composables/useTick';
import { focusFirstError, focusOnOpen } from '@/lib/focus';
import accountRoutes from '@/routes/accounts';
import { show as passcodeSettings } from '@/routes/passcode';
import type { Account, Currency } from '@/types/ledger';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = withDefaults(
    defineProps<{
        currencies: Currency[];
        /** The account to change; a new one is created without it. */
        account?: Account | null;
        hasPasscode?: boolean;
    }>(),
    { account: null, hasPasscode: false },
);

const emit = defineEmits<{ success: [] }>();

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();
const { currencyName } = useFormatting();

const isEditing = computed(() => props.account !== null);

const values = () => ({
    name: props.account?.name ?? '',
    currency_id: props.account ? String(props.account.currency_id) : '',
    type: props.account?.type ?? 'checking',
    initial_balance: (props.account?.initial_balance ?? '') as string | number,
    is_locked: props.account?.is_locked ?? false,
    hide_balance: props.account?.hide_balance ?? false,
    passcode: '',
});

const form = useForm(values());
const { error, refuse, clear } = usePasscodeError();
const { needed } = usePasscodeLength();

watch(open, (isOpen) => {
    if (isOpen) {
        form.clearErrors();
        clear();
        Object.assign(form, values());
    }
});

const types = ['checking', 'savings', 'credit', 'investment', 'cash', 'other'];

const switches = computed(() =>
    isEditing.value && props.hasPasscode
        ? [
              { key: 'is_locked' as const, label: t('passcode.lock_account') },
              {
                  key: 'hide_balance' as const,
                  label: t('passcode.hide_balance'),
              },
          ]
        : [],
);

const { ticked, tick } = useTick(open);

const done = (): void => {
    open.value = false;
    emit('success');
};

const submit = (): void => {
    if (form.processing || ticked.value) {
        return;
    }

    clear();

    const options = {
        preserveScroll: true,
        onSuccess: () => tick(done),
        onError: (errors: Record<string, string>) => {
            if (errors.passcode) {
                refuse(errors);
            }

            form.passcode = '';
            void nextTick(focusFirstError);
        },
    };

    if (props.account) {
        form.put(accountRoutes.update(props.account.id).url, options);
    } else {
        form.post(accountRoutes.store().url, options);
    }
};

const confirming = ref(false);
const deleting = ref(false);

const destroy = (): void => {
    confirming.value = false;

    if (!props.account) {
        return;
    }

    deleting.value = true;
    clear();
    router.delete(accountRoutes.destroy(props.account.id).url, {
        data: { passcode: form.passcode },
        preserveScroll: true,
        onSuccess: done,
        onError: (errors) => {
            form.passcode = '';
            refuse(errors);
            void nextTick(focusFirstError);
        },
        onFinish: () => (deleting.value = false),
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="sm:max-w-md"
            data-test="account-form"
            @open-auto-focus="
                focusOnOpen($event, isEditing ? undefined : '#name')
            "
        >
            <DialogTitle class="pe-8 text-lg font-semibold">
                {{
                    isEditing
                        ? t('accounts.edit_title')
                        : t('accounts.create_title')
                }}
            </DialogTitle>
            <DialogDescription class="sr-only">
                {{
                    isEditing
                        ? t('accounts.edit_description')
                        : t('accounts.create_description')
                }}
            </DialogDescription>

            <form class="grid gap-3.5" @submit.prevent="submit">
                <FormField
                    for="name"
                    :label="t('accounts.name_label')"
                    :error="form.errors.name"
                >
                    <Input
                        id="name"
                        v-model="form.name"
                        type="text"
                        dir="auto"
                        class="rtl:text-right"
                        :placeholder="t('accounts.name_placeholder')"
                        :aria-invalid="form.errors.name ? true : undefined"
                        required
                    />
                </FormField>

                <div class="grid grid-cols-2 gap-3">
                    <FormField
                        for="type"
                        :label="t('accounts.type_label')"
                        :error="form.errors.type"
                    >
                        <Select v-model="form.type" required>
                            <SelectTrigger
                                id="type"
                                class="w-full"
                                :aria-invalid="
                                    form.errors.type ? true : undefined
                                "
                            >
                                <SelectValue
                                    :placeholder="
                                        t('accounts.type_placeholder')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="type in types"
                                    :key="type"
                                    :value="type"
                                >
                                    {{ t(`accounts.${type}`) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField
                        for="currency_id"
                        :label="t('accounts.currency_label')"
                        :error="form.errors.currency_id"
                    >
                        <Select v-model="form.currency_id" required>
                            <SelectTrigger
                                id="currency_id"
                                class="w-full"
                                :aria-invalid="
                                    form.errors.currency_id ? true : undefined
                                "
                            >
                                <SelectValue
                                    :placeholder="t('accounts.choose_currency')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="currency in currencies"
                                    :key="currency.id"
                                    :value="String(currency.id)"
                                >
                                    {{ currency.code }}
                                    {{ currencyName(currency) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                </div>

                <FormField
                    v-if="!isEditing"
                    for="initial_balance"
                    :label="t('accounts.initial_balance_label')"
                    :error="form.errors.initial_balance"
                >
                    <Input
                        id="initial_balance"
                        v-model="form.initial_balance"
                        type="number"
                        inputmode="decimal"
                        step="any"
                        min="0"
                        placeholder="0.00"
                        dir="ltr"
                        class="rtl:text-right"
                        :aria-invalid="
                            form.errors.initial_balance ? true : undefined
                        "
                    />
                </FormField>

                <div
                    v-if="switches.length"
                    class="divide-y divide-border rounded-tile bg-muted px-1.5"
                >
                    <div
                        v-for="{ key, label } in switches"
                        :key="key"
                        class="flex min-h-11 items-center justify-between gap-3 px-2.5"
                    >
                        <Label :for="key" class="flex-1 py-3 font-normal">
                            {{ label }}
                        </Label>
                        <Switch :id="key" v-model="form[key]" />
                    </div>
                </div>

                <PasscodeInput
                    v-if="isEditing && hasPasscode"
                    v-model="form.passcode"
                    :label="t('passcode.edit_passcode_label')"
                    :hint="t('passcode.needed_to_save')"
                    :error="error"
                />
                <p
                    v-else-if="isEditing"
                    class="text-[0.8125rem] text-muted-foreground"
                >
                    {{ t('passcode.setup_required') }}
                    <Link
                        :href="passcodeSettings().url"
                        class="font-medium text-primary underline-offset-4 hover:underline"
                    >
                        {{ t('passcode.settings_link') }}
                    </Link>
                </p>

                <div class="flex gap-2 pt-1">
                    <Button
                        :loading="deleting"
                        v-if="isEditing"
                        type="button"
                        variant="outline"
                        class="text-destructive hover:text-destructive"
                        :disabled="
                            form.processing ||
                            deleting ||
                            (hasPasscode && form.passcode.length < needed)
                        "
                        @click="confirming = true"
                    >
                        <Trash2 aria-hidden="true" />
                        {{ t('common.delete') }}
                    </Button>
                    <Button
                        :loading="form.processing"
                        :done="ticked"
                        type="submit"
                        class="flex-1"
                        :disabled="form.processing || deleting"
                        data-test="save-account"
                    >
                        {{
                            isEditing
                                ? t('common.save_changes')
                                : t('accounts.create_account')
                        }}
                    </Button>
                </div>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        v-model:open="confirming"
        :title="t('accounts.delete_title')"
        :message="
            t('accounts.confirm_delete_with_name', {
                name: account?.name ?? '',
            })
        "
        @confirm="destroy"
    />
</template>
