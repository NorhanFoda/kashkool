/**
 * Pounds as the cashier reads them: whole amounts without decimals, otherwise two.
 */
export function formatMoney(pounds: number): string {
    const text = Number.isInteger(pounds) ? String(pounds) : pounds.toFixed(2);

    return `${text} جنيه`;
}
