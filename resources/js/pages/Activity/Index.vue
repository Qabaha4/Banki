<script setup lang="ts">
import MotionList from '@/components/MotionList.vue';
import EmptyState from '@/components/EmptyState.vue';
import ListPagination from '@/components/ListPagination.vue';
import ListToolbar from '@/components/ListToolbar.vue';
import SlidingHighlight from '@/components/SlidingHighlight.vue';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Label } from '@/components/ui/label';
import { useDayGroups } from '@/composables/useDayGroups';
import { useFormatting } from '@/composables/useFormatting';
import { useListFilters } from '@/composables/useListFilters';
import { activityLook } from '@/lib/activity';
import { onDemand } from '@/lib/onDemand';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { index as activityIndex } from '@/routes/activity';
import type { BreadcrumbItem } from '@/types';
import type { ActivityEntry, Paginated, Transaction } from '@/types/ledger';
import { ActivityIcon, SearchX, Sparkles } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const ActivityDetailModal = onDemand(
    () => import('@/components/ActivityDetailModal.vue'),
);
const TransactionDetailModal = onDemand(
    () => import('@/components/TransactionDetailModal.vue'),
    'isOpen',
);

const ACCOUNT = 'App\\Models\\Account';
const TRANSACTION = 'App\\Models\\Transaction';

const props = defineProps<{
    activities: Paginated<ActivityEntry>;
    filters?: Record<string, string>;
}>();

const { t, te } = useI18n();
const { formatDate, formatTime } = useFormatting();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('dashboard.title'), href: dashboard().url },
    { title: t('activity.title'), href: activityIndex().url },
];

const { values, applied, loading, visit, remove, discard } = useListFilters(
    activityIndex().url,
    {
        source: 'all',
        search: '',
        subject_type: 'all',
        action: 'all',
        date_from: '',
        date_to: '',
    },
    () => props.filters,
    ['activities'],
);

// Everything, or only what AI apps changed.
const sources = [
    { value: 'all', label: t('activity.source_all') },
    { value: 'ai', label: t('activity.source_ai') },
];

const showSource = (source: string): void => {
    if (values.source === source) {
        return;
    }

    // Choices left unapplied in the filter panel do not come along.
    discard();
    values.source = source;
    visit();
};

// Clearing the filters stays on the tab.
const clearFilters = (): void =>
    remove('search', 'subject_type', 'action', 'date_from', 'date_to');

const subjects = [
    { value: 'all', label: t('activity.all_types') },
    { value: ACCOUNT, label: t('activity.account') },
    { value: TRANSACTION, label: t('activity.transaction') },
    { value: 'passcode', label: t('activity.passcode') },
];

const actions = [
    { value: 'all', label: t('activity.all_actions') },
    ...['created', 'updated', 'deleted', 'restored', 'passcode_failed'].map(
        (action) => ({
            value: action,
            label: t(`activity.${action}`),
        }),
    ),
];

// Read as a plain day, so it does not slip by one west of London.
const day = (value: string): string => formatDate(`${value}T12:00:00`);

const chips = computed(() => {
    const { subject_type, action, date_from, date_to } = applied.value;
    const list: { label: string; keys: string[] }[] = [];

    if (subject_type !== 'all') {
        list.push({
            label:
                subjects.find(({ value }) => value === subject_type)?.label ??
                subject_type,
            keys: ['subject_type'],
        });
    }

    if (action !== 'all') {
        list.push({
            label: te(`activity.${action}`) ? t(`activity.${action}`) : action,
            keys: ['action'],
        });
    }

    if (date_from || date_to) {
        list.push({
            label:
                date_from && date_to
                    ? t('common.period', {
                          from: day(date_from),
                          to: day(date_to),
                      })
                    : date_from
                      ? t('common.period_from', { from: day(date_from) })
                      : t('common.period_to', { to: day(date_to) }),
            keys: ['date_from', 'date_to'],
        });
    }

    return list;
});

const isFiltered = computed(
    () => chips.value.length > 0 || applied.value.search !== '',
);

const days = useDayGroups(
    () => props.activities.data,
    (entry) => entry.created_at,
);

const selected = ref<ActivityEntry | null>(null);
const detailOpen = ref(false);
const transactionOpen = ref(false);

const open = (entry: ActivityEntry): void => {
    selected.value = entry;
    detailOpen.value = true;
};

const transaction = computed(() =>
    selected.value?.subject_type === TRANSACTION
        ? ((selected.value.subject as unknown as Transaction | null) ?? null)
        : null,
);

