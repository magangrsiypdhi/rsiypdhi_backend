import {
    ArrowRightLeft,
    BedDouble,
    Brain,
    CalendarCheck,
    CalendarPlus,
    ChevronRight,
    ClipboardCheck,
    ClipboardList,
    FileClock,
    FileHeart,
    FileText,
    type LucideIcon,
    MessageSquareHeart,
    Pill,
    Siren,
} from 'lucide-react'
import { useEffect, useState } from 'react'
import type { SetURLSearchParams } from '~/lib/router'

import { Card } from '~/components/ui/card'
import { Item, ItemContent, ItemMedia, ItemTitle } from '~/components/ui/item'
import { ScrollArea } from '~/components/ui/scroll-area'
import { cn } from '~/lib/utils'

export type SuratLainnyaSubTabId =
    | 'surat_kematian'
    | 'surat_pengantar_audiometri'
    | 'surat_pengantar_echo'
    | 'surat_pengantar_eeg'
    | 'surat_pengantar_holter'
    | 'surat_pengantar_spirometri'
    | 'surat_pengantar_treadmill'

export type SkdpSubTabId = 'skdp' | 'skdp_offline' | 'skdp_online' | 'history_skdp_rs' | 'riwayat_sep' | 'rujukan_fktp'

export type KunjunganTabId =
    | 'surat_keterangan_sakit'
    | 'surat_keterangan_sehat'
    | 'surat_rujukan'
    | 'surat_keterangan_emergency'
    | 'form_pesanan_pasien_prb'
    | 'surat_rujuk_internal'
    | 'surat_perintah_mondok'
    | 'kesehatan_jiwa'
    | 'lainnya'
    | 'konsultasi'
    | 'discharge_planning'
    | SkdpSubTabId
    | SuratLainnyaSubTabId

export type KunjunganTabItem = {
    id: KunjunganTabId
    label: string
    icon: LucideIcon
    completed?: boolean
    children?: KunjunganTabItem[]
}

export const kunjunganTabs: KunjunganTabItem[] = [
    {
        id: 'surat_keterangan_sakit',
        label: 'Surat Keterangan Sakit',
        icon: FileHeart,
        completed: true,
    },
    {
        id: 'surat_keterangan_sehat',
        label: 'Surat Keterangan Sehat',
        icon: ClipboardCheck,
        completed: true,
    },
    {
        id: 'surat_rujukan',
        label: 'Surat Rujukan',
        icon: CalendarCheck,
        completed: false,
    },
    {
        id: 'skdp',
        label: 'SKDP',
        icon: CalendarPlus,
        completed: false,
    },
    {
        id: 'skdp_offline',
        label: 'SKDP Offline',
        icon: CalendarPlus,
        completed: false,
    },
    {
        id: 'skdp_online',
        label: 'SKDP Online',
        icon: FileClock,
        completed: false,
    },
    {
        id: 'history_skdp_rs',
        label: 'History SKDP',
        icon: FileClock,
        completed: false,
    },
    {
        id: 'riwayat_sep',
        label: 'Riwayat Sep',
        icon: FileClock,
        completed: false,
    },
    {
        id: 'rujukan_fktp',
        label: 'Rujukan FKTP',
        icon: FileClock,
        completed: false,
    },
    {
        id: 'surat_keterangan_emergency',
        label: 'Surat Keterangan Emergency',
        icon: Siren,
        completed: false,
    },
    {
        id: 'form_pesanan_pasien_prb',
        label: 'Form Pesanan pasien PRB',
        icon: Pill,
        completed: false,
    },
    {
        id: 'surat_rujuk_internal',
        label: 'Surat Rujuk Internal',
        icon: ArrowRightLeft,
        completed: false,
    },
    {
        id: 'surat_perintah_mondok',
        label: 'Surat Perintah Mondok',
        icon: BedDouble,
        completed: false,
    },
    {
        id: 'kesehatan_jiwa',
        label: 'Kesehatan Jiwa',
        icon: Brain,
        completed: false,
    },
    {
        id: 'konsultasi',
        label: 'Konsultasi',
        icon: MessageSquareHeart,
        completed: false,
    },
    {
        id: 'discharge_planning',
        label: 'Discharge Planning',
        icon: ClipboardList,
        completed: false,
    },
    {
        id: 'lainnya',
        label: 'Lainnya',
        icon: FileText,
        completed: false,
        children: [
            {
                id: 'surat_kematian',
                label: 'Surat Kematian',
                icon: FileText,
                completed: false,
            },
            {
                id: 'surat_pengantar_audiometri',
                label: 'Surat Pengantar Audiometri',
                icon: FileText,
                completed: false,
            },
            {
                id: 'surat_pengantar_echo',
                label: 'Surat Pengantar Echo',
                icon: FileText,
                completed: false,
            },
            {
                id: 'surat_pengantar_eeg',
                label: 'Surat Pengantar EEG',
                icon: FileText,
                completed: false,
            },
            {
                id: 'surat_pengantar_holter',
                label: 'Surat Pengantar Holter',
                icon: FileText,
                completed: false,
            },
            {
                id: 'surat_pengantar_spirometri',
                label: 'Surat Pengantar Spirometri',
                icon: FileText,
                completed: false,
            },
            {
                id: 'surat_pengantar_treadmill',
                label: 'Surat Pengantar Treadmill',
                icon: FileText,
                completed: false,
            },
        ],
    },
]

