<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Fold from '@/components/Fold.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { useFormatting } from '@/composables/useFormatting';
import { addToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { destroy, index, update } from '@/routes/ai';
import type { BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { Check, ChevronDown, Copy, Unplug } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

interface Connection {
    id: number;
    name: string;
    permissions: string[];
    timezone: string;
    connected_at: string;
    last_used_at: string | null;
    live: boolean;
}

const props = defineProps<{
    address: string;
    /** What the admin lets this user hand out. */
    allowed: string[];
    timezones: string[];
    connections: Connection[];
}>();

const { t } = useI18n();
const { formatDate } = useFormatting();
const { copy, copied } = useClipboard({ legacy: true });

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('ai.title'), href: index().url },
];

const saving = ref(false);

// Every app starts closed, and stays as it was left while its settings save.
const opened = ref(new Set<number>());

const toggle = (connection: Connection): void => {
    if (!opened.value.delete(connection.id)) {
        opened.value.add(connection.id);
    }
};

const save = (
    connection: Connection,
    data: { permissions?: string[]; timezone?: string },
): void => {
    saving.value = true;
    router.patch(update(connection.id).url, data, {
        preserveScroll: true,
        onError: () => addToast('error', t('ai.save_failed')),
        onFinish: () => (saving.value = false),
    });
};

const allow = (connection: Connection, name: string, on: boolean): void =>
    save(connection, {
        permissions: on
            ? [...connection.permissions, name]
            : connection.permissions.filter((other) => other !== name),
    });

// A browser can report an older name that the list does not have.
const zonesFor = (connection: Connection): string[] =>
    props.timezones.includes(connection.timezone)
        ? props.timezones
        : [connection.timezone, ...props.timezones];

const leaving = ref<Connection | null>(null);
const asking = ref(false);
const disconnecting = ref(false);

const ask = (connection: Connection): void => {
    leaving.value = connection;
    asking.value = true;
};

