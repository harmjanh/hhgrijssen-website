<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

interface DeclarationAttachment {
    id: number;
    filename: string;
    path: string;
    mime_type: string;
    size: number;
}

interface Declaration {
    id: number;
    name: string;
    street: string;
    number: string;
    zipcode: string;
    city: string;
    amount: number;
    explanation: string;
    status: 'pending' | 'approved' | 'rejected';
    admin_notes: string | null;
    created_at: string;
    attachments: DeclarationAttachment[];
}

interface Props {
    maskedIban: string | null;
    declaration: Declaration;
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

const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Declaratie Details"
                description="Bekijk de details van uw ingediende declaratie"
            />
        </template>

        <div class="max-w-[860px]">
            <div>
                <div class="mb-4 flex justify-end">
                    <Link :href="route('declarations.index')" class="site-link">
                        Terug naar overzicht
                    </Link>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div>
                        <h3 class="text-2xl font-semibold text-primary-600">
                            Persoonlijke gegevens
                        </h3>
                        <dl class="mt-4 space-y-4">
                            <div>
                                <dt class="text-[17px] font-semibold">Naam</dt>
                                <dd class="mt-0.5 text-lg">
                                    {{ declaration.name }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">Adres</dt>
                                <dd class="mt-0.5 text-lg">
                                    {{ declaration.street }}
                                    {{ declaration.number }}<br />
                                    {{ declaration.zipcode }}
                                    {{ declaration.city }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">IBAN</dt>
                                <dd class="mt-0.5 text-lg">
                                    {{ maskedIban ?? 'Niet beschikbaar' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div>
                        <h3 class="text-2xl font-semibold text-primary-600">
                            Declaratie details
                        </h3>
                        <dl class="mt-4 space-y-4">
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Bedrag
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{ formatAmount(declaration.amount) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-[17px] font-semibold">Datum</dt>
                                <dd class="mt-0.5 text-lg">
                                    {{ formatDate(declaration.created_at) }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="mt-8">
                    <h3 class="text-2xl font-semibold text-primary-600">
                        Toelichting
                    </h3>
                    <p
                        class="mt-4 text-[17px] whitespace-pre-line text-gray-900"
                    >
                        {{ declaration.explanation }}
                    </p>
                </div>

                <div v-if="declaration.admin_notes" class="mt-8">
                    <h3 class="text-2xl font-semibold text-primary-600">
                        Opmerkingen van de beheerder
                    </h3>
                    <p
                        class="mt-4 text-[17px] whitespace-pre-line text-gray-900"
                    >
                        {{ declaration.admin_notes }}
                    </p>
                </div>

                <div v-if="declaration.attachments.length > 0" class="mt-8">
                    <h3 class="text-2xl font-semibold text-primary-600">
                        Bijlagen
                    </h3>
                    <ul
                        class="ml-0! list-none! divide-y divide-gray-300 border-y border-gray-300"
                    >
                        <li
                            v-for="attachment in declaration.attachments"
                            :key="attachment.id"
                            class="py-4"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <svg
                                        class="h-6 w-6 text-gray-400"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"
                                        />
                                    </svg>
                                    <span class="ml-2 text-lg">{{
                                        attachment.filename
                                    }}</span>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-[17px] text-gray-500">{{
                                        formatFileSize(attachment.size)
                                    }}</span>
                                    <a
                                        :href="'/storage/' + attachment.path"
                                        target="_blank"
                                        class="ml-5 site-link"
                                    >
                                        Download
                                    </a>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
