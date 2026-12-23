import type { FlaccScores, NipsScores } from './types'

export const ASESMEN_AWAL_SECTION_IDS = [
    'pengkajian_keperawatan_riwayat_alergi',
    'risiko_jatuh_nyeri_edukasi',
    'pengkajian_nyeri_kebutuhan_edukasi',
    'tindakan_diagnosa_keperawatan',
    'asesmen_psikologis_psikososial_ekonomi',
    'pengkajian_spiritual_tambahan',
    'asesmen_lanjutan_pencegahan_risiko',
] as const

export const SECTION_OBSERVER_THRESHOLDS = [0, 0.1, 0.25, 0.5, 0.75, 1]

export const wongBakerOptions: Array<{ score: 0 | 2 | 4 | 6 | 8 | 10; label: string }> = [
    { score: 0, label: '0 - Tidak Sakit' },
    { score: 2, label: '2 - Sedikit Sakit' },
    { score: 4, label: '4 - Agak Mengganggu' },
    { score: 6, label: '6 - Mengganggu Aktivitas' },
    { score: 8, label: '8 - Sangat Mengganggu' },
    { score: 10, label: '10 - Tak Tertahankan' },
]

export const flaccGroups: Array<{
    key: keyof FlaccScores
    title: string
    options: Array<{ value: 0 | 1 | 2; label: string }>
}> = [
    {
        key: 'face',
        title: 'Wajah (Face)',
        options: [
            { value: 0, label: '0: Tersenyum / tidak ada ekspresi' },
            { value: 1, label: '1: Sesekali meringis / mengerutkan kening' },
            { value: 2, label: '2: Dagu gemetar / rahang mengatup rapat' },
        ],
    },
    {
        key: 'legs',
        title: 'Kaki (Legs)',
        options: [
            { value: 0, label: '0: Posisi normal / santai' },
            { value: 1, label: '1: Tidak tenang / gelisah / tegang' },
            { value: 2, label: '2: Menendang atau kaki ditarik' },
        ],
    },
    {
        key: 'activity',
        title: 'Aktivitas (Activity)',
        options: [
            { value: 0, label: '0: Berbaring tenang, posisi normal' },
            { value: 1, label: '1: Menggeliat, bergeser maju mundur' },
            { value: 2, label: '2: Melengkung, kaku, atau menyentak' },
        ],
    },
    {
        key: 'cry',
        title: 'Menangis (Cry)',
        options: [
            { value: 0, label: '0: Tidak menangis' },
            { value: 1, label: '1: Mengerang atau merengek' },
            { value: 2, label: '2: Menangis terus, berteriak, isak tangis' },
        ],
    },
    {
        key: 'consolability',
        title: 'Konsolabilitas (Consolability)',
        options: [
            { value: 0, label: '0: Tenang, santai' },
            { value: 1, label: '1: Dapat ditenangkan dengan sentuhan' },
            { value: 2, label: '2: Sulit untuk ditenangkan' },
        ],
    },
]

export const nipsGroups: Array<{
    key: keyof NipsScores
    title: string
    options: Array<{ value: 0 | 1 | 2; label: string }>
}> = [
    {
        key: 'facialExpression',
        title: 'Ekspresi Wajah',
        options: [
            { value: 0, label: '0: Otot wajah rileks' },
            { value: 1, label: '1: Meringis' },
        ],
    },
    {
        key: 'cry',
        title: 'Tangisan',
        options: [
            { value: 0, label: '0: Tidak menangis' },
            { value: 1, label: '1: Merengek' },
            { value: 2, label: '2: Menangis keras' },
        ],
    },
    {
        key: 'breathingPatterns',
        title: 'Pola Nafas',
        options: [
            { value: 0, label: '0: Rileks' },
            { value: 1, label: '1: Perubahan pola nafas' },
        ],
    },
    {
        key: 'arms',
        title: 'Lengan',
        options: [
            { value: 0, label: '0: Rileks' },
            { value: 1, label: '1: Fleksi / ekstensi' },
        ],
    },
    {
        key: 'legs',
        title: 'Tungkai',
        options: [
            { value: 0, label: '0: Rileks' },
            { value: 1, label: '1: Fleksi / ekstensi' },
        ],
    },
    {
        key: 'stateOfArousal',
        title: 'Tingkat Kesadaran',
        options: [
            { value: 0, label: '0: Tidur / bangun tenang' },
            { value: 1, label: '1: Rewel / gelisah' },
        ],
    },
]
