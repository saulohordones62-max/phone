import { usePage } from '@inertiajs/react';

export function useTranslations() {
    const { translations = {} } = usePage().props as {
        translations?: Record<string, string>;
    };

    return (key: string) => translations[key] ?? key;
}
