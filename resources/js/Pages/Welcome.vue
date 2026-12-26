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

const communityLinks = [
    { title: 'Verenigingen', description: 'Jeugd-, mannen- en vrouwenverenigingen', href: '/verenigingen' },
    { title: 'Catechese', description: 'Informatie en aanmelden', href: '/catechese' },
    { title: 'Diaconie', description: 'Draagt elkanders lasten', href: '/diaconie' },
    { title: 'Collectemunten', description: 'Bestellen en afhalen', href: route('coin-orders.create') },
    { title: 'Gemeentegids', description: 'Kerkenraad, commissies en kosters', href: '/gemeentegids' },
    { title: 'Prekenarchief', description: 'Eerdere diensten terugluisteren', href: '/prekenarchief' },
];
</script>

<template>
    <Head title="Welkom!" />

    <NavBar :pages="pages" />

    <main>
        <section class="site-container flex flex-wrap items-end gap-x-12">
            <div class="flex min-w-0 flex-[1.1_1_min(480px,100%)] flex-col gap-7 self-center pb-14 pt-10 lg:pb-[72px] lg:pt-14">
                <h1
                    class="text-balance text-[clamp(42px,5.4vw,76px)] font-semibold leading-[1.06] tracking-[-0.02em] text-primary-600">
                    Want nu heeft ons de HEERE ruimte gemaakt
                </h1>
                <p class="max-w-[500px] text-xl/relaxed">
                    Genesis 26:22. Daar komt onze naam vandaan: Rehobôth, ‘ruimten’. U bent van harte welkom in onze
                    kerkdiensten, ook al komt u anders nooit in een kerk.
                </p>
                <div class="flex flex-wrap gap-4">
                    <a href="/dienst-bijwonen" class="btn btn-primary">Bezoek een dienst</a>
                    <a href="/kerkdiensten-live-luisteren" class="btn btn-outline">Luister mee</a>
                </div>
            </div>
            <div class="flex min-w-0 flex-[1_1_min(340px,100%)] justify-center">
                <img src="/images/westerkerk-potlood.webp" alt="Potloodtekening van de Westerkerk" width="1157"
                    height="1718" class="h-auto w-full max-w-[580px]" />
            </div>
        </section>

        <section v-if="serviceDays.length" class="bg-primary-100">
            <div class="site-container py-16 lg:py-[72px]">
                <div class="mb-9 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-3">
                    <h2 class="site-heading">Komende diensten</h2>
                    <div class="flex flex-wrap gap-x-7 gap-y-2 text-lg">
                        <Link href="/kerkdiensten-live-luisteren#liturgie" class="site-link">Bekijk de liturgie</Link>
                        <Link href="/agenda" class="site-link">Bekijk volledige agenda</Link>
                    </div>
                </div>
                <div class="grid gap-10 [grid-template-columns:repeat(auto-fit,minmax(min(280px,100%),1fr))]">
                    <div v-for="day in serviceDays" :key="day.date"
                        class="flex flex-col gap-3 border-t-2 border-primary-600 pt-5">
                        <h3 class="text-xl font-semibold">{{ formatServiceDate(day.date) }}</h3>
                        <div v-for="service in day.services" :key="service.id" class="flex items-baseline gap-5">
                            <span class="min-w-[92px] text-[34px] font-semibold leading-snug tabular-nums text-primary-600">{{
                                formatServiceTime(service.start_time) }}</span>
                            <span class="min-w-0 text-lg">
                                {{ service.pastor || service.title }}
                                <span v-if="serviceOccasion(service.title, service.pastor)"
                                    class="block text-base text-gray-500">{{ serviceOccasion(service.title,
                                        service.pastor) }}</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="site-container flex flex-col gap-14 py-20 lg:py-[104px]">
            <div v-if="content.intro.trim()" class="prose max-w-[700px] text-[19px]/relaxed" v-html="content.intro"></div>
            <section v-for="section in content.sections" :key="section.id" class="flex flex-wrap gap-x-12 gap-y-4">
                <h2 class="site-heading flex-[0_1_400px]" v-html="section.title"></h2>
                <div class="min-w-0 flex-[1_1_min(520px,100%)]">
                    <div class="prose max-w-[700px] text-[19px]/relaxed" v-html="section.html"></div>
                </div>
            </section>
        </div>

        <section class="site-container pb-20 lg:pb-[104px]">
            <h2 class="site-heading mb-8">Onze gemeente</h2>
            <div class="grid gap-x-12 gap-y-4 [grid-template-columns:repeat(auto-fit,minmax(min(320px,100%),1fr))]">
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
