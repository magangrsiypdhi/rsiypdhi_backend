export { cn } from 'cn'

type LogLevel = 'log' | 'info' | 'warn' | 'error' | 'debug'

export function logFn(level: LogLevel = 'log') {
    return (data: unknown, ...args: unknown[]) => {
        if (import.meta.env.VITE_LOGGER_ACTIVE === 'false') return
        console[level](`[${new Date().toISOString()}]`, data, ...args)
    }
}

export function formatSegment(segment: string): string {
    return segment
        .split(/[-_]/)
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ')
}

export function formatTanggal(iso: string) {
    return iso.split('-').reverse().join('/') || '-'
}
