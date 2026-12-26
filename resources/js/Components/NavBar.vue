<template>
    <header class="relative z-20 bg-white">
        <a href="#inhoud"
            class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-30 focus:bg-white focus:px-4 focus:py-2 focus:font-semibold">
            Naar de inhoud
        </a>
        <div class="site-container flex items-center justify-between gap-6 py-5 nav:py-7 2xl:gap-8">
            <a href="/" class="block shrink-0">
                <img class="h-16 w-auto sm:h-20 2xl:h-[92px]" src="/images/logo-rehoboth.png" width="1100" height="467"
                    alt="Hersteld Hervormde gemeente Rijssen Rehobôth, naar de homepage" />
            </a>

            <nav class="hidden min-w-0 flex-wrap items-center justify-end gap-x-3 gap-y-1 text-base nav:flex 2xl:gap-x-6 2xl:text-[17px]"
                aria-label="Hoofdmenu">
                <PopoverGroup class="contents">
                    <template v-for="(page, index) in desktopPages" :key="page.id">
                        <a v-if="!hasNavigationChildren(page)" :href="'/' + page.slug" :class="linkClass(isActive(page))"
                            :aria-current="isActive(page) ? 'page' : undefined">{{ page.title }}</a>

                        <Popover v-else class="relative">
                            <PopoverButton :class="linkClass(isActive(page))">
                                {{ page.title }}
                                <ChevronDownIcon class="size-5 flex-none" aria-hidden="true" />
                            </PopoverButton>

                            <transition enter-active-class="transition ease-out duration-150"
                                enter-from-class="opacity-0" enter-to-class="opacity-100"
                                leave-active-class="transition ease-in duration-100" leave-from-class="opacity-100"
                                leave-to-class="opacity-0">
                                <PopoverPanel
                                    class="absolute top-full z-10 mt-2 w-72 rounded-md border border-primary-600 bg-white py-2 shadow-lg"
                                    :class="index >= desktopPages.length / 2 ? 'right-0' : 'left-0'">
                                    <a v-for="item in navigationChildren(page)" :key="item.id ?? item.title"
                                        :href="childHref(item)" :aria-current="isCurrent(childHref(item)) ? 'page' : undefined"
                                        class="block px-5 py-2.5 font-medium text-primary-600 hover:bg-primary-100 aria-[current=page]:bg-primary-100">{{
                                            item.title }}</a>
                                </PopoverPanel>
                            </transition>
                        </Popover>
                    </template>
                </PopoverGroup>

                <a :href="route('contact.show')" :class="linkClass(isCurrent('/contact'))"
                    :aria-current="isCurrent('/contact') ? 'page' : undefined">Contact</a>

                <a :href="$page.props.auth.user ? route('dashboard') : route('login')"
                    class="whitespace-nowrap rounded-md border-[1.5px] border-primary-600 px-4 py-2 font-medium text-primary-600 hover:bg-primary-600 hover:text-white">
                    {{ $page.props.auth.user ? 'Dashboard' : 'Inloggen' }}
                </a>
            </nav>

            <button type="button"
                class="shrink-0 rounded-md border-[1.5px] border-primary-600 px-4 py-2.5 text-[17px] font-semibold text-primary-600 nav:hidden"
                aria-haspopup="dialog" :aria-expanded="mobileMenuOpen" @click="mobileMenuOpen = true">
                Menu
            </button>
        </div>

        <Dialog class="relative z-30 nav:hidden" @close="mobileMenuOpen = false" :open="mobileMenuOpen">
            <div class="fixed inset-0 bg-gray-900/30" aria-hidden="true" />
            <DialogPanel class="fixed inset-y-0 right-0 w-full overflow-y-auto bg-white px-5 py-5 sm:max-w-sm">
                <DialogTitle class="sr-only">Hoofdmenu</DialogTitle>
                <div class="flex items-center justify-between">
                    <a href="/">
                        <img class="h-16 w-auto" src="/images/logo-rehoboth.png" width="1100" height="467"
                            alt="Hersteld Hervormde gemeente Rijssen Rehobôth, naar de homepage" />
                    </a>
                    <button type="button" class="-mr-1 rounded-md p-2.5 text-primary-600" @click="mobileMenuOpen = false">
                        <span class="sr-only">Menu sluiten</span>
                        <XMarkIcon class="size-7" aria-hidden="true" />
                    </button>
                </div>

                <nav class="mt-6 border-b border-gray-300 text-lg font-medium text-primary-600" aria-label="Hoofdmenu">
                    <template v-for="page in pages" :key="page.id">
                        <a v-if="!hasNavigationChildren(page)" :href="'/' + page.slug"
                            :aria-current="isActive(page) ? 'page' : undefined"
                            class="block border-t border-gray-300 py-3 aria-[current=page]:font-bold">
                            {{ page.title }}
                        </a>

                        <Disclosure v-else as="div" class="border-t border-gray-300" v-slot="{ open }">
                            <DisclosureButton class="flex w-full items-center justify-between py-3 text-left">
                                {{ page.title }}
                                <ChevronDownIcon :class="[open ? 'rotate-180' : '', 'size-6 flex-none']"
                                    aria-hidden="true" />
                            </DisclosureButton>
                            <DisclosurePanel class="pb-3">
                                <a v-for="item in navigationChildren(page)" :key="item.id ?? item.title"
                                    :href="childHref(item)" class="block py-2.5 pl-4 text-[17px]">
                                    {{ item.title }}
                                </a>
                            </DisclosurePanel>
                        </Disclosure>
                    </template>
                    <a :href="route('contact.show')" class="block border-t border-gray-300 py-3">Contact</a>
                </nav>

                <a :href="$page.props.auth.user ? route('dashboard') : route('login')" class="btn btn-outline mt-6 w-full">
                    {{ $page.props.auth.user ? 'Dashboard' : 'Inloggen' }}
                </a>
            </DialogPanel>
        </Dialog>
    </header>
    <div id="inhoud" tabindex="-1" class="outline-hidden"></div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import {
    Dialog,
    DialogPanel,
    DialogTitle,
    Disclosure,
    DisclosureButton,
    DisclosurePanel,
    Popover,
    PopoverButton,
    PopoverGroup,
    PopoverPanel,
} from '@headlessui/vue'
import {
    XMarkIcon,
} from '@heroicons/vue/24/outline'
import { ChevronDownIcon } from '@heroicons/vue/20/solid'

