import { useEffect } from 'react'
import { useNavigate } from '~/lib/router'

function ListPasienIndexPage() {
    const navigate = useNavigate()

    useEffect(() => {
        navigate('/dashboard/rawat_jalan/pasien/list')
    }, [])
    return null
}

export default ListPasienIndexPage
