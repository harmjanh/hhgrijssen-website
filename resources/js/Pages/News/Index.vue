<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import NavBar from "@/Components/NavBar.vue";
import PageFooter from "@/Components/PageFooter.vue";
import PageTitle from "@/Components/PageTitle.vue";
import { formatNewsDate } from '@/lib/dates';
import { Link } from '@inertiajs/vue3';

defineProps<{
    pages: { id: number; title: string; slug: string }[];
    news: {
        data: {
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
        links: Array<{
            url?: string;
            label: string;
            active: boolean;
        }>;
    };
}>();
</script>

<template>
    <Head title="Nieuws" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Nieuws" />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <article v-for="item in news.data" :key="item.id"
                class="group relative flex flex-col gap-x-12 gap-y-4 border-t-2 border-primary-600 pb-12 pt-6 md:flex-row">
                <time :datetime="item.updated_at" class="shrink-0 pt-1 text-lg text-gray-500 md:w-48">
                    {{ formatNewsDate(item.updated_at) }}
                </time>
                <div class="min-w-0 max-w-[720px] flex-1">
                    <h2 class="text-[27px] font-semibold leading-tight text-primary-600 group-hover:underline">
                        <a :href="'/nieuws/' + item.slug">
                            <span class="absolute inset-0" />
                            {{ item.title }}
                        </a>
                    </h2>
                    <p v-if="item.description" class="mt-3 text-[19px]/relaxed">{{ item.description }}</p>
                </div>
                <img v-if="item.image" :src="'/storage/' + item.image" alt=""
                    class="aspect-[3/2] w-full rounded-md bg-primary-100 object-cover sm:w-72 sm:shrink-0" />
            </article>

            <nav v-if="news.links.length > 3" class="flex flex-wrap gap-2 border-t border-gray-300 pt-8"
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
