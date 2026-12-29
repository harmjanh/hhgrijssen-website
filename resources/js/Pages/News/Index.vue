<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import NavBar from "@/Components/NavBar.vue";
import PageFooter from "@/Components/PageFooter.vue";
import PageTitle from "@/Components/PageTitle.vue";
import NewsCard from "@/Components/NewsCard.vue";
import NewsHighlights from "@/Components/NewsHighlights.vue";
import type { NewsSummary } from '@/types/news';
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps<{
    pages: { id: number; title: string; slug: string }[];
    news: {
        current_page: number;
        data: NewsSummary[];
        links: Array<{
            url?: string;
            label: string;
            active: boolean;
        }>;
    };
}>();

// Alleen de eerste pagina begint met het nieuwste bericht groot, zoals op de homepage
const highlights = computed(() => (props.news.current_page === 1 ? props.news.data.slice(0, 4) : []));
const remaining = computed(() => props.news.data.slice(highlights.value.length));
</script>

<template>
    <Head title="Nieuws" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Nieuws" />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <NewsHighlights v-if="highlights.length" :newsItems="highlights" heading="h2" cardClass="bg-primary-100"
                class="mb-5" />
            <div v-if="remaining.length" class="grid gap-5 lg:grid-cols-2">
                <NewsCard v-for="item in remaining" :key="item.id" :news="item" heading="h2" class="bg-primary-100" />
            </div>

            <nav v-if="news.links.length > 3" class="mt-12 flex flex-wrap gap-2 border-t border-gray-300 pt-8"
                aria-label="Paginering">
                <template v-for="link in news.links" :key="link.label">
                    <Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined"
                        :class="['btn btn-sm', link.active ? 'btn-primary' : 'btn-outline']">
                        <span v-html="link.label" />
                    </Link>
                    <span v-else class="btn btn-sm border-gray-300 text-gray-500" v-html="link.label" />
                </template>
            </nav>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
