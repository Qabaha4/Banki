import { destroy as destroyRoute } from '@/routes/transactions';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

/** Deletes a transaction. The message that follows offers to undo it. */
export function useDeleteTransaction() {
    const deleting = ref(false);

    const destroy = (id: string, done: () => void): void => {
        if (deleting.value) {
            return;
        }

        deleting.value = true;

        router.delete(destroyRoute(id).url, {
            preserveScroll: true,
            onSuccess: done,
            onFinish: () => (deleting.value = false),
        });
    };

    return { deleting, destroy };
}
