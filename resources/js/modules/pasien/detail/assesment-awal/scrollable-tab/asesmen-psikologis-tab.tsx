import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Brain, ChevronUp } from 'lucide-react'
import { useEffect, useState, type Dispatch, type SetStateAction } from 'react'
import { Button } from '~/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '~/components/ui/card'
import { Checkbox } from '~/components/ui/checkbox'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { Separator } from '~/components/ui/separator'
import { Tabs, TabsList, TabsTrigger } from '~/components/ui/tabs'
import { toast } from '~/components/ui/toast'
import { api } from '~/lib/axios'
import type { PsikososialResponse, PsikososialState } from './types'

type AsesmenPsikologisSectionProps = {
    pasienId: string
    medisId: string
    riwayatPengobatan: boolean
    setRiwayatPengobatan: Dispatch<SetStateAction<boolean>>
    obatDipakai: string
    setObatDipakai: Dispatch<SetStateAction<string>>
    registerGetter?: (getter: () => PsikososialState) => void
}

const EMOSI_OPTIONS = ['Tenang', 'Cemas', 'Takut', 'Marah', 'Sedih', 'Kecenderungan Bunuh Diri'] as const
const TEMPAT_TINGGAL_OPTIONS = ['Sendiri', 'Keluarga', 'Lainnya'] as const
const EKONOMI_OPTIONS = ['Baik', 'Cukup', 'Kurang'] as const

const INITIAL_PSIKOSOSIAL: PsikososialState = {
    isOpen: true,
    emosi: 'Tenang',
    kecenderunganBunuhDiri: false,
    masalahPerilaku: false,
    masalahPerilakuKeterangan: '',
    hubunganKeluargaBaik: true,
    tempatTinggal: 'Keluarga',
    tempatTinggalKeterangan: '',
    bimbinganSpiritual: true,
    bimbinganIbadah: true,
    nilaiKebudayaanKhusus: false,
    nilaiKebudayaanKhususKeterangan: '',
    statusEkonomi: 'Baik',
    riwayatGangguanJiwa: false,
    riwayatGangguanJiwaKeterangan: '',
    riwayatKeluargaGangguanJiwa: false,
}

function mapEmosiFromApi(val?: string): PsikososialState['emosi'] {
    const lower = (val ?? '').trim().toLowerCase()
    return EMOSI_OPTIONS.find((item) => item.toLowerCase() === lower) ?? 'Tenang'
}

function mapTempatTinggalFromApi(val?: string): PsikososialState['tempatTinggal'] {
    const lower = (val ?? '').trim().toLowerCase()
    if (lower === 'sendiri' || lower.startsWith('tinggal di rumah sendiri')) return 'Sendiri'
    if (lower.startsWith('lainnya')) return 'Lainnya'
    return 'Keluarga'
}

function mapEkonomiFromApi(val?: string): PsikososialState['statusEkonomi'] {
    const lower = (val ?? '').trim().toLowerCase()
    return EKONOMI_OPTIONS.find((item) => item.toLowerCase() === lower) ?? 'Baik'
}

