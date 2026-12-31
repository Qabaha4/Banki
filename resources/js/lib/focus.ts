/**
 * For `open-auto-focus` on a window: starts on the window itself, or on the
 * given field, instead of the first button in it.
 */
export const focusOnOpen = (event: Event, field?: string): void => {
    event.preventDefault();

    const opened = event.target as HTMLElement | null;

    ((field && opened?.querySelector<HTMLElement>(field)) || opened)?.focus();
};

/** Takes the reader to the first field the server refused. */
export const focusFirstError = (): void => {
    document
        .querySelector<HTMLElement>('[role="dialog"] [aria-invalid="true"]')
        ?.focus();
};
