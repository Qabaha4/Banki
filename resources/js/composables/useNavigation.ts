import { dashboard } from '@/routes';
import { index as accountsIndex } from '@/routes/accounts';
import { index as activityIndex } from '@/routes/activity';
import { index as reportIndex } from '@/routes/report';
import { index as transactionsIndex } from '@/routes/transactions';
import type { NavItem } from '@/types';
import { usePage } from '@inertiajs/vue3';
import {
    FileText,
    Folder,
    Globe,
    History,
    LayoutGrid,
    Receipt,
    Shield,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

/** The app's places, shared by the sidebar and the phone menu. */
export function useNavigation() {
    const { t } = useI18n();
    const page = usePage();

    const primary = computed<NavItem[]>(() => [
        {
            title: t('app.dashboard'),
            href: dashboard().url,
            icon: LayoutGrid,
        },
        {
            title: t('app.accounts'),
            href: accountsIndex().url,
            icon: Wallet,
        },
        {
            title: t('app.transactions'),
            href: transactionsIndex().url,
            icon: Receipt,
        },
    ]);

    const secondary = computed<NavItem[]>(() => {
        const items: NavItem[] = [
            {
                title: t('app.report'),
                href: reportIndex().url,
                icon: FileText,
                hue: 'hue-violet',
            },
            {
                title: t('app.activity'),
                href: activityIndex().url,
                icon: History,
                hue: 'hue-blue',
            },
        ];

        if (
            (page.props.auth as { user?: { role?: string } }).user?.role ===
            'admin'
        ) {
            items.push({
                title: t('app.admin'),
                href: '/admin',
                icon: Shield,
                hue: 'hue-amber',
                external: true,
            });
        }

        return items;
    });

    const links = computed<NavItem[]>(() => [
        {
            title: t('app.github_repo'),
            href: 'https://github.com/Qabaha4/MoneyAccounts',
            icon: Folder,
        },
        {
            title: t('app.developer'),
            href: 'https://qabaha.net/',
            icon: Globe,
        },
    ]);

    return { primary, secondary, links };
}