const openTransaction = (): void => {
    detailOpen.value = false;
    void nextTick(() => (transactionOpen.value = true));
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto w-full max-w-5xl px-5 pt-2 md:px-7">
            <div class="space-y-4">
                <div
                    class="relative isolate grid grid-cols-2 gap-1 rounded-full bg-muted p-1 sm:max-w-sm"
                    role="group"
                    :aria-label="t('activity.source_label')"
                >
                    <SlidingHighlight
                        class="rounded-full bg-card shadow-soft"
                        :current="values.source"
                    />
                    <button
                        v-for="source in sources"
                        :key="source.value"
                        type="button"
                        class="press flex min-h-9 cursor-pointer items-center justify-center gap-1.5 rounded-full px-2 text-sm font-medium pointer-coarse:min-h-10"
                        :class="
                            values.source === source.value
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        :aria-pressed="values.source === source.value"
                        :data-current="values.source === source.value"
                        :data-test="`activity-source-${source.value}`"
                        @click="showSource(source.value)"
                    >
                        <Sparkles
                            v-if="source.value === 'ai'"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        {{ source.label }}
                    </button>
                </div>

                <ListToolbar
                    v-model:search="values.search"
                    :placeholder="t('activity.search_placeholder')"
                    :chips="chips"
                    :loading="loading"
                    @apply="visit()"
                    @discard="discard"
                    @reset="clearFilters"
                    @remove="remove(...$event)"
                >
                    <template #filters="{ FilterSelect }">
                        <component
                            :is="FilterSelect"
                            v-model="values.subject_type"
                            :label="t('activity.type_label')"
                            :options="subjects"
                        />
                        <component
                            :is="FilterSelect"
                            v-model="values.action"
                            :label="t('activity.action_label')"
                            :options="actions"
                        />
                        <div
                            class="grid grid-cols-2 gap-3 max-[349px]:grid-cols-1"
                        >
                            <div class="grid min-w-0 grid-cols-1 gap-1.5">
                                <Label>{{ t('activity.date_from') }}</Label>
                                <DatePicker
                                    :label="t('activity.date_from')"
                                    v-model="values.date_from"
                                    :placeholder="t('common.any_date')"
                                />
                            </div>
                            <div class="grid min-w-0 grid-cols-1 gap-1.5">
                                <Label>{{ t('activity.date_to') }}</Label>
                                <DatePicker
                                    :label="t('activity.date_to')"
                                    v-model="values.date_to"
                                    :placeholder="t('common.any_date')"
                                />
                            </div>
                        </div>
                    </template>
                </ListToolbar>

                <MotionList
                    v-if="activities.data.length"
                    :keys="days.map(({ key }) => key)"
                    appear
                    class="-mx-2.5 transition-opacity duration-200"
                    :class="{ 'opacity-60': loading }"
                >
                    <section
                        v-for="group in days"
                        :key="group.key"
                        class="not-first:pt-2"
                    >
                        <h3
                            class="px-2.5 pt-2 pb-1 text-sm font-medium text-muted-foreground"
                        >
                            {{ group.label }}
                        </h3>
                        <div>
                            <button
                                v-for="entry in group.items"
                                :key="entry.id"
                                type="button"
                                class="press-wide flex min-h-14 w-full cursor-pointer items-center gap-3.5 rounded-xl px-2.5 py-2 text-start hover:bg-muted focus-visible:-outline-offset-2"
                                @click="open(entry)"
                            >
                                <span
                                    class="flex size-9 shrink-0 items-center justify-center rounded-full bg-tint text-ink"
                                    :class="activityLook(entry.action).hue"
                                >
                                    <component
                                        :is="activityLook(entry.action).icon"
                                        class="size-4.5"
                                        aria-hidden="true"
                                    />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="line-clamp-2 text-base font-medium"
                                    >
                                        {{ entry.description }}
                                    </span>
                                    <span
                                        v-if="entry.metadata?.account_name"
                                        dir="auto"
                                        class="block truncate text-left text-[0.8125rem] text-muted-foreground rtl:text-right"
                                    >
                                        {{ entry.metadata.account_name }}
                                    </span>
                                    <span
                                        v-if="entry.metadata?.via"
                                        class="flex items-center gap-1 text-[0.8125rem] text-muted-foreground"
                                        data-test="activity-via"
                                    >
                                        <Sparkles
                                            class="size-3.5 shrink-0"
                                            aria-hidden="true"
                                        />
                                        <span class="truncate">{{
                                            t('activity.via', {
                                                name: entry.metadata.via,
                                            })
                                        }}</span>
                                    </span>
                                </span>
                                <span
                                    class="shrink-0 text-[0.8125rem] text-muted-foreground"
                                >
                                    {{ formatTime(entry.created_at) }}
                                </span>
                            </button>
                        </div>
                    </section>
                </MotionList>
                <EmptyState
                    v-else-if="isFiltered"
                    :icon="SearchX"
                    :title="t('activity.no_matching')"
                    :description="t('activity.no_matching_description')"
                >
                    <Button variant="outline" @click="clearFilters">
                        {{ t('common.clear_all') }}
                    </Button>
                </EmptyState>
                <EmptyState
                    v-else-if="applied.source === 'ai'"
                    :icon="Sparkles"
                    :title="t('activity.no_ai_activity')"
                    :description="t('activity.ai_empty_description')"
                />
                <EmptyState
                    v-else
                    :icon="ActivityIcon"
                    :title="t('activity.no_activity')"
                    :description="t('activity.empty_description')"
                />

                <ListPagination
                    :current="activities.current_page"
                    :last="activities.last_page"
                    @go="visit"
                />
            </div>
        </div>

        <ActivityDetailModal
            v-model:open="detailOpen"
            :entry="selected"
            @transaction="openTransaction"
        />

        <TransactionDetailModal
            v-model:is-open="transactionOpen"
            :transaction="transaction"
        />
    </AppLayout>
</template>
