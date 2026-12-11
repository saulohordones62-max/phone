import { Form, Head } from '@inertiajs/react';
import { Check, Clipboard, KeyRound } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { useClipboard } from '@/hooks/use-clipboard';
import { edit as profileEdit } from '@/routes/profile';

export default function RecoveryCode({
    code,
    email,
}: {
    code: string;
    email: string;
}) {
    const [copied, setCopied] = useState(false);
    const [copyError, setCopyError] = useState(false);
    const [, copy] = useClipboard();

    async function copyCode() {
        const wasCopied = await copy(code);
        setCopied(wasCopied);
        setCopyError(!wasCopied);
    }

    return (
        <>
            <Head title="Configurar recuperação" />
            <div className="mx-auto max-w-xl space-y-6">
                <div className="flex items-center gap-3">
                    <KeyRound
                        className="size-6 text-primary"
                        aria-hidden="true"
                    />
                    <div>
                        <h1 className="text-xl font-semibold">
                            Configure seu código de recuperação
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Guarde este código. Ele será exibido somente nesta
                            página.
                        </p>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-3 rounded-xl border bg-muted/40 p-4">
                    <code className="flex-1 text-lg font-semibold tracking-[0.18em] break-all">
                        {code}
                    </code>
                    <Button type="button" variant="outline" onClick={copyCode}>
                        {copied ? (
                            <Check className="size-4" />
                        ) : (
                            <Clipboard className="size-4" />
                        )}
                        {copied ? 'Copiado' : 'Copiar código'}
                    </Button>
                </div>

                {copyError && (
                    <p className="text-sm text-destructive" role="status">
                        NÃ£o foi possÃ­vel copiar automaticamente. Selecione e
                        copie o cÃ³digo acima.
                    </p>
                )}

                <Form
                    {...ProfileController.storeRecoveryCode.form()}
                    className="grid gap-5 rounded-xl border p-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <p className="text-sm text-muted-foreground">
                                Confirme sua identidade e cole o código para
                                finalizar a configuração.
                            </p>
                            <div className="grid gap-2">
                                <Label htmlFor="email">E-mail da conta</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    defaultValue={email}
                                    autoComplete="email"
                                    required
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="current_password">
                                    Senha atual
                                </Label>
                                <Input
                                    id="current_password"
                                    type="password"
                                    name="current_password"
                                    autoComplete="current-password"
                                    required
                                />
                                <InputError message={errors.current_password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="recovery_code_confirmation">
                                    Confirme o código
                                </Label>
                                <Input
                                    id="recovery_code_confirmation"
                                    name="recovery_code_confirmation"
                                    minLength={16}
                                    maxLength={16}
                                    autoComplete="off"
                                    required
                                />
                                <InputError
                                    message={
                                        errors.recovery_code_confirmation ??
                                        errors.error
                                    }
                                />
                            </div>
                            <Button type="submit" disabled={processing}>
                                {processing
                                    ? 'Confirmando...'
                                    : 'Já anotei o código'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

RecoveryCode.layout = {
    breadcrumbs: [{ title: 'Recuperação', href: profileEdit() }],
};
