<script setup lang="ts">
import PageHeader from '@/Components/PageHeader.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';

interface Props {
    order: {
        id: number;
        name: string;
        email: string;
        silver_coins: number;
        gold_coins: number;
        total_amount: number;
        status: string;
        pickup_moment: {
            id: number;
            date: string;
        } | null;
    };
}

defineProps<Props>();

const statusLabels: Record<string, string> = {
    paid: 'Betaald',
    pending: 'In behandeling',
    failed: 'Mislukt',
};

const formatPickupMoment = (pickupMoment: Props['order']['pickup_moment']) => {
    if (!pickupMoment) return '';

    const date = new Date(pickupMoment.date).toLocaleDateString('nl-NL', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    return `${date} om 10:00`;
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Bedankt voor uw bestelling"
                description="Uw bestelling is ontvangen en wordt verwerkt."
            />
        </template>

        <div class="max-w-[860px]">
            <div>
                <div>
                    <h4 class="text-2xl font-semibold text-primary-600">
                        Bestelling Details
                    </h4>
                    <dl class="mt-4 space-y-4">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Bestelling Nummer
                                </dt>
                                <dd class="mt-0.5 text-lg">#{{ order.id }}</dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Status
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{
                                        statusLabels[order.status] ??
                                        order.status
                                    }}
                                </dd>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-[17px] font-semibold">Naam</dt>
                                <dd class="mt-0.5 text-lg">{{ order.name }}</dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    E-mailadres
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{ order.email }}
                                </dd>
                            </div>
                        </div>

                        <div class="border-t border-gray-300 pt-4">
                            <h5 class="text-[17px] font-semibold">
                                Bestelde Munten
                            </h5>
                            <dl class="mt-2 space-y-2">
                                <div class="flex justify-between">
                                    <dt class="text-[17px] text-gray-900">
                                        Zilveren Munten
                                    </dt>
                                    <dd class="text-lg">
                                        {{ order.silver_coins }} x €0.75
                                    </dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-[17px] text-gray-900">
                                        Gouden Munten
                                    </dt>
                                    <dd class="text-lg">
                                        {{ order.gold_coins }} x €1.25
                                    </dd>
                                </div>
                                <div
                                    class="flex justify-between border-t border-gray-300 pt-2"
                                >
                                    <dt class="text-[17px] font-semibold">
                                        Totaal
                                    </dt>
                                    <dd class="text-[17px] font-semibold">
                                        €{{ order.total_amount.toFixed(2) }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div
                            v-if="order.pickup_moment"
                            class="border-t border-gray-300 pt-4"
                        >
                            <h5 class="text-[17px] font-semibold">
                                Afhaalmoment
                            </h5>
                            <p class="mt-2 text-[17px] text-gray-900">
                                {{ formatPickupMoment(order.pickup_moment) }}
                            </p>
                        </div>
                    </dl>
                </div>

                <div class="mt-8">
                    <Link :href="route('dashboard')" class="btn btn-primary">
                        Terug naar het dashboard
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
