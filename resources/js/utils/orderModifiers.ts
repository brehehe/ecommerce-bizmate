export interface ParsedItemModifier {
    group: string | null;
    name: string;
    price: number;
    text: string;
}

export interface ParsedToppingsAndNote {
    toppings: ParsedItemModifier[];
    note: string | null;
}

/**
 * Parses food item modifiers and notes into a clean, concise structure.
 *
 * Expected format from user requirement:
 * Toping :
 * 1. Toping 1
 * 2. Toping 2
 *
 * Catatan :
 * [customer note]
 */
export function parseToppingsAndNote(item: any): ParsedToppingsAndNote {
    const toppings: ParsedItemModifier[] = [];
    let note: string | null = null;

    // 1. Structured modifiers (preferred)
    if (Array.isArray(item?.selected_modifiers) && item.selected_modifiers.length > 0) {
        for (const sm of item.selected_modifiers) {
            const name = (sm.name || '').trim();
            const group = sm.group_name ? String(sm.group_name).trim() : null;
            const price = Number(sm.additional_price || 0);
            const priceStr = price > 0 ? ` (+Rp ${price.toLocaleString('id-ID')})` : '';
            const text = group ? `${group}: ${name}${priceStr}` : `${name}${priceStr}`;
            if (name) {
                toppings.push({ group, name, price, text });
            }
        }
    }

    // 2. Parse note field
    if (item?.note && typeof item.note === 'string') {
        const rawNote = item.note.trim();
        const segments = rawNote.split('|').map((s: string) => s.trim()).filter(Boolean);
        const customNoteParts: string[] = [];

        for (const seg of segments) {
            const catatanMatch = seg.match(/^Catatan:\s*(.+)$/i);
            if (catatanMatch) {
                const candidate = catatanMatch[1].trim();
                const isMod = toppings.some(
                    (t) =>
                        candidate.toLowerCase() === t.name.toLowerCase() ||
                        (t.group && candidate.toLowerCase().includes(t.group.toLowerCase())) ||
                        candidate.toLowerCase().includes(t.name.toLowerCase())
                );
                if (!isMod && candidate) {
                    customNoteParts.push(candidate);
                }
            } else {
                const isMod = toppings.some(
                    (t) =>
                        seg.toLowerCase().includes(t.name.toLowerCase()) ||
                        (t.group && seg.toLowerCase().includes(t.group.toLowerCase()))
                );
                if (!isMod && toppings.length > 0) {
                    customNoteParts.push(seg);
                } else if (toppings.length === 0) {
                    if (seg.includes(':')) {
                        const [g, ...rest] = seg.split(':');
                        toppings.push({ group: g.trim(), name: rest.join(':').trim(), price: 0, text: seg });
                    } else {
                        customNoteParts.push(seg);
                    }
                }
            }
        }

        if (customNoteParts.length > 0) {
            note = customNoteParts.join(' | ');
        }
    }

    return { toppings, note };
}
