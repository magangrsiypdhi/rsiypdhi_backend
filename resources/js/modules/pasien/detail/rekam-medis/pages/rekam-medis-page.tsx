import { useQuery } from '@tanstack/react-query'
import { ErrorPage } from '~/components/shared/error-page'
import { PageLoading } from '~/components/shared/page-loading'
import { data, useParams } from '~/lib/router'
import { getErrorOnCatch } from '~/lib/axios'
import { requireUserAuth } from '~/lib/guards'
import { useReduceQueryParams } from '~/lib/use-reduce-query-params'
import Cppt from '../tabs/cppt/cppt'
import FileScan from '../tabs/filescan/filescan'
import ICareBpjs from '../tabs/icare-bpjs/icare-bpjs'
import LabRadiologi from '../tabs/lab-radiologi/lab-radiologi'
import { RiwayatKunjungan } from '../tabs/riwayat-kunjungan/riwayat-kunjungan'

function RekamPage() {
    const { data: loaderData, error: loaderError } = useQuery({
        queryKey: ['auth', 'current-user'],
        queryFn: async () => {
            try {
                return { userAuth: await requireUserAuth() }
            } catch (err) {
                const errObject = getErrorOnCatch(err)
                throw data(errObject.message || 'Something went wrong', {
                    status: errObject.status_code || 500,
                })
            }
        },
        retry: false,
    })

    const { searchParams } = useReduceQueryParams()
    const { pasien_id: pasienId } = useParams<{ pasien_id: string }>()
    const activeTab = searchParams.get('tab')

    if (loaderError) return <ErrorPage error={loaderError} />
    if (!loaderData) return <PageLoading />

    if (!activeTab) return null

    switch (activeTab) {
        case 'riwayat_kunjungan':
            return <RiwayatKunjungan pasienId={pasienId} userAuth={loaderData.userAuth} />
        case 'lab_radiologi':
            return <LabRadiologi />
        case 'cppt':
            return <Cppt />
        case 'file_scan':
            return <FileScan />
        case 'icare_bpjs':
            return <ICareBpjs />
    }
}

export default RekamPage
