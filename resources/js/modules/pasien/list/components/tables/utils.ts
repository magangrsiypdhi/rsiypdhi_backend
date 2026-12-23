import { ArrowRightLeft, CheckCircle2, Clock, Users } from 'lucide-react'
import type { CatatanKlinis, FilterTabItem } from './types'

export const FILTER_TABS: FilterTabItem[] = [
    { id: 'belum', label: 'Belum Diperiksa', icon: Clock },
    { id: 'sudah', label: 'Sudah Diperiksa', icon: CheckCircle2 },
    { id: 'mutasi_ranap', label: 'Pasien Mutasi Ranap', icon: ArrowRightLeft },
    { id: 'semua', label: 'Semua', icon: Users },
]

export const PER_PAGE_OPTIONS = [10, 20, 50, 100]

export const COLUMNS = [
    { label: 'No Antri', skeleton: 'w-7' },
    { label: 'No. RM', skeleton: 'w-16' },
    { label: 'Nama Pasien', skeleton: 'w-36' },
    { label: 'Alamat', skeleton: 'w-40' },
    { label: 'Tipe', skeleton: 'w-14' },
    { label: 'Antrian', skeleton: 'w-12' },
    { label: 'Catatan Klinis', skeleton: 'w-32' },
]

export const TONE = {
    amber: 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-400',
    teal: 'border-teal-500/30 bg-teal-500/10 text-teal-700 dark:text-teal-400',
    emerald: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
    neutral: 'border-border bg-muted text-muted-foreground',
}

export function toTitleCase(value?: string | null): string {
    if (!value) return '-'
    const trimmed = value.trim()
    if (!trimmed || trimmed === '-') return '-'

    const keepUpper = new Set(['BPJS', 'RT', 'RW', 'KM', 'JL', 'GG', 'NO', 'RM'])

    return trimmed
        .toLowerCase()
        .split(/\s+/)
        .map((word) => {
            const clean = word.replace(/[^a-z0-9]/gi, '').toUpperCase()
            if (keepUpper.has(clean)) return word.toUpperCase()
            return word.charAt(0).toUpperCase() + word.slice(1)
        })
        .join(' ')
}

export function parseCatatanKlinis(raw?: string | null): CatatanKlinis | undefined {
    if (!raw) return undefined
    const trimmed = raw.trim()
    if (!trimmed) return undefined

    const tanpaLabelKosong = trimmed
        .replace(/Catatan Dokter:\s*/gi, '')
        .replace(/Alergi\s*:\s*/gi, '')
        .replace(/Catatan\s*:\s*/gi, '')
        .trim()

    if (!tanpaLabelKosong) return undefined

    const alergiMatch = trimmed.match(/Alergi\s*:\s*(.+?)(?=\s*Catatan\s*:|$)/i)
    const isAlergi = Boolean(alergiMatch && alergiMatch[1].trim().length > 0 && alergiMatch[1].trim() !== '-')

    return {
        teks: trimmed,
        isAlergi,
    }
}
