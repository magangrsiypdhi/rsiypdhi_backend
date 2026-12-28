import { usePage } from '@inertiajs/react'
import { ChevronUp, HeartHandshake } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Button } from '~/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '~/components/ui/card'
import { Checkbox } from '~/components/ui/checkbox'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { Tabs, TabsList, TabsTrigger } from '~/components/ui/tabs'
import type { SpiritualResponse, SpiritualState } from './types'

type PengkajianSpiritualSectionProps = {
    pasienId: string
    medisId: string
    registerGetter?: (getter: () => SpiritualState) => void
}

const TAMBAHAN_OPTIONS = [
    ['kondisiEmosionalBerat', 'Kondisi Emosional dan Psikis berat'],
    ['hambatanThoharoh', 'Hambatan thoharoh'],
    ['hambatanIbadah', 'Hambatan Ibadah'],
    ['kebutuhanKonseling', 'Kebutuhan konseling spiritual'],
    ['faseTerminal', 'Fase terminal dalam waktu lama'],
    ['kondisiSekaratulMaut', 'Kondisi sekaratul maut'],
] as const

const POSISI_SHOLAT_OPTIONS = ['Berdiri', 'Duduk', 'Berbaring'] as const
const DIAGNOSIS_OPTIONS = ['Bisa Melakukan Ibadah Standar', 'Perlu Bimbingan', 'Lainnya'] as const

const INITIAL_SPIRITUAL: SpiritualState = {
    isOpen: true,
    baligh: true,
    halanganIbadah: false,
    thoharohBerwudhu: true,
    posisiSholat: 'Berbaring',
    diagnosisSpiritual: 'Bisa Melakukan Ibadah Standar',
    diagnosisSpiritualLainnya: '',
    kondisiEmosionalBerat: false,
    hambatanThoharoh: false,
    hambatanIbadah: false,
    kebutuhanKonseling: false,
    faseTerminal: false,
    kondisiSekaratulMaut: false,
}

function mapPosisiSholatFromApi(val?: string | null): SpiritualState['posisiSholat'] {
    const normalized = String(val ?? '').trim().toLowerCase()
    if (normalized === 'berdiri') return 'Berdiri'
    if (normalized === 'duduk') return 'Duduk'
    return 'Berbaring'
}

function mapDiagnosisFromApi(val?: string): SpiritualState['diagnosisSpiritual'] {
    const lower = (val ?? '').trim().toLowerCase()
    if (lower === 'bimbingan' || lower === 'perlu bimbingan') return 'Perlu Bimbingan'
    if (lower === 'lainnya') return 'Lainnya'
    return 'Bisa Melakukan Ibadah Standar'
}

function mapDiagnosisToApi(val: SpiritualState['diagnosisSpiritual']): string {
    if (val === 'Perlu Bimbingan') return 'bimbingan'
    if (val === 'Lainnya') return 'lainnya'
    return 'standar'
}

