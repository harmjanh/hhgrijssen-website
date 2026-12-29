<script setup>
import { Head } from '@inertiajs/vue3';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';
import AgendaCalendar from '@/Components/Agenda/AgendaCalendar.vue'

defineProps({
    page: {
        type: Object,
        required: true
    },
    pages: {
        type: Array,
        default: () => [],
    }
});
</script>

<template>
    <Head :title="page.title" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Agenda" intro="Kerkdiensten, verenigingen en andere activiteiten van onze gemeente." />
        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-14">
            <AgendaCalendar />
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
