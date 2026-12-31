import { useFormatting } from '@/composables/useFormatting';
import { computed, toValue, type MaybeRefOrGetter } from 'vue';
import { useI18n } from 'vue-i18n';

export interface DayGroup<Item> {
    key: string;
    label: string;
    items: Item[];
}

/** Splits a list that is already in date order into days, as the reader's clock has them. */
export function useDayGroups<Item>(
    items: MaybeRefOrGetter<Item[]>,
    dateOf: (item: Item) => string,
) {
    const { t } = useI18n();
    const { currentLocale } = useFormatting();

    const label = (date: Date): string => {
        const today = new Date();
        const yesterday = new Date();
        yesterday.setDate(today.getDate() - 1);

        if (date.toDateString() === today.toDateString()) {
            return t('common.today');
        }

        if (date.toDateString() === yesterday.toDateString()) {
            return t('common.yesterday');
        }

        return date.toLocaleDateString(currentLocale.value, {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year:
                date.getFullYear() === today.getFullYear()
                    ? undefined
                    : 'numeric',
        });
    };

    return computed<DayGroup<Item>[]>(() => {
        const groups: DayGroup<Item>[] = [];

        for (const item of toValue(items)) {
            const date = new Date(dateOf(item));
            const key = date.toDateString();

            if (groups.at(-1)?.key !== key) {
                groups.push({ key, label: label(date), items: [] });
            }

            groups.at(-1)!.items.push(item);
        }

        return groups;
    });
}
