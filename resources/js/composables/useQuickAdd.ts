import i18n from '@/i18n';
import { explainFailedDownload } from '@/lib/failedDownload';
import { index as accountsIndex } from '@/routes/accounts';
import { accounts as accountsForAdding } from '@/routes/transactions';
import type { Account } from '@/types/ledger';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

export type AccountChoice = Pick<Account, 'id' | 'name' | 'currency'>;

// Shared by the page that asks and the form in the layout.
const isOpen = ref(false);
/** Being opened, until the form is there. */
const loading = ref(false);
const accounts = ref<AccountChoice[]>([]);

/** Adding a transaction to whichever account. The form itself is in QuickAdd.vue. */
export function useQuickAdd() {
    const add = async (): Promise<void> => {
        if (loading.value) {
            return;
        }

        loading.value = true;

        try {
            // The form's code is downloaded alongside, the first time.
            const [response] = await Promise.all([
                fetch(accountsForAdding().url, {
                    headers: { Accept: 'application/json' },
                }),
                import('@/components/TransactionModal.vue'),
            ]);

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            accounts.value = await response.json();

            if (accounts.value.length === 0) {
                router.visit(accountsIndex().url);
            } else {
                isOpen.value = true;
            }
        } catch {
            await explainFailedDownload(i18n.global.t('nav.add_failed'));
        } finally {
            loading.value = false;
        }
    };

    return { isOpen, loading, accounts, add };
}
