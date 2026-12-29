<script setup lang="ts">
import { PageProps } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface AuthenticatedPage {
    id: number;
    title: string;
    slug: string;
    children?: AuthenticatedPage[];
}

interface NavItem {
    name: string;
    href: string;
    children?: NavItem[];
}

const page = usePage<PageProps>();

const to = (name: string) => route(name, undefined, false);

const pageItem = (item: AuthenticatedPage): NavItem => ({
    name: item.title,
    href: `/${item.slug}`,
    children: item.children?.map(pageItem),
});

const groups = computed(() => {
    const authenticatedPages = (page.props.authenticatedPages ??
        []) as AuthenticatedPage[];
    const role = page.props.auth.user?.role ?? '';

    return [
        {
            title: 'Mijn gegevens',
            items: [
                { name: 'Dashboard', href: to('dashboard') },
                { name: 'Declaraties', href: to('declarations.index') },
                {
                    name: 'Adreswijzigingen',
                    href: to('address-submissions.index'),
                },
                { name: 'Bestelde munten', href: to('coin-orders.index') },
                {
                    name: 'Zaalreserveringen',
                    href: to('room-reservations.index'),
                },
                {
                    name: 'Vrijwillige bijdragen',
                    href: to('voluntary-contributions.index'),
                },
                {
                    name: 'Contactgegevens',
                    href: to('contact-information.create'),
                },
            ],
        },
        {
            title: 'Regelen',
            items: [
                { name: 'Munten bestellen', href: to('coin-orders.create') },
                {
                    name: 'Declaratie indienen',
                    href: to('declarations.create'),
                },
                {
                    name: 'Zaal reserveren',
                    href: to('room-reservations.create'),
                },
                {
                    name: 'Adreswijziging doorgeven',
                    href: to('address-submissions.create'),
                },
            ],
        },
        {
            title: 'Machtigingen',
            items: [
                {
                    name: 'Solidariteitsfonds',
                    href: to('solidarity-fund-authorizations.index'),
                },
                { name: 'De Zaaier', href: to('zaaier-authorizations.index') },
                { name: 'Privacy', href: to('privacy-consents.index') },
            ],
        },
        { title: 'Informatie', items: authenticatedPages.map(pageItem) },
        {
            title: 'Beheer',
            items: ['admin', 'muntenuitgifte', 'koster', 'predikant'].includes(
                role,
            )
                ? [{ name: 'Beheeromgeving', href: '/admin' }]
                : [],
        },
    ].filter((group) => group.items.length > 0) as {
        title: string;
        items: NavItem[];
    }[];
});

// Het langste passende adres wint: /declarations/create is niet ook 'Declaraties'
const activeHref = computed(() => {
    const path = page.url.split(/[?#]/)[0];

    return groups.value
        .flatMap((group) => group.items)
        .flatMap((item) => [item, ...(item.children ?? [])])
        .map((item) => item.href)
        .filter((href) => path === href || path.startsWith(`${href}/`))
        .sort((a, b) => b.length - a.length)[0];
});

const linkClass =
    'block border-l-[3px] border-transparent py-1.5 pl-4 text-[17px] text-primary-600 hover:border-primary-300 aria-[current=page]:border-primary-600 aria-[current=page]:font-semibold';
</script>

<template>
    <nav aria-label="Ledenportaal" class="flex flex-col gap-8">
        <div v-for="group in groups" :key="group.title">
            <h2 class="mb-2 text-[17px] font-semibold text-gray-900">
                {{ group.title }}
            </h2>
            <template v-for="item in group.items" :key="item.href">
                <!-- Een pagina met onderliggende pagina's is alleen een kopje, net als in het hoofdmenu -->
                <span
                    v-if="item.children?.length"
                    class="block py-1.5 pl-4 text-[17px] text-gray-500"
                    >{{ item.name }}</span
                >
                <a
                    v-for="link in item.children?.length
                        ? item.children
                        : [item]"
                    :key="link.href"
                    :href="link.href"
                    :aria-current="
                        link.href === activeHref ? 'page' : undefined
                    "
                    :class="[linkClass, item.children?.length ? 'ml-4' : '']"
                    >{{ link.name }}</a
                >
            </template>
        </div>
    </nav>
</template>
