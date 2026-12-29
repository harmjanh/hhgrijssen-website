<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';

defineProps<{
    pages: Array<{ id: number; title: string; slug: string }>;
}>();
</script>

<template>
    <Head title="Inschrijving catechisatie gesloten" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Inschrijven catechisatie" />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <div class="max-w-[720px] text-lg/relaxed">
                <p class="text-xl/relaxed">
                De inschrijving voor catechisatie is momenteel gesloten.
            </p>
            <p class="mt-4 text-lg leading-relaxed">
                Zodra de inschrijving voor een nieuw seizoen opent, kunt u zich hier opnieuw inschrijven.
            </p>

        <div class="mt-8 flex flex-wrap">
            <a
                href="/"
                class="btn btn-primary"
            >
                Terug naar homepage
            </a>
        </div>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
