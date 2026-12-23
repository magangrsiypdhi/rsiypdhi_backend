import { useQuery } from '@tanstack/react-query'
import { Activity, Baby, HeartPulse, Stethoscope, UserCheck } from 'lucide-react'
import { type Dispatch, type SetStateAction, useEffect, useState } from 'react'
import { Button } from '~/components/ui/button'
import { Card, CardContent } from '~/components/ui/card'
import { Label } from '~/components/ui/label'
import { Separator } from '~/components/ui/separator'
import { Textarea } from '~/components/ui/textarea'
import { api } from '~/lib/axios'
import { cn } from '~/lib/utils'
import type { AsesmenLanjutanResponse, AsesmenLanjutanState, RisikoJatuhState } from './types'

type AsesmenLanjutanSectionProps = {
    pasienId: string
    medisId: string
    risikoJatuh: RisikoJatuhState
    setRisikoJatuh: Dispatch<SetStateAction<RisikoJatuhState>>
    registerGetter?: (getter: () => AsesmenLanjutanState) => void
}

const TEKS_RISIKO_RENDAH = [
    'Memberikan edukasi kepada keluarga untuk selalu mendampingi pasien, membantu untuk mobilisasi.',
    'Jika pasien menggunakan kursi roda/brandcard pastikan roda terkunci dan pengaman brancard selalu dinaikan.',
].join('\n')

const TEKS_RISIKO_TINGGI = [
    'Memberikan edukasi kepada keluarga untuk selalu mendampingi pasien, membantu untuk mobilisasi.',
    'Jika pasien menggunakan kursi roda/brandcard pastikan roda terkunci dan pengaman brancard selalu dinaikan.',
    'Dan memasangkan tanda resiko jatuh (kalung kuning) serta menjelaskan bahwa kalung tersebut harus selalu dipakai hingga selesai administrasi rawat jalan',
].join('\n')

function buildAutoLangkahPencegahan(risikoJatuh: RisikoJatuhState): string {
    const scoreRaw = String(risikoJatuh.humptyDumptyScore ?? '').trim()
    if (scoreRaw !== '') {
        const score = Number(scoreRaw)
        if (!Number.isNaN(score)) {
            return score >= 12 ? TEKS_RISIKO_TINGGI : TEKS_RISIKO_RENDAH
        }
    }

    const checkedCount = (risikoJatuh.pegangPenopang ? 1 : 0) + (risikoJatuh.berjalanTidakSeimbang ? 1 : 0)

    if (checkedCount === 2) return TEKS_RISIKO_TINGGI
    if (checkedCount === 1) return TEKS_RISIKO_RENDAH
    return ''
}

export function AsesmenLanjutanSection({
    pasienId,
    medisId,
    risikoJatuh,
    setRisikoJatuh,
    registerGetter,
}: AsesmenLanjutanSectionProps) {
    const [asesmenLanjutan, setAsesmenLanjutan] = useState<AsesmenLanjutanState>({
        subAsesmenAktif: null,
    })

    useEffect(() => {
        registerGetter?.(() => asesmenLanjutan)
    }, [asesmenLanjutan, registerGetter])

    const { data: apiData, isFetching } = useQuery({
        queryKey: ['asesmen-lanjutan', pasienId, medisId],
        enabled: Boolean(pasienId && medisId),
        staleTime: 60_000,
        refetchOnWindowFocus: false,
        queryFn: async ({ signal }) => {
            const response = await api.get<AsesmenLanjutanResponse>(
                `/api/rawat_jalan/pasien/${pasienId}/asesmen_awal/lanjutan`,
                { params: { medis_id: medisId }, signal },
            )

            return response.data
        },
    })

    useEffect(() => {
        if (!apiData) return
        if (apiData.tindakan_resiko_jatuh !== undefined) {
            setRisikoJatuh((prev) => ({
                ...prev,
                langkahPencegahan: apiData.tindakan_resiko_jatuh ?? '',
            }))
        }
    }, [apiData, setRisikoJatuh])

    useEffect(() => {
        const autoText = buildAutoLangkahPencegahan(risikoJatuh)
        if (autoText !== '' && risikoJatuh.langkahPencegahan !== autoText) {
            setRisikoJatuh((prev) => ({ ...prev, langkahPencegahan: autoText }))
        }
    }, [
        risikoJatuh.pegangPenopang,
        risikoJatuh.berjalanTidakSeimbang,
        risikoJatuh.humptyDumptyScore,
        risikoJatuh.langkahPencegahan,
        setRisikoJatuh,
    ])

    const isSubAsesmenEnabled = apiData?.is_saved === true

    return (
        <Card className="gap-0 py-0 shadow-none">
            <CardContent className="space-y-3 p-3">
                <div className="space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                        <span className="block text-xs font-medium text-foreground">
                            Formulir sub-asesmen spesialis
                        </span>
                        {!isSubAsesmenEnabled && (
                            <span className="text-[11px] text-muted-foreground">
                                {isFetching ? 'Memuat status...' : 'Simpan asesmen terlebih dahulu untuk mengaktifkan'}
                            </span>
                        )}
                    </div>
                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-5">
                        {(
                            [
                                ['Kebidanan', Stethoscope],
                                ['Neonatus', Baby],
                                ['Geriatri', UserCheck],
                                ['UGD', Activity],
                                ['Primary Survey', HeartPulse],
                            ] as const
                        ).map(([label, Icon]) => {
                            const active = asesmenLanjutan.subAsesmenAktif === label

                            return (
                                <Button
                                    key={label}
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    disabled={!isSubAsesmenEnabled}
                                    onClick={() =>
                                        setAsesmenLanjutan((prev) => ({
                                            ...prev,
                                            subAsesmenAktif:
                                                prev.subAsesmenAktif === label
                                                    ? null
                                                    : (label as AsesmenLanjutanState['subAsesmenAktif']),
                                        }))
                                    }
                                    className={cn(
                                        'h-8 justify-center gap-1.5 text-xs font-medium',
                                        active
                                            ? 'border-teal-700 bg-teal-50 text-teal-900'
                                            : 'text-foreground',
                                    )}
                                >
                                    <Icon
                                        className={cn('size-3.5 shrink-0', active ? 'text-teal-800' : 'text-muted-foreground')}
                                    />
                                    {label}
                                </Button>
                            )
                        })}
                    </div>
                </div>

                <div className="space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                        <Label htmlFor="langkah-pencegahan" className="text-xs font-medium">
                            Langkah pencegahan risiko jatuh
                        </Label>
                        <span className="text-[11px] text-muted-foreground">Terisi otomatis saat risiko dipilih</span>
                    </div>
                    <Textarea
                        id="langkah-pencegahan"
                        value={risikoJatuh.langkahPencegahan}
                        onChange={(e) => setRisikoJatuh((prev) => ({ ...prev, langkahPencegahan: e.target.value }))}
                        placeholder="Terisi saat risiko jatuh dipilih, atau tulis langkah pencegahan"
                        className="min-h-20 text-xs"
                    />
                </div>

                <Separator />

                <div className="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                    <p className="text-[11px] text-muted-foreground">
                        Pastikan keluhan utama, riwayat penyakit sekarang, dan skrining risiko telah terisi sebelum
                        menyimpan.
                    </p>
                </div>
            </CardContent>
        </Card>
    )
}
