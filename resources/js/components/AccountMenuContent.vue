<script setup lang="ts">
/** What can be done with an account besides recording money. */
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { report } from '@/routes/accounts';
import type { Account } from '@/types/ledger';
import { Link } from '@inertiajs/vue3';
import { Archive, FileText, Pencil } from '@lucide/vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    account: Account;
    /** The button it opens from. */
    anchor?: HTMLElement;
}>();

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{ edit: []; deactivate: [] }>();

const { t } = useI18n();

let chosen: (() => void) | null = null;

/**
 * A window opens once the menu is gone and its button has the focus back, so
 * that the focus returns there when the window closes.
 */
const returnToButton = (event: Event): void => {
    event.preventDefault();
    props.anchor?.focus();

    if (chosen) {
        setTimeout(chosen);
        chosen = null;
    }
};
</script>

<template>
    <DropdownMenu v-model:open="open">
        <DropdownMenuContent
            align="end"
            class="min-w-48"
            :reference="anchor"
            :aria-label="t('accounts.options')"
            @close-auto-focus="returnToButton"
        >
            <DropdownMenuItem as-child>
                <Link
                    :href="report(account.id).url"
                    class="cursor-pointer"
                    data-test="account-report"
                >
                    <FileText aria-hidden="true" />
                    {{ t('app.report') }}
                </Link>
            </DropdownMenuItem>
            <DropdownMenuItem
                class="cursor-pointer"
                data-test="edit-account"
                @select="chosen = () => emit('edit')"
            >
                <Pencil aria-hidden="true" />
                {{ t('common.edit') }}
            </DropdownMenuItem>
            <template v-if="account.is_active">
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    class="cursor-pointer"
                    data-test="make-inactive"
                    @select="chosen = () => emit('deactivate')"
                >
                    <Archive aria-hidden="true" />
                    {{ t('accounts.make_inactive') }}
                </DropdownMenuItem>
            </template>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
