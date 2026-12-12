import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpRight,
    Activity,
    Bell,
    BookOpen,
    Check,
    Command,
    LayoutGrid,
    List,
    LoaderCircle,
    Package,
    Search,
    Settings2,
    ShieldCheck,
    Smartphone,
    Star,
    TrendingUp,
    Users,
    Wallet,
    Wrench,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import { Card } from '@/components/ui/card';
import { dashboard } from '@/routes';
import { search as searchDashboard } from '@/routes/dashboard';
import { update as updatePreferences } from '@/routes/dashboard/preferences';
import { create as createClient } from '@/routes/clients';
import { index as clientsIndex } from '@/routes/clients';
import { create as createDevice } from '@/routes/devices';
import { index as devicesIndex } from '@/routes/devices';
import { create as createDocument } from '@/routes/docs';
import { index as docsIndex } from '@/routes/docs';
import { create as createFinanceEntry } from '@/routes/finance';
import { index as financeIndex } from '@/routes/finance';
import { create as createProduct } from '@/routes/products';
import { index as productsIndex } from '@/routes/products';
import { create as createUser } from '@/routes/users';
import { index as usersIndex } from '@/routes/users';
import type { DashboardInvitation } from '@/types';

type ModuleKey =
    | 'clients'
    | 'devices'
    | 'products'
    | 'finance'
    | 'docs'
    | 'users';
type ModuleLayout = 'grid' | 'list';

type DashboardPreferences = {
    favorites: ModuleKey[];
    moduleOrder: ModuleKey[];
    compact: boolean;
    layout: ModuleLayout;
};

type SearchResult = {
    id: number;
    module: ModuleKey;
    title: string;
    subtitle: string | null;
    href: string;
};

type DashboardActivity = {
    id: number;
    userName: string;
    action: string;
    module: string;
    recordLabel: string | null;
    createdAt: string;
    href: string;
};

type ActivityTrendPoint = {
    month: string;
    label: string;
    total: number;
};

type ServicePerformanceItem = {
    name: string;
    quantity: number;
    percentage: number;
};

type ServicePerformance = {
    total: number;
    items: ServicePerformanceItem[];
};

type ServiceFilter = {
    period:
        | 'today'
        | 'last_7_days'
        | 'last_30_days'
        | 'last_12_months'
        | 'custom';
    from: string;
    to: string;
};

type DashboardNotification = {
    key: string;
    title: string;
    count: number;
    description: string;
    href: string;
};

type Props = {
    navigationModules: ModuleKey[];
    createModules: ModuleKey[];
    stats: Partial<Record<ModuleKey | 'lowStock' | 'orders', number>>;
    activityTrend: ActivityTrendPoint[];
    servicePerformance: ServicePerformance | null;
    serviceFilter: ServiceFilter | null;
    preferences: DashboardPreferences;
    notifications: DashboardNotification[];
    activities: DashboardActivity[];
    pendingInvitations?: DashboardInvitation[];
};

const allModules = [
    {
        key: 'clients',
        title: 'Clientes',
        description:
            'Consulte cadastros e acompanhe o histórico de atendimento.',
        href: clientsIndex(),
        createHref: createClient(),
        createLabel: 'Cadastrar cliente',
        icon: Users,
        indicator: 'Relacionamento',
        statLabel: 'cadastrados',
        tone: 'blue',
        group: 'Principal',
    },
    {
        key: 'devices',
        title: 'Aparelhos',
        description: 'Acesse os dispositivos cadastrados na assistência.',
        href: devicesIndex(),
        createHref: createDevice(),
        createLabel: 'Registrar aparelho',
        icon: Smartphone,
        indicator: 'Equipamentos',
        statLabel: 'registrados',
        tone: 'cyan',
        group: 'Principal',
    },
    {
        key: 'products',
        title: 'Estoque e produtos',
        description: 'Gerencie produtos, disponibilidade e movimentações.',
        href: productsIndex(),
        createHref: createProduct(),
        createLabel: 'Adicionar produto',
        icon: Package,
        indicator: 'Inventário',
        statLabel: 'em estoque',
        tone: 'violet',
        group: 'Operação',
    },
    {
        key: 'finance',
        title: 'Financeiro',
        description: 'Consulte lançamentos e acompanhe as finanças.',
        href: financeIndex(),
        createHref: createFinanceEntry(),
        createLabel: 'Registrar movimentação',
        icon: Wallet,
        indicator: 'Controle financeiro',
        statLabel: 'movimentações',
        tone: 'emerald',
        group: 'Operação',
    },
    {
        key: 'docs',
        title: 'Biblioteca técnica',
        description: 'Encontre referências e documentação para seus reparos.',
        href: docsIndex(),
        createHref: createDocument(),
        createLabel: 'Adicionar documento',
        icon: BookOpen,
        indicator: 'Conhecimento',
        statLabel: 'documentos',
        tone: 'amber',
        group: 'Gestão',
    },
    {
        key: 'users',
        title: 'Usuários',
        description: 'Acesse a administração de usuários e equipe.',
        href: usersIndex(),
        createHref: createUser(),
        createLabel: 'Cadastrar usuário',
        icon: ShieldCheck,
        indicator: 'Acesso administrativo',
        statLabel: 'ativos na equipe',
        tone: 'rose',
        group: 'Gestão',
    },
] as const;

const groups = [
    {
        title: 'Principal',
        description: 'Relacionamento e equipamentos.',
        marker: '01',
    },
    {
        title: 'Operação',
        description: 'Recursos e movimentações do dia a dia.',
        marker: '02',
    },
    {
        title: 'Gestão',
        description: 'Conhecimento técnico e equipe.',
        marker: '03',
    },
] as const;

const toneClasses = {
    blue: 'border-blue-400/20 bg-blue-400/10 text-blue-300 group-hover:bg-blue-400/15',
    cyan: 'border-cyan-400/20 bg-cyan-400/10 text-cyan-300 group-hover:bg-cyan-400/15',
    violet: 'border-violet-400/20 bg-violet-400/10 text-violet-300 group-hover:bg-violet-400/15',
    emerald:
        'border-emerald-400/20 bg-emerald-400/10 text-emerald-300 group-hover:bg-emerald-400/15',
    amber: 'border-amber-400/20 bg-amber-400/10 text-amber-300 group-hover:bg-amber-400/15',
    rose: 'border-rose-400/20 bg-rose-400/10 text-rose-300 group-hover:bg-rose-400/15',
} as const;

const defaultPreferences: DashboardPreferences = {
    favorites: [],
    moduleOrder: allModules.map(({ key }) => key),
    compact: false,
    layout: 'grid',
};

