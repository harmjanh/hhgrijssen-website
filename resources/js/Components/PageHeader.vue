<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="w-full bg-primary-100">
        <div class="px-4 pb-2 pt-8 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-semibold leading-tight tracking-tight text-primary-600 sm:text-4xl">
                {{ title }}
            </h1>
            <p v-if="description" class="mt-2 max-w-5xl text-lg">
                {{ description }}
            </p>
        </div>
    </div>
</template>
