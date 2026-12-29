import type {
    AlergiJenis,
    AnamnesaData,
    AnamnesaFormValues,
    RiwayatAlergiItem,
    RiwayatPenyakitItem,
    SaveAnamnesaPayload,
} from './types'

export const initialValues: AnamnesaFormValues = {
    subjektif: {
        keluhanUtama: '',
        rps: '',
        rpdList: [],
        rpkList: [],
        alergiList: [],
        informasiLain: '',
    },
    objektif: {
        kepala: '',
        leher: '',
        thorax: '',
        cor: '',
        pulmo: '',
        abdomen: '',
        ekstremitas: '',
        statusLokalis: '',
        statusMental: '',
        pemeriksaanLain: '',
    },
}

/**
 * Parse teks riwayat (format backend: "Penyakit (Keterangan); Penyakit2")
 * menjadi daftar baris untuk tabel.
 */
export function parseRiwayatText(
    raw: string | null | undefined,
    prefix = 'rw',
): RiwayatPenyakitItem[] {
    const trimmed = (raw ?? '').trim()

    if (!trimmed || trimmed === '-' || trimmed.toLowerCase() === 'disangkal') {
        return []
    }

    return trimmed
        .split(/\r\n|\r|\n|;/)
        .map((part, idx) => {
            const line = part.trim()

            if (!line) {
                return null
            }

            const match = line.match(/^(.+?)\s*\((.+)\)$/)

            return match
                ? {
                      id: `${prefix}-${idx + 1}`,
                      penyakit: match[1].trim(),
                      keterangan: match[2].trim(),
                  }
                : { id: `${prefix}-${idx + 1}`, penyakit: line, keterangan: '' }
        })
        .filter((item): item is RiwayatPenyakitItem => item !== null)
}

/**
 * Serialisasi daftar baris kembali ke teks yang disimpan backend.
 * Format per baris: "Penyakit (Keterangan)", dipisah "; ".
 */
export function serializeRiwayatList(items: RiwayatPenyakitItem[]): string {
    return items
        .map((item) => {
            const penyakit = item.penyakit.trim()
            const keterangan = item.keterangan.trim()

            if (!penyakit) {
                return ''
            }

            return keterangan && keterangan !== '-'
                ? `${penyakit} (${keterangan})`
                : penyakit
        })
        .filter(Boolean)
        .join('; ')
}

/**
 * Parse teks riwayat alergi dari backend.
 * Format: "Obat: alergen - reaksi - keterangan; Makanan: alergen - reaksi",
 * prefix jenis bersifat opsional (data lama tanpa prefix).
 */
export function parseAlergiText(
    raw: string | null | undefined,
    prefix = 'alergi',
): RiwayatAlergiItem[] {
    const trimmed = (raw ?? '').trim()

    if (!trimmed || trimmed === '-' || trimmed.toLowerCase() === 'disangkal') {
        return []
    }

    return trimmed
        .split(';')
        .map((part) => part.trim())
        .filter(Boolean)
        .map((part, idx) => {
            const [pemicu = '', reaksi = '', ...rest] = part
                .split(' - ')
                .map((s) => s.trim())

            const jenisMatch = pemicu.match(
                /^(Obat|Makanan|Lainnya)\s*:\s*(.*)$/i,
            )
            const rawJenis = jenisMatch?.[1]
            const jenis: AlergiJenis = rawJenis
                ? (rawJenis.charAt(0).toUpperCase() +
                      rawJenis.slice(1).toLowerCase()) as AlergiJenis
                : 'Lainnya'

            return {
                id: `${prefix}-${idx + 1}`,
                jenisAlergi: jenis,
                pemicu: jenisMatch ? jenisMatch[2].trim() : pemicu,
                reaksi,
                keterangan: rest.join(' - '),
            }
        })
}

/**
 * Serialisasi daftar alergi ke teks yang disimpan backend
 * (rs.RS_PASIEN.ALGERGI). Format identik dengan AsesmenAwalService.
 */
export function serializeAlergiList(items: RiwayatAlergiItem[]): string {
    return items
        .map((item) =>
            [
                item.jenisAlergi ? `${item.jenisAlergi}: ${item.pemicu}` : item.pemicu,
                item.reaksi,
                item.keterangan,
            ]
                .filter(Boolean)
                .join(' - '),
        )
        .filter(Boolean)
        .join('; ')
}

export function mapAnamnesa(data: AnamnesaData | null): AnamnesaFormValues {
    if (!data) {
        return initialValues
    }

    return {
        subjektif: {
            keluhanUtama: data.keluhan_utama ?? '',
            rps: data.rps ?? '',
            rpdList: parseRiwayatText(data.rpd, 'rpd'),
            rpkList: parseRiwayatText(data.rpk, 'rpk'),
            alergiList: parseAlergiText(data.alergi),
            informasiLain: data.informasi_lain ?? '',
        },
        objektif: {
            kepala: data.kepala ?? '',
            leher: data.leher ?? '',
            thorax: data.thorax ?? '',
            cor: data.cor ?? '',
            pulmo: data.pulmo ?? '',
            abdomen: data.abdomen ?? '',
            ekstremitas: data.ekstremitas ?? '',
            statusLokalis: data.status_lokalis ?? '',
            statusMental: data.status_mental ?? '',
            pemeriksaanLain: data.pemeriksaan_lain ?? '',
        },
    }
}

export function mapAnamnesaPayload(values: AnamnesaFormValues): SaveAnamnesaPayload {
    const { subjektif, objektif } = values

    return {
        keluhan_utama: subjektif.keluhanUtama,
        rps: subjektif.rps,
        rpd: serializeRiwayatList(subjektif.rpdList),
        rpk: serializeRiwayatList(subjektif.rpkList),
        alergi: serializeAlergiList(subjektif.alergiList),
        informasi_lain: subjektif.informasiLain,

        kepala: objektif.kepala,
        leher: objektif.leher,
        thorax: objektif.thorax,
        cor: objektif.cor,
        pulmo: objektif.pulmo,
        abdomen: objektif.abdomen,
        ekstremitas: objektif.ekstremitas,
        status_lokalis: objektif.statusLokalis,
        status_mental: objektif.statusMental,
        pemeriksaan_lain: objektif.pemeriksaanLain,
    }
}
