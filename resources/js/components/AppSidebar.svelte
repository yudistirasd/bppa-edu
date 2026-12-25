<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Award from '@lucide/svelte/icons/award';
    import BookOpenCheck from '@lucide/svelte/icons/book-open-check';
    import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
    import FileCheck2 from '@lucide/svelte/icons/file-check-2';
    import Landmark from '@lucide/svelte/icons/landmark';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import Newspaper from '@lucide/svelte/icons/newspaper';
    import SlidersHorizontal from '@lucide/svelte/icons/sliders-horizontal';
    import UserRound from '@lucide/svelte/icons/user-round';
    import Users from '@lucide/svelte/icons/users';
    import type { Snippet } from 'svelte';
    import AppLogo from '@/components/AppLogo.svelte';
    import NavMain from '@/components/NavMain.svelte';
    import NavUser from '@/components/NavUser.svelte';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { toUrl } from '@/lib/utils';
    import { dashboard } from '@/routes';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const isAdmin = $derived(page.props.auth?.user?.role === 'admin');
    const appVersion = $derived(String(page.props.appVersion ?? '1.0.0'));

    const mainNavItems = $derived<NavItem[]>([
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(isAdmin
            ? [
                  {
                      title: 'Pendaftaran',
                      href: '/admin/registrations',
                      icon: ClipboardCheck,
                  },
                  {
                      title: 'Pengguna',
                      href: '/admin/users',
                      icon: Users,
                  },
                  {
                      title: 'Tugas & Sertifikat',
                      href: '/admin/final-projects',
                      icon: Award,
                  },
                  {
                      title: 'Rekening Bank',
                      href: '/admin/bank-accounts',
                      icon: Landmark,
                  },
                  {
                      title: 'Konten Landing',
                      href: '/admin/landing',
                      icon: SlidersHorizontal,
                  },
                  {
                      title: 'Kelas & Jadwal',
                      href: '/admin/classes',
                      icon: BookOpenCheck,
                  },
                  {
                      title: 'Berita',
                      href: '/admin/berita',
                      icon: Newspaper,
                  },
              ]
            : [
                  {
                      title: 'Profil Peserta',
                      href: '/peserta/profil',
                      icon: UserRound,
                  },
                  {
                      title: 'Pendaftaran',
                      href: '/peserta/pendaftaran',
                      icon: FileCheck2,
                  },
                  {
                      title: 'Kelas Saya',
                      href: '/peserta/kelas',
                      icon: BookOpenCheck,
                  },
                  {
                      title: 'Sertifikat & Transkrip',
                      href: '/peserta/sertifikat',
                      icon: Award,
                  },
              ]),
    ]);
</script>

<Sidebar collapsible="icon" variant="inset">
    <SidebarHeader class="border-b border-sidebar-border/70 pb-2">
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" asChild>
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={toUrl(dashboard())}
                            class={props.class}
                        >
                            <AppLogo />
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
        <NavMain items={mainNavItems} />
    </SidebarContent>

    <SidebarFooter class="border-t border-sidebar-border/70 pt-2">
        <NavUser />
        <div
            class="mt-1 flex items-center justify-between border-t border-sidebar-border/50 px-2 pt-2.5 pb-1 group-data-[collapsible=icon]:hidden"
        >
            <span class="text-[11px] text-sidebar-foreground/65">
                BBP Academy Portal
            </span>
            <span
                class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-[11px] text-sidebar-foreground/85"
            >
                v{appVersion}
            </span>
        </div>
    </SidebarFooter>
</Sidebar>
{@render children?.()}
