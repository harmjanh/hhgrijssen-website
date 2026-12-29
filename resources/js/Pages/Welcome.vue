<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import NavBar from "@/Components/NavBar.vue";
import PageFooter from "@/Components/PageFooter.vue";
import NewsItems from "@/Components/NewsItems.vue";
import Visit from "@/Components/Visit.vue";

import { parseContent } from '@/lib/content';
import { formatServiceDate, formatServiceTime, serviceOccasion } from '@/lib/dates';

const props = defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
    laravelVersion: string;
    phpVersion: string;
    pages: { id: number; title: string; slug: string }[];
    page: {
        title: string;
        content: string;
    };
    newsItems: {
        id: number;
        slug: string;
        title: string;
        content: string;
        description: string;
        image: string;
        created_at: string;
        updated_at: string;
        visible_from: string;
        visible_until: string;
    }[];
    upcomingServices?: {
        id: number;
        pastor: string;
        title: string;
        start_date: string;
        start_time: string;
    }[];
}>();

const content = computed(() => parseContent(props.page.content));

const serviceDays = computed(() => {
    const days = new Map<string, NonNullable<typeof props.upcomingServices>>();

    (props.upcomingServices ?? []).forEach((service) => {
        days.set(service.start_date, [...(days.get(service.start_date) ?? []), service]);
    });

    return [...days].map(([date, services]) => ({ date, services }));
});

// De teksten komen uit het beheer; bij een andere kop vervalt alleen de link eronder
const sectionLinks: Record<string, { title: string; href: string }> = {
    'welkom-op-de-website': { title: 'Neem contact op', href: '/contact' },
    'welkom-in-onze-kerkdiensten': { title: 'Route en parkeren', href: '/dienst-bijwonen#parkeren' },
    'welkom-bij-god': { title: 'Lees wat wij geloven', href: '/wat-wij-geloven' },
};

// Deze tekst staat groot naast de foto; ontbreekt hij in het beheer, dan vervalt ook de foto
const featuredSectionId = 'welkom-in-onze-kerkdiensten';
const featuredSection = computed(() => content.value.sections.find((section) => section.id === featuredSectionId));
const otherSections = computed(() => content.value.sections.filter((section) => section !== featuredSection.value));

const communityLinks = [
    { title: 'Verenigingen', description: 'Jeugd-, mannen- en vrouwenverenigingen', href: '/verenigingen' },
    { title: 'Catechese', description: 'Informatie en aanmelden', href: '/catechese' },
    { title: 'Historie', description: 'De geschiedenis van onze gemeente', href: '/historie' },
    { title: 'Collectemunten', description: 'Bestellen en afhalen', href: route('coin-orders.create') },
    { title: 'Gemeentegids', description: 'Kerkenraad, commissies en kosters', href: '/gemeentegids' },
    { title: 'Prekenarchief', description: 'Eerdere diensten terugluisteren', href: '/prekenarchief' },
];
</script>

