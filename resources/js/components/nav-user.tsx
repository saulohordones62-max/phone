import { Link, usePage } from '@inertiajs/react';
import { ChevronsUpDown } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { UserInfo } from '@/components/user-info';
import { UserMenuContent } from '@/components/user-menu-content';
import { useIsMobile } from '@/hooks/use-mobile';
import { index as ordersIndex } from '@/routes/orders';

export function NavUser() {
    const { auth, currentTeam } = usePage().props;
    const { state } = useSidebar();
    const isMobile = useIsMobile();

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <div className="flex w-full items-center gap-1">
                    <SidebarMenuButton
                        asChild
                        size="lg"
                        className="group min-w-0 flex-1 text-sidebar-accent-foreground"
                        data-test="sidebar-user-orders-link"
                    >
                        <Link
                            href={ordersIndex()}
                            prefetch
                            aria-label="Ir para ordens de serviço"
                        >
                            <UserInfo user={auth.user} team={currentTeam} />
                        </Link>
                    </SidebarMenuButton>
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <SidebarMenuButton
                                size="lg"
                                className="size-9 flex-none justify-center px-0 text-sidebar-accent-foreground data-[state=open]:bg-sidebar-accent"
                                aria-label="Abrir menu do usuário"
                                data-test="sidebar-user-menu-trigger"
                            >
                                <ChevronsUpDown className="size-4" />
                            </SidebarMenuButton>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                            align="end"
                            side={
                                isMobile
                                    ? 'bottom'
                                    : state === 'collapsed'
                                      ? 'left'
                                      : 'bottom'
                            }
                        >
                            <UserMenuContent user={auth.user} />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
