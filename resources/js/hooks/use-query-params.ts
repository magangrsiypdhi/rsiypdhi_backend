import { router, usePage } from '@inertiajs/react'
import { useCallback, useMemo } from 'react'

export type QueryParamValue = string | number | boolean | null | undefined

export type SetQueryParamsOptions = {
    replace?: boolean
    preserveState?: boolean
    preserveScroll?: boolean
}

/**
 * Inertia-native helper for reading and updating the current URL query string.
 *
 * Reading is derived from `usePage().url`; updates use `router.get()` while
 * preserving the current pathname and the rest of the query params.
 */
export function useQueryParams() {
    const { url } = usePage()
    const [pathname, queryString = ''] = url.split('?')
    const searchParams = useMemo(() => new URLSearchParams(queryString), [queryString])

    const setQueryParams = useCallback(
        (updates: Record<string, QueryParamValue>, options: SetQueryParamsOptions = {}) => {
            const params: Record<string, string> = {}
            searchParams.forEach((value, key) => {
                params[key] = value
            })

            for (const [key, value] of Object.entries(updates)) {
                if (value === null || value === undefined) {
                    delete params[key]
                } else {
                    params[key] = String(value)
                }
            }

            router.get(pathname, params, {
                preserveState: options.preserveState ?? true,
                preserveScroll: options.preserveScroll ?? true,
                replace: options.replace ?? false,
            })
        },
        [pathname, searchParams],
    )

    return { pathname, searchParams, setQueryParams }
}
