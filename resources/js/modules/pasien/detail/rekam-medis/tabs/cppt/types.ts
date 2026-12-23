export type CpptRole = 'DOKTER' | 'PERAWAT'

export interface CpptEntry {
    id: string
    role: CpptRole
    petugas: string
    waktu: string
    soap: {
        s: string
        o: string
        a: string
        p: string
    }
}
