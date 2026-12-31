'use client'

import * as React from 'react'
import { Toast as ToastPrimitive } from '@base-ui/react/toast'
import { cn } from 'cn'

import { Button } from '~/components/ui/button'
import { XIcon, CircleCheckIcon, InfoIcon, TriangleAlertIcon, OctagonXIcon, Loader2Icon } from 'lucide-react'

const toast = ToastPrimitive.createToastManager()

type ToastVariant = 'default' | 'success' | 'info' | 'warning' | 'error' | 'loading'

const toastVariantStyles: Record<
    ToastVariant,
    {
        root: string
        description: string
        iconWrap: string
        icon: string
        action: string
        close: string
    }
> = {
    default: {
        root: 'border-border bg-popover text-popover-foreground',
        description: 'text-muted-foreground',
        iconWrap: 'bg-muted',
        icon: 'text-foreground',
        action: 'border-border bg-background text-foreground hover:bg-accent hover:text-accent-foreground',
        close: 'text-muted-foreground hover:bg-accent hover:text-foreground',
    },
    success: {
        root: 'border-primary/30 bg-popover text-popover-foreground',
        description: 'text-muted-foreground',
        iconWrap: 'bg-primary/10',
        icon: 'text-primary',
        action: 'border-primary/30 bg-background text-primary hover:bg-primary/10',
        close: 'text-muted-foreground hover:bg-muted hover:text-foreground',
    },
    info: {
        root: 'border-info/30 bg-popover text-popover-foreground',
        description: 'text-muted-foreground',
        iconWrap: 'bg-info/10',
        icon: 'text-info',
        action: 'border-info/30 bg-background text-info hover:bg-info/10',
        close: 'text-muted-foreground hover:bg-muted hover:text-foreground',
    },
    warning: {
        root: 'border-warning/30 bg-popover text-popover-foreground',
        description: 'text-muted-foreground',
        iconWrap: 'bg-warning/10',
        icon: 'text-warning',
        action: 'border-warning/30 bg-background text-warning hover:bg-warning/10',
        close: 'text-muted-foreground hover:bg-muted hover:text-foreground',
    },
    error: {
        root: 'border-destructive/30 bg-popover text-popover-foreground',
        description: 'text-muted-foreground',
        iconWrap: 'bg-destructive/10',
        icon: 'text-destructive',
        action: 'border-destructive/30 bg-background text-destructive hover:bg-destructive/10',
        close: 'text-muted-foreground hover:bg-muted hover:text-foreground',
    },
    loading: {
        root: 'border-border bg-popover text-popover-foreground',
        description: 'text-muted-foreground',
        iconWrap: 'bg-muted',
        icon: 'text-muted-foreground',
        action: 'border-border bg-background text-foreground hover:bg-accent hover:text-accent-foreground',
        close: 'text-muted-foreground hover:bg-accent hover:text-foreground',
    },
}

function normalizeVariant(type: string | undefined): ToastVariant {
    if (type === 'success' || type === 'info' || type === 'warning' || type === 'error' || type === 'loading') {
        return type
    }
    return 'default'
}

const ToastVariantContext = React.createContext<ToastVariant>('default')

function ToastProvider({ ...props }: ToastPrimitive.Provider.Props) {
    return <ToastPrimitive.Provider {...props} />
}

function ToastPortal({ ...props }: ToastPrimitive.Portal.Props) {
    return <ToastPrimitive.Portal data-slot="toast-portal" {...props} />
}

function ToastViewport({ className, ...props }: ToastPrimitive.Viewport.Props) {
    return (
        <ToastPrimitive.Viewport
            data-slot="toast-viewport"
            className={cn(
                'pointer-events-none fixed inset-x-4 top-4 z-50 mx-auto w-auto max-w-sm outline-none sm:right-4 sm:left-auto sm:mx-0 sm:w-full',
                className,
            )}
            {...props}
        />
    )
}

interface ToastProps extends ToastPrimitive.Root.Props {
    variant?: ToastVariant
}

function Toast({ className, variant, toast: toastItem, ...props }: ToastProps) {
    const resolvedVariant = variant ?? normalizeVariant(toastItem?.type)
    const styles = toastVariantStyles[resolvedVariant]

    return (
        <ToastVariantContext.Provider value={resolvedVariant}>
            <ToastPrimitive.Root
                data-slot="toast"
                data-variant={resolvedVariant}
                toast={toastItem}
                className={cn(
                    'group/toast pointer-events-auto absolute top-0 right-0 z-[calc(1000-var(--toast-index))] w-full origin-top rounded-lg border shadow-md ring-1 ring-foreground/5 will-change-transform outline-none select-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                    styles.root,
                    '[--gap:0.75rem] [--height:var(--toast-frontmost-height,var(--toast-height))] [--offset-y:calc(var(--toast-offset-y)+calc(var(--toast-index)*var(--gap))+var(--toast-swipe-movement-y))] [--peek:0.75rem] [--scale:calc(max(0,1-(var(--toast-index)*0.1)))] [--shrink:calc(1-var(--scale))]',
                    'h-(--height) [transform:translateX(var(--toast-swipe-movement-x))_translateY(calc(var(--toast-swipe-movement-y)+(var(--toast-index)*var(--peek))+((var(--shrink)*var(--height)))))_scale(var(--scale))] [transition:transform_500ms_cubic-bezier(0.22,1,0.36,1),opacity_500ms,height_150ms]',
                    "after:absolute after:bottom-full after:left-0 after:h-[calc(var(--gap)+1px)] after:w-full after:content-['']",
                    'data-expanded:h-(--toast-height) data-expanded:[transform:translateX(var(--toast-swipe-movement-x))_translateY(var(--offset-y))]',
                    'data-limited:opacity-0 data-starting-style:[transform:translateY(-150%)]',
                    '[&[data-ending-style]:not([data-limited]):not([data-swipe-direction])]:[transform:translateY(-150%)]',
                    'data-ending-style:data-[swipe-direction=down]:[transform:translateY(calc(var(--toast-swipe-movement-y)+150%))]',
                    'data-ending-style:data-[swipe-direction=left]:[transform:translateX(calc(var(--toast-swipe-movement-x)-150%))_translateY(var(--offset-y))]',
                    'data-ending-style:data-[swipe-direction=right]:[transform:translateX(calc(var(--toast-swipe-movement-x)+150%))_translateY(var(--offset-y))]',
                    'data-ending-style:data-[swipe-direction=up]:[transform:translateY(calc(var(--toast-swipe-movement-y)-150%))]',
                    'data-expanded:data-ending-style:data-[swipe-direction=down]:[transform:translateY(calc(var(--toast-swipe-movement-y)+150%))]',
                    'data-expanded:data-ending-style:data-[swipe-direction=left]:[transform:translateX(calc(var(--toast-swipe-movement-x)-150%))_translateY(var(--offset-y))]',
                    'data-expanded:data-ending-style:data-[swipe-direction=right]:[transform:translateX(calc(var(--toast-swipe-movement-x)+150%))_translateY(var(--offset-y))]',
                    'data-expanded:data-ending-style:data-[swipe-direction=up]:[transform:translateY(calc(var(--toast-swipe-movement-y)-150%))]',
                    className,
                )}
                {...props}
            />
        </ToastVariantContext.Provider>
    )
}