function useCountUp(target: number): number {
    const [count, setCount] = useState(0);

    useEffect(() => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            setCount(target);
            return;
        }

        const startedAt = performance.now();
        let animationFrame = 0;
        const updateCount = (now: number) => {
            const progress = Math.min((now - startedAt) / 1000, 1);
            setCount(Math.round(target * (1 - (1 - progress) ** 3)));
            if (progress < 1) {
                animationFrame = requestAnimationFrame(updateCount);
            }
        };

        animationFrame = requestAnimationFrame(updateCount);

        return () => cancelAnimationFrame(animationFrame);
    }, [target]);

    return count;
}

function ActivityTrendChart({ points }: { points: ActivityTrendPoint[] }) {
    const [hoveredIndex, setHoveredIndex] = useState<number | null>(null);
    const chartWidth = 720;
    const chartHeight = 210;
    const maximum = Math.max(1, ...points.map(({ total }) => total));
    const coordinates = points.map(({ total }, index) => ({
        x: (index / Math.max(points.length - 1, 1)) * chartWidth,
        y: chartHeight - 18 - (total / maximum) * (chartHeight - 46),
    }));
    const linePath = coordinates
        .map(({ x, y }, index) => `${index === 0 ? 'M' : 'L'}${x},${y}`)
        .join(' ');
    const hoveredPoint =
        hoveredIndex === null ? null : coordinates[hoveredIndex];
    const hoveredMonth = hoveredIndex === null ? null : points[hoveredIndex];

    return (
        <section
            aria-labelledby="activity-trend-heading"
            className="anim-rise rounded-2xl border border-white/[0.075] bg-gradient-to-br from-card to-blue-950/15 p-5 shadow-[0_8px_24px_rgba(0,0,0,0.12)] sm:p-6"
        >
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <span className="grid size-10 place-items-center rounded-xl border border-blue-300/15 bg-blue-300/[0.07] text-blue-200">
                        <Activity className="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h2
                            id="activity-trend-heading"
                            className="text-sm font-semibold text-foreground"
                        >
                            Atividade da equipe
                        </h2>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Registros reais das áreas disponíveis nos últimos 12
                            meses.
                        </p>
                    </div>
                </div>
                <span className="inline-flex items-center gap-2 text-[11px] text-muted-foreground">
                    <span className="size-2 rounded-full bg-blue-400" />{' '}
                    Atividades
                </span>
            </div>

            <div className="relative">
                <svg
                    viewBox={`0 0 ${chartWidth} ${chartHeight}`}
                    className="h-48 w-full overflow-visible sm:h-56"
                    preserveAspectRatio="none"
                    aria-label="Gráfico de atividade mensal da equipe"
                    onMouseMove={(event) => {
                        if (points.length < 2) return;
                        const bounds =
                            event.currentTarget.getBoundingClientRect();
                        const position =
                            (event.clientX - bounds.left) / bounds.width;
                        const index = Math.round(
                            position * (points.length - 1),
                        );
                        setHoveredIndex(
                            Math.max(0, Math.min(points.length - 1, index)),
                        );
                    }}
                    onMouseLeave={() => setHoveredIndex(null)}
                >
                    <defs>
                        <linearGradient
                            id="activity-chart-fill"
                            x1="0"
                            x2="0"
                            y1="0"
                            y2="1"
                        >
                            <stop
                                offset="0%"
                                stopColor="#1677ff"
                                stopOpacity="0.28"
                            />
                            <stop
                                offset="100%"
                                stopColor="#1677ff"
                                stopOpacity="0"
                            />
                        </linearGradient>
                    </defs>
                    {[0.25, 0.5, 0.75].map((line) => (
                        <line
                            key={line}
                            x1="0"
                            x2={chartWidth}
                            y1={chartHeight * line}
                            y2={chartHeight * line}
                            stroke="currentColor"
                            className="text-white/10"
                            strokeDasharray="4 7"
                        />
                    ))}
                    <path
                        className="chart-area"
                        d={`${linePath} L${chartWidth},${chartHeight} L0,${chartHeight} Z`}
                        fill="url(#activity-chart-fill)"
                    />
                    <path
                        className="chart-line"
                        d={linePath}
                        fill="none"
                        stroke="#4d9aff"
                        strokeWidth="3"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        vectorEffect="non-scaling-stroke"
                    />
                    {coordinates.map(({ x, y }, index) => (
                        <circle
                            key={points[index]?.month}
                            className="activity-chart-point"
                            cx={x}
                            cy={y}
                            r="10"
                            fill="transparent"
                            tabIndex={0}
                            role="img"
                            aria-label={`${points[index]?.label}: ${points[index]?.total} atividades`}
                            onFocus={() => setHoveredIndex(index)}
                            onBlur={() => setHoveredIndex(null)}
                        />
                    ))}
                    {hoveredPoint && (
                        <>
                            <line
                                x1={hoveredPoint.x}
                                x2={hoveredPoint.x}
                                y1="0"
                                y2={chartHeight}
                                stroke="#4d9aff"
                                strokeOpacity="0.35"
                                vectorEffect="non-scaling-stroke"
                            />
                            <circle
                                cx={hoveredPoint.x}
                                cy={hoveredPoint.y}
                                r="5"
                                fill="#93c5fd"
                                stroke="#0b1423"
                                strokeWidth="3"
                            />
                        </>
                    )}
                </svg>
                {hoveredPoint && hoveredMonth && (
                    <div
                        role="status"
                        className="pointer-events-none absolute -translate-x-1/2 -translate-y-full rounded-lg border border-blue-300/15 bg-[#0c1728] px-2.5 py-1.5 text-xs font-semibold text-white shadow-glow"
                        style={{
                            left: `${(hoveredPoint.x / chartWidth) * 100}%`,
                            top: `${(hoveredPoint.y / chartHeight) * 100}%`,
                        }}
                    >
                        {hoveredMonth.total}{' '}
                        {hoveredMonth.total === 1 ? 'atividade' : 'atividades'}{' '}
                        · {hoveredMonth.label}
                    </div>
                )}
            </div>
            <div className="mt-1 grid grid-cols-6 gap-1 text-center text-[10px] text-muted-foreground sm:grid-cols-12">
                {points.map((point) => (
                    <span key={point.month} className="truncate">
                        {point.label}
                    </span>
                ))}
            </div>
        </section>
    );
}

