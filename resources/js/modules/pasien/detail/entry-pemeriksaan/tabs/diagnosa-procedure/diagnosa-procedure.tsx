import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { FileCheck2, Plus, Stethoscope, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useParams, useSearchParams } from '~/lib/router'
import { DiagnosaProcedureSkeleton } from '~/components/loading-skeletons'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '~/components/ui/card'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { RadioGroup, RadioGroupItem } from '~/components/ui/radio-group'
import { Separator } from '~/components/ui/separator'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '~/components/ui/table'
import { toast } from '~/components/ui/toast'
import { api } from '~/lib/axios'
import { HARDCODED_PEMERIKSAAN_STATE } from '../mock-data'
import type {
    AddDiagnosaPayload,
    AddProsedurPayload,
    DeleteDiagnosaPayload,
    DeleteProsedurPayload,
    DiagnosaJenis,
    GetDiagnosaResponse,
    GetProsedurResponse,
    StatusKasusKey,
    UpdateStatusKasusPayload,
} from './types'

function formatNowDateTime() {
    const now = new Date()
    const pad = (n: number) => String(n).padStart(2, '0')
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`
}

export default function DiagnosaProsedur() {
    const { pasien_id } = useParams()
    const [s] = useSearchParams()
    const queryClient = useQueryClient()

    const state = HARDCODED_PEMERIKSAAN_STATE
    const isPoliRehab = ['PO10', 'PO17', 'PO23', 'PO19'].includes(state.poliId)

    // _HARDCODED fallback
    const pasienId = pasien_id ?? '041100002794'
    const trxId = s.get('trx_id') ?? '051000006514201311182042'
    const drId = 'DR001'
    const userId = 'USR001'

    // Form state Diagnosa
    const [kodeIcd10, setKodeIcd10] = useState('')
    const [namaDiagnosa, setNamaDiagnosa] = useState('')
    const [jenisDiagnosa, setJenisDiagnosa] = useState<DiagnosaJenis>('primer')
    const [deletingDiagnosa, setDeletingDiagnosa] = useState<string | null>(null)

    // Form state Prosedur
    const [kodeIcd9, setKodeIcd9] = useState('')
    const [namaProsedur, setNamaProsedur] = useState('')
    const [deletingProsedurId, setDeletingProsedurId] = useState<number | null>(null)

    // GET Diagnosa
    const {
        data: diagnosaData,
        isPending: isLoadingDiagnosa,
        isError: isErrorDiagnosa,
    } = useQuery({
        queryKey: ['get-diagnosa', pasienId, trxId],
        queryFn: async () => {
            const response = await api.get<GetDiagnosaResponse>(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/diagnosa`, {
                params: { trx_id: trxId },
            })
            return response.data
        },
    })

    // GET Prosedur
    const {
        data: prosedurData,
        isPending: isLoadingProsedur,
        isError: isErrorProsedur,
    } = useQuery({
        queryKey: ['get-prosedur', pasienId, trxId],
        queryFn: async () => {
            const response = await api.get<GetProsedurResponse>(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/prosedur`, {
                params: { trx_id: trxId },
            })
            return response.data
        },
    })

    // POST Add Diagnosa
    const { mutateAsync: addDiagnosa, isPending: isAddingDiagnosa } = useMutation({
        mutationKey: ['add-diagnosa', pasienId, trxId],
        mutationFn: async (payload: AddDiagnosaPayload) => {
            const response = await api.post(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/diagnosa`, payload)
            return response.data
        },
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['get-diagnosa', pasienId, trxId] })
        },
    })

    // POST Delete Diagnosa
    const { mutateAsync: deleteDiagnosa } = useMutation({
        mutationKey: ['delete-diagnosa', pasienId, trxId],
        mutationFn: async (payload: DeleteDiagnosaPayload) => {
            const response = await api.post(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/diagnosa/delete`, payload)
            return response.data
        },
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['get-diagnosa', pasienId, trxId] })
        },
    })

    // POST Update Status Kasus
    const { mutateAsync: updateStatusKasus, isPending: isUpdatingKasus } = useMutation({
        mutationKey: ['update-status-kasus', pasienId, trxId],
        mutationFn: async (payload: UpdateStatusKasusPayload) => {
            const response = await api.post(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/diagnosa/kasus`, payload)
            return response.data
        },
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['get-diagnosa', pasienId, trxId] })
        },
    })

    // POST Add Prosedur
    const { mutateAsync: addProsedur, isPending: isAddingProsedur } = useMutation({
        mutationKey: ['add-prosedur', pasienId, trxId],
        mutationFn: async (payload: AddProsedurPayload) => {
            const response = await api.post(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/prosedur`, payload)
            return response.data
        },
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['get-prosedur', pasienId, trxId] })
        },
    })

    // POST Delete Prosedur
    const { mutateAsync: deleteProsedur } = useMutation({
        mutationKey: ['delete-prosedur', pasienId, trxId],
        mutationFn: async (payload: DeleteProsedurPayload) => {
            const response = await api.post(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/prosedur/delete`, payload)
            return response.data
        },
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['get-prosedur', pasienId, trxId] })
        },
    })

    const diagnosaList = diagnosaData?.items ?? []
    const prosedurList = prosedurData?.items ?? []
    const statusKasusKey: StatusKasusKey = diagnosaData?.status_kasus_key ?? 'baru'
    const statusKasusValue = diagnosaData?.status_kasus ?? 0

    const handleChangeStatusKasus = async (value: string) => {
        const nextStatus = value === 'lama' ? 1 : 0
        try {
            await updateStatusKasus({
                trx_id: trxId,
                status_kasus: nextStatus,
            })
            toast.add({
                type: 'success',
                description: 'Status kasus berhasil diperbarui',
            })
        } catch {
            toast.add({
                type: 'error',
                description: 'Gagal memperbarui status kasus',
            })
        }
    }

    const handleAddDiagnosa = async () => {
        if (!kodeIcd10.trim() || !namaDiagnosa.trim()) {
            toast.add({
                type: 'error',
                description: 'Kode ICD-10 dan nama diagnosa wajib diisi',
            })
            return
        }

        try {
            await addDiagnosa({
                trx_id: trxId,
                pasien_id: pasienId,
                dr_id: drId,
                user_id: userId,
                perawatan: 'RJ',
                kode_icd10: kodeIcd10.trim(),
                diagnosa: namaDiagnosa.trim(),
                jenis: jenisDiagnosa,
                ps: jenisDiagnosa === 'primer' ? 1 : 0,
                status_kasus: statusKasusValue,
                note: '',
                dt_diagnosa: formatNowDateTime(),
            })

            setKodeIcd10('')
            setNamaDiagnosa('')
            toast.add({
                type: 'success',
                description: 'Berhasil menambahkan diagnosa',
            })
        } catch {
            toast.add({
                type: 'error',
                description: 'Gagal menambahkan diagnosa',
            })
        }
    }

    const handleDeleteDiagnosa = async (diagnosa: string) => {
        setDeletingDiagnosa(diagnosa)
        try {
            await deleteDiagnosa({
                trx_id: trxId,
                diagnosa,
            })
            toast.add({
                type: 'success',
                description: 'Berhasil menghapus diagnosa',
            })
        } catch {
            toast.add({
                type: 'error',
                description: 'Gagal menghapus diagnosa',
            })
        } finally {
            setDeletingDiagnosa(null)
        }
    }

    const handleAddProsedur = async () => {
        if (!kodeIcd9.trim() || !namaProsedur.trim()) {
            toast.add({
                type: 'error',
                description: 'Kode ICD-9 dan nama prosedur wajib diisi',
            })
            return
        }

        try {
            await addProsedur({
                trx_id: trxId,
                dr_id: drId,
                kode_icd9: kodeIcd9.trim(),
                nama: namaProsedur.trim(),
            })

            setKodeIcd9('')
            setNamaProsedur('')
            toast.add({
                type: 'success',
                description: 'Berhasil menambahkan prosedur',
            })
        } catch {
            toast.add({
                type: 'error',
                description: 'Gagal menambahkan prosedur',
            })
        }
    }

    const handleDeleteProsedur = async (id: number) => {
        setDeletingProsedurId(id)
        try {
            await deleteProsedur({
                trx_id: trxId,
                id: String(id),
            })
            toast.add({
                type: 'success',
                description: 'Berhasil menghapus prosedur',
            })
        } catch {
            toast.add({
                type: 'error',
                description: 'Gagal menghapus prosedur',
            })
        } finally {
            setDeletingProsedurId(null)
        }
    }

    if (isLoadingDiagnosa || isLoadingProsedur) {
        return <DiagnosaProcedureSkeleton />
    }

    if (isErrorDiagnosa || isErrorProsedur) {
        return <div className="p-4 text-xs text-destructive">Gagal memuat data diagnosa &amp; prosedur.</div>
    }

    return (
        <div className="space-y-3 p-px text-xs">
            {/* CARD 1: ASSESMENT / DIAGNOSA (ICD-10) - 1 LAPISAN */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <Stethoscope className="size-4 shrink-0 text-emerald-700" />
                        <span>Assesment / Diagnosa (ICD-10)</span>
                    </CardTitle>
                    <CardAction className="flex items-center gap-2">
                        <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                            {diagnosaList.length} Diagnosa
                        </Badge>
                        <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                            SOAP · A
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label htmlFor="dx-icd10" className="text-xs font-medium">
                                Kode ICD-10
                            </Label>
                            <Input
                                id="dx-icd10"
                                value={kodeIcd10}
                                onChange={(e) => setKodeIcd10(e.target.value)}
                                placeholder="J06.9"
                                className="h-8 font-mono text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-5">
                            <div className="flex items-center justify-between gap-2">
                                <Label htmlFor="dx-nama" className="shrink-0 text-xs font-medium">
                                    Nama Diagnosa
                                </Label>
                                <RadioGroup
                                    value={statusKasusKey}
                                    disabled={isUpdatingKasus}
                                    onValueChange={(value) => void handleChangeStatusKasus(value)}
                                    className="flex items-center gap-3"
                                >
                                    <div className="flex items-center gap-1.5">
                                        <RadioGroupItem value="baru" id="status-kasus-baru" className="size-3" />
                                        <Label htmlFor="status-kasus-baru" className="cursor-pointer text-[11px] font-normal">
                                            Kasus Baru
                                        </Label>
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        <RadioGroupItem value="lama" id="status-kasus-lama" className="size-3" />
                                        <Label htmlFor="status-kasus-lama" className="cursor-pointer text-[11px] font-normal">
                                            Kasus Lama
                                        </Label>
                                    </div>
                                </RadioGroup>
                            </div>
                            <Input
                                id="dx-nama"
                                value={namaDiagnosa}
                                onChange={(e) => setNamaDiagnosa(e.target.value)}
                                placeholder="Cari nama penyakit atau ketik diagnosa..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-3">
                            <Label className="text-xs font-medium">Jenis</Label>
                            <RadioGroup
                                value={jenisDiagnosa}
                                onValueChange={(value) => {
                                    if (value === 'primer' || value === 'sekunder' || value === 'banding') {
                                        setJenisDiagnosa(value)
                                    }
                                }}
                                className="flex h-8 flex-wrap items-center gap-x-2.5 gap-y-1"
                            >
                                <div className="flex items-center gap-1">
                                    <RadioGroupItem value="primer" id="jenis-diagnosa-primer" className="size-3" />
                                    <Label htmlFor="jenis-diagnosa-primer" className="cursor-pointer text-[11px] font-normal">
                                        Primer
                                    </Label>
                                </div>
                                <div className="flex items-center gap-1">
                                    <RadioGroupItem value="sekunder" id="jenis-diagnosa-sekunder" className="size-3" />
                                    <Label htmlFor="jenis-diagnosa-sekunder" className="cursor-pointer text-[11px] font-normal">
                                        Sekunder
                                    </Label>
                                </div>
                                <div className="flex items-center gap-1">
                                    <RadioGroupItem value="banding" id="jenis-diagnosa-banding" className="size-3" />
                                    <Label htmlFor="jenis-diagnosa-banding" className="cursor-pointer text-[11px] font-normal">
                                        {isPoliRehab ? 'Fungsi' : 'Banding'}
                                    </Label>
                                </div>
                            </RadioGroup>
                        </div>

                        <div className="flex items-end md:col-span-2">
                            <Button
                                type="button"
                                size="xs"
                                disabled={isAddingDiagnosa}
                                onClick={() => void handleAddDiagnosa()}
                                className="h-8 w-full gap-1 bg-emerald-700 text-xs font-medium text-white hover:bg-emerald-800"
                            >
                                <Plus className="size-3.5" />
                                <span>{isAddingDiagnosa ? 'Menyimpan...' : 'Diagnosa'}</span>
                            </Button>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 w-24 px-2.5 text-xs font-semibold">Jenis</TableHead>
                                    <TableHead className="h-8 w-24 px-2.5 text-xs font-semibold">ICD-10</TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">Diagnosa</TableHead>
                                    {diagnosaList.length > 0 && (
                                        <TableHead className="h-8 w-12 px-2 text-center text-xs font-semibold">Aksi</TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {diagnosaList.length > 0 ? (
                                    diagnosaList.map((dx) => (
                                        <TableRow key={`${dx.seq_no}-${dx.diagnosa}`}>
                                            <TableCell className="px-2.5 py-1.5">
                                                <Badge
                                                    variant={dx.jenis === 'primer' ? 'default' : 'secondary'}
                                                    className={dx.jenis === 'primer' ? 'bg-emerald-700 text-[10px]' : 'text-[10px]'}
                                                >
                                                    {dx.jenis_label}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 font-mono text-xs">{dx.icd10}</TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs font-medium">{dx.diagnosa}</TableCell>
                                            <TableCell className="px-2 py-1.5 text-center">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    disabled={deletingDiagnosa === dx.diagnosa}
                                                    onClick={() => void handleDeleteDiagnosa(dx.diagnosa)}
                                                    aria-label={`Hapus diagnosa ${dx.diagnosa}`}
                                                    className="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow className="hover:bg-transparent">
                                        <TableCell colSpan={3} className="h-16 text-center text-xs text-muted-foreground">
                                            Belum ada diagnosa diinput.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* CARD 2: PROSEDUR MEDIS / TATA LAKSANA KFR (ICD-9 CM) - 1 LAPISAN */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <FileCheck2 className="size-4 shrink-0 text-emerald-700" />
                        <span>{isPoliRehab ? 'Tata Laksana KFR (ICD-9 CM)' : 'Prosedur Medis (ICD-9 CM)'}</span>
                    </CardTitle>
                    <CardAction>
                        <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                            {prosedurList.length} Prosedur
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label htmlFor="proc-icd9" className="text-xs font-medium">
                                Kode ICD-9
                            </Label>
                            <Input
                                id="proc-icd9"
                                value={kodeIcd9}
                                onChange={(e) => setKodeIcd9(e.target.value)}
                                placeholder="89.03"
                                className="h-8 font-mono text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-8">
                            <Label htmlFor="proc-nama" className="text-xs font-medium">
                                Nama Prosedur
                            </Label>
                            <Input
                                id="proc-nama"
                                value={namaProsedur}
                                onChange={(e) => setNamaProsedur(e.target.value)}
                                placeholder="Cari prosedur ICD-9 CM..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex items-end md:col-span-2">
                            <Button
                                type="button"
                                size="xs"
                                disabled={isAddingProsedur}
                                onClick={() => void handleAddProsedur()}
                                className="h-8 w-full gap-1 bg-emerald-700 text-xs font-medium text-white hover:bg-emerald-800"
                            >
                                <Plus className="size-3.5" />
                                <span>{isAddingProsedur ? 'Menyimpan...' : 'Prosedur'}</span>
                            </Button>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 w-24 px-2.5 text-xs font-semibold">ICD-9</TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">Prosedur</TableHead>
                                    {prosedurList.length > 0 && (
                                        <TableHead className="h-8 w-12 px-2 text-center text-xs font-semibold">Aksi</TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {prosedurList.length > 0 ? (
                                    prosedurList.map((proc) => (
                                        <TableRow key={proc.id}>
                                            <TableCell className="px-2.5 py-1.5 font-mono text-xs">{proc.kode_icd9}</TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs font-medium">{proc.nama}</TableCell>
                                            <TableCell className="px-2 py-1.5 text-center">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    disabled={deletingProsedurId === proc.id}
                                                    onClick={() => void handleDeleteProsedur(proc.id)}
                                                    aria-label={`Hapus prosedur ${proc.nama}`}
                                                    className="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow className="hover:bg-transparent">
                                        <TableCell colSpan={2} className="h-16 text-center text-xs text-muted-foreground">
                                            Belum ada prosedur diinput.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>
        </div>
    )
}
