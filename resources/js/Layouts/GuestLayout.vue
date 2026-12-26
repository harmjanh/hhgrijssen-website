<script setup lang="ts">
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-primary-100 px-4 py-10 sm:justify-center">
        <div class="w-full rounded-md bg-white px-6 py-8 sm:max-w-lg sm:px-10 sm:py-10">
            <Link href="/" class="mb-8 inline-block">
                <ApplicationLogo />
            </Link>
            <slot />
        </div>
    </div>
</template>
