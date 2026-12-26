<script setup lang="ts">
import { formatNewsDate } from '@/lib/dates';

defineProps<{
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
}>();
</script>

<template>
    <section class="bg-primary-100">
        <div class="site-container py-16 lg:py-20">
            <div class="mb-8 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-3">
                <h2 class="site-heading">Laatste berichten</h2>
                <a href="/nieuws" class="site-link text-lg">Alle berichten</a>
            </div>
            <div class="grid gap-5 [grid-template-columns:repeat(auto-fit,minmax(min(230px,100%),1fr))]">
                <a v-for="news in newsItems" :key="news.id" :href="'/nieuws/' + news.slug"
                    class="group flex flex-col gap-1.5 bg-white p-6">
                    <time :datetime="news.updated_at" class="text-base text-gray-500">
                        {{ formatNewsDate(news.updated_at) }}
                    </time>
                    <h3
                        class="text-balance text-[22px] font-semibold leading-tight group-hover:text-primary-600 group-hover:underline">
                        {{ news.title }}
                    </h3>
                    <p v-if="news.description" class="mt-1 line-clamp-3 text-base text-gray-500">
                        {{ news.description }}
                    </p>
                </a>
            </div>
        </div>
    </section>
</template>
