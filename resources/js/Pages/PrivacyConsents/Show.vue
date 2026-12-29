<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

defineProps<{
    consent: {
        id: number;
        name: string;
        street: string;
        zipcode: string;
        city: string;
        birth_date: string;
        voorbede_eredienst: boolean;
        voorbede_zaaier: boolean;
        verjaardag_zaaier: boolean;
        rsv_gegevens: boolean;
        place: string;
        submission_date: string;
        agreed: boolean;
        created_at: string;
    };
}>();
</script>

<template>
    <Head title="Privacytoestemming" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Privacytoestemming"
                description="Details van uw ingediende privacy toestemmingsformulier"
            />
        </template>

        <div class="max-w-[860px]">
            <div class="mb-6 flex justify-end">
                <Link :href="route('privacy-consents.index')" class="site-link">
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
                                <dd class="text-lg">{{ consent.name }}</dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Geboortedatum
                                </dt>
                                <dd class="text-lg">
                                    {{
                                        new Date(
                                            consent.birth_date,
                                        ).toLocaleDateString('nl-NL')
                                    }}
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
                                <dd class="text-lg">{{ consent.street }}</dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Postcode
                                </dt>
                                <dd class="text-lg">{{ consent.zipcode }}</dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Woonplaats
                                </dt>
                                <dd class="text-lg">{{ consent.city }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Consent Details -->
                    <div
                        class="border-t-2 border-primary-600 pt-5 md:col-span-2"
                    >
                        <h3
                            class="mb-4 text-2xl font-semibold text-primary-600"
                        >
                            Toestemmingen
                        </h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Voorbede/dankzegging tijdens eredienst
                                </dt>
                                <dd class="text-lg">
                                    <span
                                        v-if="consent.voorbede_eredienst"
                                        class="inline-block rounded-md bg-primary-100 px-2.5 py-1 text-base font-medium text-primary-700"
                                    >
                                        Wel toestemming
                                    </span>
                                    <span
                                        v-else
                                        class="inline-block rounded-md bg-gray-100 px-2.5 py-1 text-base font-medium text-gray-600"
                                    >
                                        Geen toestemming
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Voorbede/dankzegging in De Zaaier
                                </dt>
                                <dd class="text-lg">
                                    <span
                                        v-if="consent.voorbede_zaaier"
                                        class="inline-block rounded-md bg-primary-100 px-2.5 py-1 text-base font-medium text-primary-700"
                                    >
                                        Wel toestemming
                                    </span>
                                    <span
                                        v-else
                                        class="inline-block rounded-md bg-gray-100 px-2.5 py-1 text-base font-medium text-gray-600"
                                    >
                                        Geen toestemming
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Verjaardag 75+ in De Zaaier
                                </dt>
                                <dd class="text-lg">
                                    <span
                                        v-if="consent.verjaardag_zaaier"
                                        class="inline-block rounded-md bg-primary-100 px-2.5 py-1 text-base font-medium text-primary-700"
                                    >
                                        Wel toestemming
                                    </span>
                                    <span
                                        v-else
                                        class="inline-block rounded-md bg-gray-100 px-2.5 py-1 text-base font-medium text-gray-600"
                                    >
                                        Geen toestemming
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Gegevens aan RSV
                                </dt>
                                <dd class="text-lg">
                                    <span
                                        v-if="consent.rsv_gegevens"
                                        class="inline-block rounded-md bg-primary-100 px-2.5 py-1 text-base font-medium text-primary-700"
                                    >
                                        Wel toestemming
                                    </span>
                                    <span
                                        v-else
                                        class="inline-block rounded-md bg-gray-100 px-2.5 py-1 text-base font-medium text-gray-600"
                                    >
                                        Geen toestemming
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Form Details -->
                    <div class="border-t-2 border-primary-600 pt-5">
                        <h3
                            class="mb-4 text-2xl font-semibold text-primary-600"
                        >
                            Formulierdetails
                        </h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Plaats
                                </dt>
                                <dd class="text-lg">{{ consent.place }}</dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">Datum</dt>
                                <dd class="text-lg">
                                    {{
                                        new Date(
                                            consent.submission_date,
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
                                        v-if="consent.agreed"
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
                        <li>
                            U kunt op ieder moment een weergave van uw gegevens
                            opvragen bij het kerkelijk bureau.
                        </li>
                        <li>
                            Onjuistheden en wijzigingen kunt u doorgeven aan het
                            kerkelijk bureau.
                        </li>
                        <li>
                            Mocht uw lidmaatschap door overlijden of vertrek
                            worden beëindigd, dan blijven de gegevens twee jaar
                            bewaard, tenzij u het kerkelijk bureau verzoekt deze
                            eerder te verwijderen.
                        </li>
                    </ul>
                </div>

                <div class="mt-6 text-[17px] text-gray-500">
                    Ingediend op:
                    {{ new Date(consent.created_at).toLocaleString('nl-NL') }}
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
