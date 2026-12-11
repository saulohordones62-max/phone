import { Head } from '@inertiajs/react';
import {
    ArrowRight,
    LockKeyhole,
    Smartphone,
    UserRound,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import AuthController from '@/actions/App/Http/Controllers/AuthController';
import { index as verifyRememberedAccounts } from '@/actions/App/Http/Controllers/RememberedAccountController';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

type RememberedAccount = {
    id: string;
    name: string;
    username: string | null;
    identity: string;
    thumbnail: string | null;
};

const storageKey = 'phonetech.remembered-accounts';

function readStoredAccounts(): RememberedAccount[] {
    try {
        const value: unknown = JSON.parse(
            localStorage.getItem(storageKey) ?? '[]',
        );
        if (!Array.isArray(value)) return [];

        return value
            .filter(
                (account): account is RememberedAccount =>
                    typeof account?.id === 'string' &&
                    typeof account?.name === 'string' &&
                    typeof account?.identity === 'string' &&
                    (account.thumbnail === null ||
                        typeof account.thumbnail === 'string'),
            )
            .slice(0, 5);
    } catch {
        return [];
    }
}

function storeAccounts(accounts: RememberedAccount[]): void {
    try {
        localStorage.setItem(storageKey, JSON.stringify(accounts.slice(0, 5)));
    } catch {
        // Storage may be disabled by the browser; login remains available.
    }
}

type Props = {
    status?: string;
    canResetPassword: boolean;
    csrfToken: string;
    errors?: Record<string, string>;
};

export default function Login({
    status,
    canResetPassword,
    csrfToken,
    errors = {},
}: Props) {
    const [accounts, setAccounts] = useState<RememberedAccount[]>([]);
    const [selectedAccount, setSelectedAccount] =
        useState<RememberedAccount | null>(null);
    const [identity, setIdentity] = useState('');
    const [rememberAccount, setRememberAccount] = useState(false);
    const [processing, setProcessing] = useState(false);
    const passwordRef = useRef<HTMLInputElement>(null);
    const identityRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        const stored = readStoredAccounts();
        if (!stored.length) return;

        setAccounts(stored);
        fetch(
            verifyRememberedAccounts.url({
                query: { ids: stored.map((account) => account.id) },
            }),
            {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            },
        )
            .then(async (response) => {
                if (!response.ok) return;
                const result = (await response.json()) as {
                    accounts: Omit<RememberedAccount, 'thumbnail'>[];
                };
                const thumbnails = new Map(
                    stored.map((account) => [account.id, account.thumbnail]),
                );
                const verified = result.accounts.map((account) => ({
                    ...account,
                    thumbnail: thumbnails.get(account.id) ?? null,
                }));
                setAccounts(verified);
                storeAccounts(verified);
            })
            .catch(() => undefined);
    }, []);

    function chooseAccount(account: RememberedAccount) {
        setSelectedAccount(account);
        setIdentity(account.identity);
        requestAnimationFrame(() => passwordRef.current?.focus());
    }

    function removeAccount(id: string) {
        const updated = accounts.filter((account) => account.id !== id);
        setAccounts(updated);
        storeAccounts(updated);
        if (selectedAccount?.id === id) {
            setSelectedAccount(null);
            setIdentity('');
            requestAnimationFrame(() => identityRef.current?.focus());
        }
    }

    return (
        <>
            <Head title="Entrar · PhoneTech Pro" />

            <div className="mx-auto w-full max-w-[360px] [animation:card-enter_450ms_ease-out] overflow-hidden rounded-[38px] border border-white/15 bg-white/[0.07] shadow-[0_32px_100px_-32px_rgba(0,0,0,0.9)] backdrop-blur-2xl">
                <div className="flex flex-col items-center px-7 pt-8 text-center sm:px-8">
                    <div className="mb-4 flex size-[68px] items-center justify-center overflow-hidden rounded-full border border-white/20 bg-white/10 text-slate-200 shadow-lg shadow-black/20">
                        {selectedAccount?.thumbnail ? (
                            <img
                                src={selectedAccount.thumbnail}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            <UserRound className="size-8" aria-hidden="true" />
                        )}
                    </div>
                    <div className="flex items-center gap-2 text-lg font-semibold tracking-tight text-white">
                        <Smartphone
                            className="size-5 text-blue-200"
                            aria-hidden="true"
                        />
                        PhoneTech <span className="text-blue-200">Pro</span>
                    </div>
                    <p className="mt-1 text-sm text-slate-300/75">
                        Entre para continuar.
                    </p>
                </div>

                <div className="px-7 pt-7 pb-8 sm:px-8">
                    {status && (
                        <div
                            role="status"
                            className="mb-5 rounded-xl border border-emerald-300/20 bg-emerald-300/10 px-4 py-3 text-sm text-emerald-100"
                        >
                            {status}
                        </div>
                    )}

                    {accounts.length > 0 && !selectedAccount && (
                        <div
                            className="mb-5 grid gap-2"
                            aria-label="Contas lembradas"
                        >
                            {accounts.map((account) => (
                                <div
                                    key={account.id}
                                    className="flex items-center gap-2 rounded-xl border border-white/10 bg-black/15 p-2"
                                >
                                    <button
                                        type="button"
                                        onClick={() => chooseAccount(account)}
                                        className="flex min-w-0 flex-1 items-center gap-3 rounded-lg p-1 text-left transition outline-none hover:bg-white/5 focus-visible:ring-2 focus-visible:ring-blue-200"
                                    >
                                        <Avatar className="size-10">
                                            <AvatarImage
                                                src={
                                                    account.thumbnail ??
                                                    undefined
                                                }
                                                alt=""
                                            />
                                            <AvatarFallback className="bg-white/10 text-white">
                                                {account.name
                                                    .charAt(0)
                                                    .toUpperCase()}
                                            </AvatarFallback>
                                        </Avatar>
                                        <span className="grid min-w-0">
                                            <span className="truncate text-sm font-medium text-white">
                                                {account.name}
                                            </span>
                                            <span className="truncate text-xs text-slate-300/70">
                                                {account.username
                                                    ? `@${account.username}`
                                                    : account.identity}
                                            </span>
                                        </span>
                                    </button>
                                    <button
                                        type="button"
                                        aria-label={`Remover ${account.name} das contas lembradas`}
                                        onClick={() =>
                                            removeAccount(account.id)
                                        }
                                        className="rounded-lg p-2 text-slate-400 transition outline-none hover:bg-white/10 hover:text-white focus-visible:ring-2 focus-visible:ring-blue-200"
                                    >
                                        <X
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}

                    {selectedAccount && (
                        <div className="mb-4 flex items-center justify-between gap-3 rounded-xl border border-white/10 bg-black/15 px-3 py-2">
                            <span className="truncate text-sm text-slate-200">
                                {selectedAccount.name}
                            </span>
                            <div className="flex shrink-0 items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSelectedAccount(null);
                                        setIdentity('');
                                        requestAnimationFrame(() =>
                                            identityRef.current?.focus(),
                                        );
                                    }}
                                    className="text-xs text-blue-200 underline underline-offset-4 focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:outline-none"
                                >
                                    Usar outra conta
                                </button>
                                <button
                                    type="button"
                                    aria-label={`Remover ${selectedAccount.name} das contas lembradas`}
                                    onClick={() =>
                                        removeAccount(selectedAccount.id)
                                    }
                                    className="rounded p-1 text-slate-400 hover:bg-white/10 hover:text-white focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:outline-none"
                                >
                                    <X className="size-4" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    )}

                    <form
                        {...store.form()}
                        onSubmit={() => setProcessing(true)}
                        className="flex flex-col gap-5"
                    >
                        <input type="hidden" name="_token" value={csrfToken} />
                        <div className="grid gap-2">
                                    {!selectedAccount ? (
                                        <>
                                            <Label
                                                htmlFor="identity"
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
                                                    ref={identityRef}
                                                    id="identity"
                                                    type="text"
                                                    name="identity"
                                                    value={identity}
                                                    onChange={(event) =>
                                                        setIdentity(
                                                            event.target.value,
                                                        )
                                                    }
                                                    required
                                                    autoFocus
                                                    autoComplete="username"
                                                    aria-label="Usuário ou e-mail"
                                                    placeholder="Usuário ou e-mail"
                                                    className="h-12 rounded-none border-0 border-b border-white/25 bg-transparent pl-7 text-white shadow-none placeholder:text-slate-300/55 focus-visible:border-blue-200 focus-visible:ring-0"
                                                />
                                            </div>
                                        </>
                                    ) : (
                                        <input
                                            type="hidden"
                                            name="identity"
                                            value={identity}
                                        />
                                    )}
                                    <InputError
                                        message={
                                            errors.identity ?? errors.email
                                        }
                                    />
                                </div>

                        <div className="grid gap-2">
                                    <div className="flex items-center justify-between gap-3">
                                        <Label
                                            htmlFor="password"
                                            className="sr-only"
                                        >
                                            Senha
                                        </Label>
                                        {canResetPassword && (
                                            <TextLink
                                                href={AuthController.showRecoveryForm()}
                                                className="ml-auto text-xs text-blue-200 transition hover:text-white"
                                            >
                                                Esqueci a senha
                                            </TextLink>
                                        )}
                                    </div>
                                    <div className="relative">
                                        <LockKeyhole
                                            className="pointer-events-none absolute top-1/2 left-0 z-10 size-4 -translate-y-1/2 text-slate-400"
                                            aria-hidden="true"
                                        />
                                        <PasswordInput
                                            ref={passwordRef}
                                            id="password"
                                            name="password"
                                            required
                                            autoComplete="current-password"
                                            autoFocus={Boolean(selectedAccount)}
                                            placeholder="Senha"
                                            className="h-12 rounded-none border-0 border-b border-white/25 bg-transparent pl-7 text-white shadow-none placeholder:text-slate-300/55 focus-visible:border-blue-200 focus-visible:ring-0"
                                        />
                                    </div>
                                    <InputError message={errors.password} />
                                </div>

                        <div className="flex items-center gap-2.5 pt-1">
                                    <Checkbox
                                        id="remember"
                                        name="remember"
                                        value="1"
                                        checked={rememberAccount}
                                        onCheckedChange={(checked) =>
                                            setRememberAccount(checked === true)
                                        }
                                        className="border-white/35 data-[state=checked]:border-blue-200 data-[state=checked]:bg-blue-200 data-[state=checked]:text-slate-950"
                                    />
                                    <Label
                                        htmlFor="remember"
                                        className="text-sm font-normal text-slate-200/80"
                                    >
                                        Lembrar conta neste aparelho
                                    </Label>
                                </div>

                        <Button
                                    type="submit"
                                    disabled={processing}
                                    className="mt-1 h-12 w-full rounded-xl bg-gradient-to-r from-[#1677ff] to-[#0a58d6] font-semibold text-white shadow-lg shadow-blue-950/40 transition duration-200 hover:-translate-y-0.5 hover:brightness-110 focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-2 focus-visible:ring-offset-[#070d19] disabled:opacity-70"
                                    data-test="login-button"
                                >
                                    {processing ? (
                                        <>
                                            <Spinner /> Validando acesso...
                                        </>
                                    ) : (
                                        <>
                                            Entrar{' '}
                                            <ArrowRight
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                        </>
                                    )}
                        </Button>
                    </form>
                </div>
            </div>

            <p className="mx-auto mt-5 max-w-[360px] text-center text-xs leading-5 text-slate-400/70">
                Acesso protegido para a equipe PhoneTech Pro.
            </p>
            <style>{`@keyframes card-enter { from { opacity: 0; transform: translateY(8px) scale(.99); } to { opacity: 1; transform: translateY(0) scale(1); } }`}</style>
        </>
    );
}

Login.layout = {
    title: 'PhoneTech Pro',
    description: 'Entre para continuar.',
};