<template>
    <Head title="Welkom!" />

    <NavBar :pages="pages" />

    <main>
        <section class="bg-primary-100">
            <div class="site-container grid items-end gap-x-14 md:grid-cols-2"
                :class="serviceDays.length ? 'lg:grid-cols-[minmax(0,1.35fr)_auto_minmax(0,1fr)]' : ''">
                <div class="flex min-w-0 flex-col gap-6 self-center py-12 lg:py-14">
                    <h1
                        class="text-balance text-[clamp(42px,4.9vw,70px)] font-semibold leading-[1.06] tracking-[-0.02em] text-primary-600">
                        Van harte welkom
                    </h1>
                    <div class="flex flex-wrap gap-4">
                        <a href="/dienst-bijwonen" class="btn btn-primary">Bezoek een dienst</a>
                        <a href="/kerkdiensten-live-luisteren" class="btn btn-outline">Luister mee</a>
                    </div>
                </div>

                <img src="/images/westerkerk-potlood.webp" alt="Potloodtekening van de Westerkerk" width="1157"
                    height="1718" class="mt-8 h-auto justify-self-center mix-blend-multiply"
                    :class="serviceDays.length ? 'hidden w-[220px] lg:block xl:w-[300px]' : 'w-[300px]'" />

                <section v-if="serviceDays.length" class="flex min-w-0 flex-col gap-5 self-center pb-12 md:py-12">
                    <h2 class="text-[27px] font-semibold leading-tight text-primary-600">Komende diensten</h2>
                    <div v-for="day in serviceDays" :key="day.date" class="border-t-2 border-primary-600 pt-4">
                        <h3 class="mb-1 text-xl font-semibold">{{ formatServiceDate(day.date) }}</h3>
                        <div v-for="service in day.services" :key="service.id" class="flex items-baseline gap-4">
                            <span
                                class="min-w-[76px] shrink-0 text-[28px] font-semibold leading-snug tabular-nums text-primary-600">{{
                                    formatServiceTime(service.start_time) }}</span>
                            <span class="min-w-0 text-lg/snug">
                                {{ service.pastor || service.title }}
                                <span v-if="serviceOccasion(service.title, service.pastor)"
                                    class="block text-base text-gray-500">{{ serviceOccasion(service.title,
                                        service.pastor) }}</span>
                            </span>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-x-7 gap-y-2 text-lg">
                        <Link href="/kerkdiensten-live-luisteren#liturgie" class="site-link">Liturgie</Link>
                        <Link href="/agenda" class="site-link">Volledige agenda</Link>
                    </div>
                </section>
            </div>
        </section>

        <div class="site-container py-16 lg:py-[88px]">
            <div v-if="content.intro.trim()" class="prose mb-12 max-w-[700px] text-[19px]/relaxed"
                v-html="content.intro"></div>
            <section v-if="featuredSection"
                class="mb-14 grid items-center gap-x-14 gap-y-8 lg:mb-[72px] lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
                <img src="/images/westerkerk-preekstoel.webp"
                    alt="Opengeslagen Bijbel op de preekstoel, met uitzicht over de banken en de galerij van de Westerkerk"
                    width="1390" height="600" class="aspect-video h-auto w-full rounded-md object-cover" />
                <div class="flex min-w-0 flex-col gap-3.5">
                    <h2 class="site-heading" v-html="featuredSection.title"></h2>
                    <div class="prose max-w-[700px] text-lg/relaxed" v-html="featuredSection.html"></div>
                    <a :href="sectionLinks[featuredSectionId].href" class="site-link self-start text-lg">{{
                        sectionLinks[featuredSectionId].title }}</a>
                </div>
            </section>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(260px,100%),1fr))] gap-12">
                <section v-for="section in otherSections" :key="section.id"
                    class="flex flex-col gap-3.5 border-t-2 border-primary-600 pt-6">
                    <h2 class="text-[27px] font-semibold leading-tight text-primary-600" v-html="section.title"></h2>
                    <div class="prose max-w-[700px] text-lg/relaxed" v-html="section.html"></div>
                    <a v-if="sectionLinks[section.id]" :href="sectionLinks[section.id].href"
                        class="site-link mt-auto self-start text-lg">{{ sectionLinks[section.id].title }}</a>
                </section>
            </div>
        </div>

        <section class="site-container pb-20 lg:pb-[104px]">
            <h2 class="site-heading mb-8">Onze gemeente</h2>
            <div class="grid gap-x-12 gap-y-4 grid-cols-[repeat(auto-fit,minmax(min(320px,100%),1fr))]">
                <a v-for="link in communityLinks" :key="link.title" :href="link.href"
                    class="group flex flex-col gap-1.5 border-t-2 border-primary-600 py-6">
                    <span class="text-[23px] font-semibold leading-snug text-primary-600 group-hover:underline">{{
                        link.title }}</span>
                    <span class="text-[17px]">{{ link.description }}</span>
                </a>
            </div>
        </section>

        <NewsItems v-if="newsItems.length" :newsItems="newsItems" />

        <Visit />
    </main>

    <PageFooter :pages="pages" />
</template>
