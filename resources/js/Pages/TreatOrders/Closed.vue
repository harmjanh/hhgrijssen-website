<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';

defineProps<{
    pages: Array<{ id: number; title: string; slug: string }>;
    orderDeadline: string;
    pickupDate: string;
}>();
</script>

<template>
    <Head title="Bestellen gesloten" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Snoep- en stroopwafelactie" />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <div class="max-w-[720px] text-lg/relaxed">
                <p class="text-xl/relaxed">
                De bestelperiode is gesloten. Bestellen was mogelijk tot en met
                <strong>{{ orderDeadline }}</strong>.
            </p>
            <p class="mt-4 text-lg leading-relaxed">
                Hebt u al besteld? U kunt uw bestelling ophalen op
                <strong>{{ pickupDate }}</strong> tijdens de jeugd- en gemeentedag op
                <strong>Plasdijk 18</strong> in Markelo.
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
