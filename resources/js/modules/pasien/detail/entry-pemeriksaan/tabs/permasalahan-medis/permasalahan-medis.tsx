import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ClipboardCheck, Plus, Target, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useParams, useSearchParams } from '~/lib/router'
import { PermasalahanMedisSkeleton } from '~/components/loading-skeletons'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '~/components/ui/card'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { Separator } from '~/components/ui/separator'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '~/components/ui/table'
import { Textarea } from '~/components/ui/textarea'
import { toast } from '~/components/ui/toast'
import { api } from '~/lib/axios'
import type { AddPermasalahanMedisPayload, DeletePermasalahanMedisPayload, GetPermasalahanMedisResponse } from './types'

export default function PermasalahanMedis() {
    const { pasien_id } = useParams()
    const [s] = useSearchParams()
    const queryClient = useQueryClient()

    // _HARDCODED fallback
    const pasienId = pasien_id ?? '041100002794'
    const trxId = s.get('trx_id') ?? '051000006514201311182042'

    const [namaMasalah, setNamaMasalah] = useState('')
    const [sasaran, setSasaran] = useState('')
    const [deletingId, setDeletingId] = useState<number | null>(null)

    const { data, isPending, isError } = useQuery({
        queryKey: ['get-permasalahan-medis', pasienId, trxId],
        queryFn: async () => {
            const response = await api.get<GetPermasalahanMedisResponse>(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/permasalahan_medis`, {
                params: { trx_id: trxId },
            })

            return response.data
        },
    })

    const { mutateAsync: addMasalah, isPending: isAdding } = useMutation({
        mutationKey: ['add-permasalahan-medis', pasienId, trxId],
        mutationFn: async (payload: AddPermasalahanMedisPayload) => {
            const response = await api.post(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/permasalahan_medis`, payload, {
                params: { trx_id: trxId },
            })

            return response.data
        },
        onSuccess: () => {
            queryClient.invalidateQueries({
                queryKey: ['get-permasalahan-medis', pasienId, trxId],
            })
        },
    })

    const { mutateAsync: deleteMasalah } = useMutation({
        mutationKey: ['delete-permasalahan-medis', pasienId, trxId],
        mutationFn: async (payload: DeletePermasalahanMedisPayload) => {
            const response = await api.post(`/api/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/permasalahan_medis/delete`, payload, {
                params: { trx_id: trxId },
            })

            return response.data
        },
        onSuccess: () => {
            queryClient.invalidateQueries({
                queryKey: ['get-permasalahan-medis', pasienId, trxId],
            })
        },
    })

    const handleTambah = async () => {
        if (!namaMasalah.trim()) {
            toast.add({
                type: 'error',
                description: 'Nama permasalahan medis wajib diisi',
            })

            return
        }

        try {
            await addMasalah({
                nama_masalah: namaMasalah.trim(),
                sasaran: sasaran.trim(),
            })

            setNamaMasalah('')
            setSasaran('')

            toast.add({
                type: 'success',
                description: 'Berhasil menambahkan permasalahan medis',
            })
        } catch {
            toast.add({
                type: 'error',
                description: 'Gagal menambahkan permasalahan medis',
            })
        }
    }

    const handleHapus = async (id: number) => {
        setDeletingId(id)

        try {
            await deleteMasalah({
                trx_id: trxId,
                id,
            })

            toast.add({
                type: 'success',
                description: 'Berhasil menghapus permasalahan medis',
            })
        } catch {
            toast.add({
                type: 'error',
                description: 'Gagal menghapus permasalahan medis',
            })
        } finally {
            setDeletingId(null)
        }
    }

    if (isPending) {
        return <PermasalahanMedisSkeleton />
    }

    if (isError) {
        return <div className="p-4 text-xs text-destructive">Gagal memuat data permasalahan medis.</div>
    }

    const items = data?.items ?? []
    const tolakUkur = data?.summary?.tolak_ukur ?? ''

    return (
        <div className="space-y-3 p-px text-xs">
            {/* CARD 1: DAFTAR PERMASALAHAN MEDIS & SASARAN - 1 LAPISAN */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <ClipboardCheck className="size-4 shrink-0 text-emerald-700" />
                        <span>Permasalahan Medis &amp; Sasaran</span>
                    </CardTitle>
                    <CardAction>
                        <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                            {items.length} Masalah
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="flex flex-col gap-1 md:col-span-5">
                            <Label htmlFor="pm-nama-masalah" className="text-xs font-medium">
                                Nama Permasalahan Medis
                            </Label>
                            <Input
                                id="pm-nama-masalah"
                                value={namaMasalah}
                                onChange={(e) => setNamaMasalah(e.target.value)}
                                placeholder="Contoh: Nyeri akut epigastrium..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-5">
                            <Label htmlFor="pm-sasaran-terapi" className="text-xs font-medium">
                                Sasaran Terapi (Opsional)
                            </Label>
                            <Input
                                id="pm-sasaran-terapi"
                                value={sasaran}
                                onChange={(e) => setSasaran(e.target.value)}
                                placeholder="Otomatis terisi jika dikosongkan..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex items-end md:col-span-2">
                            <Button
                                type="button"
                                size="xs"
                                disabled={isAdding}
                                onClick={() => void handleTambah()}
                                className="h-8 w-full gap-1 bg-emerald-700 text-xs font-medium text-white hover:bg-emerald-800"
                            >
                                <Plus className="size-3.5" />
                                <span>{isAdding ? 'Menambah...' : 'Tambah'}</span>
                            </Button>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">Permasalahan Medis</TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">Sasaran</TableHead>
                                    {items.length > 0 && <TableHead className="h-8 w-12 px-2 text-center text-xs font-semibold">Aksi</TableHead>}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {items.length > 0 ? (
                                    items.map((item) => (
                                        <TableRow key={item.id}>
                                            <TableCell className="px-2.5 py-1.5 text-xs font-medium">{item.nama_masalah}</TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs text-muted-foreground">{item.sasaran}</TableCell>
                                            <TableCell className="px-2 py-1.5 text-center">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    disabled={deletingId === item.id}
                                                    onClick={() => void handleHapus(item.id)}
                                                    aria-label={`Hapus permasalahan ${item.nama_masalah}`}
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
                                            Belum ada permasalahan medis ditambahkan.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* CARD 2: TOLAK UKUR / SASARAN KESELURUHAN - 1 LAPISAN */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <Target className="size-4 shrink-0 text-emerald-700" />
                        <span>Tolak Ukur / Sasaran Keseluruhan</span>
                    </CardTitle>
                    <CardAction>
                        <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                            Target Klinis
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="flex flex-col gap-1">
                        <Label htmlFor="pm-tolak-ukur" className="text-xs font-medium">
                            Catatan Tolak Ukur
                        </Label>
                        <Textarea
                            id="pm-tolak-ukur"
                            rows={3}
                            value={tolakUkur}
                            readOnly
                            placeholder="Ringkasan target perbaikan klinis pasien..."
                            className="min-h-20 resize-y text-xs leading-relaxed"
                        />
                    </div>
                </CardContent>
            </Card>
        </div>
    )
}
