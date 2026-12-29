<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
</script>

<template>
    <Head title="Pagina niet gevonden" />

    <main class="site-container flex min-h-screen flex-col items-start justify-center gap-7 py-16">
        <a href="/">
            <ApplicationLogo />
        </a>
        <h1
            class="text-balance text-[clamp(38px,4.4vw,62px)] font-semibold leading-[1.1] tracking-[-0.02em] text-primary-600">
            Pagina niet gevonden
        </h1>
        <p class="max-w-[620px] text-xl/relaxed">
            De pagina die u zoekt bestaat niet of is verplaatst. Controleer het webadres of ga terug naar de homepage.
        </p>
        <a href="/" class="btn btn-primary">Naar de homepage</a>
    </main>
</template>
