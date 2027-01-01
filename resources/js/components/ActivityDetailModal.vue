<script setup lang="ts">
/** One entry of the history: what changed, and the way back. */
import ConfirmDialog from '@/components/ConfirmDialog.vue';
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
import { activityLook } from '@/lib/activity';
import { focusOnOpen } from '@/lib/focus';
import { show as showAccount } from '@/routes/accounts';
import { restore as restoreEdit } from '@/routes/activity';
import { restore as restoreTransaction } from '@/routes/transactions';
import type { ActivityEntry } from '@/types/ledger';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, RotateCcw, Sparkles } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{ entry: ActivityEntry | null }>();

defineEmits<{ transaction: [] }>();

const open = defineModel<boolean>('open', { required: true });

const { locale, t, te } = useI18n();
const {
    currentLocale,
    formatCurrency,
    formatDate,
    formatDateFull,
    formatTime,
} = useFormatting();

const isAccount = computed(
    () => props.entry?.subject_type === 'App\\Models\\Account',
);

const accountUrl = computed(() =>
    isAccount.value && props.entry?.subject
        ? showAccount(props.entry.subject_id!).url
        : null,
);

const seeable = computed(() => !isAccount.value && !!props.entry?.subject);

const look = computed(() => props.entry && activityLook(props.entry.action));

const together = (date: string, time: string): string =>
    [date, time].join(locale.value === 'ar' ? '، ' : ', ');

const when = computed(() =>
    props.entry
        ? together(
              formatDateFull(props.entry.created_at),
              formatTime(props.entry.created_at),
          )
        : '',
);

/** A recorded value, written the way the rest of the app writes it. */
const written = (field: string, value: unknown): string => {
    if (value === null || value === undefined || value === '') {
        return t('activity.empty_value');
    }

    if (['amount', 'initial_balance'].includes(field)) {
        return props.entry?.currency
            ? formatCurrency(String(value), props.entry.currency)
            : String(value);
    }

    if (['converted_amount', 'exchange_rate'].includes(field)) {
        return Number(value).toLocaleString(currentLocale.value, {
            minimumFractionDigits: field === 'converted_amount' ? 2 : 0,
            maximumFractionDigits: 6,
        });
    }

    if (field === 'transaction_date') {
        return together(formatDate(String(value)), formatTime(String(value)));
    }

    if (['is_active', 'is_locked', 'hide_balance'].includes(field)) {
        return t(Number(value) ? 'common.yes' : 'common.no');
    }

    if (field === 'type') {
        const key = `${isAccount.value ? 'accounts' : 'transactions'}.${String(value)}`;

        return te(key) ? t(key) : String(value);
    }

    return String(value);
};

const changes = computed(() =>
    Object.entries(props.entry?.metadata?.changes ?? {})
        .filter(([field]) => field !== 'updated_at')
        .map(([field, { from, to }]) => ({
            label: te(`activity.fields.${field}`)
                ? t(`activity.fields.${field}`)
                : field.replace(/_id$/, '').replace(/_/g, ' '),
            from: written(field, from),
            to: written(field, to),
        })),
);

const facts = computed(() => {
    const description = props.entry?.subject?.description;

    return [
        {
            label: t('activity.fields.account_id'),
            value: props.entry?.metadata?.account_name,
        },
        {
            label: t('activity.fields.description'),
            value: description ? String(description) : undefined,
        },
    ].filter(({ value }) => value);
});

const isBack = computed(() => props.entry?.restorable === 'done');

const canRestore = computed(() =>
    ['ready', 'undo'].includes(props.entry?.restorable ?? ''),
);

const page = usePage();
const passcode = ref('');
const asking = ref(false);
const saving = ref(false);
const { needed } = usePasscodeLength();
const { error, wait, refuse, clear } = usePasscodeError();

// Changing an account takes the passcode, here as anywhere.
const needsPasscode = computed(
    () => isAccount.value && !!page.props.hasPasscode,
);

const incomplete = computed(
    () =>
        needsPasscode.value &&
        (passcode.value.length < needed.value || wait.value > 0),
);

const ask = (): void => {
    passcode.value = '';
    clear();
    asking.value = true;
};

