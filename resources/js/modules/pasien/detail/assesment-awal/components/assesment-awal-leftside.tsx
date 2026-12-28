import {
    Brain,
    ClipboardCheck,
    FileSpreadsheet,
    FileText,
    HeartHandshake,
    FlaskConical,
    Save,
    ShieldAlert,
    type LucideIcon,
} from 'lucide-react'
import type { SetURLSearchParams } from '~/lib/router'
import { Button } from '~/components/ui/button'
import { Card } from '~/components/ui/card'
import { Item, ItemContent, ItemMedia, ItemTitle } from '~/components/ui/item'
import { ScrollArea } from '~/components/ui/scroll-area'
import { cn } from '~/lib/utils'
import type { AsesmenAwalSectionId } from '../scrollable-tab/types'

type AsesmenAwalTabId = AsesmenAwalSectionId

type AsesmenAwalTabItem = {
    id: AsesmenAwalTabId
    label: string
    icon: LucideIcon
    completed?: boolean
}

const asesmenAwalTabs: AsesmenAwalTabItem[] = [
    {
        id: 'pengkajian_keperawatan_riwayat_alergi',
        label: 'Pengkajian Keperawatan',
        icon: ClipboardCheck,
        completed: true,
    },
    {
        id: 'risiko_jatuh_nyeri_edukasi',
        label: 'Risiko Jatuh, Nyeri & Edukasi',
        icon: ShieldAlert,
        completed: true,
    },
    {
        id: 'tindakan_diagnosa_keperawatan',
        label: 'Tindakan Keperawatan Mandiri',
        icon: FileSpreadsheet,
        completed: false,
    },
    {
        id: 'asesmen_psikologis_psikososial_ekonomi',
        label: 'Asesmen Psikologis',
        icon: Brain,
        completed: false,
    },
    {
        id: 'pengkajian_spiritual_tambahan',
        label: 'Pengkajian Spiritual',
        icon: HeartHandshake,
        completed: false,
    },
    {
        id: 'asesmen_lanjutan_pencegahan_risiko',
        label: 'Asesmen Lanjutan',
        icon: FileText,
        completed: false,
    },
]

type Props = {
    searchParams: URLSearchParams
    setSearchParams: SetURLSearchParams
    activeSection?: AsesmenAwalTabId
    onSelectSection?: (tabId: AsesmenAwalTabId) => void
    onSave?: () => void
    isSaving?: boolean
    onLaboratorium?: () => void
    isOpeningLaboratorium?: boolean
}

export default function AssesmentAwalLeftside({
    searchParams,
    activeSection,
    onSelectSection,
    onSave,
    isSaving,
    onLaboratorium,
    isOpeningLaboratorium,
}: Props) {
    const activeId = activeSection ?? (searchParams.get('tab') as AsesmenAwalTabId | null) ?? asesmenAwalTabs[0].id

    function handleSelectSection(tabId: AsesmenAwalTabId) {
        if (onSelectSection) {
            onSelectSection(tabId)
            return
        }

        window.history.replaceState(null, '', `${window.location.pathname}${window.location.search}#${tabId}`)
        document.getElementById(tabId)?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        })
    }

    return (
        <Card className="flex h-full flex-col gap-0 divide-y overflow-hidden py-0 shadow-none">
            <ScrollArea className="min-h-0 flex-1">
                <div className="flex flex-col p-1.5">
                    {asesmenAwalTabs.map((tab) => {
                        const Icon = tab.icon
                        const isActive = activeId === tab.id

                        return (
                            <Item
                                key={tab.id}
                                size="xs"
                                variant={isActive ? 'muted' : 'default'}
                                onClick={() => handleSelectSection(tab.id)}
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
                                <ItemContent className="min-w-0">
                                    <ItemTitle className="truncate text-sm leading-none font-normal tracking-tight">
                                        {tab.label}
                                    </ItemTitle>
                                </ItemContent>
                            </Item>
                        )
                    })}
                </div>
            </ScrollArea>

            <div className="shrink-0 p-2">
                <Button
                    type="button"
                    size="xs"
                    variant="outline"
                    disabled={isOpeningLaboratorium}
                    onClick={onLaboratorium}
                    className="mb-2 h-8 w-full justify-center gap-1.5 px-3 text-xs font-medium"
                >
                    <FlaskConical className="size-3.5" />
                    {isOpeningLaboratorium ? 'Memuat...' : 'Laboratorium'}
                </Button>
                <Button
                    type="button"
                    size="xs"
                    disabled={isSaving}
                    onClick={onSave}
                    className="h-8 w-full justify-center gap-1.5 px-3 text-xs font-medium"
                >
                    <Save className="size-3.5" />
                    {isSaving ? 'Menyimpan...' : 'Simpan asesmen'}
                </Button>
            </div>
        </Card>
    )
}
