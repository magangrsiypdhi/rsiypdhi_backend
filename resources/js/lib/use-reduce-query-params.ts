import { useSearchParams } from '~/lib/router'

export function useReduceQueryParams() {
    const [searchParams, setSearchParams] = useSearchParams()
    const searchParamsItems = Object.entries(Object.fromEntries(searchParams)).map(([k, v]) => ({ [k]: v }))

    const parsedUrlString = searchParamsItems.reduce((str, current, i) => {
        const [k, v] = Object.entries(current)[0]
        const prefix = i === 0 ? '?' : '&'

        str += `${prefix}${encodeURIComponent(k)}=${encodeURIComponent(v)}`
        return str
    }, '')

    return { searchParams, setSearchParams, searchParamsItems, parsedQueryParamsUrl: parsedUrlString }
}
