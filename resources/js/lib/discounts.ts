/**
 * How long the discount price stays, with the Arabic form that fits the number.
 */
export function discountMonths(months: number): string {
    if (months === 1) {
        return 'لأول شهر';
    }

    if (months === 2) {
        return 'لأول شهرين';
    }

    return `لأول ${months} ${months <= 10 ? 'شهور' : 'شهر'}`;
}
