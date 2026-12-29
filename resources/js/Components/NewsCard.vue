<script setup lang="ts">
import { formatNewsDate } from '@/lib/dates';
import type { NewsSummary } from '@/types/news';

withDefaults(defineProps<{
    news: NewsSummary;
    heading?: 'h2' | 'h3';
}>(), { heading: 'h3' });
</script>

<!-- Compact bericht met de afbeelding naast de tekst; de achtergrondkleur geeft de pagina mee -->
<template>
    <a :href="'/nieuws/' + news.slug" class="group flex" :class="news.image ? 'min-h-44' : ''">
        <div v-if="news.image" class="relative w-[34%] shrink-0 overflow-hidden">
            <img :src="'/storage/' + news.image" alt="" loading="lazy"
                class="absolute inset-0 size-full object-cover" />
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-1.5 px-4 py-5 sm:px-6">
            <time :datetime="news.updated_at" class="text-base text-gray-500">
                {{ formatNewsDate(news.updated_at) }}
            </time>
            <component :is="heading"
                class="text-balance wrap-break-word text-[21px] font-semibold leading-tight text-primary-600 group-hover:underline">
                {{ news.title }}
            </component>
            <p v-if="news.description" class="mt-1 line-clamp-2 text-base text-gray-600">{{ news.description }}</p>
        </div>
    </a>
</template>
