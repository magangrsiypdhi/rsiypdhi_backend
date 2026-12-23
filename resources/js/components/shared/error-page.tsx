import { isRouteErrorResponse, Link, useNavigate } from '~/lib/router'
import { HttpException } from '~/lib/exceptions'
import { Button } from '../ui/button'

function getErrorInfo(error: unknown) {
    let status: number | null = null
    let message: string | null = null

    if (isRouteErrorResponse(error)) {
        status = error.status
        message = typeof error.data === 'string' ? error.data : (error.data?.message ?? null)
    } else if (error instanceof HttpException) {
        status = error.status_code
        message = error.message
    } else if (error instanceof Error) {
        message = error.message
    }

    if (status === 404) {
        return {
            code: '404',
            title: 'Halaman tidak ditemukan',
            description: message || 'Halaman yang Anda cari mungkin sudah dipindahkan, dihapus, atau alamatnya salah.',
        }
    }

    if (status === 401) {
        return {
            code: '401',
            title: 'Sesi Anda telah berakhir',
            description: message || 'Silakan masuk kembali untuk melanjutkan.',
        }
    }

    if (status === 403) {
        return {
            code: '403',
            title: 'Akses ditolak',
            description:
                message || 'Anda tidak memiliki izin untuk membuka halaman ini. Hubungi administrator jika ini keliru.',
        }
    }

    if (status !== null && status >= 500) {
        return {
            code: String(status),
            title: 'Terjadi kesalahan pada server',
            description:
                message || 'Kami tidak dapat memproses permintaan Anda saat ini. Silakan coba beberapa saat lagi.',
        }
    }

    return {
        code: status ? String(status) : 'Error',
        title: 'Terjadi kesalahan',
        description: message || 'Sesuatu yang tidak terduga terjadi. Silakan muat ulang halaman.',
    }
}

export function ErrorPage({ error }: { error: unknown }) {
    const navigate = useNavigate()
    const { code, title, description } = getErrorInfo(error)
    const isUnauthorized = code === '401'

    return (
        <main className="flex min-h-svh flex-col items-center justify-center gap-6 p-6 text-center">
            <div className="space-y-2">
                <p className="text-sm font-medium text-muted-foreground">Error {code}</p>
                <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                <p className="max-w-md text-sm text-muted-foreground">{description}</p>
            </div>

            <div className="flex gap-2">
                <Button>
                    <Link to={isUnauthorized ? '/login' : '/dashboard'}>
                        {isUnauthorized ? 'Masuk kembali' : 'Ke Dashboard'}
                    </Link>
                </Button>
                <Button variant="outline" onClick={() => navigate(-1)}>
                    Kembali
                </Button>
            </div>
        </main>
    )
}