const disconnect = (): void => {
    if (!leaving.value) {
        return;
    }

    disconnecting.value = true;
    router.delete(destroy(leaving.value.id).url, {
        preserveScroll: true,
        onSuccess: () => (asking.value = false),
        onFinish: () => (disconnecting.value = false),
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <section class="space-y-5">
                <HeadingSmall
                    :title="t('ai.title')"
                    :description="t('ai.description')"
                />

                <p
                    v-if="!allowed.length"
                    class="rounded-tile bg-muted p-4 text-sm"
                    data-test="ai-off"
                >
                    {{ t('ai.off') }}
                </p>

                <div v-else class="grid gap-1.5">
                    <Label for="ai-address">{{ t('ai.address') }}</Label>
                    <div class="flex gap-2">
                        <Input
                            id="ai-address"
                            :model-value="address"
                            readonly
                            dir="ltr"
                            class="flex-1"
                            @focus="
                                ($event.target as HTMLInputElement).select()
                            "
                        />
                        <Button
                            variant="outline"
                            :aria-label="t('ai.copy')"
                            @click="copy(address)"
                        >
                            <component
                                :is="copied ? Check : Copy"
                                aria-hidden="true"
                            />
                            <span class="max-sm:sr-only" role="status">
                                {{ copied ? t('common.copied') : t('ai.copy') }}
                            </span>
                        </Button>
                    </div>
                    <p class="text-[0.8125rem] text-muted-foreground">
                        {{ t('ai.how') }}
                    </p>
                </div>

                <ul
                    v-if="allowed.length"
                    class="grid list-disc gap-1.5 ps-4 text-sm leading-relaxed text-muted-foreground"
                >
                    <li>{{ t('ai.names_shared') }}</li>
                    <li>{{ t('ai.private_note') }}</li>
                    <li>{{ t('ai.sent_note') }}</li>
                </ul>
            </section>

            <section
                v-if="allowed.length || connections.length"
                class="space-y-4"
            >
                <HeadingSmall :title="t('ai.connected')" />

                <p
                    v-if="!connections.length"
                    class="text-sm text-muted-foreground"
                >
                    {{ t('ai.none') }}
                </p>

                <article
                    v-for="connection in connections"
                    :key="connection.id"
                    class="rounded-tile bg-muted"
                    data-test="ai-connection"
                >
                    <h4>
                        <button
                            type="button"
                            class="press-wide flex w-full cursor-pointer items-center justify-between gap-3 rounded-tile p-4 text-start focus-visible:-outline-offset-2"
                            :aria-expanded="opened.has(connection.id)"
                            :aria-controls="
                                opened.has(connection.id)
                                    ? `ai-app-${connection.id}`
                                    : undefined
                            "
                            data-test="ai-connection-toggle"
                            @click="toggle(connection)"
                        >
                            <span class="min-w-0">
                                <span
                                    class="block text-base font-semibold break-words"
                                >
                                    <bdi>{{ connection.name }}</bdi>
                                </span>
                                <span
                                    class="block text-[0.8125rem] text-muted-foreground"
                                >
                                    {{
                                        !connection.live
                                            ? t('ai.expired')
                                            : connection.last_used_at
                                              ? t('ai.last_used', {
                                                    date: formatDate(
                                                        connection.last_used_at,
                                                    ),
                                                })
                                              : t('ai.never_used')
                                    }}
                                </span>
                            </span>
                            <ChevronDown
                                class="size-5 shrink-0 text-muted-foreground transition-transform duration-200"
                                :class="{
                                    'rotate-180': opened.has(connection.id),
                                }"
                                aria-hidden="true"
                            />
                        </button>
                    </h4>

                    <Fold>
                        <div
                            v-if="opened.has(connection.id)"
                            :id="`ai-app-${connection.id}`"
                            class="px-4 pb-4"
                        >
                            <fieldset
                                v-if="allowed.length"
                                :aria-label="
                                    t('ai.may', { name: connection.name })
                                "
                            >
                                <div
                                    v-for="name in allowed"
                                    :key="name"
                                    class="flex min-h-11 items-center justify-between gap-4 border-t border-border py-2"
                                >
                                    <Label
                                        :for="`${connection.id}-${name}`"
                                        class="leading-normal font-normal"
                                    >
                                        {{ t(`ai.permissions.${name}`) }}
                                    </Label>
                                    <Switch
                                        :id="`${connection.id}-${name}`"
                                        :model-value="
                                            connection.permissions.includes(
                                                name,
                                            )
                                        "
                                        :disabled="saving"
                                        @update:model-value="
                                            allow(connection, name, $event)
                                        "
                                    />
                                </div>
                            </fieldset>

                            <div
                                class="grid gap-1.5 border-t border-border pt-3"
                            >
                                <Label :for="`${connection.id}-timezone`">
                                    {{ t('ai.timezone') }}
                                </Label>
                                <!-- The list is long, and phones show their own well. -->
                                <select
                                    :id="`${connection.id}-timezone`"
                                    dir="ltr"
                                    class="h-9 w-full rounded-lg border border-input bg-card px-3 text-base outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/20 disabled:opacity-50 pointer-coarse:h-10 md:pointer-fine:text-sm"
                                    :value="connection.timezone"
                                    :disabled="saving"
                                    @change="
                                        save(connection, {
                                            timezone: (
                                                $event.target as HTMLSelectElement
                                            ).value,
                                        })
                                    "
                                >
                                    <option
                                        v-for="zone in zonesFor(connection)"
                                        :key="zone"
                                        :value="zone"
                                    >
                                        {{ zone.replace(/_/g, ' ') }}
                                    </option>
                                </select>
                                <p
                                    class="text-[0.8125rem] text-muted-foreground"
                                >
                                    {{
                                        t('ai.timezone_hint', {
                                            name: connection.name,
                                        })
                                    }}
                                </p>
                            </div>

                            <Button
                                variant="outline"
                                size="sm"
                                class="mt-4 text-destructive hover:text-destructive"
                                @click="ask(connection)"
                            >
                                <Unplug aria-hidden="true" />
                                {{ t('ai.disconnect') }}
                            </Button>
                        </div>
                    </Fold>
                </article>
            </section>
        </SettingsLayout>

        <ConfirmDialog
            v-model:open="asking"
            :icon="Unplug"
            :title="t('ai.ask_disconnect', { name: leaving?.name ?? '' })"
            :message="t('ai.disconnect_hint')"
            :confirm-text="t('ai.disconnect')"
            :loading="disconnecting"
            @confirm="disconnect"
        />
    </AppLayout>
</template>
