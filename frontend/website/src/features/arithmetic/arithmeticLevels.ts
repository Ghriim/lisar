/** What each level asks, in the person's words: the server draws by the same rules (EquationGenerator). */
const LEVEL_DESCRIPTIONS: Record<number, string> = {
    1: '+ et −, deux nombres jusqu’à 20',
    2: '+, − et ×, deux nombres jusqu’à 100, × dans les tables',
    3: 'Les quatre opérations, trois nombres jusqu’à 100',
    4: 'Les quatre opérations, jusqu’à 1 000, avec parenthèses',
    5: 'Comme le niveau 4, avec des décimaux',
}

export function levelDescription(level: number): string {
    return LEVEL_DESCRIPTIONS[level] ?? ''
}

/** « 3,5 » the French way; a whole number without its comma. */
export function formatNumber(value: number): string {
    return value.toLocaleString('fr-FR', { maximumFractionDigits: 1, useGrouping: false })
}

/**
 * What the person typed, as the number the server takes — « 3,5 » and « 3.5 » are the same —, or
 * null when it is no number.
 */
export function parseAnswer(typed: string): number | null {
    const normalised = typed.trim().replace(',', '.')
    if (normalised === '' || !/^\d+(\.\d+)?$/.test(normalised)) {
        return null
    }

    return Number(normalised)
}
