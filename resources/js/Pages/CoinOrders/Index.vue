<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';

interface Order {
    id: number;
    name: string;
    email: string;
    silver_coins: number;
    gold_coins: number;
    total_amount: number;
    status: string;
    created_at: string;
    pickup_moment: {
        id: number;
        date: string;
    } | null;
}

interface Props {
    orders: Order[];
    prices: {
        silver_coin: number;
        gold_coin: number;
        payment_fee: number;
    };
}

const props = defineProps<Props>();

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('nl-NL', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatPickupMoment = (pickupMoment: Order['pickup_moment']) => {
    if (!pickupMoment) return '';

    const date = new Date(pickupMoment.date).toLocaleDateString('nl-NL', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    return `${date} om 10:00`;
};

const getStatusColor = (status: string) => {
    switch (status) {
        case 'paid':
            return 'text-primary-700 bg-primary-100';
        case 'pending':
            return 'text-gray-700 bg-gray-100';
        case 'failed':
            return 'text-red-700 bg-red-50';
        default:
            return 'text-gray-700 bg-gray-50';
    }
};

const getStatusText = (status: string) => {
    switch (status) {
        case 'paid':
            return 'Betaald';
        case 'pending':
            return 'In behandeling';
        case 'failed':
            return 'Mislukt';
        default:
            return status;
    }
};

const downloadPdf = async (orderId: number) => {
    try {
        window.open(route('coin-orders.download', orderId), '_blank');
    } catch (error) {
        console.error('Error downloading PDF:', error);
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Mijn bestelde munten"
                description="Overzicht van al uw munt bestellingen"
            />
        </template>

        <div>
            <div class="mb-4 flex justify-end">
                <Link
                    :href="route('coin-orders.create')"
                    class="btn btn-primary"
                >
                    Nieuwe Bestelling
                </Link>
            </div>

            <div v-if="orders.length === 0">
                <p class="text-gray-500">Je hebt nog geen munten besteld.</p>
                <Link
                    :href="route('coin-orders.create')"
                    class="mt-2 inline-flex items-center site-link"
                >
                    Bestel nu munten
                    <svg
                        class="ml-2 h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 5l7 7-7 7"
                        />
                    </svg>
                </Link>
            </div>

            <div v-else class="space-y-6">
                <div
                    v-for="order in orders"
                    :key="order.id"
                    class="border-t-2 border-primary-600 py-6"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-x-8 gap-y-3"
                    >
                        <div>
                            <h3 class="text-2xl font-semibold text-primary-600">
                                Bestelling #{{ order.id }}
                            </h3>
                            <p class="text-[17px] text-gray-500">
                                {{ formatDate(order.created_at) }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <button
                                @click="downloadPdf(order.id)"
                                class="btn btn-outline"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="mr-1 h-4 w-4"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                                    />
                                </svg>
                                Download PDF
                            </button>
                            <!-- <span :class="getStatusColor(order.status)"
                                            class="inline-block rounded-md px-2.5 py-1 text-base font-medium">
                                            {{ getStatusText(order.status) }}
                                        </span> -->
                        </div>
                    </div>

                    <div class="mt-4">
                        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Zilveren Munten
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{ order.silver_coins }} x €{{
                                        Number(prices.silver_coin).toFixed(2)
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Gouden Munten
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{ order.gold_coins }} x €{{
                                        Number(prices.gold_coin).toFixed(2)
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Betalingskosten
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    €{{ Number(prices.payment_fee).toFixed(2) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Totaal
                                </dt>
                                <dd class="mt-0.5 text-lg font-semibold">
                                    €{{ Number(order.total_amount).toFixed(2) }}
                                </dd>
                            </div>
                            <div
                                v-if="order.pickup_moment"
                                class="sm:col-span-2"
                            >
                                <dt class="text-[17px] font-semibold">
                                    Afhaalmoment
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{
                                        formatPickupMoment(order.pickup_moment)
                                    }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
