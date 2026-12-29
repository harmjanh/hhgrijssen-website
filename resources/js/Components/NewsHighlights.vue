<script setup lang="ts">
import { computed } from 'vue';
import NewsCard from '@/Components/NewsCard.vue';
import { formatNewsDate } from '@/lib/dates';
import type { NewsSummary } from '@/types/news';

const props = withDefaults(defineProps<{
    newsItems: NewsSummary[];
    heading?: 'h2' | 'h3';
    cardClass?: string;
}>(), { heading: 'h3', cardClass: 'bg-white' });

const latest = computed(() => props.newsItems[0]);
const others = computed(() => props.newsItems.slice(1));
</script>

<!-- Het nieuwste bericht groot, met de overige berichten ernaast -->
<template>
    <div v-if="latest" class="grid gap-5" :class="others.length ? 'lg:grid-cols-[5fr_4fr]' : ''">
        <a :href="'/nieuws/' + latest.slug" class="group flex min-w-0 flex-col" :class="cardClass">
            <div v-if="latest.image" class="relative aspect-video overflow-hidden lg:grow">
                <img :src="'/storage/' + latest.image" alt="" class="absolute inset-0 size-full object-cover" />
            </div>
            <div class="flex flex-col gap-1.5 px-5 py-6 sm:px-8 sm:py-7">
                <time :datetime="latest.updated_at" class="text-base text-gray-500">
                    {{ formatNewsDate(latest.updated_at) }}
                </time>
                <component :is="heading"
                    class="text-balance wrap-break-word text-[26px] font-semibold leading-tight text-primary-600 group-hover:underline sm:text-[30px]">
                    {{ latest.title }}
                </component>
                <p v-if="latest.description" class="mt-1 line-clamp-3 text-[19px]/normal text-gray-600">
                    {{ latest.description }}
                </p>
            </div>
        </a>
        <div v-if="others.length" class="flex min-w-0 flex-col gap-5">
            <NewsCard v-for="news in others" :key="news.id" :news="news" :heading="heading" class="flex-1"
                :class="cardClass" />
        </div>
    </div>
</template>
