<script setup lang="ts">
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import AuthField from '@/components/auth/AuthField.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Form } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();

const focusPassword = (): void =>
    document.getElementById('delete-password')?.focus();
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <Form
                v-slot="{ errors, processing }"
                v-bind="ProfileController.destroy.form()"
                reset-on-success
                :options="{ preserveScroll: true }"
                class="grid gap-5"
                @error="focusPassword"
            >
                <div class="pe-8">
                    <DialogTitle class="text-lg leading-snug font-semibold">
                        {{ t('delete_account.confirm_title') }}
                    </DialogTitle>
                    <DialogDescription class="mt-1 text-sm">
                        {{ t('delete_account.confirm_description') }}
                    </DialogDescription>
                </div>
                <AuthField
                    id="delete-password"
                    name="password"
                    type="password"
                    :label="t('delete_account.password_label')"
                    :error="errors.password"
                    autocomplete="current-password"
                    required
                />
                <div class="grid grid-cols-2 gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">
                            {{ t('delete_account.cancel') }}
                        </Button>
                    </DialogClose>
                    <Button
                        :loading="processing"
                        type="submit"
                        variant="destructive"
                        :disabled="processing"
                        data-test="confirm-delete-user-button"
                    >
                        {{ t('delete_account.confirm_delete') }}
                    </Button>
                </div>
            </Form>
        </DialogContent>
    </Dialog>
</template>
