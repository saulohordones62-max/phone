import { Form, Head, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';
import ProfileActions from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { useTranslations } from '@/hooks/use-translations';
import { useEffect, useState } from 'react';

type PageProps = {
    auth: Auth;
    username: string | null;
    role: string;
};

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { auth } = usePage<PageProps>().props;
    const { username, role } = usePage<PageProps>().props;
    const getInitials = useInitials();
    const t = useTranslations();
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);

    useEffect(() => () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
    }, [previewUrl]);
    const roleNames: Record<string, string> = {
        proprietario: 'Proprietário',
        admin: 'Administrador',
        tecnico: 'Técnico',
        atendente: 'Atendente',
    };

    return (
        <>
            <Head title={t('Profile settings')} />

            <h1 className="sr-only">{t('Profile settings')}</h1>

            <div className="space-y-6">
                {status && (
                    <div
                        role="status"
                        className="rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300"
                    >
                        {status}
                    </div>
                )}
                <section className="flex flex-col gap-4 rounded-xl border p-5 sm:flex-row sm:items-center">
                    <Avatar className="size-20 rounded-full">
                        <AvatarImage
                            src={previewUrl ?? auth.user.avatar}
                            alt={auth.user.name}
                        />
                        <AvatarFallback>
                            {getInitials(auth.user.name)}
                        </AvatarFallback>
                    </Avatar>
                    <div className="min-w-0 flex-1">
                        <h2 className="font-medium">Foto de perfil</h2>
                        <p className="text-sm text-muted-foreground">
                            JPEG, PNG ou WebP. Até 8 MB; a imagem será ajustada
                            para 192 × 192.
                        </p>
                        <Form
                            {...ProfileActions.uploadAvatar.form()}
                            className="mt-3 flex flex-wrap items-center gap-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Input
                                        id="avatar"
                                        type="file"
                                        name="avatar"
                                        accept="image/jpeg,image/png,image/webp"
                                        required
                                        className="max-w-xs"
                                        onChange={(event) => {
                                            const file = event.currentTarget.files?.[0];
                                            setPreviewUrl(file ? URL.createObjectURL(file) : null);
                                        }}
                                    />
                                    <Button type="submit" disabled={processing}>
                                        {processing
                                            ? t('Sending...')
                                            : t('Upload photo')}
                                    </Button>
                                    <InputError message={errors.avatar} />
                                </>
                            )}
                        </Form>
                        {auth.user.avatar && (
                            <Form
                                {...ProfileActions.removeAvatar.form()}
                                className="mt-2"
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant="ghost"
                                        size="sm"
                                        disabled={processing}
                                    >
                                        {t('Remove photo')}
                                    </Button>
                                )}
                            </Form>
                        )}
                    </div>
                </section>

                <section className="grid gap-4 rounded-xl border p-5 sm:grid-cols-2">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Nome de usuário
                        </p>
                        <p className="font-medium">{username || '—'}</p>
                    </div>
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Perfil de acesso
                        </p>
                        <p className="font-medium">{roleNames[role] ?? role}</p>
                    </div>
                </section>

                <Heading
                    variant="small"
                    title={t('Profile')}
                    description={t('Update your name and email address')}
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="username">Nome de usuário</Label>
                                <Input id="username" className="mt-1 block w-full" defaultValue={username ?? ''} name="username" required minLength={3} maxLength={50} autoComplete="username" />
                                <InputError className="mt-2" message={errors.username} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">{t('Name')}</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder={t('Full name')}
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">{t('Email address')}</Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder={t('Email address')}
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            Your email address is unverified.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                Click here to re-send the
                                                verification email.
                                            </Link>
                                        </p>

                                        {status ===
                                            'verification-link-sent' && (
                                            <div className="mt-2 text-sm font-medium text-green-600">
                                                A new verification link has been
                                                sent to your email address.
                                            </div>
                                        )}
                                    </div>
                                )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    {t('Save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
