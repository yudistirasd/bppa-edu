const MONTH_MAP: Record<string, number> = {
    jan: 0,
    januari: 0,
    feb: 1,
    februari: 1,
    mar: 2,
    maret: 2,
    apr: 3,
    april: 3,
    mei: 4,
    may: 4,
    jun: 5,
    juni: 5,
    jul: 6,
    juli: 6,
    agu: 7,
    agustus: 7,
    aug: 7,
    sep: 8,
    september: 8,
    okt: 9,
    oktober: 9,
    oct: 9,
    nov: 10,
    november: 10,
    des: 11,
    desember: 11,
    dec: 11,
};

export function parseIndoRange(text: string | undefined): {
    start: Date | null;
    end: Date | null;
} {
    if (!text) return { start: null, end: null };
    const clean = text.trim();

    let m = clean.match(/^(\d{1,2})\s*-\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
    if (m) {
        const mon = MONTH_MAP[m[3].toLowerCase()];
        const yr = Number(m[4]);
        if (mon !== undefined) {
            return {
                start: new Date(yr, mon, Number(m[1])),
                end: new Date(yr, mon, Number(m[2])),
            };
        }
    }

    m = clean.match(
        /^(\d{1,2})\s+([A-Za-z]+)\s*-\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/,
    );
    if (m) {
        const mon1 = MONTH_MAP[m[2].toLowerCase()];
        const mon2 = MONTH_MAP[m[4].toLowerCase()];
        const yr = Number(m[5]);
        if (mon1 !== undefined && mon2 !== undefined) {
            return {
                start: new Date(yr, mon1, Number(m[1])),
                end: new Date(yr, mon2, Number(m[3])),
            };
        }
    }

    m = clean.match(
        /^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})\s*-\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/,
    );
    if (m) {
        const mon1 = MONTH_MAP[m[2].toLowerCase()];
        const mon2 = MONTH_MAP[m[5].toLowerCase()];
        if (mon1 !== undefined && mon2 !== undefined) {
            return {
                start: new Date(Number(m[3]), mon1, Number(m[1])),
                end: new Date(Number(m[6]), mon2, Number(m[4])),
            };
        }
    }

    m = clean.match(/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
    if (m) {
        const mon = MONTH_MAP[m[2].toLowerCase()];
        if (mon !== undefined) {
            const d = new Date(Number(m[3]), mon, Number(m[1]));
            return { start: d, end: d };
        }
    }

    m = clean.match(/^([A-Za-z]+)\s+(\d{4})\s*-\s*([A-Za-z]+)\s+(\d{4})$/);
    if (m) {
        const mon1 = MONTH_MAP[m[1].toLowerCase()];
        const mon2 = MONTH_MAP[m[3].toLowerCase()];
        if (mon1 !== undefined && mon2 !== undefined) {
            return {
                start: new Date(Number(m[2]), mon1, 1),
                end: new Date(Number(m[4]), mon2 + 1, 0),
            };
        }
    }

    m = clean.match(/^([A-Za-z]+)\s*-\s*([A-Za-z]+)\s+(\d{4})$/);
    if (m) {
        const mon1 = MONTH_MAP[m[1].toLowerCase()];
        const mon2 = MONTH_MAP[m[2].toLowerCase()];
        const yr = Number(m[3]);
        if (mon1 !== undefined && mon2 !== undefined) {
            return {
                start: new Date(yr, mon1, 1),
                end: new Date(yr, mon2 + 1, 0),
            };
        }
    }

    m = clean.match(/^([A-Za-z]+)\s+(\d{4})$/);
    if (m) {
        const mon = MONTH_MAP[m[1].toLowerCase()];
        const yr = Number(m[2]);
        if (mon !== undefined) {
            return {
                start: new Date(yr, mon, 1),
                end: new Date(yr, mon + 1, 0),
            };
        }
    }

    return { start: null, end: null };
}

export function resolveMilestoneStatus(
    dateText: string | undefined,
    fallback: 'completed' | 'active' | 'upcoming',
    now = new Date(),
): 'completed' | 'active' | 'upcoming' {
    const { start, end } = parseIndoRange(dateText);
    if (!start || !end) {
        return fallback;
    }

    const today = new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate(),
    ).getTime();
    const startMs = new Date(
        start.getFullYear(),
        start.getMonth(),
        start.getDate(),
    ).getTime();
    const endMs = new Date(
        end.getFullYear(),
        end.getMonth(),
        end.getDate(),
    ).getTime();

    if (today > endMs) {
        return 'completed';
    }
    if (today >= startMs && today <= endMs) {
        return 'active';
    }
    return 'upcoming';
}
