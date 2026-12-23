import type { LucideIcon } from 'lucide-react'

export type CatatanKlinis = {
    teks: string
    isAlergi?: boolean
}

export type PasienMedis = {
    medis_id: string
    pasien_id: string
    antri: string
    antrian: number
    noRm: string
    nama: string
    umur: string
    isPrioritas: boolean
    belumTriase: boolean
    alamat: string
    penjamin: string
    statusAntri: number
    kategoriTab: 'belum' | 'sudah' | 'mutasi_ranap' | 'semua'
    catatanKlinis?: CatatanKlinis
}

export type FilterTabId = 'belum' | 'sudah' | 'mutasi_ranap' | 'semua'

export type FilterTabItem = {
    id: FilterTabId
    label: string
    icon: LucideIcon
}

export type Pasien = {
    no_antri: string
    medis_id: string
    pasien_id: string
    no_rm: string
    name: string
    address: string
    potensi_prb: string | null
    srb: string | null
    asuransi_pasien: string | null
    antrian: number
    group_antrian: string | null
    fix_prb: string | null
    konsul_id: string | null
    status_antri: number
    prioritas: string | null
    tipe_pasien: string
    belum_triase: number
    umur: string
    catatan: string
    keterangan: string
}
