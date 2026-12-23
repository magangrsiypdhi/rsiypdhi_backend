import { usePage } from '@inertiajs/react'
import type { UserAuth } from '~/lib/types'
import { useReduceQueryParams } from '~/lib/use-reduce-query-params'
import Cppt from '../tabs/cppt/cppt'
import FileScan from '../tabs/filescan/filescan'
import ICareBpjs from '../tabs/icare-bpjs/icare-bpjs'
import LabRadiologi from '../tabs/lab-radiologi/lab-radiologi'
import { RiwayatKunjungan } from '../tabs/riwayat-kunjungan/riwayat-kunjungan'

function RekamPage() {
    const { props } = usePage<{
        auth: { user: UserAuth }
        pasien_id: string
    }>()
    const { searchParams } = useReduceQueryParams()
    const pasienId = props.pasien_id
    const userAuth = props.auth.user
    const activeTab = searchParams.get('tab') || 'riwayat_kunjungan'

    switch (activeTab) {
        case 'riwayat_kunjungan':
            return <RiwayatKunjungan pasienId={pasienId} userAuth={userAuth} />
        case 'lab_radiologi':
            return <LabRadiologi />
        case 'cppt':
            return <Cppt />
        case 'file_scan':
            return <FileScan />
        case 'icare_bpjs':
            return <ICareBpjs />
        default:
            return null
    }
}

export default RekamPage
