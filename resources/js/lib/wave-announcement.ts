import type { Wave } from '@/data/landing';
import { parseIndoRange } from '@/lib/date-range';

export interface CountdownState {
    days: string;
    hours: string;
    minutes: string;
    seconds: string;
    expired: boolean;
}

export function resolveActiveWave(waves?: Wave[]): Wave | undefined {
    if (!waves || waves.length === 0) {
        return undefined;
    }

    return waves.find((w) => w.status === 'Dibuka') ?? waves[0];
}

export function getWaveCountdownTargetMs(wave?: Wave): number | null {
    if (!wave?.period) {
        return null;
    }

    const { end } = parseIndoRange(wave.period);
    if (!end) {
        return null;
    }

    return new Date(
        end.getFullYear(),
        end.getMonth(),
        end.getDate(),
        23,
        59,
        59,
        999,
    ).getTime();
}

export function computeCountdown(
    targetMs: number | null,
): CountdownState | null {
    if (targetMs === null || Number.isNaN(targetMs)) {
        return null;
    }

    const diff = targetMs - Date.now();
    if (diff <= 0) {
        return {
            days: '00',
            hours: '00',
            minutes: '00',
            seconds: '00',
            expired: true,
        };
    }

    const pad = (n: number) => String(n).padStart(2, '0');
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
    const minutes = Math.floor((diff / (1000 * 60)) % 60);
    const seconds = Math.floor((diff / 1000) % 60);

    return {
        days: pad(days),
        hours: pad(hours),
        minutes: pad(minutes),
        seconds: pad(seconds),
        expired: false,
    };
}