export function PengkajianSpiritualSection({
    registerGetter,
}: PengkajianSpiritualSectionProps) {
    const { props } = usePage<{ spiritual?: SpiritualResponse | null }>()
    const apiData = props.spiritual
    const isFetching = false
    const [spiritual, setSpiritual] = useState<SpiritualState>(INITIAL_SPIRITUAL)

    useEffect(() => {
        registerGetter?.(() => spiritual)
    }, [spiritual, registerGetter])

    useEffect(() => {
        if (!apiData) return

        const tambahanLower = (apiData.tambahan_spiritual ?? []).map((item) => item.trim().toLowerCase())
        const hasTambahan = (label: string) => tambahanLower.includes(label.toLowerCase())

        setSpiritual((prev) => ({
            ...prev,
            baligh: apiData.baligh ?? prev.baligh,
            halanganIbadah: Boolean(apiData.halangan_ibadah),
            thoharohBerwudhu: apiData.thoharoh_berwudhu ?? prev.thoharohBerwudhu,
            posisiSholat: mapPosisiSholatFromApi(apiData.posisi_sholat),
            diagnosisSpiritual: mapDiagnosisFromApi(apiData.diagnosa_spiritual),
            diagnosisSpiritualLainnya: apiData.diagnosa_spiritual_lainnya ?? '',
            kondisiEmosionalBerat: hasTambahan('Kondisi Emosional dan Psikis berat'),
            hambatanThoharoh: hasTambahan('Hambatan thoharoh'),
            hambatanIbadah: hasTambahan('Hambatan Ibadah'),
            kebutuhanKonseling: hasTambahan('Kebutuhan konseling spiritual'),
            faseTerminal: hasTambahan('Fase terminal dalam waktu lama'),
            kondisiSekaratulMaut: hasTambahan('Kondisi sekaratul maut'),
        }))
    }, [apiData])

    return (
        <Card className="gap-0 py-0 shadow-none">
            <CardHeader className="flex flex-row items-center justify-between gap-2 px-3 py-2.5">
                <div className="flex flex-wrap items-center gap-2">
                    <HeartHandshake className="size-4 shrink-0 text-muted-foreground" />
                    <CardTitle className="text-sm font-medium">Pengkajian spiritual</CardTitle>
                    <span className="text-[11px] text-muted-foreground">
                        {isFetching
                            ? 'Memuat...'
                            : `Sholat: ${spiritual.posisiSholat} · ${spiritual.thoharohBerwudhu ? 'Berwudhu' : 'Tayamum'}`}
                    </span>
                </div>
                <Button type="button" variant="ghost" size="icon-xs" aria-label="Toggle Pengkajian Spiritual">
                    <ChevronUp className="size-4 text-muted-foreground" />
                </Button>
            </CardHeader>

            <CardContent className="grid grid-cols-1 divide-y p-0 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                {/* Kolom Kiri: Kemampuan Ibadah & Diagnosis Spiritual */}
                <div className="space-y-3 p-3">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-medium text-foreground">Kemampuan ibadah</span>
                        <span className="text-[11px] text-muted-foreground">Asesmen kebutuhan spiritual</span>
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="spr-baligh"
                                checked={spiritual.baligh}
                                onCheckedChange={(checked) =>
                                    setSpiritual((prev) => ({ ...prev, baligh: checked === true }))
                                }
                                className="cursor-pointer"
                            />
                            <Label htmlFor="spr-baligh" className="cursor-pointer text-xs font-normal">
                                Baligh
                            </Label>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="spr-halangan"
                                checked={spiritual.halanganIbadah}
                                onCheckedChange={(checked) =>
                                    setSpiritual((prev) => ({ ...prev, halanganIbadah: checked === true }))
                                }
                                className="cursor-pointer"
                            />
                            <Label htmlFor="spr-halangan" className="cursor-pointer text-xs font-normal">
                                Halangan Ibadah
                            </Label>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="spr-wudhu"
                                checked={spiritual.thoharohBerwudhu}
                                onCheckedChange={(checked) =>
                                    setSpiritual((prev) => ({ ...prev, thoharohBerwudhu: checked === true }))
                                }
                                className="cursor-pointer"
                            />
                            <Label htmlFor="spr-wudhu" className="cursor-pointer text-xs font-normal">
                                Thoharoh dengan Berwudhu (Tidak dicentang = Tayamum)
                            </Label>
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <span className="block text-xs font-medium">Posisi sholat</span>
                        <Tabs
                            value={spiritual.posisiSholat}
                            onValueChange={(v) =>
                                setSpiritual((prev) => ({
                                    ...prev,
                                    posisiSholat: v as SpiritualState['posisiSholat'],
                                }))
                            }
                            className="shrink-0"
                        >
                            <TabsList>
                                {POSISI_SHOLAT_OPTIONS.map((posisi) => (
                                    <TabsTrigger key={posisi} value={posisi}>
                                        <span className="text-xs tracking-tight">{posisi}</span>
                                    </TabsTrigger>
                                ))}
                            </TabsList>
                        </Tabs>
                    </div>

                    <div className="space-y-2">
                        <span className="block text-xs font-medium">Diagnosis spiritual</span>
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            {DIAGNOSIS_OPTIONS.map((diag) => (
                                <div
                                    key={diag}
                                    className={`flex items-center gap-2 ${
                                        diag === 'Lainnya' && spiritual.diagnosisSpiritual === 'Lainnya'
                                            ? 'sm:col-span-2'
                                            : ''
                                    }`}
                                >
                                    <Checkbox
                                        id={`diag-spr-${diag.toLowerCase().replaceAll(' ', '-')}`}
                                        checked={spiritual.diagnosisSpiritual === diag}
                                        onCheckedChange={(checked) =>
                                            checked === true &&
                                            setSpiritual((prev) => ({ ...prev, diagnosisSpiritual: diag }))
                                        }
                                        className="cursor-pointer"
                                    />
                                    <Label
                                        htmlFor={`diag-spr-${diag.toLowerCase().replaceAll(' ', '-')}`}
                                        className="cursor-pointer text-xs font-normal"
                                    >
                                        {diag}
                                    </Label>
                                    {diag === 'Lainnya' && spiritual.diagnosisSpiritual === 'Lainnya' && (
                                        <Input
                                            value={spiritual.diagnosisSpiritualLainnya}
                                            onChange={(e) =>
                                                setSpiritual((prev) => ({
                                                    ...prev,
                                                    diagnosisSpiritualLainnya: e.target.value,
                                                }))
                                            }
                                            aria-label="Diagnosis spiritual lainnya"
                                            placeholder="Sebutkan diagnosis spiritual lainnya"
                                            className="h-8 min-w-0 flex-1 text-xs"
                                        />
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                {/* Kolom Kanan: Asesmen Tambahan */}
                <div className="space-y-3 p-3">
                    <span className="block text-xs font-medium text-foreground">Asesmen tambahan</span>

                    <div className="space-y-2 pt-0.5">
                        {TAMBAHAN_OPTIONS.map(([key, label]) => (
                            <div key={key} className="flex items-center gap-2">
                                <Checkbox
                                    id={`spr-tambahan-${key}`}
                                    checked={spiritual[key]}
                                    onCheckedChange={(checked) =>
                                        setSpiritual((prev) => ({ ...prev, [key]: checked === true }))
                                    }
                                    className="cursor-pointer"
                                />
                                <Label htmlFor={`spr-tambahan-${key}`} className="cursor-pointer text-xs font-normal">
                                    {label}
                                </Label>
                            </div>
                        ))}
                    </div>
                </div>
            </CardContent>
        </Card>
    )
}
