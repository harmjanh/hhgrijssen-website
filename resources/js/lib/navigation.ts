export interface NavigationItem {
    id: number | string;
    title: string;
    slug?: string;
    href?: string;
}

export interface NavigationPage {
    id: number;
    title: string;
    slug: string;
    children?: NavigationItem[];
}

const treatOrderNavLink: NavigationItem = {
    id: 'treat-order',
    title: 'Bestellen snoep en stroopwafelactie',
    href: '/bestellen',
};

const isOverige = (page: NavigationPage) => page.title === 'Overige' || page.slug === 'overige' || page.slug === 'overig';

/** De subpagina's zoals ze in het topmenu staan */
export const navigationChildren = (page: NavigationPage): NavigationItem[] => [
    ...(page.children ?? []),
    ...(isOverige(page) ? [treatOrderNavLink] : []),
];

export const navigationHref = (item: NavigationItem) => item.href ?? `/${item.slug}`;