function ToastContent({ className, ...props }: ToastPrimitive.Content.Props) {
    return (
        <ToastPrimitive.Content
            data-slot="toast-content"
            className={cn(
                'flex h-full items-center gap-2.5 overflow-hidden px-3.5 py-2.5 transition-opacity duration-250 ease-[cubic-bezier(0.22,1,0.36,1)] data-behind:opacity-0 data-expanded:opacity-100',
                className,
            )}
            {...props}
        />
    )
}

function ToastTitle({ className, ...props }: ToastPrimitive.Title.Props) {
    return <ToastPrimitive.Title data-slot="toast-title" className={cn('text-xs font-semibold leading-snug', className)} {...props} />
}

function ToastDescription({ className, ...props }: ToastPrimitive.Description.Props) {
    const variant = React.useContext(ToastVariantContext)

    return (
        <ToastPrimitive.Description
            data-slot="toast-description"
            className={cn('text-xs leading-relaxed', toastVariantStyles[variant].description, className)}
            {...props}
        />
    )
}

function ToastAction({ className, render = <Button variant="outline" size="sm" />, ...props }: ToastPrimitive.Action.Props) {
    const variant = React.useContext(ToastVariantContext)

    return (
        <ToastPrimitive.Action
            data-slot="toast-action"
            render={render}
            className={cn('shrink-0', toastVariantStyles[variant].action, className)}
            {...props}
        />
    )
}

function ToastClose({ className, children, render = <Button variant="ghost" size="icon-sm" />, ...props }: ToastPrimitive.Close.Props) {
    const variant = React.useContext(ToastVariantContext)

    return (
        <ToastPrimitive.Close
            data-slot="toast-close"
            aria-label="Close toast"
            render={render}
            className={cn("relative shrink-0 after:absolute after:-inset-2 after:content-['']", toastVariantStyles[variant].close, className)}
            {...props}
        >
            {children ?? <XIcon aria-hidden="true" />}
        </ToastPrimitive.Close>
    )
}

function ToastIcon({ type }: { type: string | undefined }) {
    const variant = normalizeVariant(type)
    let icon: React.ReactNode = null

    if (type === 'success') {
        icon = <CircleCheckIcon aria-hidden="true" />
    }

    if (type === 'info') {
        icon = <InfoIcon aria-hidden="true" />
    }

    if (type === 'warning') {
        icon = <TriangleAlertIcon aria-hidden="true" />
    }

    if (type === 'error') {
        icon = <OctagonXIcon aria-hidden="true" />
    }

    if (type === 'loading') {
        icon = <Loader2Icon className="animate-spin" aria-hidden="true" />
    }

    if (!icon) {
        return null
    }

    return (
        <span
            data-slot="toast-icon"
            className={cn(
                "flex size-7 shrink-0 items-center justify-center rounded-md [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4",
                toastVariantStyles[variant].iconWrap,
                toastVariantStyles[variant].icon,
            )}
        >
            {icon}
        </span>
    )
}

function ToastList() {
    const { toasts } = ToastPrimitive.useToastManager()

    return toasts.map((toastItem) => (
        <Toast key={toastItem.id} toast={toastItem}>
            <ToastContent>
                <ToastIcon type={toastItem.type} />
                <div className="flex min-w-0 flex-1 flex-col gap-1">
                    <ToastTitle />
                    <ToastDescription />
                </div>
                <ToastAction />
                <ToastClose />
            </ToastContent>
        </Toast>
    ))
}

function Toaster({ children, toastManager = toast, ...props }: ToastPrimitive.Provider.Props) {
    return (
        <ToastProvider toastManager={toastManager} {...props}>
            {children}
            <ToastPortal>
                <ToastViewport>
                    <ToastList />
                </ToastViewport>
            </ToastPortal>
        </ToastProvider>
    )
}

const createToastManager = ToastPrimitive.createToastManager
const useToastManager = ToastPrimitive.useToastManager

export {
    Toaster,
    Toast,
    ToastAction,
    ToastClose,
    ToastContent,
    ToastDescription,
    ToastPortal,
    ToastProvider,
    ToastTitle,
    ToastViewport,
    createToastManager,
    toast,
    useToastManager,
}
