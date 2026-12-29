import type { Wave, WaveStatus } from '@/data/landing';
import { parseIndoRange } from '@/lib/date-range';

export interface CountdownState {
    days: string;
    hours: string;
    minutes: string;
    seconds: string;
    expired: boolean;
}

export function resolveWaveStatus(wave: Wave, now = new Date()): WaveStatus {
    const { start, end } = parseIndoRange(wave.period);
    if (!start || !end) {
        return wave.status;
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
        return 'Selesai';
    }
    if (today >= startMs && today <= endMs) {
        return 'Dibuka';
    }

    return 'Segera';
}

export function resolveActiveWave(
    waves?: Wave[],
    now = new Date(),
): Wave | undefined {
    if (!waves || waves.length === 0) {
        return undefined;
    }

    return (
        waves.find((w) => resolveWaveStatus(w, now) === 'Dibuka') ??
        waves.find((w) => w.status === 'Dibuka') ??
        waves.find((w) => resolveWaveStatus(w, now) === 'Segera') ??
        waves[0]
    );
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
