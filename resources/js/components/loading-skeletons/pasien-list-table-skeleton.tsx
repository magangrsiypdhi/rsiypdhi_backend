import { Skeleton } from '~/components/ui/skeleton'
import { TableCell, TableRow } from '~/components/ui/table'

type PasienListTableColumn = {
    label: string
    skeleton: string
}

type PasienListTableSkeletonProps = {
    columns: PasienListTableColumn[]
    rows?: number
}

export function PasienListTableSkeleton({ columns, rows = 6 }: PasienListTableSkeletonProps) {
    return (
        <>
            {Array.from({ length: rows }, (_, rowIndex) => (
                <TableRow key={rowIndex} aria-busy="true">
                    {columns.map((column) => (
                        <TableCell key={column.label} className="px-3 py-3">
                            <Skeleton className={`h-4 ${column.skeleton}`} />
                        </TableCell>
                    ))}
                </TableRow>
            ))}
        </>
    )
}
