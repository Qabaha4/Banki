const two = (value: number): string => String(value).padStart(2, '0');

/** yyyy-MM-dd on the reader's own calendar. */
export const dayOf = (date: Date): string =>
    `${String(date.getFullYear()).padStart(4, '0')}-${two(date.getMonth() + 1)}-${two(date.getDate())}`;

/** HH:mm on the reader's own clock. */
export const timeOf = (date: Date): string =>
    `${two(date.getHours())}:${two(date.getMinutes())}`;

/** The moment a day and a time on the reader's clock stand for, if they are real. */
export const momentOf = (day: string, time: string): Date | undefined => {
    const date = new Date(`${day}T${time || '12:00'}`);

    return Number.isNaN(date.getTime()) ? undefined : date;
};
