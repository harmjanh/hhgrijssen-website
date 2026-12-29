<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';

defineProps<{
    pages: Array<{ id: number; title: string; slug: string }>;
    season: string;
    registration: {
        first_name: string;
        last_name: string;
        email: string;
        phone: string;
        group_label: string;
    };
}>();
</script>

<template>
    <Head title="Inschrijving ontvangen" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Bedankt voor uw inschrijving"
            :intro="`Uw inschrijving voor catechisatie seizoen ${season} is ontvangen.`" />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <div class="max-w-[720px]">
                <div class="rounded-md bg-primary-100 p-6 text-lg space-y-2">
            <p>
                <strong>Naam:</strong> {{ registration.first_name }} {{ registration.last_name }}
            </p>
            <p>
                <strong>E-mailadres:</strong> {{ registration.email }}
            </p>
            <p>
                <strong>Telefoonnummer:</strong> {{ registration.phone }}
            </p>
            <p>
                <strong>Groep:</strong> {{ registration.group_label }}
            </p>
        </div>

        <div class="mt-8 flex flex-wrap gap-4">
            <a
                href="/"
                class="btn btn-primary"
            >
                Terug naar homepage
            </a>
            <a
                :href="route('catechesis-registrations.create')"
                class="btn btn-outline"
            >
                Nog iemand inschrijven
            </a>
        </div>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
