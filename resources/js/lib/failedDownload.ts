import { addToast } from '@/composables/useToast';
import i18n from '@/i18n';
import { usePage } from '@inertiajs/vue3';

/**
 * Asks the server the way every visit does: it answers 409 when the page was
 * loaded from an older version of the app.
 */
async function isOutdated(): Promise<boolean> {
    try {
        const { status } = await fetch(window.location.href, {
            headers: {
                'X-Inertia': 'true',
                'X-Inertia-Version': String(usePage().version ?? ''),
            },
        });

        return status === 409;
    } catch {
        return false;
    }
}

/**
 * Part of the app did not arrive. After an update its old files are gone, and
 * trying again cannot help: only loading the page anew does. That is left to
 * the person, who may have a form half filled in.
 */
export async function explainFailedDownload(message: string): Promise<void> {
    if (!(await isOutdated())) {
        addToast('error', message);

        return;
    }

    addToast('error', i18n.global.t('common.new_version'), {
        label: i18n.global.t('common.reload'),
        run: () => window.location.reload(),
    });
}
