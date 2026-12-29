<script setup lang="ts">
import PortalNav from '@/Components/PortalNav.vue';
import { PageProps } from '@/types';
import { Dialog, DialogPanel, DialogTitle } from '@headlessui/vue';
import { XMarkIcon } from '@heroicons/vue/24/outline';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage<PageProps>();
const user = computed(() => page.props.auth.user);
const menuOpen = ref(false);
</script>

<template>
    <div class="min-h-screen bg-white">
        <header class="relative z-20 bg-white">
            <a
                href="#inhoud"
                class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-30 focus:bg-white focus:px-4 focus:py-2 focus:font-semibold"
            >
                Naar de inhoud
            </a>
            <div
                class="site-container flex items-center justify-between gap-6 py-5"
            >
                <a href="/" class="block shrink-0">
                    <img
                        class="h-16 w-auto sm:h-20"
                        src="/images/logo-rehoboth.png"
                        width="1100"
                        height="467"
                        alt="Hersteld Hervormde gemeente Rijssen Rehobôth, naar de homepage"
                    />
                </a>

                <div
                    class="hidden min-w-0 items-center gap-7 text-[17px] font-medium text-primary-600 lg:flex"
                >
                    <a href="/" class="hover:underline">Naar de website</a>
                    <a
                        :href="route('profile.edit')"
                        class="min-w-0 truncate hover:underline"
                        ><span class="sr-only">Profiel van </span
                        >{{ user.name }}</a
                    >
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="rounded-md border-[1.5px] border-primary-600 px-4 py-2 whitespace-nowrap hover:bg-primary-600 hover:text-white"
                    >
                        Uitloggen
                    </Link>
                </div>

                <button
                    type="button"
                    class="shrink-0 rounded-md border-[1.5px] border-primary-600 px-4 py-2.5 text-[17px] font-semibold text-primary-600 lg:hidden"
                    aria-haspopup="dialog"
                    :aria-expanded="menuOpen"
                    @click="menuOpen = true"
                >
                    Menu
                </button>
            </div>

            <Dialog
                class="relative z-30 lg:hidden"
                :open="menuOpen"
                @close="menuOpen = false"
            >
                <div class="fixed inset-0 bg-gray-900/30" aria-hidden="true" />
                <DialogPanel
                    class="fixed inset-y-0 right-0 w-full overflow-y-auto bg-white px-5 py-5 sm:max-w-sm"
                >
                    <div class="mb-6 flex items-center justify-between">
                        <DialogTitle
                            class="text-2xl font-semibold text-primary-600"
                            >Menu</DialogTitle
                        >
                        <button
                            type="button"
                            class="-mr-1 rounded-md p-2.5 text-primary-600"
                            @click="menuOpen = false"
                        >
                            <span class="sr-only">Menu sluiten</span>
                            <XMarkIcon class="size-7" aria-hidden="true" />
                        </button>
                    </div>

                    <PortalNav />

                    <div class="mt-8 border-t border-gray-300 pt-6">
                        <p class="mb-3 text-[17px] text-gray-500">
                            Ingelogd als {{ user.name }}
                        </p>
                        <div class="flex flex-col gap-3">
                            <a
                                :href="route('profile.edit')"
                                class="btn btn-outline"
                                >Profiel</a
                            >
                            <a href="/" class="btn btn-outline"
                                >Naar de website</a
                            >
                            <Link
                                :href="route('logout')"
                                method="post"
                                as="button"
                                class="btn btn-primary"
                                >Uitloggen</Link
                            >
                        </div>
                    </div>
                </DialogPanel>
            </Dialog>
        </header>

        <div id="inhoud" tabindex="-1" class="outline-hidden"></div>

        <slot name="header" />

        <div
            class="site-container flex items-start gap-16 pt-10 pb-20 lg:pt-14 lg:pb-24 2xl:gap-24"
        >
            <aside class="hidden w-[250px] shrink-0 lg:block">
                <PortalNav />
            </aside>
            <main class="min-w-0 flex-1">
                <div
                    v-if="page.props.flash?.error"
                    role="alert"
                    class="mb-8 rounded-md border border-red-700 p-5 text-lg text-red-700"
                >
                    {{ page.props.flash.error }}
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
