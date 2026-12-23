import { format, isValid, parseISO } from 'date-fns'
import { id as localeId } from 'date-fns/locale'
import { CalendarIcon } from 'lucide-react'
import { useState } from 'react'
import { cn } from '~/lib/utils'
import { Button } from './button'
import { Calendar } from './calendar'
import { Popover, PopoverContent, PopoverTrigger } from './popover'

export type DatePickerProps = {
    id?: string
    value?: Date | string
    onChange?: (date: string) => void
    placeholder?: string
    className?: string
    disabled?: boolean
}

function parseDateValue(value?: Date | string): Date | undefined {
    if (!value) return undefined
    if (value instanceof Date) return isValid(value) ? value : undefined
    const parsed = parseISO(value)
    return isValid(parsed) ? parsed : undefined
}

export default function DatePicker({
    id,
    value,
    onChange,
    placeholder = 'Pilih tanggal',
    className,
    disabled,
}: DatePickerProps) {
    const [open, setOpen] = useState(false)
    const [selectedDate, setSelectedDate] = useState<Date | undefined>(() => parseDateValue(value))

    const activeDate = value !== undefined ? parseDateValue(value) : selectedDate

    const handleSelect = (date?: Date) => {
        setSelectedDate(date)
        if (date) {
            onChange?.(format(date, 'yyyy-MM-dd'))
            setOpen(false)
        }
    }

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger
                disabled={disabled}
                render={
                    <Button
                        id={id}
                        type="button"
                        variant="outline"
                        disabled={disabled}
                        className={cn(
                            'h-8 w-full justify-start px-2.5 text-left text-xs font-normal',
                            !activeDate && 'text-muted-foreground',
                            className,
                        )}
                    />
                }
            >
                <CalendarIcon className="mr-1.5 size-3.5 shrink-0 text-muted-foreground" />
                <span className="truncate font-mono">
                    {activeDate ? format(activeDate, 'dd/MM/yyyy', { locale: localeId }) : placeholder}
                </span>
            </PopoverTrigger>
            <PopoverContent className="w-auto p-0" align="start">
                <Calendar
                    captionLayout="dropdown"
                    mode="single"
                    selected={activeDate}
                    defaultMonth={activeDate}
                    onSelect={handleSelect}
                />
            </PopoverContent>
        </Popover>
    )
}
