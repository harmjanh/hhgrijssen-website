<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';

const props = defineProps<{
    pages: Array<{ id: number; title: string; slug: string }>;
    order: {
        id: number;
        name: string;
        email: string;
        phone: string;
        snoeprollen_quantity: number;
        stroopwafels_quantity: number;
        total_amount: number;
        status: string;
    };
}>();

const formatPrice = (amount: number) =>
    new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' }).format(amount);

const statusMessage = computed(() => {
    switch (props.order.status) {
        case 'paid':
            return 'Uw betaling is succesvol ontvangen. Bedankt voor uw bestelling!';
        case 'pending':
            return 'Uw bestelling is ontvangen. De betaling wordt nog verwerkt — u ontvangt zo een bevestiging zodra de betaling is voltooid.';
        case 'failed':
            return 'De betaling is niet gelukt. Neem contact op met de kerk of plaats een nieuwe bestelling.';
        default:
            return 'Uw bestelling is ontvangen.';
    }
});

const isPaid = computed(() => props.order.status === 'paid');
</script>

<template>
    <Head title="Bestelling ontvangen" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Bedankt voor uw bestelling!" :intro="statusMessage" />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <div class="max-w-[720px]">
                <div class="rounded-md bg-primary-100 p-6 text-lg space-y-2">
            <p><strong>Bestelnummer:</strong> #{{ order.id }}</p>
            <p><strong>Naam:</strong> {{ order.name }}</p>
            <p><strong>Telefoon:</strong> {{ order.phone }}</p>
            <p v-if="order.snoeprollen_quantity > 0">
                <strong>Snoeprollen:</strong> {{ order.snoeprollen_quantity }}× (10 stuks)
            </p>
            <p v-if="order.stroopwafels_quantity > 0">
                <strong>Stroopwafels:</strong> {{ order.stroopwafels_quantity }}× (3 pakjes)
            </p>
            <p><strong>Totaalbedrag:</strong> {{ formatPrice(order.total_amount) }}</p>
        </div>

        <div class="mt-8 flex flex-wrap gap-4">
            <a
                href="/"
                class="btn btn-primary"
            >
                Terug naar homepage
            </a>
            <a
                :href="route('treat-orders.create')"
                class="btn btn-outline"
            >
                Nog een bestelling
            </a>
        </div>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
