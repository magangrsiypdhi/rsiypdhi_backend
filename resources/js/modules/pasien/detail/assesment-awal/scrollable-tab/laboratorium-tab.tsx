import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '~/components/ui/dialog'

type LaboratoriumTabProps = {
    open: boolean
    onOpenChange: (open: boolean) => void
    rawat: 'RJ'
    pasien_id: string
    trx_id: string
}

export default function LaboratoriumTab({
    open,
    onOpenChange,
    rawat,
    pasien_id,
    trx_id,
}: LaboratoriumTabProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="min-h-64 sm:max-w-4xl"
                data-rawat={rawat}
                data-pasien-id={pasien_id}
                data-trx-id={trx_id}
            >
                <DialogHeader>
                    <DialogTitle>Laboratorium</DialogTitle>
                </DialogHeader>
                <div className="min-h-48" />
            </DialogContent>
        </Dialog>
    )
}