type Props = {
    searchParams: URLSearchParams
    setSearchParams: SetURLSearchParams
}

export default function SuratLeftSide({ searchParams, setSearchParams }: Props) {
    const activeId = (searchParams.get('tab') as KunjunganTabId | null) ?? kunjunganTabs[0].id

    const isChildActive = (tab: KunjunganTabItem) => Boolean(tab.children?.some((child) => child.id === activeId))

    const [expandedIds, setExpandedIds] = useState<Record<string, boolean>>(() => {
        const initial: Record<string, boolean> = {}
        for (const tab of kunjunganTabs) {
            if (isChildActive(tab)) {
                initial[tab.id] = true
            }
        }
        return initial
    })

    useEffect(() => {
        for (const tab of kunjunganTabs) {
            if (isChildActive(tab)) {
                setExpandedIds((prev) => (prev[tab.id] ? prev : { ...prev, [tab.id]: true }))
            }
        }
    }, [activeId])

    const selectTab = (tabId: KunjunganTabId) => {
        setSearchParams(
            (old) => {
                const next = new URLSearchParams(old)
                next.set('tab', tabId)
                return next
            },
            { replace: true },
        )
    }

    return (
        <Card className="flex h-full flex-col gap-0 overflow-hidden divide-y py-0 shadow-none">
            <ScrollArea className="min-h-0 flex-1">
                <div className="flex flex-col gap-0.5 p-1.5">
                    {kunjunganTabs.map((tab) => {
                        const Icon = tab.icon
                        const hasChildren = Boolean(tab.children?.length)
                        const isExpanded = Boolean(expandedIds[tab.id])
                        const childActive = isChildActive(tab)
                        const isActive = activeId === tab.id || childActive

                        return (
                            <div key={tab.id} className="flex flex-col gap-0.5">
                                <Item
                                    size="xs"
                                    variant={isActive ? 'muted' : 'default'}
                                    onClick={() => {
                                        if (hasChildren) {
                                            setExpandedIds((prev) => ({
                                                ...prev,
                                                [tab.id]: !prev[tab.id],
                                            }))
                                        }
                                        selectTab(tab.id)
                                    }}
                                    className={cn(
                                        'w-full cursor-pointer items-center gap-2 px-2.5 py-2 text-left transition-colors',
                                        isActive
                                            ? 'bg-muted ring ring-foreground/10 font-medium text-foreground'
                                            : 'hover:bg-muted/50',
                                    )}
                                >
                                    <ItemMedia variant="icon" className="shrink-0">
                                        <Icon className="size-3.5" />
                                    </ItemMedia>
                                    <ItemContent className="min-w-0 flex-1">
                                        <ItemTitle className="truncate text-sm leading-none font-normal tracking-tight">
                                            {tab.label}
                                        </ItemTitle>
                                    </ItemContent>
                                    {hasChildren && (
                                        <ChevronRight
                                            className={cn(
                                                'size-3.5 shrink-0 text-muted-foreground transition-transform',
                                                isExpanded && 'rotate-90',
                                            )}
                                        />
                                    )}
                                </Item>

                                {hasChildren && isExpanded && (
                                    <div className="ml-4 flex flex-col gap-0.5 border-l pl-2">
                                        {tab.children!.map((child) => {
                                            const ChildIcon = child.icon
                                            const isChildSelected = activeId === child.id

                                            return (
                                                <Item
                                                    key={child.id}
                                                    size="xs"
                                                    variant={isChildSelected ? 'muted' : 'default'}
                                                    onClick={() => selectTab(child.id)}
                                                    className={cn(
                                                        'w-full cursor-pointer items-center gap-2 px-2.5 py-1.5 text-left transition-colors',
                                                        isChildSelected
                                                            ? 'bg-muted ring ring-foreground/10 font-medium text-foreground'
                                                            : 'hover:bg-muted/50',
                                                    )}
                                                >
                                                    <ItemMedia variant="icon" className="shrink-0">
                                                        <ChildIcon className="size-3.5" />
                                                    </ItemMedia>
                                                    <ItemContent className="min-w-0">
                                                        <ItemTitle className="truncate text-sm leading-none font-normal tracking-tight">
                                                            {child.label}
                                                        </ItemTitle>
                                                    </ItemContent>
                                                </Item>
                                            )
                                        })}
                                    </div>
                                )}
                            </div>
                        )
                    })}
                </div>
            </ScrollArea>
        </Card>
    )
}