const props = defineProps({
    pages: {
        type: Array,
        default: () => [],
    }
});

const treatOrderNavLink = {
    id: 'treat-order',
    title: 'Bestellen snoep en stroopwafelactie',
    href: '/bestellen',
};

// "Overige" is een navigatiegroep met alleen subitems, geen eigen pagina
const isOverigeNavGroup = (page) =>
    page.title === 'Overige' || page.slug === 'overige' || page.slug === 'overig';

const navigationChildren = (page) => {
    const children = [...(page.children ?? [])];

    if (isOverigeNavGroup(page)) {
        children.push(treatOrderNavLink);
    }

    return children;
};

const hasNavigationChildren = (page) =>
    isOverigeNavGroup(page) || (page.children?.length ?? 0) > 0;

const childHref = (item) => item.href ?? `/${item.slug}`;

const mobileMenuOpen = ref(false);

// Het logo linkt al naar de homepage, dus 'Home' staat alleen in het uitklapmenu
const desktopPages = computed(() => props.pages.filter((page) => page.slug !== 'home'));

const inertiaPage = usePage();
const currentPath = computed(() => inertiaPage.url.split(/[?#]/)[0]);

const isCurrent = (href) =>
    currentPath.value === href || currentPath.value.startsWith(`${href}/`);

const isActive = (page) =>
    isCurrent(`/${page.slug}`) ||
    (hasNavigationChildren(page) && navigationChildren(page).some((item) => isCurrent(childHref(item))));

const linkClass = (active) => [
    'flex items-center gap-x-1 whitespace-nowrap border-b-[3px] pb-2 pt-[11px] font-medium text-primary-600 hover:border-primary-600',
    active ? 'border-primary-600' : 'border-transparent',
];
</script>