function ServicePerformanceChart({
    performance,
    filter,
    href,
}: {
    performance: ServicePerformance;
    filter: ServiceFilter;
    href: string;
}) {
    const maximum = Math.max(
        1,
        ...performance.items.map((item) => item.quantity),
    );

    return (
        <section
            aria-labelledby="service-performance-heading"
            className="min-w-0 anim-rise rounded-2xl border border-white/[0.075] bg-gradient-to-br from-card to-violet-950/15 p-5 shadow-[0_8px_24px_rgba(0,0,0,0.12)] sm:p-6"
        >
            <div className="mb-5 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2
                        id="service-performance-heading"
                        className="text-sm font-semibold text-foreground"
                    >
                        Serviços mais realizados
                    </h2>
                    <p className="mt-1 text-xs text-muted-foreground">
                        OS finalizadas, prontas para retirada ou entregues ·{' '}
                        {performance.total} serviços
                    </p>
                </div>
                <form
                    action={href}
                    method="get"
                    className="grid w-full gap-2 sm:w-auto sm:grid-cols-[auto_auto_auto_auto] sm:items-end"
                >
                    <label className="grid gap-1 text-[11px] text-muted-foreground">
                        Período
                        <select
                            name="service_period"
                            defaultValue={filter.period}
                            className="h-9 rounded-lg border border-white/10 bg-background px-2 text-foreground"
                        >
                            <option value="today">Hoje</option>
                            <option value="last_7_days">Últimos 7 dias</option>
                            <option value="last_30_days">
                                Últimos 30 dias
                            </option>
                            <option value="last_12_months">
                                Últimos 12 meses
                            </option>
                            <option value="custom">Personalizado</option>
                        </select>
                    </label>
                    <label className="grid gap-1 text-[11px] text-muted-foreground">
                        De
                        <input
                            type="date"
                            name="service_from"
                            defaultValue={filter.from}
                            className="h-9 rounded-lg border border-white/10 bg-background px-2 text-foreground"
                        />
                    </label>
                    <label className="grid gap-1 text-[11px] text-muted-foreground">
                        Até
                        <input
                            type="date"
                            name="service_to"
                            defaultValue={filter.to}
                            className="h-9 rounded-lg border border-white/10 bg-background px-2 text-foreground"
                        />
                    </label>
                    <button
                        type="submit"
                        className="h-9 rounded-lg bg-blue-500 px-3 text-xs font-semibold text-white transition hover:bg-blue-400"
                    >
                        Aplicar
                    </button>
                </form>
            </div>

            {performance.items.length > 0 ? (
                <div className="grid gap-3">
                    {performance.items.map((item) => (
                        <div
                            key={item.name}
                            className="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2"
                        >
                            <span
                                className="truncate text-xs font-medium text-foreground/90"
                                title={item.name}
                            >
                                {item.name}
                            </span>
                            <span className="text-right text-xs text-muted-foreground tabular-nums">
                                {item.quantity.toLocaleString('pt-BR')} ·{' '}
                                {item.percentage.toLocaleString('pt-BR')}%
                            </span>
                            <div
                                className="col-span-2 h-2 overflow-hidden rounded-full bg-white/[0.06]"
                                role="img"
                                aria-label={`${item.name}: ${item.quantity} serviços, ${item.percentage}% do total`}
                            >
                                <div
                                    className="h-full rounded-full bg-gradient-to-r from-violet-500 to-blue-400"
                                    style={{
                                        width: `${(item.quantity / maximum) * 100}%`,
                                    }}
                                />
                            </div>
                        </div>
                    ))}
                </div>
            ) : (
                <p className="rounded-xl border border-dashed border-white/10 px-4 py-8 text-center text-xs text-muted-foreground">
                    Nenhum serviço finalizado neste período.
                </p>
            )}
        </section>
    );
}

function MetricCard({
    label,
    total,
    icon: Icon,
    color,
    index,
}: {
    label: string;
    total: number;
    icon: LucideIcon;
    color: string;
    index: number;
}) {
    const count = useCountUp(total);

    return (
        <Card
            className="relative anim-rise gap-0 overflow-hidden rounded-2xl border-white/[0.075] bg-gradient-to-br from-card to-blue-950/15 p-4 shadow-[0_8px_24px_rgba(0,0,0,0.12)] transition-[transform,border-color,box-shadow] duration-200 hover:-translate-y-0.5 hover:border-blue-300/20 hover:shadow-[0_14px_30px_rgba(0,0,0,0.2)] sm:p-5"
            style={{ animationDelay: `${index * 75}ms` }}
        >
            <span
                className={`grid size-10 place-items-center rounded-xl border ${color}`}
            >
                <Icon className="size-[18px]" aria-hidden="true" />
            </span>
            <p className="mt-4 text-xs font-medium text-muted-foreground">
                {label}
            </p>
            <p className="mt-1 font-display text-2xl font-bold tracking-tight text-foreground tabular-nums sm:text-3xl">
                {count.toLocaleString('pt-BR')}
            </p>
            <span className="pointer-events-none absolute -top-12 -right-10 size-32 rounded-full bg-blue-400/[0.035] blur-3xl" />
        </Card>
    );
}

