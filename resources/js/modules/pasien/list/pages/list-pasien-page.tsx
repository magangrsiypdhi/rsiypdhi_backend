import { format } from 'date-fns'
import { useQuery } from '@tanstack/react-query'
import { useEffect } from 'react'
import { ErrorPage } from '~/components/shared/error-page'
import { PageLoading } from '~/components/shared/page-loading'
import { data } from '~/lib/router'
import { getErrorOnCatch } from '~/lib/axios'
import { requireUserAuth } from '~/lib/guards'
import { useReduceQueryParams } from '~/lib/use-reduce-query-params'
import { DataTable } from '../components/tables/table'
import { PasienHeader } from './pasien-header'

function ListPasienPage() {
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

    const { searchParams, setSearchParams } = useReduceQueryParams()

    const queryParamsObject = {
        dokterId: searchParams.get('dokter_id') || null,
        poliId: searchParams.get('poli_id') || null,
        tanggal: searchParams.get('tanggal') || null,
        statusPeriksa: searchParams.get('status_periksa') || null,
        page: Number(searchParams.get('page')) || null,
        perPage: Number(searchParams.get('per_page')) || null,
    }

    useEffect(() => {
        // _HARDCODED INITIAL DATA FOR DEVELOPMENT
        setSearchParams((old) => {
            old.set('dokter_id', 'SPPD')
            old.set('poli_id', 'PO03')
            old.set('tanggal', '2026-12-11')

            old.set('status_periksa', 'semua')
            old.set('page', '1')
            old.set('per_page', '10')
            return old
        })

        // _FINALCODE LATER
        // setSearchParams((old) => {
        //     old.set('dokter_id', loaderData.userAuth.dr_id ?? '')
        //     old.set('poli_id', loaderData.userAuth.poliklinik?.poli_id ?? '')
        //     old.set('tanggal', format(new Date(), 'yyyy-MM-dd'))

        //     old.set('status_periksa', 'semua')
        //     old.set('page', '1')
        //     old.set('per_page', '10')
        //     return old
        // })
    }, [])

    if (loaderError) return <ErrorPage error={loaderError} />
    if (!loaderData) return <PageLoading />

    const userAuth = loaderData.userAuth

    return (
        <div className="flex min-h-0 w-full flex-1 flex-col gap-3 p-3">
            <PasienHeader
                dokter={userAuth.dokter?.name}
                poliklinik={userAuth.poliklinik?.name}
                tanggalKunjungan="26 Nov 2026"
                expStr={userAuth.dokter?.exp_str}
                expSip={userAuth.dokter?.exp_sip}
            />
            <DataTable userAuth={userAuth} setSearchParams={setSearchParams} queryParamsObject={queryParamsObject} />
        </div>
    )
}

export default ListPasienPage
