/** Pages that open with a colour field: the dashboard and a single account. */
export const hasField = (path: string): boolean =>
    /^\/(dashboard|accounts\/[^/]+)$/.test(path);
