import { Link as InertiaLink, router, usePage } from '@inertiajs/react'
import { useCallback, useMemo, type ComponentProps } from 'react'

/**
 * Compatibility layer that mirrors the `react-router` API surface used across
 * the app, implemented on top of Inertia.js so pages can keep their existing
 * `Link` / `useNavigate` / `useParams` / `useSearchParams` / `useLocation`
 * call sites unchanged.
 */

type InertiaLinkProps = ComponentProps<typeof InertiaLink>

export type LinkProps = Omit<InertiaLinkProps, 'href'> & {
    to: string
}

export function Link({ to, ...props }: LinkProps) {
    return <InertiaLink {...props} href={to} />
}

export type Location = {
    pathname: string
    search: string
    hash: string
}

export function useLocation(): Location {
    const { url } = usePage()

    return useMemo(() => {
        const parsed = new URL(url, window.location.origin)

        return { pathname: parsed.pathname, search: parsed.search, hash: parsed.hash }
    }, [url])
}

export function useParams<T extends Record<string, unknown> = Record<string, string>>(): T {
    const { props } = usePage()

    return props as unknown as T
}

export type SearchParamsInit = URLSearchParams | string | Record<string, string> | string[][]

export type SetURLSearchParams = (
    nextInit: SearchParamsInit | ((prev: URLSearchParams) => SearchParamsInit),
    navigateOptions?: { replace?: boolean },
) => void

export function useSearchParams(): [URLSearchParams, SetURLSearchParams] {
    const { url } = usePage()
    const searchParams = useMemo(() => new URL(url, window.location.origin).searchParams, [url])

    const setSearchParams = useCallback<SetURLSearchParams>(
        (nextInit, navigateOptions) => {
            const next = typeof nextInit === 'function' ? nextInit(searchParams) : nextInit
            const params = new URLSearchParams(next)
            const { pathname } = new URL(url, window.location.origin)
            const query = params.toString()

            router.visit(query ? `${pathname}?${query}` : pathname, {
                preserveState: true,
                preserveScroll: true,
                replace: navigateOptions?.replace ?? false,
            })
        },
        [url, searchParams],
    )

    return [searchParams, setSearchParams]
}

export type NavigateOptions = {
    replace?: boolean
}

export type NavigateFunction = (to: string | number, options?: NavigateOptions) => void

export function useNavigate(): NavigateFunction {
    return useCallback((to, options) => {
        if (typeof to === 'number') {
            window.history.go(to)

            return
        }

        router.visit(to, { replace: options?.replace ?? false })
    }, [])
}

export type RouteErrorResponse = {
    status: number
    statusText: string
    data: string | { message?: string } | null
    __isRouteErrorResponse: true
}

/**
 * Mirrors react-router's `data()` helper: builds an error payload that can be
 * thrown and later recognized by `isRouteErrorResponse` (e.g. by `ErrorPage`).
 */
export function data(message: string, init: { status?: number } = {}): RouteErrorResponse {
    return {
        status: init.status ?? 500,
        statusText: '',
        data: message,
        __isRouteErrorResponse: true,
    }
}

export function isRouteErrorResponse(value: unknown): value is RouteErrorResponse {
    return typeof value === 'object' && value !== null && '__isRouteErrorResponse' in value
}
