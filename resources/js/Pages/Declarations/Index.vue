<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

interface Declaration {
    id: number;
    amount: number;
    status: 'pending' | 'approved' | 'rejected';
    created_at: string;
}

interface Props {
    declarations: Declaration[];
}

defineProps<Props>();

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('nl-NL', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};

const formatAmount = (amount: number) => {
    return new Intl.NumberFormat('nl-NL', {
        style: 'currency',
        currency: 'EUR',
    }).format(amount);
};

const getStatusColor = (status: Declaration['status']) => {
    switch (status) {
        case 'approved':
            return 'bg-primary-100 text-primary-700';
        case 'rejected':
            return 'bg-red-50 text-red-700';
        default:
            return 'bg-gray-100 text-gray-700';
    }
};

const getStatusText = (status: Declaration['status']) => {
    switch (status) {
        case 'approved':
            return 'Goedgekeurd';
        case 'rejected':
            return 'Afgewezen';
        default:
            return 'In behandeling';
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Mijn declaraties"
                description="Overzicht van al uw ingediende declaraties"
            />
        </template>

        <div>
            <div class="mb-4 flex justify-end">
                <Link :href="route('declarations.create')">
                    <PrimaryButton> Nieuwe declaratie </PrimaryButton>
                </Link>
            </div>

            <div v-if="declarations.length === 0">
                <p class="text-gray-500">
                    U heeft nog geen declaraties ingediend.
                </p>
            </div>
            <div v-else class="overflow-x-auto">
                <table class="portal-table w-full">
                    <thead class="border-b-2 border-primary-600">
                        <tr>
                            <th
                                scope="col"
                                class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                            >
                                Datum
                            </th>
                            <th
                                scope="col"
                                class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                            >
                                Bedrag
                            </th>
                            <th
                                scope="col"
                                class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                            >
                                Status
                            </th>

                            <th scope="col" class="relative py-3">
                                <span class="sr-only">Bekijken</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-300">
                        <tr
                            v-for="declaration in declarations"
                            :key="declaration.id"
                        >
                            <td
                                data-label="Datum"
                                class="py-4 pr-6 text-[17px]"
                            >
                                {{ formatDate(declaration.created_at) }}
                            </td>
                            <td
                                data-label="Bedrag"
                                class="py-4 pr-6 text-[17px]"
                            >
                                {{ formatAmount(declaration.amount) }}
                            </td>
                            <td
                                data-label="Status"
                                class="py-4 pr-6 text-[17px]"
                            >
                                {{ getStatusText(declaration.status) }}
                            </td>
                            <td
                                class="py-4 text-right text-[17px] whitespace-nowrap"
                            >
                                <Link
                                    :href="
                                        route(
                                            'declarations.show',
                                            declaration.id,
                                        )
                                    "
                                    class="site-link"
                                >
                                    Bekijken
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
