<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

defineProps<{
    maskedIban: string | null;
    authorization: {
        id: number;
        name: string;
        initials: string;
        street: string;
        zipcode: string;
        city: string;
        submission_date: string;
        agreed: boolean;
        created_at: string;
    };
}>();
</script>

<template>
    <Head title="Machtiging De Zaaier Details" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Machtiging De Zaaier Details"
                description="Details van uw ingediende machtiging"
            />
        </template>

        <div class="max-w-[860px]">
            <div class="mb-6 flex justify-end">
                <Link
                    :href="route('zaaier-authorizations.index')"
                    class="site-link"
                >
                    Terug naar overzicht
                </Link>
            </div>

            <div>
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- Personal Information -->
                    <div class="border-t-2 border-primary-600 pt-5">
                        <h3
                            class="mb-4 text-2xl font-semibold text-primary-600"
                        >
                            Persoonlijke Informatie
                        </h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-[17px] font-semibold">Naam</dt>
                                <dd class="text-lg">
                                    {{ authorization.name }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Voorletters
                                </dt>
                                <dd class="text-lg">
                                    {{ authorization.initials }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Address Information -->
                    <div class="border-t-2 border-primary-600 pt-5">
                        <h3
                            class="mb-4 text-2xl font-semibold text-primary-600"
                        >
                            Adresgegevens
                        </h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-[17px] font-semibold">Adres</dt>
                                <dd class="text-lg">
                                    {{ authorization.street }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Postcode
                                </dt>
                                <dd class="text-lg">
                                    {{ authorization.zipcode }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Woonplaats
                                </dt>
                                <dd class="text-lg">
                                    {{ authorization.city }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Bank Information -->
                    <div class="border-t-2 border-primary-600 pt-5">
                        <h3
                            class="mb-4 text-2xl font-semibold text-primary-600"
                        >
                            Bankgegevens
                        </h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-[17px] font-semibold">IBAN</dt>
                                <dd class="text-lg tabular-nums">
                                    {{ maskedIban ?? 'Niet beschikbaar' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Authorization Details -->
                    <div class="border-t-2 border-primary-600 pt-5">
                        <h3
                            class="mb-4 text-2xl font-semibold text-primary-600"
                        >
                            Machtigingsdetails
                        </h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Datum Machtiging
                                </dt>
                                <dd class="text-lg">
                                    {{
                                        new Date(
                                            authorization.submission_date,
                                        ).toLocaleDateString('nl-NL')
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Akkoord
                                </dt>
                                <dd class="text-lg">
                                    <span
                                        v-if="authorization.agreed"
                                        class="inline-block rounded-md bg-primary-100 px-2.5 py-1 text-base font-medium text-primary-700"
                                    >
                                        Ja
                                    </span>
                                    <span
                                        v-else
                                        class="inline-block rounded-md bg-gray-100 px-2.5 py-1 text-base font-medium text-gray-600"
                                    >
                                        Nee
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Information Box -->
                <div class="mt-6 rounded-md bg-primary-100 p-5">
                    <h3 class="mb-1 text-[17px] font-semibold">
                        Belangrijke Informatie
                    </h3>
                    <ul class="text-[17px]">
                        <li>De incasso vindt jaarlijks plaats in april.</li>
                        <li>
                            Het abonnementsgeld bedraagt momenteel €20 per jaar.
                        </li>
                        <li>
                            De Zaaier verschijnt tweewekelijks en wordt bij u
                            aan huis geleverd.
                        </li>
                        <li>
                            Indien uw lidmaatschap van de kerkelijke gemeente
                            wordt stopgezet, wordt de incasso automatisch
                            stopgezet.
                        </li>
                    </ul>
                </div>

                <div class="mt-6 text-[17px] text-gray-500">
                    Ingediend op:
                    {{
                        new Date(authorization.created_at).toLocaleString(
                            'nl-NL',
                        )
                    }}
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
