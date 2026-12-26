<script setup lang="ts">
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import NavBar from '@/Components/NavBar.vue';
import PageFiles from '@/Components/PageFiles.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';
import { parseContent } from '@/lib/content';

const props = withDefaults(
    defineProps<{
        page: {
            title: string;
            content: string | null;
            files?: { id: number; name: string; file_path: string }[];
        };
        pages?: { id: number; title: string; slug: string }[];
    }>(),
    { pages: () => [] },
);

const content = computed(() => parseContent(props.page.content));

const hasContents = computed(() => content.value.sections.length >= 3);

const isVisitPage = usePage().url.split(/[?#]/)[0] === '/dienst-bijwonen';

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
                class="grid gap-x-12 gap-y-8 [grid-template-columns:repeat(auto-fit,minmax(min(280px,100%),1fr))]">
                <div v-for="fact in visitFacts" :key="fact.label" class="border-t-2 border-primary-600 pt-4">
                    <dt class="text-[17px] text-gray-500">{{ fact.label }}</dt>
                    <dd class="text-[27px] font-semibold leading-snug text-primary-600">{{ fact.value }}</dd>
                </div>
            </dl>

            <div class="flex flex-wrap gap-12">
                <nav v-if="hasContents" aria-labelledby="op-deze-pagina"
                    class="flex min-w-[min(260px,100%)] flex-[0_1_352px] flex-col text-lg">
                    <h2 id="op-deze-pagina" class="mb-3 font-semibold">Op deze pagina</h2>
                    <a v-for="section in content.sections" :key="section.id" :href="'#' + section.id"
                        class="border-t border-gray-300 py-2.5 font-medium text-primary-600 hover:underline"
                        v-html="section.title"></a>
                </nav>
                <div class="min-w-0 flex-[1_1_min(520px,100%)]">
                    <div class="max-w-[720px]">
                        <div class="prose max-w-none text-[19px]/relaxed" v-html="content.html"></div>
                        <PageFiles :files="page.files ?? []" />
                    </div>
                </div>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
