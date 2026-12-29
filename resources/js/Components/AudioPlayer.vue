<script setup>
import { XMarkIcon } from '@heroicons/vue/24/outline';

defineProps({
    // Dienst uit het prekenarchief, of null als er niets speelt
    service: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);
</script>

<template>
    <!-- Ruimte onderaan de pagina, zodat de speler niets bedekt -->
    <div v-if="service" class="h-36 sm:h-24" aria-hidden="true"></div>

    <section v-if="service" aria-label="Audiospeler"
        class="fixed inset-x-0 bottom-0 z-40 border-t-4 border-primary-600 bg-white shadow-[0_-4px_20px_rgb(0_0_0/0.12)]">
        <div class="site-container flex flex-wrap items-center gap-x-6 gap-y-2 py-3 sm:flex-nowrap">
            <div class="min-w-0 flex-1 sm:max-w-xs">
                <p class="truncate text-lg font-semibold leading-6">{{ service.pastor || 'Kerkdienst' }}</p>
                <p class="text-base text-gray-600">{{ service.date }} om {{ service.time }}</p>
            </div>
            <audio :key="service.id" :src="`/audio/${service.id}`" controls autoplay
                class="order-last w-full sm:order-none sm:w-auto sm:flex-1"></audio>
            <button type="button" @click="emit('close')" aria-label="Speler sluiten"
                class="shrink-0 rounded p-2 text-gray-500 transition-colors hover:text-gray-800">
                <XMarkIcon class="size-6" aria-hidden="true" />
            </button>
        </div>
    </section>
</template>
