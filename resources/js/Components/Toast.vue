<script setup>
import { computed, onBeforeUnmount, watch } from 'vue';
import { CheckCircleIcon, ExclamationTriangleIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    // { type: 'success' | 'error', title, message } of null als er niets te melden is
    toast: {
        type: Object,
        default: null,
    },
    duration: {
        type: Number,
        default: 8000,
    },
});

const emit = defineEmits(['close']);

const isError = computed(() => props.toast?.type === 'error');

let timer = null;

const stop = () => clearTimeout(timer);

const start = () => {
    stop();

    // Een foutmelding blijft staan tot de gebruiker hem sluit
    if (props.toast && !isError.value) {
        timer = setTimeout(() => emit('close'), props.duration);
    }
};

watch(() => props.toast, start, { immediate: true });
onBeforeUnmount(stop);
</script>

<template>
    <div class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex justify-end sm:inset-x-6 sm:bottom-6"
        aria-live="polite">
        <Transition enter-active-class="transition duration-300 ease-out motion-reduce:transition-none"
            enter-from-class="translate-y-4 opacity-0"
            leave-active-class="transition duration-200 ease-in motion-reduce:transition-none"
            leave-to-class="translate-y-4 opacity-0">
            <div v-if="toast" :role="isError ? 'alert' : 'status'" @mouseenter="stop" @mouseleave="start"
                class="pointer-events-auto flex w-full max-w-md items-start gap-4 rounded-md border-l-4 bg-white p-5 shadow-xl ring-1 ring-black/5"
                :class="isError ? 'border-red-600' : 'border-primary-600'">
                <component :is="isError ? ExclamationTriangleIcon : CheckCircleIcon" class="size-7 shrink-0"
                    :class="isError ? 'text-red-600' : 'text-primary-600'" aria-hidden="true" />
                <div class="min-w-0 flex-1">
                    <p class="text-lg font-semibold leading-7">{{ toast.title }}</p>
                    <p class="mt-1 text-base text-gray-600">{{ toast.message }}</p>
                </div>
                <button type="button" @click="emit('close')" aria-label="Melding sluiten"
                    class="-m-2 shrink-0 rounded p-2 text-gray-500 transition-colors hover:text-gray-800">
                    <XMarkIcon class="size-5" aria-hidden="true" />
                </button>
            </div>
        </Transition>
    </div>
</template>
