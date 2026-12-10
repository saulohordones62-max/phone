import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { login } from '@/routes';

export default function Register() {
    return (
        <>
            <Head title="Cadastro de funcionários" />
            <div className="rounded-2xl border border-white/10 bg-[#101923] p-6 text-center text-sm leading-6 text-slate-300">
                Novas contas são criadas por um administrador do PhoneTech Pro.
                <div className="mt-4">
                    <TextLink href={login()} className="text-cyan-200">
                        Voltar para o acesso
                    </TextLink>
                </div>
            </div>
        </>
    );
}

Register.layout = {
    title: 'Cadastro de funcionários',
    description: 'O cadastro é controlado pelo administrador da assistência.',
};
