import { Link } from '~/lib/router'
import { Button } from '~/components/ui/button'
import {
    Field,
    FieldDescription,
    FieldGroup,
    FieldLabel,
    FieldLegend,
    FieldSeparator,
    FieldSet,
} from '~/components/ui/field'
import { Input } from '~/components/ui/input'

/**
 *
 * @returns
 * Non-Active Component
 */
export default function RegisterPage() {
    return (
        <div className="flex min-h-screen w-full items-center justify-center">
            <form className="w-full max-w-xl rounded-md bg-white p-8">
                <FieldGroup>
                    <FieldSet>
                        <FieldLegend>RSIY PDHI</FieldLegend>
                        <FieldDescription>Daftar untuk akses resource RSIY PDHI</FieldDescription>
                        <FieldGroup>
                            <Field>
                                <FieldLabel htmlFor="checkout-7j9-card-name-43j">Username</FieldLabel>
                                <Input id="checkout-7j9-card-name-43j" placeholder="Akhi Rafiq" required />
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="checkout-7j9-card-number-uw1">Password</FieldLabel>
                                <Input id="checkout-7j9-card-number-uw1" placeholder="••••••••" type="text" required />

                                <div className="flex items-center justify-between">
                                    <FieldDescription>Masukkan password anda</FieldDescription>
                                    <Link to="/lupa-password">
                                        <span className="text-sm text-blue-500 hover:underline">Lupa password?</span>
                                    </Link>
                                </div>
                            </Field>
                        </FieldGroup>
                    </FieldSet>
                    <FieldSeparator />
                    <Field orientation="horizontal">
                        <Button type="submit" className="w-full">
                            Login
                        </Button>
                    </Field>
                </FieldGroup>
            </form>
        </div>
    )
}
