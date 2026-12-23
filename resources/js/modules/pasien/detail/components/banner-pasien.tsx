import { useQuery, useQueryClient } from '@tanstack/react-query'
import { memo, useMemo } from 'react'
import { useParams, useSearchParams } from '~/lib/router'

import { Avatar, AvatarFallback, AvatarImage } from '~/components/ui/avatar'
import { Badge } from '~/components/ui/badge'
import { ButtonGroup, ButtonGroupText } from '~/components/ui/button-group'
import { Card, CardContent } from '~/components/ui/card'
import { api } from '~/lib/axios'
import { parseCatatanKlinis } from '../../list/components/tables/utils'

type BannerPatient = {
    pasien_id: string
    name: string
    rm_number: string
    address: string
    religion: string
    weight_kg: number
    height_cm: number
    insurance: string
    birth_date: string
    age: string
    age_years: number | null
    gender: string
    allergies: string[]
    avatar_url: string
    occupation: string
    card_no: string
    status: string
}

type BannerVisit = {
    type: string
    category: string
    unit: string
    poli_id: string
    poli_name: string
    dr_id: string
    transaction_no: string
    no_sep: string
    date: string
    doctor: string
    is_hd: boolean
    jenis_gizi: string
    jenis_risiko_jatuh: string
}

type BannerResponse = {
    patient: BannerPatient
    visit: BannerVisit
}

type BannerListCacheItem = {
    no_rm?: string
    pasien_id?: string
    name?: string
    address?: string
    tipe_pasien?: string
    umur?: string
    catatan?: string
}

const SummaryField = memo(function SummaryField({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-center justify-between gap-4 whitespace-nowrap">
            <span className="shrink-0 text-xs font-normal text-muted-foreground">{label}</span>
            <span className="text-right text-xs font-medium">{value}</span>
        </div>
    )
})