export function AsesmenPsikologisSection({
    pasienId,
    medisId,
    riwayatPengobatan,
    setRiwayatPengobatan,
    obatDipakai,
    setObatDipakai,
    registerGetter,
}: AsesmenPsikologisSectionProps) {
    const queryClient = useQueryClient()
    const [psikososial, setPsikososial] = useState<PsikososialState>(INITIAL_PSIKOSOSIAL)

    useEffect(() => {
        registerGetter?.(() => psikososial)
    }, [psikososial, registerGetter])

    const { data: apiData, isFetching } = useQuery({
        queryKey: ['asesmen-psikososial', pasienId, medisId],
        enabled: Boolean(pasienId && medisId),
        staleTime: 60_000,
        refetchOnWindowFocus: false,
        queryFn: async ({ signal }) => {
            const response = await api.get<PsikososialResponse>(
                `/api/rawat_jalan/pasien/${pasienId}/asesmen_awal/psikososial`,
                { params: { medis_id: medisId }, signal },
            )

            return response.data
        },
    })

    useEffect(() => {
        if (!apiData) return

        setPsikososial((prev) => ({
            ...prev,
            emosi: mapEmosiFromApi(apiData.ass_psikologis),
            masalahPerilaku: Boolean(apiData.masalah_perilaku),
            masalahPerilakuKeterangan: apiData.masalah_perilaku_keterangan ?? '',
            hubunganKeluargaBaik: (apiData.hub_dengan_keluarga ?? 'baik').trim().toLowerCase() !== 'tidak baik',
            tempatTinggal: mapTempatTinggalFromApi(apiData.tempat_tinggal),
            tempatTinggalKeterangan: apiData.tempat_tinggal_keterangan ?? '',
            bimbinganSpiritual: apiData.bimbingan_spiritual ?? prev.bimbinganSpiritual,
            bimbinganIbadah: apiData.bimbingan_ibadah ?? prev.bimbinganIbadah,
            nilaiKebudayaanKhusus: Boolean(apiData.nilai_keyakinan),
            nilaiKebudayaanKhususKeterangan: apiData.nilai_keyakinan_keterangan ?? '',
            statusEkonomi: mapEkonomiFromApi(apiData.status_ekonomi),
            riwayatGangguanJiwa: Boolean(apiData.gangguan_jiwa),
            riwayatKeluargaGangguanJiwa: Boolean(apiData.keluarga_gangguan_jiwa),
        }))
        setRiwayatPengobatan(Boolean(apiData.riwayat_pengobatan))
        setObatDipakai(apiData.obat_dipakai ?? '')
    }, [apiData, setRiwayatPengobatan, setObatDipakai])

    const saveMutation = useMutation({
        mutationFn: async () => {
            if (!pasienId || !medisId) return

            await api.post(`/api/rawat_jalan/pasien/${pasienId}/asesmen_awal/psikososial`, {
                medis_id: medisId,
                ass_psikologis: psikososial.emosi.toLowerCase(),
                masalah_perilaku: psikososial.masalahPerilaku,
                masalah_perilaku_keterangan: psikososial.masalahPerilakuKeterangan,
                gangguan_jiwa: psikososial.riwayatGangguanJiwa,
                keluarga_gangguan_jiwa: psikososial.riwayatKeluargaGangguanJiwa,
                hub_dengan_keluarga: psikososial.hubunganKeluargaBaik ? 'baik' : 'tidak baik',
                tempat_tinggal: psikososial.tempatTinggal.toLowerCase(),
                tempat_tinggal_keterangan: psikososial.tempatTinggalKeterangan,
                status_ekonomi: psikososial.statusEkonomi.toLowerCase(),
                bimbingan_spiritual: psikososial.bimbinganSpiritual,
                bimbingan_ibadah: psikososial.bimbinganIbadah,
                nilai_keyakinan: psikososial.nilaiKebudayaanKhusus,
                nilai_keyakinan_keterangan: psikososial.nilaiKebudayaanKhususKeterangan,
                riwayat_pengobatan: riwayatPengobatan,
                obat_dipakai: obatDipakai,
            })
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: ['asesmen-psikososial', pasienId, medisId] })
            toast.add({ type: 'success', description: 'Asesmen psikososial berhasil disimpan.' })
        },
        onError: () => {
            toast.add({ type: 'error', description: 'Gagal menyimpan asesmen psikososial.' })
        },
    })

    return (
        <Card className="gap-0 py-0 shadow-none">
            <CardHeader className="flex flex-row items-center justify-between gap-2 px-3 py-2.5">
                <div className="flex flex-wrap items-center gap-2">
                    <Brain className="size-4 shrink-0 text-muted-foreground" />
                    <CardTitle className="text-sm font-medium">
                        Asesmen Psikologis &amp; Status Psikososial Ekonomi
                    </CardTitle>
                    <span className="text-[11px] text-muted-foreground">
                        {isFetching
                            ? 'Memuat...'
                            : `Emosi: ${psikososial.emosi} · Ekonomi: ${psikososial.statusEkonomi}`}
                    </span>
                </div>
                <Button type="button" variant="ghost" size="icon-xs" aria-label="Toggle Asesmen Psikososial">
                    <ChevronUp className="size-4 text-muted-foreground" />
                </Button>
            </CardHeader>

            <CardContent className="grid grid-cols-1 divide-y p-0 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                {/* Kolom Kiri */}
                <div className="space-y-3 p-3">
                    <div className="flex items-center justify-between gap-2">
                        <span className="block text-xs font-medium text-foreground">Asesmen psikologis</span>
                        <Button
                            type="button"
                            size="xs"
                            variant="outline"
                            disabled={!medisId || saveMutation.isPending}
                            onClick={() => saveMutation.mutate()}
                            className="h-7 px-2.5 text-xs"
                        >
                            {saveMutation.isPending ? 'Menyimpan...' : 'Simpan Psikososial'}
                        </Button>
                    </div>

                    <div className="space-y-1.5">
                        <span className="block text-xs font-medium">Status emosional saat ini</span>
                        <Tabs
                            value={psikososial.emosi}
                            onValueChange={(v) =>
                                setPsikososial((prev) => ({ ...prev, emosi: v as PsikososialState['emosi'] }))
                            }
                            className="shrink-0"
                        >
                            <TabsList className="flex-wrap">
                                {EMOSI_OPTIONS.map((emosi) => (
                                    <TabsTrigger key={emosi} value={emosi}>
                                        <span className="text-xs tracking-tight">{emosi}</span>
                                    </TabsTrigger>
                                ))}
                            </TabsList>
                        </Tabs>
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="psiko-perilaku"
                                checked={psikososial.masalahPerilaku}
                                onCheckedChange={(checked) =>
                                    setPsikososial((prev) => ({ ...prev, masalahPerilaku: checked === true }))
                                }
                                className="cursor-pointer"
                            />
                            <Label htmlFor="psiko-perilaku" className="cursor-pointer text-xs font-normal">
                                Masalah perilaku
                            </Label>
                        </div>

                        {psikososial.masalahPerilaku && (
                            <Input
                                aria-label="Keterangan masalah perilaku"
                                value={psikososial.masalahPerilakuKeterangan}
                                onChange={(e) =>
                                    setPsikososial((prev) => ({
                                        ...prev,
                                        masalahPerilakuKeterangan: e.target.value,
                                    }))
                                }
                                placeholder="Sebutkan masalah perilaku pasien"
                                className="h-8 text-xs"
                            />
                        )}
                    </div>

                    <Separator />

                    <div className="space-y-2.5">
                        <span className="block text-xs font-medium text-foreground">Status psikososial dan ekonomi</span>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="sosial-keluarga-baik"
                                checked={psikososial.hubunganKeluargaBaik}
                                onCheckedChange={(checked) =>
                                    setPsikososial((prev) => ({ ...prev, hubunganKeluargaBaik: checked === true }))
                                }
                                className="cursor-pointer"
                            />
                            <Label htmlFor="sosial-keluarga-baik" className="cursor-pointer text-xs font-normal">
                                Hubungan pasien dengan keluarga baik
                            </Label>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Tabs
                                value={psikososial.tempatTinggal}
                                onValueChange={(v) =>
                                    setPsikososial((prev) => ({
                                        ...prev,
                                        tempatTinggal: v as PsikososialState['tempatTinggal'],
                                    }))
                                }
                                className="shrink-0"
                            >
                                <TabsList>
                                    {TEMPAT_TINGGAL_OPTIONS.map((tempat) => (
                                        <TabsTrigger key={tempat} value={tempat}>
                                            <span className="text-xs tracking-tight">{tempat}</span>
                                        </TabsTrigger>
                                    ))}
                                </TabsList>
                            </Tabs>

                            {psikososial.tempatTinggal === 'Lainnya' && (
                                <Input
                                    aria-label="Keterangan tempat tinggal lainnya"
                                    value={psikososial.tempatTinggalKeterangan}
                                    onChange={(e) =>
                                        setPsikososial((prev) => ({
                                            ...prev,
                                            tempatTinggalKeterangan: e.target.value,
                                        }))
                                    }
                                    placeholder="Sebutkan hubungan / tinggal bersama siapa"
                                    className="h-8 min-w-44 flex-1 text-xs"
                                />
                            )}
                        </div>
                    </div>
                </div>

                {/* Kolom Kanan */}
                <div className="space-y-3 p-3">
                    <span className="block text-xs font-medium text-foreground">
                        Dukungan spiritual &amp; kondisi ekonomi
                    </span>

                    <div className="space-y-2">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="sosial-spiritual"
                                checked={psikososial.bimbinganSpiritual}
                                onCheckedChange={(checked) =>
                                    setPsikososial((prev) => ({ ...prev, bimbinganSpiritual: checked === true }))
                                }
                                className="cursor-pointer"
                            />
                            <Label htmlFor="sosial-spiritual" className="cursor-pointer text-xs font-normal">
                                Bimbingan Spiritual: Motivasi Kesembuhan
                            </Label>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="sosial-ibadah"
                                checked={psikososial.bimbinganIbadah}
                                onCheckedChange={(checked) =>
                                    setPsikososial((prev) => ({ ...prev, bimbinganIbadah: checked === true }))
                                }
                                className="cursor-pointer"
                            />
                            <Label htmlFor="sosial-ibadah" className="cursor-pointer text-xs font-normal">
                                Bimbingan Ibadah
                            </Label>
                        </div>

                        <div className="space-y-2">
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="sosial-budaya"
                                    checked={psikososial.nilaiKebudayaanKhusus}
                                    onCheckedChange={(checked) =>
                                        setPsikososial((prev) => ({
                                            ...prev,
                                            nilaiKebudayaanKhusus: checked === true,
                                        }))
                                    }
                                    className="cursor-pointer"
                                />
                                <Label htmlFor="sosial-budaya" className="cursor-pointer text-xs font-normal">
                                    Ada Nilai Keyakinan / Kebudayaan Khusus
                                </Label>
                            </div>

                            {psikososial.nilaiKebudayaanKhusus && (
                                <Input
                                    aria-label="Keterangan nilai keyakinan atau kebudayaan khusus"
                                    value={psikososial.nilaiKebudayaanKhususKeterangan}
                                    onChange={(e) =>
                                        setPsikososial((prev) => ({
                                            ...prev,
                                            nilaiKebudayaanKhususKeterangan: e.target.value,
                                        }))
                                    }
                                    placeholder="Sebutkan nilai keyakinan / kebudayaan khusus"
                                    className="h-8 text-xs"
                                />
                            )}
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <span className="block text-xs font-medium">Status ekonomi</span>
                        <div className="flex flex-wrap items-center gap-4">
                            {EKONOMI_OPTIONS.map((ekonomi) => (
                                <div key={ekonomi} className="flex items-center gap-2">
                                    <Checkbox
                                        id={`ekonomi-${ekonomi.toLowerCase()}`}
                                        checked={psikososial.statusEkonomi === ekonomi}
                                        onCheckedChange={(checked) =>
                                            checked === true &&
                                            setPsikososial((prev) => ({ ...prev, statusEkonomi: ekonomi }))
                                        }
                                        className="cursor-pointer"
                                    />
                                    <Label
                                        htmlFor={`ekonomi-${ekonomi.toLowerCase()}`}
                                        className="cursor-pointer text-xs font-normal"
                                    >
                                        {ekonomi}
                                    </Label>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="space-y-2">
                        <div className="space-y-2">
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="jiwa-diri"
                                    checked={psikososial.riwayatGangguanJiwa}
                                    onCheckedChange={(checked) =>
                                        setPsikososial((prev) => ({ ...prev, riwayatGangguanJiwa: checked === true }))
                                    }
                                    className="cursor-pointer"
                                />
                                <Label htmlFor="jiwa-diri" className="cursor-pointer text-xs font-normal">
                                    Riwayat Gangguan Jiwa
                                </Label>
                            </div>

                            {psikososial.riwayatGangguanJiwa && (
                                <Input
                                    aria-label="Keterangan riwayat gangguan jiwa"
                                    value={psikososial.riwayatGangguanJiwaKeterangan}
                                    onChange={(e) =>
                                        setPsikososial((prev) => ({
                                            ...prev,
                                            riwayatGangguanJiwaKeterangan: e.target.value,
                                        }))
                                    }
                                    placeholder="Keterangan riwayat gangguan jiwa"
                                    className="h-8 text-xs"
                                />
                            )}
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="jiwa-keluarga"
                                checked={psikososial.riwayatKeluargaGangguanJiwa}
                                onCheckedChange={(checked) =>
                                    setPsikososial((prev) => ({
                                        ...prev,
                                        riwayatKeluargaGangguanJiwa: checked === true,
                                    }))
                                }
                                className="cursor-pointer"
                            />
                            <Label htmlFor="jiwa-keluarga" className="cursor-pointer text-xs font-normal">
                                Riwayat Keluarga Gangguan Jiwa
                            </Label>
                        </div>
                    </div>

                    <Separator />

                    <div className="space-y-2">
                        <span className="block text-xs font-medium text-foreground">Riwayat pengobatan</span>
                        <div className="flex flex-wrap items-center gap-2">
                            <Checkbox
                                id="riwayat-pengobatan"
                                checked={riwayatPengobatan}
                                onCheckedChange={(checked) => setRiwayatPengobatan(checked === true)}
                                className="cursor-pointer"
                            />
                            <Label htmlFor="riwayat-pengobatan" className="cursor-pointer text-xs font-normal">
                                Pasien sedang menjalani pengobatan
                            </Label>
                            {riwayatPengobatan && (
                                <Input
                                    aria-label="Obat yang dipakai"
                                    value={obatDipakai}
                                    onChange={(e) => setObatDipakai(e.target.value)}
                                    placeholder="Sebutkan obat yang dipakai"
                                    className="h-8 min-w-44 flex-1 text-xs"
                                />
                            )}
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    )
}
