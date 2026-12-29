<script setup lang="ts">
import NewsHighlights from '@/Components/NewsHighlights.vue';
import type { NewsSummary } from '@/types/news';

defineProps<{
    newsItems: NewsSummary[];
}>();
</script>

<template>
    <section class="bg-primary-100">
        <div class="site-container py-16 lg:py-20">
            <div class="mb-8 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-3">
                <h2 class="site-heading">Laatste berichten</h2>
                <a href="/nieuws" class="site-link text-lg">Alle berichten</a>
            </div>
            <NewsHighlights :newsItems="newsItems" />
        </div>
    </section>
</template>
