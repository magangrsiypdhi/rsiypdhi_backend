import HCaptcha from '@hcaptcha/react-hcaptcha'
import { useForm } from '@tanstack/react-form'
import { useQuery } from '@tanstack/react-query'
import axios from 'axios'
import { useRef, useState } from 'react'
import { ErrorPage } from '~/components/shared/error-page'
import { PageLoading } from '~/components/shared/page-loading'
import SideRays from '~/components/SideRays'
import { Button } from '~/components/ui/button'
import { Card, CardContent } from '~/components/ui/card'
import { Field, FieldDescription, FieldLabel } from '~/components/ui/field'
import { Input } from '~/components/ui/input'
import { toast } from '~/components/ui/toast'
import { api, getErrorOnCatch, type ApiErrorResponse } from '~/lib/axios'
import { appVersion } from '~/lib/constants'
import { ForbiddenException, HttpException } from '~/lib/exceptions'
import { data, useNavigate } from '~/lib/router'
import { requireUserAuth, requireUserGroupIds } from '~/lib/guards'
import type { UserAuth } from '~/lib/types'

export default function GantiPasswordPage() {
    const { data: loaderData, error: loaderError } = useQuery({
        queryKey: ['auth', 'ganti-password'],
        queryFn: async () => {
            try {
                const user = await requireUserAuth()
                if (!requireUserGroupIds(user, ['admin', 'dokter', 'rinap', 'rjalan'])) {
                    throw new ForbiddenException("Unauthorized, you don't have access to this resources")
                }

                return { currentUser: user }
            } catch (error) {
                if (axios.isAxiosError<ApiErrorResponse>(error)) {
                    if (error.response) {
                        throw data(error.response.data.message || 'Something went wrong', {
                            status: error.response.data.status_code || 500,
                        })
                    }
                }

                if (error instanceof HttpException) {
                    throw data(error.message || 'Something went wrong', {
                        status: error.status_code || 500,
                    })
                }

                throw error
            }
        },
        retry: false,
    })

    const user = loaderData?.currentUser as UserAuth
    const navigate = useNavigate()
    const hcaptchaRef = useRef<HCaptcha>(null)

    const [hcaptcha, setHCaptcha] = useState<{
        token: string | null
        error: string
    }>({
        token: null,
        error: '',
    })

    const form = useForm({
        defaultValues: {
            password: '',
            password_confirmation: '',
        },
        onSubmit: async ({ value }) => {
            if (!hcaptcha.token) {
                setHCaptcha((prev) => ({
                    ...prev,
                    error: 'Silakan selesaikan verifikasi hCaptcha terlebih dahulu.',
                }))
                return
            }

            if (value.password !== value.password_confirmation) {
                toast.add({
                    type: 'error',
                    description: 'Konfirmasi password tidak cocok.',
                })
                return
            }

            try {
                await api.get('/sanctum/csrf-cookie')
                await api.post('/api/auth/ganti_password', {
                    password: value.password,
                    password_confirmation: value.password_confirmation,
                    hcaptcha_token: hcaptcha.token,
                })

                toast.add({
                    type: 'success',
                    description: 'Password berhasil diubah.',
                })

                await api.post('/api/auth/logout')

                form.reset()
                hcaptchaRef.current?.resetCaptcha()
                setHCaptcha({ token: null, error: '' })

                window.location.href = '/login'
            } catch (error) {
                hcaptchaRef.current?.resetCaptcha()
                setHCaptcha((prev) => ({
                    ...prev,
                    token: null,
                }))

                const getErrorData = getErrorOnCatch(error)

                if (getErrorData.status_code === 401) {
                    navigate('/login', { replace: true })
                    return
                }

                toast.add({
                    type: 'error',
                    description: getErrorData.message,
                })
            }
        },
    })

    if (loaderError) return <ErrorPage error={loaderError} />
    if (!loaderData) return <PageLoading />

    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-slate-50 p-6 md:p-10">
            {/* Background Effect - Light Mode */}
            <div className="pointer-events-none absolute inset-0 z-0">
                <SideRays
                    rayColor1="#F59E0B"
                    rayColor2="#38BDF8"
                    origin="left"
                    speed={2.5}
                    intensity={1.8}
                    spread={2}
                    density={5}
                    followMouse
                    blend={0.6}
                    sharpness={0.5}
                    tilt={0}
                    falloff={1.6}
                    glow={0.8}
                    saturation={1.1}
                    dust={0}
                    mouseInfluence={0.5}
                    intro
                    lightMode={true}
                    opacity={0.85}
                />
            </div>

            {/* Konten Utama Ganti Password */}
            <div className="relative z-10 w-full max-w-sm md:max-w-4xl">
                <div className="flex flex-col gap-6">
                    <Card className="overflow-hidden border-slate-200/80 bg-white/90 p-0 backdrop-blur-md">
                        <CardContent className="grid p-0 md:grid-cols-2">
                            <form
                                className="flex flex-col gap-y-4 p-6"
                                noValidate
                                onSubmit={(event) => {
                                    event.preventDefault()
                                    form.handleSubmit()
                                }}
                            >
                                <div className="flex flex-col items-start gap-2 text-center">
                                    <div className="flex items-center gap-2">
                                        <img src="/rsiy-pdhi-logo-1.png" alt="Logo RSIY PDHI" className="h-10 w-auto object-contain" />
                                        <h1 className="text-xl font-medium">SIMRS Rsiy Pdhi</h1>
                                    </div>

                                    <p className="text-balance text-muted-foreground">Ubah password akun SIMRS RSIY-PDHI Anda</p>
                                </div>

                                <Field>
                                    <FieldLabel htmlFor="user_id">Username</FieldLabel>
                                    <Input
                                        id="user_id"
                                        name="user_id"
                                        type="text"
                                        placeholder="user_id"
                                        autoComplete="username"
                                        value={user.user_id}
                                        readOnly
                                    />
                                </Field>

                                <form.Field name="password">
                                    {(field) => (
                                        <Field>
                                            <FieldLabel htmlFor={field.name}>Password Baru</FieldLabel>

                                            <Input
                                                id={field.name}
                                                name={field.name}
                                                type="password"
                                                placeholder="••••••••"
                                                autoComplete="new-password"
                                                value={field.state.value}
                                                onBlur={field.handleBlur}
                                                onChange={(event) => field.handleChange(event.target.value)}
                                                minLength={8}
                                                required
                                            />

                                            <FieldDescription>Password yang pernah digunakan tidak dapat dipakai kembali.</FieldDescription>
                                        </Field>
                                    )}
                                </form.Field>

                                <form.Field name="password_confirmation">
                                    {(field) => (
                                        <Field>
                                            <FieldLabel htmlFor={field.name}>Konfirmasi Password</FieldLabel>

                                            <Input
                                                id={field.name}
                                                name={field.name}
                                                type="password"
                                                placeholder="••••••••"
                                                autoComplete="new-password"
                                                value={field.state.value}
                                                onBlur={field.handleBlur}
                                                onChange={(event) => field.handleChange(event.target.value)}
                                                minLength={8}
                                                required
                                            />
                                        </Field>
                                    )}
                                </form.Field>

                                <Field>
                                    <HCaptcha
                                        ref={hcaptchaRef}
                                        sitekey={import.meta.env.VITE_HCAPTCHA_SITE_KEY}
                                        onVerify={(token) => {
                                            setHCaptcha({ token, error: '' })
                                        }}
                                        onExpire={() =>
                                            setHCaptcha((prev) => ({
                                                ...prev,
                                                token: null,
                                            }))
                                        }
                                        onError={() =>
                                            setHCaptcha((prev) => ({
                                                ...prev,
                                                token: null,
                                            }))
                                        }
                                    />

                                    {hcaptcha.error && (
                                        <FieldDescription role="alert" className="text-destructive">
                                            {hcaptcha.error}
                                        </FieldDescription>
                                    )}
                                </Field>

                                <Field>
                                    <form.Subscribe selector={(state) => state.isSubmitting}>
                                        {(isSubmitting) => (
                                            <Button type="submit" disabled={isSubmitting}>
                                                {isSubmitting ? 'Menyimpan...' : 'Simpan Password'}
                                            </Button>
                                        )}
                                    </form.Subscribe>
                                </Field>

                                <div className="border-t pt-4 md:hidden">
                                    <p className="text-sm leading-relaxed text-balance text-muted-foreground">
                                        Assalamu&apos;alaikum. Semoga Allah Subhanahu wa Ta&apos;ala senantiasa memberikan kesehatan, kesembuhan, dan
                                        keberkahan bagi kita semua.
                                    </p>
                                </div>
                            </form>

                            {/* Right Side - Background Image */}
                            <div className="relative hidden overflow-hidden bg-muted md:block">
                                <img
                                    src="/rsiy-pdhi-bg-1.png"
                                    alt="RSIY PDHI"
                                    className="absolute inset-0 h-full w-full object-cover object-bottom dark:brightness-[0.2] dark:grayscale"
                                />

                                <div className="absolute inset-0 bg-linear-to-t from-black/80 via-black/30 to-black/10" />

                                <div className="absolute inset-x-0 top-0 flex justify-end p-6">
                                    <span
                                        className="rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/80 backdrop-blur-sm"
                                        suppressHydrationWarning
                                    >
                                        Versi {appVersion}
                                    </span>
                                </div>

                                <div className="absolute inset-x-0 bottom-0 p-8 text-white">
                                    <p className="text-sm leading-relaxed text-balance">
                                        Assalamu&apos;alaikum. Semoga Allah Subhanahu wa Ta&apos;ala senantiasa memberikan kesehatan, kesembuhan, dan
                                        keberkahan bagi kita semua.
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <p className="text-center text-xs text-muted-foreground md:hidden" suppressHydrationWarning>
                        Versi {appVersion}
                    </p>
                </div>
            </div>
        </div>
    )
}