export const PatientBanner = memo(function PatientBanner() {
    const params = useParams<{ pasien_id?: string; rmId?: string; pasienId?: string }>()
    const [searchParams] = useSearchParams()
    const targetId = params.pasien_id ?? params.rmId ?? params.pasienId
    const medisId =
        searchParams.get('trx_id') ?? searchParams.get('medisId') ?? searchParams.get('medis_id') ?? undefined
    const queryClient = useQueryClient()

    const placeholderData = useMemo<BannerResponse | undefined>(() => {
        if (!targetId) return undefined

        const cachedLists = queryClient.getQueriesData<{ data?: BannerListCacheItem[] }>({
            queryKey: ['pasien-list'],
        })

        for (const [, listResponse] of cachedLists) {
            const found = listResponse?.data?.find(
                (item) => String(item.no_rm) === targetId || String(item.pasien_id) === targetId,
            )
            if (found) {
                const alergiText = parseCatatanKlinis(found.catatan)?.teks.replace(/^Alergi:\s*/i, '')
                const insurance =
                    String(found.tipe_pasien ?? 'Umum').toUpperCase() === 'BPJS'
                        ? 'BPJS'
                        : String(found.tipe_pasien ?? 'Umum')

                return {
                    patient: {
                        pasien_id: String(found.pasien_id ?? targetId),
                        name: String(found.name ?? 'Memuat...'),
                        rm_number: String(found.no_rm ?? targetId),
                        address: String(found.address ?? '...'),
                        religion: '...',
                        weight_kg: 0,
                        height_cm: 0,
                        insurance,
                        birth_date: '...',
                        age: String(found.umur ?? '0 th'),
                        age_years: null,
                        gender: '...',
                        allergies: alergiText ? [alergiText] : [],
                        avatar_url: '',
                        occupation: '...',
                        card_no: '',
                        status: 'Aktif',
                    },
                    visit: {
                        type: 'Rawat Jalan',
                        category: 'Umum',
                        unit: '_',
                        poli_id: '',
                        poli_name: '',
                        dr_id: '',
                        transaction_no: '-',
                        no_sep: '-',
                        date: '_',
                        doctor: '_',
                        is_hd: false,
                        jenis_gizi: 'dewasa',
                        jenis_risiko_jatuh: 'dewasa',
                    },
                }
            }
        }
        return undefined
    }, [queryClient, targetId])

    const { data, isLoading, isError, error } = useQuery({
        queryKey: ['banner-pasien', targetId, medisId],
        enabled: Boolean(targetId),
        placeholderData,
        staleTime: 5 * 60_000,
        gcTime: 15 * 60_000,
        refetchOnWindowFocus: false,
        queryFn: async ({ signal }) => {
            const response = await api.get<BannerResponse>(`/api/rawat_jalan/pasien/${targetId}/banner`, {
                params: medisId ? { medis_id: medisId } : undefined,
                signal,
            })

            return response.data
        },
    })

    if (!targetId) {
        return (
            <Card className="gap-0 border-destructive/40 bg-destructive/5 py-3 shadow-none">
                <CardContent className="px-3 text-xs text-destructive">
                    Parameter ID pasien tidak ditemukan pada URL route.
                </CardContent>
            </Card>
        )
    }

    if (isLoading && !data) {
        return <div className="h-22 animate-pulse rounded-xl border bg-muted/40" />
    }

    if ((isError && !data) || !data?.patient) {
        return (
            <Card className="gap-0 border-destructive/40 bg-destructive/5 py-3 shadow-none">
                <CardContent className="px-3 text-xs text-destructive">
                    Gagal memuat data identitas pasien
                    {error instanceof Error ? `: ${error.message}` : '.'}
                </CardContent>
            </Card>
        )
    }

    const { patient, visit } = data

    const initials = patient.name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((n) => n[0])
        .join('')
        .toUpperCase()

    return (
        <Card className="gap-0 py-2 shadow-none">
            <CardContent className="flex flex-col justify-between gap-3 px-3 text-xs lg:flex-row lg:items-center">
                {/* Avatar + BB/TB */}
                <div className="flex shrink-0 flex-col items-center gap-1">
                    <div className="relative">
                        <Avatar className="size-12">
                            <AvatarImage src={patient.avatar_url} alt={patient.name} />
                            <AvatarFallback className="text-xs">{initials || 'PS'}</AvatarFallback>
                        </Avatar>
                        <Badge className="absolute -bottom-1.5 left-1/2 h-4 -translate-x-1/2 px-1.5 text-[10px] text-white">
                            {patient.religion}
                        </Badge>
                    </div>
                    <ButtonGroup className="mt-1">
                        <ButtonGroupText className="h-5 px-1.5 text-[10px]">{patient.weight_kg}kg</ButtonGroupText>
                        <ButtonGroupText className="h-5 px-1.5 text-[10px]">{patient.height_cm}cm</ButtonGroupText>
                    </ButtonGroup>
                </div>

                {/* Identitas */}
                <div className="flex min-w-0 flex-[1.5] flex-col gap-1.5 xl:max-w-180">
                    {/* Baris 1: Nama, RM, Alergi */}
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-medium text-foreground capitalize">{patient.name} </span>
                        <span className="font-mono font-normal text-muted-foreground">({patient.rm_number})</span>

                        <Badge variant="destructive" className="h-5 px-1.5 text-[10px]">
                            Alergi:{' '}
                            {patient.allergies.length > 0 ? patient.allergies.join(', ') : 'Tidak ada data alergi'}
                        </Badge>
                    </div>

                    {/* Baris 2: Demografi */}
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted-foreground">
                        <span className="font-medium text-foreground">{patient.gender}</span>
                        <span>•</span>
                        <span>
                            {patient.birth_date} ({patient.age})
                        </span>
                    </div>

                    {/* Baris 3: Alamat */}
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs">
                        <span className="font-semibold text-foreground capitalize">{patient.address}</span>
                    </div>
                </div>

                {/* Penjamin & SEP */}
                <div className="flex shrink-0 flex-col gap-1.5">
                    <span className="font-mono font-medium text-foreground">
                        {patient.insurance} {patient.card_no}
                    </span>
                    <span className="font-mono font-medium text-foreground">SEP: {visit.no_sep}</span>
                </div>

                {/* Ringkasan transaksi */}
                <div className="w-fit min-w-60 shrink-0 rounded-md border bg-background/60 px-2.5 py-1.5">
                    <div className="flex flex-col gap-0.5">
                        <SummaryField label="Tanggal" value={visit.date} />
                        <SummaryField label="Dokter" value={visit.doctor} />
                        <SummaryField label="Poli" value={visit.unit} />
                    </div>
                </div>
            </CardContent>
        </Card>
    )
})
