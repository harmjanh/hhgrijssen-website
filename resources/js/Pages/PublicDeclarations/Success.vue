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
    <Head title="Declaratie Bevestigd" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Bedankt voor uw declaratie!"
            intro="Uw declaratie is ontvangen en wordt verwerkt. U ontvangt een bevestigingsmail met de details." />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <div class="max-w-[720px]">
                <h2 class="text-[26px] font-semibold leading-tight text-primary-600">Wat gebeurt er nu?</h2>
            <ul class="mt-4 space-y-2 !ml-0 !list-none text-lg">
                <li class="flex items-center">
                    <svg class="h-5 w-5 mr-3 shrink-0 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Uw declaratie is ontvangen en wordt beoordeeld
                </li>
                <li class="flex items-center">
                    <svg class="h-5 w-5 mr-3 shrink-0 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    De penningmeester ontvangt een notificatie
                </li>
                <li class="flex items-center">
                    <svg class="h-5 w-5 mr-3 shrink-0 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    U ontvangt een bevestigingsmail
                </li>
                <li class="flex items-center">
                    <svg class="h-5 w-5 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    U wordt op de hoogte gehouden van de status
                </li>
            </ul>

        <div class="mt-8 flex flex-wrap">
            <a href="/" class="btn btn-primary">
                Terug naar Homepage
            </a>
        </div>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>

