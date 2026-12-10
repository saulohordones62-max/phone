<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Entrar · PhoneTech Pro</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-svh overflow-x-hidden bg-[#080d13] text-white antialiased">
    <div class="pointer-events-none fixed inset-0 bg-[radial-gradient(ellipse_at_50%_0%,rgba(34,211,238,0.13),transparent_55%)]"></div>
    <div class="pointer-events-none fixed -left-40 top-1/3 size-80 rounded-full bg-cyan-500/5 blur-3xl"></div>
    <div class="pointer-events-none fixed bottom-0 right-0 size-96 rounded-full bg-blue-500/5 blur-3xl"></div>

    <main class="relative mx-auto flex min-h-svh w-full max-w-md flex-col justify-center px-4 py-10 sm:px-6">
        <header class="mb-8 flex items-center justify-center gap-3">
            <div class="flex size-11 items-center justify-center rounded-xl bg-cyan-300 text-slate-950 shadow-lg shadow-cyan-950/40" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" class="size-6" stroke="currentColor" stroke-width="1.8">
                    <rect x="6" y="2.75" width="12" height="18.5" rx="2.5"></rect>
                    <path d="M10 18h4"></path>
                </svg>
            </div>
            <div class="text-left text-lg leading-tight font-bold tracking-tight">
                PhoneTech <span class="text-cyan-300">Pro</span>
                <span class="mt-1 block text-[10px] font-medium tracking-[0.2em] text-slate-500 uppercase">Assistência técnica</span>
            </div>
        </header>

        <section class="overflow-hidden rounded-3xl border border-white/10 bg-[#101923]/95 shadow-[0_32px_100px_-32px_rgba(0,0,0,0.85)] backdrop-blur-xl [animation:card-enter_400ms_ease-out]">
            <div class="border-b border-white/10 bg-gradient-to-br from-cyan-400/10 via-transparent to-transparent px-7 py-7 sm:px-9">
                <p class="text-xs font-semibold tracking-[0.22em] text-cyan-200/80 uppercase">Acesso seguro</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight">Bem-vindo de volta</h1>
                <p class="mt-2 text-sm leading-6 text-slate-400">Entre para acessar seu sistema</p>
            </div>

            <div class="px-7 py-7 sm:px-9 sm:py-8">
                @if (session('status'))
                    <div role="status" class="mb-5 rounded-xl border border-emerald-400/20 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-200">
                        {{ session('status') }}
                    </div>
                @endif

                <form id="login-form" method="POST" action="{{ route('login.store') }}" class="grid gap-5">
                    @csrf
                    <div class="grid gap-2">
                        <label for="email" class="text-sm font-medium text-slate-200">E-mail</label>
                        <div class="relative">
                            <svg viewBox="0 0 24 24" fill="none" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-500" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path>
                            </svg>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus placeholder="voce@phonetech.com.br" class="h-12 w-full rounded-xl border border-white/10 bg-[#0b1118] py-2 pr-4 pl-11 text-white outline-none transition placeholder:text-slate-600 focus:border-cyan-300/60 focus:ring-2 focus:ring-cyan-300/15">
                        </div>
                        @error('email') <p class="text-sm text-rose-300">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between gap-3">
                            <label for="password" class="text-sm font-medium text-slate-200">Senha</label>
                            <a href="{{ route('password.request') }}" class="text-xs text-cyan-200 transition hover:text-cyan-100">Esqueceu a senha?</a>
                        </div>
                        <div class="relative">
                            <svg viewBox="0 0 24 24" fill="none" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-500" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 1 1 8 0v3"></path>
                            </svg>
                            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Digite sua senha" class="h-12 w-full rounded-xl border border-white/10 bg-[#0b1118] py-2 pr-12 pl-11 text-white outline-none transition placeholder:text-slate-600 focus:border-cyan-300/60 focus:ring-2 focus:ring-cyan-300/15">
                            <button type="button" data-password-toggle="password" aria-label="Mostrar senha" class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3.5 text-slate-500 transition hover:text-cyan-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-300">
                                <svg viewBox="0 0 24 24" fill="none" class="size-4" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                        @error('password') <p class="text-sm text-rose-300">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-between gap-4 pt-1">
                        <label for="remember" class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-slate-400">
                            <input id="remember" name="remember" value="1" type="checkbox" class="size-4 rounded border-white/20 bg-[#0b1118] text-cyan-300 accent-cyan-300 focus:ring-cyan-300/30">
                            Lembrar de mim
                        </label>
                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                            <svg viewBox="0 0 24 24" fill="none" class="size-3.5 text-emerald-300" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"></path><path d="m9 12 2 2 4-4"></path></svg>
                            Conexão protegida
                        </span>
                    </div>

                    <button id="login-submit" type="submit" class="mt-2 inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-cyan-300 px-4 font-semibold text-slate-950 shadow-lg shadow-cyan-950/30 transition duration-200 hover:-translate-y-0.5 hover:bg-cyan-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-200 focus-visible:ring-offset-2 focus-visible:ring-offset-[#101923] disabled:cursor-wait disabled:opacity-70">
                        <span id="login-submit-label">Entrar no sistema</span>
                        <span id="login-submit-loading" class="hidden items-center gap-2" aria-live="polite">
                            <svg viewBox="0 0 24 24" fill="none" class="size-4 animate-spin" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"></circle><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path></svg>
                            Verificando acesso...
                        </span>
                    </button>

                    <p class="pt-1 text-center text-sm text-slate-400">
                        Ainda não tem conta?
                        <a href="{{ route('register') }}" class="font-medium text-cyan-200 transition hover:text-cyan-100">Criar uma conta</a>
                    </p>
                </form>
            </div>
        </section>

        <p class="mt-6 text-center text-xs text-slate-500">Gestão profissional para sua assistência técnica.</p>
    </main>

    <style>
        @keyframes card-enter { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    </style>
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.passwordToggle);
                const reveal = input.type === 'password';
                input.type = reveal ? 'text' : 'password';
                button.setAttribute('aria-label', reveal ? 'Ocultar senha' : 'Mostrar senha');
            });
        });

        document.getElementById('login-form').addEventListener('submit', () => {
            const button = document.getElementById('login-submit');
            button.disabled = true;
            document.getElementById('login-submit-label').classList.add('hidden');
            document.getElementById('login-submit-loading').classList.remove('hidden');
            document.getElementById('login-submit-loading').classList.add('inline-flex');
        });
    </script>
</body>
</html>
