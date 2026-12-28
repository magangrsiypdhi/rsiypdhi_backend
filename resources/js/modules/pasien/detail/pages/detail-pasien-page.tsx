import { useEffect } from 'react'
import { useNavigate, useParams } from '~/lib/router'

function DetailPasienPage() {
    const { pasien_id } = useParams<{ pasien_id: string }>()
    const navigate = useNavigate()

    useEffect(() => {
        navigate(`/dashboard/rawat_jalan/pasien/${pasien_id}/rekam_medis`)
    }, [])

    return null
}

export default DetailPasienPage
