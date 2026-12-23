import { useSyncExternalStore } from 'react'

export type LogLevel = 'log' | 'info' | 'warn' | 'error'
export type LogSource = 'console' | 'exception' | 'promise'

export type DebugLogEntry = {
    id: number
    level: LogLevel
    source: LogSource
    time: number
    message: string
    stack?: string
}

const LEVELS: LogLevel[] = ['log', 'info', 'warn', 'error']
const MAX_ENTRIES = 200
const MAX_MESSAGE_LENGTH = 2000
const EMPTY: DebugLogEntry[] = []

// State disimpan di globalThis supaya tidak hilang / dobel saat HMR
type Store = {
    installed: boolean
    entries: DebugLogEntry[]
    nextId: number
    listeners: Set<() => void>
    notifyScheduled: boolean
}

const g = globalThis as typeof globalThis & { __debugLogStore?: Store }
const store: Store = (g.__debugLogStore ??= {
    installed: false,
    entries: [],
    nextId: 1,
    listeners: new Set(),
    notifyScheduled: false,
})

function formatArg(arg: unknown): string {
    if (arg instanceof Error) return `${arg.name}: ${arg.message}`
    if (typeof arg === 'string') return arg
    if (arg === undefined) return 'undefined'
    if (typeof arg === 'function') return `[Function ${arg.name || 'anonymous'}]`
    try {
        return JSON.stringify(arg, null, 2)
    } catch {
        return String(arg) // misal objek dengan referensi melingkar
    }
}

// Notifikasi ditunda ke microtask: console.error sering dipanggil React saat render,
// dan update state di tengah render bisa memicu warning baru → loop tak berujung.
function scheduleNotify() {
    if (store.notifyScheduled) return
    store.notifyScheduled = true
    queueMicrotask(() => {
        store.notifyScheduled = false
        store.listeners.forEach((listener) => listener())
    })
}

function pushEntry(entry: Omit<DebugLogEntry, 'id' | 'time'>) {
    const message =
        entry.message.length > MAX_MESSAGE_LENGTH ? `${entry.message.slice(0, MAX_MESSAGE_LENGTH)}…` : entry.message
    store.entries = [
        ...store.entries.slice(-(MAX_ENTRIES - 1)),
        { ...entry, message, id: store.nextId++, time: Date.now() },
    ]
    scheduleNotify()
}

export function installDebugLogCapture() {
    if (typeof window === 'undefined' || store.installed) return
    store.installed = true

    for (const level of LEVELS) {
        const original = console[level].bind(console)
        console[level] = (...args: unknown[]) => {
            original(...args)
            const firstError = args.find((a): a is Error => a instanceof Error)
            pushEntry({ level, source: 'console', message: args.map(formatArg).join(' '), stack: firstError?.stack })
        }
    }

    window.addEventListener('error', (event) => {
        pushEntry({
            level: 'error',
            source: 'exception',
            message: event.message || 'Unknown error',
            stack: event.error instanceof Error ? event.error.stack : undefined,
        })
    })

    window.addEventListener('unhandledrejection', (event) => {
        const reason: unknown = event.reason
        pushEntry({
            level: 'error',
            source: 'promise',
            message: `Unhandled rejection: ${formatArg(reason)}`,
            stack: reason instanceof Error ? reason.stack : undefined,
        })
    })
}

export function clearDebugLogs() {
    store.entries = []
    scheduleNotify()
}

function subscribe(listener: () => void) {
    store.listeners.add(listener)
    return () => store.listeners.delete(listener)
}

export function useDebugLogs() {
    return useSyncExternalStore(
        subscribe,
        () => store.entries,
        () => EMPTY,
    )
}
