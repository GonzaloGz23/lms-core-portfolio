import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function formatFullName(
    first?: string | null,
    last?: string | null,
): string {
    return [first, last].filter(Boolean).join(' ').trim() || 'Sin nombre';
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}

/**
 * Traduce el valor de un nivel (p. ej. "beginner") a su etiqueta visible.
 * Los labels vienen del backend: el enum CourseLevel es la única fuente.
 */
export function levelLabel(
    levels: { value: string; label: string }[],
    level: string,
): string {
    return levels.find((item) => item.value === level)?.label ?? level;
}
