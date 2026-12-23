import { useEffect, type ReactNode } from 'react'
import { ScrollArea } from '~/components/ui/scroll-area'
import { useReduceQueryParams } from '~/lib/use-reduce-query-params'
import EntryPemeriksaanLeftside, { initialPemeriksaanState, type BagianPengisianId } from '../components/entry-pemeriksaan-leftside'

const DEFAULT_TAB: BagianPengisianId = 'anamnesa'

function EntryPemeriksaanLayout({ children }: { children: ReactNode }) {
    const { searchParams, setSearchParams } = useReduceQueryParams()

    useEffect(() => {
        if (!searchParams.get('tab')) {
            setSearchParams((old) => ({
                ...Object.fromEntries(old),
                tab: DEFAULT_TAB,
            }))
        }
    }, [])

    return (
        <div className="grid h-full min-h-0 grid-cols-[260px_minmax(0,1fr)] gap-x-2">
            {/* Sidebar */}
            <EntryPemeriksaanLeftside
                searchParams={searchParams}
                setSearchParams={setSearchParams}
                state={initialPemeriksaanState}
                onUpdate={() => {}}
                onSimpan={() => {}}
                onCetakResume={() => {}}
            />

            {/* Main Content (tanpa Card pembungkus agar Card di dalam tiap tab tidak menumpuk) */}
            <ScrollArea className="h-full min-h-0">
                {children}
            </ScrollArea>
        </div>
    )
}

export default EntryPemeriksaanLayout
