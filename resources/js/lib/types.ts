export type DashboardRsMenu = {
    group_id: string | null
    group_name: string | null
    menu_id: string
    parent_menu: string | null
    menu_name: string
    menu_form: string | null
    menu_url: string | null
    menu_no: string | null
    menu_image: string | null
    menu_level: string | number | null
    menu_active_status: string | null
    menu_setting_user: string | null
    menu_dir: string | null
    menu_modidate: string | null
    menu_modiby: string | null
    children: DashboardRsMenu[]
}

export type UserGroup = {
    id: string
    name: string
    description: string
    modiby: string | null
    modidate: string | null
}

export type Poliklinik = {
    poli_id: string
    name: string
    description: string | null
    modiby: string | null
    modidate: string | null
    cek_diagnosa: number
    image: string | null
    map_bpjs: string | null
    active: number
    antrian: string | null
    santrianonline: number
    ket_anjungan: string | null
    tampilkan: string | null
    sep_anjungan: string | null
}

export type Dokter = {
    dr_id: string
    name: string
    modiby: string | null
    modidate: string | null
    poli_id: string | null
    pass: string | null
    aktif: number
    exp_sip: string | null
    max_pasien: number | null
    id_ppa: string | null
    id_bpjs: string | null
    exp_str: string | null
    nama_dokter_asli: string | null
    status_str: string | null
    dr_id_pengganti_str: string | null
    isgroup: number
    ihs: string | null
    nik: string | null
    bedah: string | number | null
    nip: string | null
    jenis_kelamin: string | null
    reservasi_skdp: string | null
    poliklinik?: Poliklinik | null
}

export type UserAuth = {
    id: string
    user_id: string
    group_id: string
    user_name: string
    login_status: string
    last_login: string | null
    lock_status: string
    change_password: string
    password_date: string | null
    user_rule: string
    modiby: string | null
    modidate: string | null
    default_poli: string | null
    default_bangsal: string | null
    dr_id: string | null
    perawat_id: string | null
    nik_karyawan: string | null
    user_asli: string | null
    menu_user: string | null
    username: string
    groups: UserGroup[]
    dokter?: Dokter | null
    poliklinik?: Poliklinik | null
}
