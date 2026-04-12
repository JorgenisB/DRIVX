<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CarFront, Fuel, LayoutGrid, ReceiptText, Wrench } from 'lucide-vue-next';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    {
        title: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Vehículos',
        href: '/vehicles',
        icon: CarFront,
    },
    {
        title: 'Fuel',
        href: '/fuel',
        icon: Fuel,
    },
    {
        title: 'Mant.',
        href: '/maintenance',
        icon: Wrench,
    },
    {
        title: 'Gastos',
        href: '/expenses',
        icon: ReceiptText,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'NativePHP',
        href: 'https://nativephp.com/docs/mobile/getting-started/introduction',
        icon: CarFront,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child size="lg">
                        <Link href="/dashboard" class="flex items-center gap-3">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
