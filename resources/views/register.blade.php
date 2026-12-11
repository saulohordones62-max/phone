<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Criar conta · PhoneTech Pro</title>
    @vite(['resources/css/app.css'])
</head>
<body class="pt-theme min-h-svh overflow-x-hidden bg-[#070d19] text-white antialiased">
    <div class="pointer-events-none fixed inset-0 bg-[radial-gradient(900px_500px_at_85%_-10%,rgba(22,119,255,0.14),transparent_60%)]"></div>
    <div class="pointer-events-none fixed -left-40 top-1/3 size-80 rounded-full bg-blue-500/5 blur-3xl"></div>
    <div class="pointer-events-none fixed bottom-0 right-0 size-96 rounded-full bg-violet-500/5 blur-3xl"></div>

    <main class="relative mx-auto flex min-h-svh w-full max-w-xl flex-col justify-center px-4 py-10 sm:px-6">
        <header class="mb-7 flex items-center justify-center gap-3">
            <div class="flex size-11 items-center justify-center rounded-xl bg-[#1677ff] text-white shadow-lg shadow-blue-950/40" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" class="size-6" stroke="currentColor" stroke-width="1.8">
                    <rect x="6" y="2.75" width="12" height="18.5" rx="2.5"></rect>
                    <path d="M10 18h4"></path>
                </svg>
            </div>
            <div class="text-left text-lg leading-tight font-bold tracking-tight">
                PhoneTech <span class="text-blue-300">Pro</span>
                <span class="mt-1 block text-[10px] font-medium tracking-[0.2em] text-slate-500 uppercase">Assistência técnica</span>
            </div>
        </header>

        <section class="overflow-hidden rounded-3xl border border-white/10 bg-[#101923]/95 shadow-[0_32px_100px_-32px_rgba(0,0,0,0.85)] backdrop-blur-xl [animation:card-enter_400ms_ease-out]">
            <div class="border-b border-white/10 bg-gradient-to-br from-blue-400/10 via-transparent to-transparent px-6 py-6 sm:px-8">
                <p class="text-xs font-semibold tracking-[0.22em] text-blue-200/80 uppercase">Cadastro seguro</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight">Criar minha conta</h1>
                <p class="mt-2 text-sm leading-6 text-slate-400">Após o cadastro, um administrador revisará e ativará seu acesso.</p>
            </div>

            <form id="register-form" method="POST" action="{{ route('register.store') }}" class="grid gap-4 px-6 py-6 sm:grid-cols-2 sm:px-8 sm:py-7">
                @csrf

                <div class="grid gap-2 sm:col-span-2">
                    <label for="name" class="text-sm font-medium text-slate-200">Nome completo</label>
                    <div class="relative">
                        <svg viewBox="0 0 24 24" fill="none" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-500" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"></circle><path d="M5 21a7 7 0 0 1 14 0"></path>
                        </svg>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" autofocus placeholder="Nome e sobrenome" class="h-12 w-full rounded-xl border border-white/10 bg-[#0b1118] pr-4 pl-11 text-white outline-none transition placeholder:text-slate-600 focus:border-blue-300/60 focus:ring-2 focus:ring-blue-300/15">
                    </div>
                    @error('name') <p class="text-sm text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-2 sm:col-span-2">
                    <label for="username" class="text-sm font-medium text-slate-200">Nome de usuário</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required minlength="3" maxlength="50" pattern="[a-zA-Z0-9._-]+" autocomplete="username" placeholder="seu.nome" class="h-12 w-full rounded-xl border border-white/10 bg-[#0b1118] px-4 text-white outline-none transition placeholder:text-slate-600 focus:border-blue-300/60 focus:ring-2 focus:ring-blue-300/15">
                    @error('username') <p class="text-sm text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-2 sm:col-span-2">
                    <label for="email" class="text-sm font-medium text-slate-200">E-mail</label>
                    <div class="relative">
                        <svg viewBox="0 0 24 24" fill="none" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-500" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path>
                        </svg>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="voce@phonetech.com.br" class="h-12 w-full rounded-xl border border-white/10 bg-[#0b1118] pr-4 pl-11 text-white outline-none transition placeholder:text-slate-600 focus:border-blue-300/60 focus:ring-2 focus:ring-blue-300/15">
                    </div>
                    @error('email') <p class="text-sm text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-2">
                    <label for="password" class="text-sm font-medium text-slate-200">Senha</label>
                    <div class="relative">
                        <svg viewBox="0 0 24 24" fill="none" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-500" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 1 1 8 0v3"></path>
                        </svg>
                        <input id="password" name="password" type="password" required autocomplete="new-password" class="h-12 w-full rounded-xl border border-white/10 bg-[#0b1118] py-2 pr-12 pl-11 text-white outline-none transition focus:border-blue-300/60 focus:ring-2 focus:ring-blue-300/15">
                        <button type="button" data-password-toggle="password" aria-label="Mostrar senha" class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3.5 text-slate-500 transition hover:text-blue-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">
                            <svg viewBox="0 0 24 24" fill="none" class="size-4" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                    </div>
                    @error('password') <p class="text-sm text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-2">
                    <label for="password_confirmation" class="text-sm font-medium text-slate-200">Confirmar senha</label>
                    <div class="relative">
                        <svg viewBox="0 0 24 24" fill="none" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-500" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 1 1 8 0v3"></path>
                        </svg>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="h-12 w-full rounded-xl border border-white/10 bg-[#0b1118] py-2 pr-12 pl-11 text-white outline-none transition focus:border-blue-300/60 focus:ring-2 focus:ring-blue-300/15">
                        <button type="button" data-password-toggle="password_confirmation" aria-label="Mostrar confirmação da senha" class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3.5 text-slate-500 transition hover:text-blue-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">
                            <svg viewBox="0 0 24 24" fill="none" class="size-4" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                    </div>
                    @error('password_confirmation') <p class="text-sm text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div class="mt-2 grid gap-3 sm:col-span-2">
                    <button id="register-submit" type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#1677ff] px-4 font-semibold text-white shadow-lg shadow-blue-950/30 transition duration-200 hover:-translate-y-0.5 hover:bg-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-2 focus-visible:ring-offset-[#101923] disabled:cursor-wait disabled:opacity-70">
                        <span id="register-submit-label">Criar minha conta</span>
                        <span id="register-submit-loading" class="hidden items-center gap-2" aria-live="polite">
                            <svg viewBox="0 0 24 24" fill="none" class="size-4 animate-spin" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"></circle><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path></svg>
                            Criando conta...
                        </span>
                    </button>
                    <p class="text-center text-sm text-slate-400">
                        Já possui conta?
                        <a href="{{ route('login') }}" class="font-medium text-blue-200 transition hover:text-blue-100">Fazer login</a>
                    </p>
                </div>
            </form>
        </section>

        <p class="mt-6 text-center text-xs text-slate-500">O acesso será liberado após a aprovação de um administrador.</p>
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

        document.getElementById('register-form').addEventListener('submit', () => {
            const button = document.getElementById('register-submit');
            button.disabled = true;
            document.getElementById('register-submit-label').classList.add('hidden');
            document.getElementById('register-submit-loading').classList.remove('hidden');
            document.getElementById('register-submit-loading').classList.add('inline-flex');
        });
    </script>
</body>
</html>
