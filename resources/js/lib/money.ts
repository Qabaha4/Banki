/** Shown where the server withheld a figure (locked or hidden account). */
export const WITHHELD = '••••';

/*
 * Figures and currency signs are written the same way in both languages, and
 * kept left to right inside Arabic text. Arabic's own currency formats mix
 * directions and come out scrambled ("$-10.25 US").
 */
const isolate = (text: string, locale: string): string =>
    locale.startsWith('ar') ? `\u2066${text}\u2069` : text;

/** Money coming in gets "+", money going out "−"; null leaves the sign alone. */
export type Direction = 'in' | 'out' | null;

/** How many decimals a currency is written with: 3 for dinars, 0 for yen. */
export function currencyDecimals(code: string | undefined): number {
    try {
        return (
            new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: code,
            }).resolvedOptions().maximumFractionDigits ?? 2
        );
    } catch {
        return 2;
    }
}

/**
 * One way to write money everywhere: each currency's own number of decimals
 * (three for dinars, none for yen) with the sign where the language puts it.
 */
export function formatMoney(
    amount: number | string | null | undefined,
    code: string,
    locale: string,
    direction: Direction = null,
): string {
    if (amount === null || amount === undefined || amount === '') {
        return WITHHELD;
    }

    let value = Number(amount);

    if (direction) {
        value = direction === 'out' ? -Math.abs(value) : Math.abs(value);
    }

    // Avoids "-0.00".
    value = value || 0;

    try {
        const formatted = new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: code,
            signDisplay: direction ? 'exceptZero' : 'auto',
        }).format(value);

        return isolate(formatted, locale);
    } catch {
        // A code the browser rejects, such as one added by hand in the admin.
        return isolate(`${value.toFixed(2)} ${code}`, locale);
    }
}
