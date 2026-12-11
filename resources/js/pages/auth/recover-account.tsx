import { Form, Head } from '@inertiajs/react';
import { ArrowLeft, KeyRound, UserRound } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthController from '@/actions/App/Http/Controllers/AuthController';
import { login } from '@/routes';

export default function RecoverAccount() {
    return (
        <>
            <Head title="Recuperar conta · PhoneTech Pro" />
            <div className="mx-auto w-full max-w-[360px] overflow-hidden rounded-[38px] border border-white/15 bg-white/[0.07] shadow-[0_32px_100px_-32px_rgba(0,0,0,0.9)] backdrop-blur-2xl">
                <div className="px-7 pt-8 text-center sm:px-8">
                    <div className="mx-auto mb-4 flex size-14 items-center justify-center rounded-full border border-white/20 bg-white/10 text-violet-100">
                        <KeyRound className="size-6" aria-hidden="true" />
                    </div>
                    <h1 className="text-xl font-semibold text-white">
                        Recuperar acesso
                    </h1>
                    <p className="mt-2 text-sm leading-5 text-slate-300/75">
                        Informe seu usuário (ou e-mail, se sua conta ainda não
                        tiver usuário) e o código de recuperação.
                    </p>
                </div>
                <div className="px-7 pt-7 pb-8 sm:px-8">
                    <Form
                        {...AuthController.recoverAccount.form()}
                        resetOnSuccess={[
                            'recovery_code',
                            'password',
                            'password_confirmation',
                        ]}
                        className="flex flex-col gap-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="username"
                                        className="sr-only"
                                    >
                                        Usuário ou e-mail
                                    </Label>
                                    <div className="relative">
                                        <UserRound
                                            className="pointer-events-none absolute top-1/2 left-0 size-4 -translate-y-1/2 text-slate-400"
                                            aria-hidden="true"
                                        />
                                        <Input
                                            id="username"
                                            name="username"
                                            required
                                            autoComplete="username"
                                            autoFocus
                                            placeholder="Usuário ou e-mail"
                                            className="h-12 rounded-none border-0 border-b border-white/25 bg-transparent pl-7 text-white placeholder:text-slate-300/55 focus-visible:border-blue-200 focus-visible:ring-0"
                                        />
                                    </div>
                                    <InputError message={errors.username} />
                                </div>
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="recovery_code"
                                        className="text-xs text-slate-300"
                                    >
                                        Código de recuperação
                                    </Label>
                                    <Input
                                        id="recovery_code"
                                        name="recovery_code"
                                        required
                                        minLength={16}
                                        maxLength={16}
                                        autoComplete="off"
                                        placeholder="16 caracteres"
                                        className="h-12 border-white/20 bg-black/20 font-mono tracking-wider text-white uppercase"
                                    />
                                    <InputError
                                        message={errors.recovery_code}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="password"
                                        className="text-slate-200"
                                    >
                                        Nova senha
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="new-password"
                                        className="h-12 border-white/20 bg-black/20 text-white"
                                    />
                                    <InputError message={errors.password} />
                                </div>
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="password_confirmation"
                                        className="text-slate-200"
                                    >
                                        Confirmar nova senha
                                    </Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        required
                                        autoComplete="new-password"
                                        className="h-12 border-white/20 bg-black/20 text-white"
                                    />
                                    <InputError
                                        message={errors.password_confirmation}
                                    />
                                </div>
                                <p className="text-xs text-slate-300/70">
                                    A senha deve ter pelo menos 8 caracteres,
                                    com letras e números.
                                </p>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="h-12 rounded-xl bg-gradient-to-r from-violet-800 to-blue-600 font-semibold text-white hover:from-violet-700 hover:to-blue-500"
                                >
                                    {processing ? (
                                        <>
                                            <Spinner /> Atualizando...
                                        </>
                                    ) : (
                                        'Redefinir senha'
                                    )}
                                </Button>
                            </>
                        )}
                    </Form>
                    <TextLink
                        href={login()}
                        className="mt-5 flex items-center justify-center gap-2 text-sm text-blue-200 hover:text-white"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />{' '}
                        Voltar ao login
                    </TextLink>
                </div>
            </div>
        </>
    );
}

RecoverAccount.layout = {
    title: 'PhoneTech Pro',
    description: 'Recupere seu acesso com o código de segurança.',
};