const restore = (): void => {
    const { entry } = props;

    if (!entry || saving.value || incomplete.value) {
        return;
    }

    saving.value = true;
    clear();

    router.post(
        entry.restorable === 'undo'
            ? restoreTransaction(entry.subject_id!).url
            : restoreEdit(entry.id).url,
        needsPasscode.value ? { passcode: passcode.value } : {},
        {
            preserveScroll: true,
            onSuccess: () => {
                asking.value = false;
                open.value = false;
            },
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
        <DialogContent
            class="gap-0 sm:max-w-md"
            data-test="activity-details"
            @open-auto-focus="focusOnOpen($event)"
        >
            <template v-if="entry && look">
                <div class="flex items-start gap-3 pe-9">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-tint text-ink"
                        :class="look.hue"
                    >
                        <component
                            :is="look.icon"
                            class="size-5"
                            aria-hidden="true"
                        />
                    </span>
                    <div class="min-w-0">
                        <DialogTitle
                            class="text-lg leading-snug font-semibold text-pretty break-words"
                        >
                            {{ entry.description }}
                        </DialogTitle>
                        <DialogDescription class="mt-0.5 text-sm">
                            {{ when }}
                        </DialogDescription>
                        <p
                            v-if="entry.metadata?.via"
                            class="mt-1 flex items-center gap-1.5 text-sm text-muted-foreground"
                            data-test="activity-via"
                        >
                            <Sparkles class="size-3.5" aria-hidden="true" />
                            {{
                                t('activity.via', { name: entry.metadata.via })
                            }}
                        </p>
                    </div>
                </div>

                <!-- What it was on one side, what it became on the other. -->
                <table
                    v-if="changes.length"
                    class="mt-5 block rounded-tile bg-muted px-4 py-1 text-sm"
                    data-test="activity-changes"
                >
                    <caption class="sr-only">
                        {{
                            t('activity.changes')
                        }}
                    </caption>
                    <thead class="sr-only">
                        <tr>
                            <th>{{ t('activity.field') }}</th>
                            <th>{{ t('activity.before') }}</th>
                            <th>{{ t('activity.after') }}</th>
                        </tr>
                    </thead>
                    <tbody class="block divide-y divide-border">
                        <tr
                            v-for="change in changes"
                            :key="change.label"
                            class="grid grid-cols-[minmax(0,1fr)_1rem_minmax(0,1fr)] gap-x-2.5 py-3"
                        >
                            <th
                                scope="row"
                                class="col-span-3 mb-1 text-start text-[0.8125rem] font-normal text-muted-foreground first-letter:uppercase"
                            >
                                {{ change.label }}
                            </th>
                            <td
                                class="break-words text-muted-foreground"
                                :class="{
                                    'font-medium text-foreground': isBack,
                                }"
                            >
                                <bdi>{{ change.from }}</bdi>
                            </td>
                            <td aria-hidden="true">
                                <ArrowRight
                                    class="mt-0.5 size-4 text-ink"
                                    :class="look.hue"
                                />
                            </td>
                            <td
                                class="font-medium break-words"
                                :class="{
                                    'font-normal text-muted-foreground': isBack,
                                }"
                            >
                                <bdi>{{ change.to }}</bdi>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <dl
                    v-else-if="facts.length"
                    class="mt-5 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-2.5 rounded-tile bg-muted p-4 text-sm"
                >
                    <template v-for="fact in facts" :key="fact.label">
                        <dt class="text-muted-foreground">{{ fact.label }}</dt>
                        <dd class="text-end font-medium break-words">
                            <bdi>{{ fact.value }}</bdi>
                        </dd>
                    </template>
                </dl>

                <p
                    v-if="isBack"
                    class="mt-3 px-1 text-[0.8125rem] text-pretty text-muted-foreground"
                    data-test="restore-note"
                >
                    {{ t('activity.back_again') }}
                </p>

                <div
                    v-if="canRestore || seeable"
                    class="mt-5 flex flex-wrap gap-2"
                >
                    <Button
                        v-if="accountUrl"
                        :variant="canRestore ? 'outline' : 'secondary'"
                        class="flex-1"
                        as-child
                    >
                        <Link :href="accountUrl">
                            {{ t('activity.go_to_account') }}
                        </Link>
                    </Button>
                    <Button
                        v-else-if="seeable"
                        :variant="canRestore ? 'outline' : 'secondary'"
                        class="flex-1"
                        @click="$emit('transaction')"
                    >
                        {{ t('activity.view_transaction') }}
                    </Button>
                    <Button
                        v-if="canRestore"
                        class="flex-1"
                        data-test="restore"
                        @click="ask"
                    >
                        <RotateCcw aria-hidden="true" />
                        {{ t('activity.restore') }}
                    </Button>
                </div>

                <ConfirmDialog
                    v-model:open="asking"
                    type="info"
                    :icon="RotateCcw"
                    :title="
                        t(
                            entry.restorable === 'undo'
                                ? 'activity.ask_undelete'
                                : 'activity.ask_restore',
                        )
                    "
                    :message="
                        t(
                            entry.restorable === 'undo'
                                ? 'activity.undelete_hint'
                                : 'activity.restore_hint',
                        )
                    "
                    :confirm-text="t('activity.restore')"
                    :loading="saving"
                    :disabled="incomplete"
                    @confirm="restore"
                >
                    <form
                        v-if="needsPasscode"
                        class="mt-5"
                        @submit.prevent="restore"
                    >
                        <PasscodeInput
                            v-model="passcode"
                            :label="t('passcode.edit_passcode_label')"
                            :error="error"
                            :disabled="wait > 0"
                            autofocus
                            centered
                        />
                        <!-- For Enter: the button to see is outside the form. -->
                        <button type="submit" hidden />
                    </form>
                </ConfirmDialog>
            </template>
        </DialogContent>
    </Dialog>
</template>
