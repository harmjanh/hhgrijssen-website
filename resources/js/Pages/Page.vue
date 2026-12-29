<script setup lang="ts">
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import NavBar from '@/Components/NavBar.vue';
import PageFiles from '@/Components/PageFiles.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';
import SubPages from '@/Components/SubPages.vue';
import { parseContent } from '@/lib/content';
import { navigationChildren, navigationHref, type NavigationPage } from '@/lib/navigation';

const props = withDefaults(
    defineProps<{
        page: {
            title: string;
            content: string | null;
            files?: { id: number; name: string; file_path: string }[];
        };
        pages?: NavigationPage[];
    }>(),
    { pages: () => [] },
);

const content = computed(() => parseContent(props.page.content));

const hasContents = computed(() => content.value.sections.length >= 3);

const path = usePage().url.split(/[?#]/)[0];
const isVisitPage = path === '/dienst-bijwonen';

const subPages = computed(() => {
    const current = props.pages.find((page) => `/${page.slug}` === path);

    return current ? navigationChildren(current) : [];
});

// Een tekst met alleen links naar de subpagina's herhaalt de tegels
const hasText = computed(() => {
    const hrefs = subPages.value.map(navigationHref);
    const rest = content.value.html.replace(/<a\s[^>]*?href="([^"]*)"[^>]*>[\s\S]*?<\/a>/gi, (link, href) =>
        hrefs.includes(href) ? '' : link,
    );

    return /<(img|iframe|video|audio)\b/i.test(rest) || rest.replace(/<[^>]+>|&nbsp;|\s/g, '') !== '';
});

const hasBody = computed(() => hasText.value || (props.page.files?.length ?? 0) > 0);

const visitFacts = [
    { label: 'Elke zondag', value: '10.00 en 18.30 uur' },
    { label: 'Westerkerk', value: 'Haarstraat 95, Rijssen' },
    { label: 'Tijdens de morgendienst', value: 'Kinderoppas aanwezig' },
];
</script>

<template>
    <Head :title="page.title" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle :title="page.title" />

        <div class="site-container flex flex-col gap-14 pb-20 pt-12 lg:gap-[72px] lg:pb-24 lg:pt-16">
            <dl v-if="isVisitPage"
                class="grid gap-x-12 gap-y-8 grid-cols-[repeat(auto-fit,minmax(min(280px,100%),1fr))]">
                <div v-for="fact in visitFacts" :key="fact.label" class="border-t-2 border-primary-600 pt-4">
                    <dt class="text-[17px] text-gray-500">{{ fact.label }}</dt>
                    <dd class="text-[27px] font-semibold leading-snug text-primary-600">{{ fact.value }}</dd>
                </div>
            </dl>

            <section v-if="subPages.length">
                <h2 v-if="!hasBody" class="site-heading mb-7">Onderdelen</h2>
                <SubPages :items="subPages" :label="`Pagina's onder ${page.title}`" />
            </section>

            <div v-if="hasBody" class="flex flex-wrap gap-12">
                <nav v-if="hasContents" aria-labelledby="op-deze-pagina"
                    class="flex min-w-[min(260px,100%)] flex-[0_1_352px] flex-col text-lg">
                    <h2 id="op-deze-pagina" class="mb-3 font-semibold">Op deze pagina</h2>
                    <a v-for="section in content.sections" :key="section.id" :href="'#' + section.id"
                        class="border-t border-gray-300 py-2.5 font-medium text-primary-600 hover:underline"
                        v-html="section.title"></a>
                </nav>
                <div class="min-w-0 flex-[1_1_min(520px,100%)]">
                    <div class="max-w-[720px]">
                        <div v-if="hasText" class="prose max-w-none text-[19px]/relaxed" v-html="content.html"></div>
                        <PageFiles :files="page.files ?? []" />
                    </div>
                </div>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
