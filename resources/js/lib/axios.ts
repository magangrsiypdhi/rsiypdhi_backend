import axios from 'axios'

export const api = axios.create({
    baseURL: import.meta.env.VITE_BACKEND_URL,
    timeout: undefined,
    withCredentials: true,
    withXSRFToken: true,
    headers: { 'Content-Type': 'application/json' },
})

api.interceptors.request.use(
    function (config) {
        return config
    },
    function (error) {
        return Promise.reject(error)
    },
)

api.interceptors.response.use(
    function (response) {
        return response.data
    },
    function (error) {
        return Promise.reject(error)
    },
)

export type ApiErrorResponse = {
    ok: false
    status_code: number
    message: string
    errors?: Record<string, string[]>
}

export type PaginationMeta = {
    total: number
    page: number
    per_page: number
    last_page: number
}

export type ApiSuccessResponse<T> = {
    ok: boolean
    status_code: number
    message: string
    data: T
    meta: PaginationMeta
}

export function getErrorOnCatch(error: unknown): ApiErrorResponse {
    if (axios.isAxiosError<ApiErrorResponse>(error)) {
        if (error.response?.data) return error.response.data

        return {
            ok: false,
            status_code: 0,
            message: error.request ? 'Unable to connect to the server' : error.message,
        }
    }

    return {
        ok: false,
        status_code: 500,
        message: error instanceof Error ? error.message : 'An unexpected error occurred',
    }
}