export default function Dashboard({
    navigationModules,
    createModules,
    stats,
    activityTrend,
    servicePerformance,
    serviceFilter,
    preferences: savedPreferences,
    notifications,
    activities,
    pendingInvitations = [],
}: Props) {
    const [showInvitations, setShowInvitations] = useState(
        pendingInvitations.length > 0,
    );
    const { auth, currentTeam } = usePage().props;
    const [preferences, setPreferences] = useState(
        savedPreferences ?? defaultPreferences,
    );
    const [isDirty, setIsDirty] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const [customizing, setCustomizing] = useState(false);
    const [savedFeedback, setSavedFeedback] = useState(false);
    const [query, setQuery] = useState('');
    const [searchResults, setSearchResults] = useState<SearchResult[]>([]);
    const [searchOpen, setSearchOpen] = useState(false);
    const [searchLoading, setSearchLoading] = useState(false);
    const [searchError, setSearchError] = useState(false);
    const searchInputRef = useRef<HTMLInputElement>(null);
    const visibleModules = useMemo(
        () => new Set<ModuleKey>(navigationModules),
        [navigationModules],
    );
    const allowedModules = allModules.filter(({ key }) =>
        visibleModules.has(key),
    );
    const allowedCreateModules = new Set(createModules);

    useEffect(() => {
        const handleShortcut = (event: KeyboardEvent) => {
            if (
                (event.ctrlKey || event.metaKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                setSearchOpen(true);
                searchInputRef.current?.focus();
            }
            if (event.key === 'Escape') {
                setSearchOpen(false);
                searchInputRef.current?.blur();
            }
        };

        window.addEventListener('keydown', handleShortcut);
        return () => window.removeEventListener('keydown', handleShortcut);
    }, []);

    useEffect(() => {
        const term = query.trim();
        if (term.length < 2) {
            setSearchResults([]);
            setSearchLoading(false);
            setSearchError(false);
            return;
        }

        const controller = new AbortController();
        const timeout = window.setTimeout(async () => {
            setSearchLoading(true);
            setSearchError(false);

            try {
                const response = await fetch(
                    searchDashboard.url({ query: { q: term } }),
                    {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    },
                );
                if (!response.ok) {
                    throw new Error('search_failed');
                }
                const payload = (await response.json()) as {
                    results: SearchResult[];
                };
                setSearchResults(payload.results);
            } catch (error) {
                if (
                    !(
                        error instanceof DOMException &&
                        error.name === 'AbortError'
                    )
                ) {
                    setSearchError(true);
                    setSearchResults([]);
                }
            } finally {
                if (!controller.signal.aborted) {
                    setSearchLoading(false);
                }
            }
        }, 180);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [query]);

    const updatePreference = <Key extends keyof DashboardPreferences>(
        key: Key,
        value: DashboardPreferences[Key],
    ) => {
        setPreferences((current) => ({ ...current, [key]: value }));
        setIsDirty(true);
        setSavedFeedback(false);
    };

    const toggleFavorite = (module: ModuleKey) => {
        setCustomizing(true);
        const favorites = preferences.favorites.includes(module)
            ? preferences.favorites.filter((favorite) => favorite !== module)
            : [...preferences.favorites, module];
        updatePreference('favorites', favorites);
    };

    const moveModule = (module: ModuleKey, direction: -1 | 1) => {
        const sectionModules = allowedModules
            .filter(
                (item) =>
                    item.group ===
                    allModules.find(({ key }) => key === module)?.group,
            )
            .map(({ key }) => key)
            .sort(
                (first, second) =>
                    preferences.moduleOrder.indexOf(first) -
                    preferences.moduleOrder.indexOf(second),
            );
        const position = sectionModules.indexOf(module);
        const target = position + direction;
        if (target < 0 || target >= sectionModules.length) {
            return;
        }

        [sectionModules[position], sectionModules[target]] = [
            sectionModules[target],
            sectionModules[position],
        ];
        const moduleOrder = [...preferences.moduleOrder];
        const groupKeys = new Set(sectionModules);
        const reordered = moduleOrder.filter((key) => !groupKeys.has(key));
        const firstGroupPosition = Math.min(
            ...moduleOrder.map((key, index) =>
                groupKeys.has(key) ? index : Infinity,
            ),
        );
        reordered.splice(firstGroupPosition, 0, ...sectionModules);
        updatePreference('moduleOrder', reordered);
    };

    const savePreferences = () => {
        setIsSaving(true);
        router.patch(
            updatePreferences(),
            {
                favorites: preferences.favorites,
                module_order: preferences.moduleOrder,
                compact: preferences.compact,
                layout: preferences.layout,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setIsDirty(false);
                    setSavedFeedback(true);
                },
                onFinish: () => setIsSaving(false),
            },
        );
    };

    const orderedModules = (group: string) =>
        allowedModules
            .filter((module) => module.group === group)
            .sort(
                (first, second) =>
                    preferences.moduleOrder.indexOf(first.key) -
                    preferences.moduleOrder.indexOf(second.key),
            );

    const quickActions = allowedModules.filter(({ key }) =>
        allowedCreateModules.has(key),
    );
    const metricOptions = [
        {
            key: 'clients' as const,
            label: 'Clientes cadastrados',
            icon: Users,
            color: 'text-blue-200 bg-blue-300/[0.08] border-blue-300/15',
        },
        {
            key: 'devices' as const,
            label: 'Aparelhos registrados',
            icon: Smartphone,
            color: 'text-cyan-200 bg-cyan-300/[0.08] border-cyan-300/15',
        },
        {
            key: 'orders' as const,
            label: 'Ordens de serviço',
            icon: Wrench,
            color: 'text-violet-200 bg-violet-300/[0.08] border-violet-300/15',
        },
        {
            key: 'finance' as const,
            label: 'Movimentações financeiras',
            icon: TrendingUp,
            color: 'text-emerald-200 bg-emerald-300/[0.08] border-emerald-300/15',
        },
    ].filter(({ key }) => typeof stats[key] === 'number');
    const favoriteModules = allowedModules
        .filter(({ key }) => preferences.favorites.includes(key))
        .sort(
            (first, second) =>
                preferences.moduleOrder.indexOf(first.key) -
                preferences.moduleOrder.indexOf(second.key),
        );

    return (
        <>
            <Head title="Central de operações | PhoneTech Pro" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />

            <main className="w-full min-w-0 space-y-8 p-4 sm:p-6 lg:p-9">
                <header className="flex flex-wrap items-end justify-between gap-5 border-b border-white/[0.07] pb-6">
                    <div className="min-w-0">
                        <p className="text-[11px] font-semibold tracking-[0.2em] text-blue-300/80 uppercase">
                            PhoneTech Pro{' '}
                            <span className="px-1.5 text-white/25">/</span>{' '}
                            Central de operações
                        </p>
                        <h1 className="mt-3 text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">
                            Olá, {auth.user.name}
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-6 text-muted-foreground">
                            Pesquise, acompanhe sua equipe e acesse as
                            ferramentas do dia a dia.
                        </p>
                    </div>
                    {currentTeam && (
                        <div className="inline-flex max-w-full items-center gap-2 rounded-full border border-white/[0.08] bg-white/[0.03] px-3.5 py-2 text-xs text-muted-foreground shadow-sm">
                            <span className="size-1.5 rounded-full bg-emerald-400 shadow-[0_0_10px_rgba(52,211,153,0.55)]" />
                            <span className="truncate">{currentTeam.name}</span>
                        </div>
                    )}
                </header>

                <section
                    aria-label="Indicadores da equipe"
                    className="grid min-w-0 grid-cols-2 gap-3 xl:grid-cols-4"
                >
                    {metricOptions.map(({ key, label, icon, color }, index) => (
                        <MetricCard
                            key={key}
                            label={label}
                            total={stats[key] ?? 0}
                            icon={icon}
                            color={color}
                            index={index}
                        />
                    ))}
                </section>

                <ActivityTrendChart points={activityTrend} />

                {servicePerformance && serviceFilter && currentTeam && (
                    <ServicePerformanceChart
                        performance={servicePerformance}
                        filter={serviceFilter}
                        href={dashboard(currentTeam.slug).url}
                    />
                )}

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1.55fr)_minmax(300px,0.85fr)]">
                    <section
                        aria-label="Pesquisa global"
                        className="relative z-20 min-w-0"
                        onBlur={(event) => {
                            if (
                                !(event.relatedTarget instanceof Node) ||
                                !event.currentTarget.contains(
                                    event.relatedTarget,
                                )
                            ) {
                                setSearchOpen(false);
                            }
                        }}
                    >
                        <label
                            htmlFor="dashboard-search"
                            className="mb-2 block text-xs font-semibold tracking-wide text-muted-foreground"
                        >
                            Pesquisa global
                        </label>
                        <div
                            className={`flex min-h-12 items-center gap-3 rounded-xl border bg-card px-3.5 shadow-sm transition-colors ${searchOpen ? 'border-blue-400/40 ring-2 ring-blue-400/10' : 'border-white/[0.08] hover:border-white/[0.14]'}`}
                        >
                            {searchLoading ? (
                                <LoaderCircle
                                    className="size-4 shrink-0 animate-spin text-blue-300"
                                    aria-hidden="true"
                                />
                            ) : (
                                <Search
                                    className="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                            )}
                            <input
                                id="dashboard-search"
                                ref={searchInputRef}
                                value={query}
                                onChange={(event) => {
                                    setQuery(event.target.value);
                                    setSearchOpen(true);
                                }}
                                onFocus={() => setSearchOpen(true)}
                                placeholder="Buscar clientes, aparelhos, produtos ou documentos..."
                                autoComplete="off"
                                className="h-11 min-w-0 flex-1 border-0 bg-transparent text-sm text-foreground outline-none placeholder:text-muted-foreground/65 focus:ring-0"
                            />
                            {query && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setQuery('');
                                        setSearchOpen(true);
                                        searchInputRef.current?.focus();
                                    }}
                                    aria-label="Limpar pesquisa"
                                    className="rounded-md p-1 text-muted-foreground transition hover:bg-white/5 hover:text-foreground"
                                >
                                    <X className="size-4" aria-hidden="true" />
                                </button>
                            )}
                            {!query && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearchOpen(true);
                                        searchInputRef.current?.focus();
                                    }}
                                    className="hidden items-center gap-1 rounded-md border border-white/[0.08] bg-white/[0.025] px-2 py-1 text-[10px] text-muted-foreground sm:inline-flex"
                                    aria-label="Focar pesquisa com Ctrl K"
                                >
                                    <Command
                                        className="size-3"
                                        aria-hidden="true"
                                    />{' '}
                                    K
                                </button>
                            )}
                        </div>
                        {searchOpen &&
                            (query.trim().length >= 2 || searchError) && (
                                <div className="absolute inset-x-0 top-[calc(100%+8px)] overflow-hidden rounded-xl border border-white/10 bg-[#0c1525] shadow-2xl shadow-black/40">
                                    <div className="max-h-[min(60vh,420px)] overflow-y-auto p-2">
                                        {searchError ? (
                                            <p className="px-3 py-4 text-sm text-rose-300">
                                                Não foi possível concluir a
                                                pesquisa. Tente novamente.
                                            </p>
                                        ) : searchResults.length > 0 ? (
                                            searchResults.map((result) => (
                                                <Link
                                                    key={`${result.module}-${result.id}`}
                                                    href={result.href}
                                                    onClick={() =>
                                                        setSearchOpen(false)
                                                    }
                                                    className="flex min-w-0 items-center justify-between gap-3 rounded-lg px-3 py-2.5 transition-colors outline-none hover:bg-white/[0.05] focus-visible:ring-2 focus-visible:ring-blue-400"
                                                >
                                                    <span className="min-w-0">
                                                        <span className="block truncate text-sm font-medium text-foreground">
                                                            {result.title}
                                                        </span>
                                                        <span className="mt-0.5 block truncate text-xs text-muted-foreground">
                                                            {result.subtitle ||
                                                                result.module}
                                                        </span>
                                                    </span>
                                                    <span className="shrink-0 rounded-full border border-white/[0.08] px-2 py-1 text-[10px] text-muted-foreground">
                                                        {result.module}
                                                    </span>
                                                </Link>
                                            ))
                                        ) : (
                                            <p className="px-3 py-4 text-sm text-muted-foreground">
                                                {searchLoading
                                                    ? 'Pesquisando...'
                                                    : 'Nenhum resultado encontrado.'}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            )}
                        {searchOpen && query.length < 2 && !searchError && (
                            <p className="mt-2 text-[11px] text-muted-foreground">
                                Digite pelo menos 2 caracteres. Atalho: Ctrl K.
                            </p>
                        )}
                    </section>

                    <section
                        aria-labelledby="quick-actions-heading"
                        className="min-w-0"
                    >
                        <div className="mb-2 flex items-center justify-between gap-3">
                            <h2
                                id="quick-actions-heading"
                                className="text-xs font-semibold tracking-wide text-muted-foreground"
                            >
                                Ações rápidas
                            </h2>
                            <span className="text-[10px] text-muted-foreground/70">
                                {quickActions.length} disponíveis
                            </span>
                        </div>
                        <div className="flex min-w-0 flex-wrap gap-2 pb-1">
                            {quickActions.length > 0 ? (
                                quickActions.map(
                                    ({
                                        key,
                                        createHref,
                                        createLabel,
                                        icon: Icon,
                                    }) => (
                                        <a
                                            key={key}
                                            href={createHref.url}
                                            className="inline-flex min-h-10 min-w-0 items-center gap-2 rounded-lg border border-white/[0.08] bg-white/[0.025] px-3 text-xs font-medium text-foreground/85 transition-[background-color,border-color,transform] duration-150 outline-none hover:border-blue-300/25 hover:bg-blue-400/[0.07] focus-visible:ring-2 focus-visible:ring-blue-400 active:scale-[0.98]"
                                        >
                                            <Icon
                                                className="size-3.5 text-blue-300"
                                                aria-hidden="true"
                                            />
                                            {createLabel}
                                        </a>
                                    ),
                                )
                            ) : (
                                <p className="rounded-lg border border-white/[0.06] px-3 py-2 text-xs text-muted-foreground">
                                    Nenhuma ação de cadastro disponível para seu
                                    perfil.
                                </p>
                            )}
                        </div>
                    </section>
                </div>

                <section
                    aria-labelledby="notifications-heading"
                    className={`rounded-2xl border p-4 sm:p-5 ${notifications.length > 0 ? 'border-amber-300/15 bg-gradient-to-r from-amber-400/[0.055] via-card to-card' : 'border-white/[0.07] bg-card/60'}`}
                >
                    <div className="mb-3 flex items-center gap-2.5">
                        <span
                            className={`flex size-8 items-center justify-center rounded-lg border ${notifications.length > 0 ? 'border-amber-300/15 bg-amber-300/[0.08] text-amber-200' : 'border-emerald-300/10 bg-emerald-300/[0.06] text-emerald-200'}`}
                        >
                            <Bell className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <h2
                                id="notifications-heading"
                                className="text-sm font-semibold text-foreground"
                            >
                                Atenção da equipe
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Avisos calculados com os dados da equipe nas
                                últimas 24 horas.
                            </p>
                        </div>
                        <span
                            className={`ml-auto rounded-full border px-2 py-1 text-[10px] font-semibold ${notifications.length > 0 ? 'border-amber-200/15 text-amber-200' : 'border-emerald-200/15 text-emerald-200'}`}
                        >
                            {notifications.reduce(
                                (total, item) => total + item.count,
                                0,
                            )}
                        </span>
                    </div>
                    {notifications.length > 0 ? (
                        <div className="grid gap-2 md:grid-cols-2 2xl:grid-cols-4">
                            {notifications.map((notification) => (
                                <Link
                                    key={notification.key}
                                    href={notification.href}
                                    className="flex min-w-0 items-center justify-between gap-3 rounded-xl border border-white/[0.06] bg-black/[0.12] px-3.5 py-3 transition-colors outline-none hover:border-amber-200/20 hover:bg-black/[0.18] focus-visible:ring-2 focus-visible:ring-amber-300"
                                >
                                    <span className="min-w-0">
                                        <span className="block truncate text-xs font-semibold text-foreground">
                                            {notification.title}
                                        </span>
                                        <span className="mt-0.5 block truncate text-[11px] text-muted-foreground">
                                            {notification.description}
                                        </span>
                                    </span>
                                    <span className="text-sm font-semibold text-amber-200 tabular-nums">
                                        {notification.count}
                                    </span>
                                </Link>
                            ))}
                        </div>
                    ) : (
                        <p className="rounded-xl border border-white/[0.05] px-3.5 py-3 text-xs text-muted-foreground">
                            Nenhum aviso de estoque baixo, novo cadastro ou
                            atualização recente.
                        </p>
                    )}
                </section>

                {favoriteModules.length > 0 && (
                    <section
                        aria-labelledby="favorites-heading"
                        className="space-y-3"
                    >
                        <div className="flex items-center gap-2">
                            <Star
                                className="size-4 fill-amber-300/80 text-amber-300"
                                aria-hidden="true"
                            />
                            <h2
                                id="favorites-heading"
                                className="text-sm font-semibold text-foreground"
                            >
                                Acesso rápido
                            </h2>
                            <span className="text-xs text-muted-foreground">
                                Favoritos
                            </span>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {favoriteModules.map(
                                ({ key, title, href, icon: Icon, tone }) => (
                                    <div
                                        key={key}
                                        className="group/favorite inline-flex items-center gap-1 rounded-xl border border-white/[0.08] bg-card px-1.5 py-1.5 shadow-sm transition-colors hover:border-blue-300/20"
                                    >
                                        <Link
                                            href={href}
                                            className="inline-flex min-h-8 items-center gap-2 rounded-lg px-2 outline-none focus-visible:ring-2 focus-visible:ring-blue-400"
                                        >
                                            <span
                                                className={`flex size-6 items-center justify-center rounded-md ${toneClasses[tone]}`}
                                            >
                                                <Icon
                                                    className="size-3.5"
                                                    aria-hidden="true"
                                                />
                                            </span>
                                            <span className="text-xs font-medium text-foreground/85">
                                                {title}
                                            </span>
                                            <ArrowUpRight
                                                className="size-3 text-muted-foreground/50"
                                                aria-hidden="true"
                                            />
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={() => toggleFavorite(key)}
                                            aria-label={`Remover ${title} dos favoritos`}
                                            title="Remover dos favoritos"
                                            className="rounded-md p-1.5 text-amber-300/70 opacity-70 transition outline-none hover:bg-white/[0.05] hover:text-amber-200 focus-visible:ring-2 focus-visible:ring-blue-400 sm:opacity-0 sm:group-hover/favorite:opacity-100"
                                        >
                                            <Star
                                                className="size-3.5 fill-current"
                                                aria-hidden="true"
                                            />
                                        </button>
                                    </div>
                                ),
                            )}
                        </div>
                    </section>
                )}

                <section aria-labelledby="areas-heading" className="space-y-6">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-white/[0.07] pb-3">
                        <div>
                            <h2
                                id="areas-heading"
                                className="text-sm font-semibold text-foreground"
                            >
                                Áreas de trabalho
                            </h2>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Indicadores atualizados a partir dos registros
                                da equipe.
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                onClick={() =>
                                    setCustomizing((value) => !value)
                                }
                                aria-pressed={customizing}
                                className={`inline-flex min-h-9 items-center gap-2 rounded-lg border px-3 text-xs font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-blue-400 ${customizing ? 'border-blue-300/25 bg-blue-400/10 text-blue-200' : 'border-white/[0.08] bg-white/[0.025] text-muted-foreground hover:text-foreground'}`}
                            >
                                <Settings2
                                    className="size-3.5"
                                    aria-hidden="true"
                                />{' '}
                                Personalizar
                            </button>
                            {customizing && (
                                <>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            updatePreference(
                                                'compact',
                                                !preferences.compact,
                                            )
                                        }
                                        aria-pressed={preferences.compact}
                                        className="min-h-9 rounded-lg border border-white/[0.08] px-3 text-xs text-muted-foreground transition outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-blue-400"
                                    >
                                        {preferences.compact
                                            ? 'Modo confortável'
                                            : 'Modo compacto'}
                                    </button>
                                    <div
                                        role="group"
                                        aria-label="Formato dos cards"
                                        className="flex rounded-lg border border-white/[0.08] bg-white/[0.025] p-0.5"
                                    >
                                        <button
                                            type="button"
                                            onClick={() =>
                                                updatePreference(
                                                    'layout',
                                                    'grid',
                                                )
                                            }
                                            aria-pressed={
                                                preferences.layout === 'grid'
                                            }
                                            aria-label="Exibir em grade"
                                            className={`rounded-md p-1.5 outline-none focus-visible:ring-2 focus-visible:ring-blue-400 ${preferences.layout === 'grid' ? 'bg-blue-400/15 text-blue-200' : 'text-muted-foreground hover:text-foreground'}`}
                                        >
                                            <LayoutGrid
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                updatePreference(
                                                    'layout',
                                                    'list',
                                                )
                                            }
                                            aria-pressed={
                                                preferences.layout === 'list'
                                            }
                                            aria-label="Exibir em lista"
                                            className={`rounded-md p-1.5 outline-none focus-visible:ring-2 focus-visible:ring-blue-400 ${preferences.layout === 'list' ? 'bg-blue-400/15 text-blue-200' : 'text-muted-foreground hover:text-foreground'}`}
                                        >
                                            <List
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                        </button>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={savePreferences}
                                        disabled={!isDirty || isSaving}
                                        className="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-blue-500 px-3 text-xs font-semibold text-white shadow-sm shadow-blue-950/25 transition hover:bg-blue-400 focus-visible:ring-2 focus-visible:ring-blue-300 focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-45"
                                    >
                                        {isSaving ? (
                                            <LoaderCircle
                                                className="size-3.5 animate-spin"
                                                aria-hidden="true"
                                            />
                                        ) : savedFeedback ? (
                                            <Check
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                        ) : null}
                                        {isSaving
                                            ? 'Salvando'
                                            : savedFeedback
                                              ? 'Salvo'
                                              : 'Salvar'}
                                    </button>
                                </>
                            )}
                        </div>
                    </div>

                    {groups.map((group) => {
                        const modules = orderedModules(group.title);
                        if (modules.length === 0) {
                            return null;
                        }

                        return (
                            <section
                                key={group.title}
                                aria-labelledby={`group-${group.marker}`}
                            >
                                <div className="mb-3 flex items-center gap-3">
                                    <span className="text-[10px] font-semibold tracking-[0.12em] text-blue-300/60 tabular-nums">
                                        {group.marker}
                                    </span>
                                    <div className="min-w-0">
                                        <h3
                                            id={`group-${group.marker}`}
                                            className="text-xs font-bold tracking-[0.18em] text-foreground/90 uppercase"
                                        >
                                            {group.title}
                                        </h3>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {group.description}
                                        </p>
                                    </div>
                                    <div className="ml-2 h-px flex-1 bg-gradient-to-r from-white/[0.09] to-transparent" />
                                </div>
                                <div
                                    className={`grid min-w-0 gap-3 ${preferences.layout === 'list' ? 'grid-cols-1' : 'sm:grid-cols-2'}`}
                                >
                                    {modules.map(
                                        ({
                                            key,
                                            title,
                                            description,
                                            href,
                                            icon: Icon,
                                            indicator,
                                            tone,
                                            statLabel,
                                        }) => (
                                            <div
                                                key={key}
                                                className={`group/module relative min-w-0 ${customizing ? 'pr-0 sm:pr-20' : ''}`}
                                            >
                                                <Link
                                                    href={href}
                                                    className="group block h-full min-w-0 rounded-2xl outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2 focus-visible:ring-offset-background"
                                                >
                                                    <Card
                                                        className={`relative h-full gap-0 overflow-hidden rounded-2xl border-white/[0.075] bg-gradient-to-br from-card via-card to-blue-950/20 shadow-[0_8px_24px_rgba(0,0,0,0.16)] transition-[transform,border-color,box-shadow] duration-200 ease-out group-hover:border-blue-300/25 group-hover:shadow-[0_16px_36px_rgba(0,0,0,0.24)] motion-safe:group-hover:-translate-y-1 motion-safe:group-active:scale-[0.99] ${preferences.compact ? 'min-h-36 p-4' : 'min-h-48 p-5'} ${preferences.layout === 'list' ? 'sm:flex-row sm:items-center sm:gap-5' : ''}`}
                                                    >
                                                        <div
                                                            className={`pointer-events-none absolute -top-14 -right-12 size-36 rounded-full blur-3xl transition-colors duration-200 ${tone === 'blue' ? 'bg-blue-400/[0.035] group-hover:bg-blue-400/[0.09]' : tone === 'cyan' ? 'bg-cyan-400/[0.03] group-hover:bg-cyan-400/[0.08]' : tone === 'violet' ? 'bg-violet-400/[0.03] group-hover:bg-violet-400/[0.08]' : tone === 'emerald' ? 'bg-emerald-400/[0.03] group-hover:bg-emerald-400/[0.08]' : tone === 'amber' ? 'bg-amber-400/[0.03] group-hover:bg-amber-400/[0.08]' : 'bg-rose-400/[0.03] group-hover:bg-rose-400/[0.08]'}`}
                                                        />
                                                        <div className="relative flex h-full min-w-0 flex-1 flex-col">
                                                            <div className="flex items-start justify-between gap-3">
                                                                <span
                                                                    className={`flex size-11 shrink-0 items-center justify-center rounded-xl border shadow-inner transition-colors duration-200 ${toneClasses[tone]}`}
                                                                >
                                                                    <Icon
                                                                        className="size-[19px]"
                                                                        strokeWidth={
                                                                            1.8
                                                                        }
                                                                        aria-hidden="true"
                                                                    />
                                                                </span>
                                                                <span className="inline-flex items-center gap-1 text-[10px] font-medium text-muted-foreground/70">
                                                                    <span className="size-1.5 rounded-full bg-emerald-400/85" />
                                                                    Disponível
                                                                    <ArrowUpRight
                                                                        className="ml-1 size-3.5 text-muted-foreground/50 transition-[transform,color] duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-blue-300"
                                                                        aria-hidden="true"
                                                                    />
                                                                </span>
                                                            </div>
                                                            <div
                                                                className={`min-w-0 flex-1 ${preferences.compact ? 'mt-3' : 'mt-5'}`}
                                                            >
                                                                <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                                    <h4 className="text-[15px] font-semibold tracking-tight text-card-foreground">
                                                                        {title}
                                                                    </h4>
                                                                    <span className="text-[10px] font-medium tracking-[0.08em] text-muted-foreground/55 uppercase">
                                                                        {
                                                                            indicator
                                                                        }
                                                                    </span>
                                                                </div>
                                                                <p className="mt-1.5 text-[13px] leading-5 text-muted-foreground">
                                                                    {
                                                                        description
                                                                    }
                                                                </p>
                                                            </div>
                                                            <div
                                                                className={`flex flex-wrap items-center justify-between gap-2 border-t border-white/[0.06] ${preferences.compact ? 'mt-3 pt-2.5' : 'mt-4 pt-3.5'}`}
                                                            >
                                                                <div className="flex items-baseline gap-1.5">
                                                                    <span className="text-base font-semibold tracking-tight text-foreground tabular-nums">
                                                                        {stats[
                                                                            key
                                                                        ] ?? 0}
                                                                    </span>
                                                                    <span className="text-[10px] text-muted-foreground">
                                                                        {
                                                                            statLabel
                                                                        }
                                                                    </span>
                                                                </div>
                                                                {key ===
                                                                    'products' &&
                                                                    typeof stats.lowStock ===
                                                                        'number' && (
                                                                        <span
                                                                            className={`rounded-full border px-2 py-1 text-[10px] font-medium ${stats.lowStock > 0 ? 'border-amber-300/15 bg-amber-300/[0.07] text-amber-200' : 'border-emerald-300/15 bg-emerald-300/[0.06] text-emerald-200'}`}
                                                                        >
                                                                            {
                                                                                stats.lowStock
                                                                            }{' '}
                                                                            estoque
                                                                            baixo
                                                                        </span>
                                                                    )}
                                                            </div>
                                                        </div>
                                                    </Card>
                                                </Link>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        toggleFavorite(key)
                                                    }
                                                    aria-pressed={preferences.favorites.includes(
                                                        key,
                                                    )}
                                                    aria-label={`${preferences.favorites.includes(key) ? 'Remover' : 'Adicionar'} ${title} ${preferences.favorites.includes(key) ? 'dos' : 'aos'} favoritos`}
                                                    title={
                                                        preferences.favorites.includes(
                                                            key,
                                                        )
                                                            ? 'Remover dos favoritos'
                                                            : 'Adicionar aos favoritos'
                                                    }
                                                    className="absolute top-3 left-[72px] z-10 rounded-lg border border-white/[0.07] bg-card/90 p-2 text-muted-foreground/70 transition-[background-color,color] outline-none hover:bg-white/[0.06] hover:text-amber-300 focus-visible:ring-2 focus-visible:ring-blue-400"
                                                >
                                                    <Star
                                                        className={`size-3.5 ${preferences.favorites.includes(key) ? 'fill-amber-300 text-amber-300' : ''}`}
                                                        aria-hidden="true"
                                                    />
                                                </button>
                                                {customizing && (
                                                    <div className="absolute top-3 right-0 flex gap-1 sm:w-[72px] sm:justify-end">
                                                        <button
                                                            type="button"
                                                            disabled={
                                                                modules[0]
                                                                    ?.key ===
                                                                key
                                                            }
                                                            onClick={() =>
                                                                moveModule(
                                                                    key,
                                                                    -1,
                                                                )
                                                            }
                                                            aria-label={`Mover ${title} para cima`}
                                                            className="rounded-lg border border-white/[0.08] bg-card p-2 text-muted-foreground transition outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-blue-400 disabled:opacity-30"
                                                        >
                                                            <ArrowUp
                                                                className="size-3.5"
                                                                aria-hidden="true"
                                                            />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            disabled={
                                                                modules.at(-1)
                                                                    ?.key ===
                                                                key
                                                            }
                                                            onClick={() =>
                                                                moveModule(
                                                                    key,
                                                                    1,
                                                                )
                                                            }
                                                            aria-label={`Mover ${title} para baixo`}
                                                            className="rounded-lg border border-white/[0.08] bg-card p-2 text-muted-foreground transition outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-blue-400 disabled:opacity-30"
                                                        >
                                                            <ArrowDown
                                                                className="size-3.5"
                                                                aria-hidden="true"
                                                            />
                                                        </button>
                                                    </div>
                                                )}
                                            </div>
                                        ),
                                    )}
                                </div>
                            </section>
                        );
                    })}
                </section>

                <section
                    aria-labelledby="activity-heading"
                    className="space-y-5"
                >
                    <Card className="gap-0 rounded-2xl border-white/[0.075] bg-gradient-to-br from-card to-blue-950/15 p-5 shadow-[0_8px_24px_rgba(0,0,0,0.12)] sm:p-6">
                        <div className="flex items-center justify-between gap-3 border-b border-white/[0.06] pb-4">
                            <div>
                                <h2
                                    id="activity-heading"
                                    className="text-sm font-semibold text-foreground"
                                >
                                    Atividade recente
                                </h2>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Últimas movimentações registradas nesta
                                    equipe.
                                </p>
                            </div>
                            <span className="rounded-full border border-white/[0.08] px-2.5 py-1 text-[10px] text-muted-foreground">
                                {activities.length} registros
                            </span>
                        </div>
                        {activities.length > 0 ? (
                            <div className="mt-3 overflow-x-auto">
                                <table className="w-full min-w-[520px] border-collapse text-left text-xs">
                                    <thead className="text-[10px] font-semibold tracking-[0.12em] text-muted-foreground uppercase">
                                        <tr>
                                            <th
                                                scope="col"
                                                className="px-3 py-3"
                                            >
                                                Atividade
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-3"
                                            >
                                                Área
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-3"
                                            >
                                                Data e hora
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-3"
                                            >
                                                <span className="sr-only">
                                                    Abrir registro
                                                </span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {activities.map((activity) => (
                                            <tr
                                                key={activity.id}
                                                className="border-t border-white/[0.05] transition-colors hover:bg-white/[0.025]"
                                            >
                                                <td className="px-3 py-3">
                                                    <Link
                                                        href={activity.href}
                                                        className="flex min-w-0 items-center gap-2.5 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-blue-400"
                                                    >
                                                        <span className="grid size-8 shrink-0 place-items-center rounded-full border border-blue-300/10 bg-blue-300/[0.07] text-[10px] font-semibold text-blue-200">
                                                            {activity.userName
                                                                .slice(0, 1)
                                                                .toUpperCase()}
                                                        </span>
                                                        <span className="min-w-0">
                                                            <span className="block truncate font-semibold text-foreground/90">
                                                                {
                                                                    activity.userName
                                                                }
                                                            </span>
                                                            <span className="mt-0.5 block truncate text-muted-foreground">
                                                                {
                                                                    activity.action
                                                                }
                                                                {activity.recordLabel
                                                                    ? ` · ${activity.recordLabel}`
                                                                    : ''}
                                                            </span>
                                                        </span>
                                                    </Link>
                                                </td>
                                                <td className="px-3 py-3 whitespace-nowrap text-muted-foreground">
                                                    {activity.module}
                                                </td>
                                                <td className="px-3 py-3 whitespace-nowrap text-muted-foreground">
                                                    <time
                                                        dateTime={
                                                            activity.createdAt
                                                        }
                                                    >
                                                        {new Intl.DateTimeFormat(
                                                            'pt-BR',
                                                            {
                                                                dateStyle:
                                                                    'short',
                                                                timeStyle:
                                                                    'short',
                                                            },
                                                        ).format(
                                                            new Date(
                                                                activity.createdAt,
                                                            ),
                                                        )}
                                                    </time>
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    <Link
                                                        href={activity.href}
                                                        aria-label={`Abrir ${activity.module}${activity.recordLabel ? ` ${activity.recordLabel}` : ''}`}
                                                        className="inline-flex rounded-md p-1.5 text-muted-foreground transition outline-none hover:text-blue-200 focus-visible:ring-2 focus-visible:ring-blue-400"
                                                    >
                                                        <ArrowUpRight
                                                            className="size-3.5"
                                                            aria-hidden="true"
                                                        />
                                                    </Link>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="py-8 text-center text-xs text-muted-foreground">
                                Ainda não há atividades registradas nas áreas
                                disponíveis.
                            </p>
                        )}
                    </Card>
                </section>
            </main>
        </>
    );
}

Dashboard.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Painel PhoneTech',
            href: props.currentTeam ? dashboard(props.currentTeam.slug) : '/',
        },
    ],
});
