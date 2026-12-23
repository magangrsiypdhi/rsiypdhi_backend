import { useForm } from '@tanstack/react-form'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Activity, Ruler, Save } from 'lucide-react'
import { useParams, useSearchParams } from '~/lib/router'
import { VitalSignSkeleton } from '~/components/loading-skeletons'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '~/components/ui/card'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '~/components/ui/select'
import { Separator } from '~/components/ui/separator'
import { toast } from '~/components/ui/toast'
import { api } from '~/lib/axios'
import type { GetVitalSignResponse, VitalSignFormValues } from './types'
import { initialVitalSignValues, mapVitalSign, mapVitalSignPayload } from './utils'

const KEADAAN_UMUM_OPTIONS = ['Baik', 'Sedang', 'Lemah', 'Buruk'] as const

const KESADARAN_OPTIONS = [
    { value: 'Compos Mentis', label: 'Compos Mentis (CM)' },
    { value: 'Apatis', label: 'Apatis' },
    { value: 'Somnolen', label: 'Somnolen' },
    { value: 'Sopor', label: 'Sopor' },
    { value: 'Coma', label: 'Coma' },
] as const

export default function VitalSign() {
    const { pasien_id } = useParams()
    const [s] = useSearchParams()

    // _HARDCODED fallback
    const pasienId = pasien_id ?? '041100002794'
    const trxId = s.get('trx_id') ?? '051000006514201311182042'

    const {
        data: vitalSignData,
        isPending,
        isError,
    } = useQuery({
        queryKey: ['get-vital-sign', pasienId, trxId],
        queryFn: async () => {
            const response = await api.get<GetVitalSignResponse>(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/vital_sign`, {
                params: { trx_id: trxId, list_riwayat_subyear: 15 },
            })

            return response.data.vital_sign_data
        },
    })

    if (isPending) {
        return <VitalSignSkeleton />
    }

    if (isError) {
        return <div className="p-4 text-xs text-destructive">Gagal memuat data vital sign.</div>
    }

    return (
        <VitalSignForm
            key={`${pasienId}-${trxId}`}
            pasienId={pasienId}
            trxId={trxId}
            defaultValues={vitalSignData ? mapVitalSign(vitalSignData) : initialVitalSignValues}
        />
    )
}

type VitalSignFormProps = {
    pasienId: string
    trxId: string
    defaultValues: VitalSignFormValues
}

function VitalSignForm({ pasienId, trxId, defaultValues }: VitalSignFormProps) {
    const queryClient = useQueryClient()

    const { mutateAsync, isPending } = useMutation({
        mutationKey: ['save-vital-sign', pasienId, trxId],
        mutationFn: async (payload: VitalSignFormValues) => {
            const requestPayload = mapVitalSignPayload(payload)
            const response = await api.post(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/vital_sign`, requestPayload, {
                params: { trx_id: trxId },
            })

            return response.data
        },
        onSuccess: () => {
            queryClient.invalidateQueries({
                queryKey: ['get-vital-sign', pasienId, trxId],
            })
        },
    })

    const form = useForm({
        defaultValues,
        onSubmit: async ({ value }) => {
            try {
                await mutateAsync(value)

                toast.add({
                    type: 'success',
                    description: 'Berhasil menyimpan vital sign',
                })
            } catch {
                toast.add({
                    type: 'error',
                    description: 'Gagal menyimpan vital sign',
                })
            }
        },
    })

    const vitalNumericFields = [
        {
            name: 'nadi' as const,
            id: 'vs-nadi',
            label: 'Nadi',
            placeholder: '80',
            unit: 'x/mnt',
            inputMode: 'numeric' as const,
            paddingRight: 'pr-12',
        },
        {
            name: 'resp' as const,
            id: 'vs-resp',
            label: 'Respirasi (RR)',
            placeholder: '20',
            unit: 'x/mnt',
            inputMode: 'numeric' as const,
            paddingRight: 'pr-12',
        },
        {
            name: 'suhu' as const,
            id: 'vs-suhu',
            label: 'Suhu Tubuh',
            placeholder: '36.5',
            unit: '°C',
            inputMode: 'decimal' as const,
            paddingRight: 'pr-9',
        },
        {
            name: 'spo2' as const,
            id: 'vs-spo2',
            label: 'Saturasi (SpO2)',
            placeholder: '98',
            unit: '%',
            inputMode: 'numeric' as const,
            paddingRight: 'pr-8',
        },
    ]

    const antropometriFields = [
        {
            name: 'nyeri' as const,
            id: 'vs-nyeri',
            label: 'Skala Nyeri',
            placeholder: '0',
            unit: '/ 10',
            inputMode: 'numeric' as const,
            paddingRight: 'pr-10',
        },
        {
            name: 'bb' as const,
            id: 'vs-bb',
            label: 'Berat Badan',
            placeholder: '60',
            unit: 'kg',
            inputMode: 'decimal' as const,
            paddingRight: 'pr-9',
        },
        {
            name: 'tb' as const,
            id: 'vs-tb',
            label: 'Tinggi Badan',
            placeholder: '165',
            unit: 'cm',
            inputMode: 'decimal' as const,
            paddingRight: 'pr-9',
        },
        {
            name: 'lk' as const,
            id: 'vs-lk',
            label: 'Lingkar Kepala',
            placeholder: '54',
            unit: 'cm',
            inputMode: 'decimal' as const,
            paddingRight: 'pr-9',
        },
    ]

    return (
        <form
            className="space-y-3 p-px text-xs"
            onSubmit={(e) => {
                e.preventDefault()
                e.stopPropagation()
                void form.handleSubmit()
            }}
        >
            <div className="mr-4 flex justify-end">
                <Button type="submit" disabled={isPending} className="gap-2 bg-emerald-700 text-white hover:bg-emerald-800">
                    <Save className="size-4" />
                    {isPending ? 'Menyimpan...' : 'Simpan Data'}
                </Button>
            </div>

            {/* CARD 1: TANDA-TANDA VITAL - 1 LAPISAN */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <Activity className="size-4 shrink-0 text-emerald-700" />
                        <span>Tanda-Tanda Vital</span>
                    </CardTitle>
                    <CardAction>
                        <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                            Vital Sign
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2 md:grid-cols-4">
                        <form.Field
                            name="keadaanUmum"
                            children={(field) => (
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="vs-ku" className="text-xs font-medium">
                                        Keadaan Umum (KU)
                                    </Label>
                                    <Select value={field.state.value} onValueChange={(value) => field.handleChange(value ?? '')}>
                                        <SelectTrigger id="vs-ku" className="h-8 w-full text-xs">
                                            <SelectValue placeholder="Pilih keadaan umum" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {KEADAAN_UMUM_OPTIONS.map((ku) => (
                                                <SelectItem key={ku} value={ku} className="text-xs">
                                                    {ku}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                        />

                        <form.Field
                            name="kesadaran"
                            children={(field) => (
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="vs-kesadaran" className="text-xs font-medium">
                                        Kesadaran
                                    </Label>
                                    <Select value={field.state.value} onValueChange={(value) => field.handleChange(value ?? '')}>
                                        <SelectTrigger id="vs-kesadaran" className="h-8 w-full text-xs">
                                            <SelectValue placeholder="Pilih kesadaran" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {KESADARAN_OPTIONS.map((item) => (
                                                <SelectItem key={item.value} value={item.value} className="text-xs">
                                                    {item.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                        />

                        <div className="flex flex-col gap-1 sm:col-span-2">
                            <div className="flex items-center justify-between">
                                <Label htmlFor="vs-sistolik" className="text-xs font-medium">
                                    Tekanan Darah
                                </Label>
                                <span className="font-mono text-[11px] text-muted-foreground">mmHg</span>
                            </div>
                            <div className="flex items-center gap-2">
                                <form.Field
                                    name="sistolik"
                                    children={(field) => (
                                        <div className="relative flex-1">
                                            <Input
                                                id="vs-sistolik"
                                                aria-label="Sistolik"
                                                inputMode="numeric"
                                                placeholder="120"
                                                value={field.state.value}
                                                onChange={(e) => field.handleChange(e.target.value)}
                                                className="h-8 pr-12 font-mono text-xs"
                                            />
                                            <span className="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-[10px] text-muted-foreground">
                                                Sistolik
                                            </span>
                                        </div>
                                    )}
                                />
                                <span className="font-semibold text-muted-foreground">/</span>
                                <form.Field
                                    name="diastolik"
                                    children={(field) => (
                                        <div className="relative flex-1">
                                            <Input
                                                id="vs-diastolik"
                                                aria-label="Diastolik"
                                                inputMode="numeric"
                                                placeholder="80"
                                                value={field.state.value}
                                                onChange={(e) => field.handleChange(e.target.value)}
                                                className="h-8 pr-14 font-mono text-xs"
                                            />
                                            <span className="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-[10px] text-muted-foreground">
                                                Diastolik
                                            </span>
                                        </div>
                                    )}
                                />
                            </div>
                        </div>

                        {vitalNumericFields.map(({ name, id, label, placeholder, unit, inputMode, paddingRight }) => (
                            <form.Field
                                key={id}
                                name={name}
                                children={(field) => (
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor={id} className="text-xs font-medium">
                                            {label}
                                        </Label>
                                        <div className="relative">
                                            <Input
                                                id={id}
                                                inputMode={inputMode}
                                                placeholder={placeholder}
                                                value={field.state.value}
                                                onChange={(e) => field.handleChange(e.target.value)}
                                                className={`h-8 font-mono text-xs ${paddingRight}`}
                                            />
                                            <span className="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-[11px] text-muted-foreground">
                                                {unit}
                                            </span>
                                        </div>
                                    </div>
                                )}
                            />
                        ))}
                    </div>
                </CardContent>
            </Card>

            {/* CARD 2: ANTROPOMETRI & SKALA NYERI - 1 LAPISAN */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <Ruler className="size-4 shrink-0 text-emerald-700" />
                        <span>Antropometri &amp; Skala Nyeri</span>
                    </CardTitle>
                    <CardAction>
                        <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                            Antropometri
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        {antropometriFields.map(({ name, id, label, placeholder, unit, inputMode, paddingRight }) => (
                            <form.Field
                                key={id}
                                name={name}
                                children={(field) => (
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor={id} className="text-xs font-medium">
                                            {label}
                                        </Label>
                                        <div className="relative">
                                            <Input
                                                id={id}
                                                inputMode={inputMode}
                                                placeholder={placeholder}
                                                value={field.state.value}
                                                onChange={(e) => field.handleChange(e.target.value)}
                                                className={`h-8 font-mono text-xs ${paddingRight}`}
                                            />
                                            <span className="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-[11px] text-muted-foreground">
                                                {unit}
                                            </span>
                                        </div>
                                    </div>
                                )}
                            />
                        ))}
                    </div>
                </CardContent>
            </Card>
        </form>
    )
}
