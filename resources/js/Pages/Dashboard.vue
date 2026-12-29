<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { Head, Link } from '@inertiajs/vue3';

interface Props {
    stats: {
        total_declarations: number;
    };
    emailVerified?: boolean;
    missingInScipio?: boolean;
    hasZaaier?: boolean;
    hasSolidarityFund?: boolean;
}

const props = defineProps<Props>();

const quickLinks = [
    {
        title: 'Munten bestellen',
        description: 'Zilveren en gouden collectemunten',
        href: route('coin-orders.create'),
    },
    {
        title: 'Declaratie indienen',
        description: 'Gemaakte kosten terugvragen',
        href: route('declarations.create'),
    },
    {
        title: 'Zaal reserveren',
        description: 'Een ruimte aanvragen in de kerk',
        href: route('room-reservations.create'),
    },
    {
        title: 'Adreswijziging doorgeven',
        description: 'Uw verhuizing melden',
        href: route('address-submissions.create'),
    },
];

const showVerificationMessage = ref(false);

onMounted(() => {
    if (props.emailVerified) {
        showVerificationMessage.value = true;
        // Remove the query parameter from URL without reloading
        if (window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.delete('verified');
            window.history.replaceState({}, '', url.toString());
        }
    }
});
</script>

<template>
    <Head title="Ledenportaal" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Ledenportaal"
                description="Regel hier uw zaken met de gemeente."
            />
        </template>

        <div>
            <!-- Email Verification Success Message -->
            <div
                v-if="showVerificationMessage"
                class="mb-4 rounded-md bg-primary-100 p-5 text-gray-900"
            >
                <div class="flex items-center">
                    <svg
                        class="mr-3 h-5 w-5"
                        fill="currentColor"
                        viewBox="0 0 20 20"
                    >
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    <p class="font-medium">
                        Uw emailadres is succesvol bevestigd!
                    </p>
                </div>
            </div>

            <!-- Missing Contact Information Warning -->
            <!-- <div v-if="props.missingInScipio"
                    class="mb-6 rounded-md bg-primary-100 p-5">
                    <div class="flex items-start">
                        <svg class="mr-3 h-5 w-5 text-gray-900 shrink-0 mt-0.5"
                            fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z"
                                clip-rule="evenodd" />
                        </svg>
                        <div class="flex-1">
                            <h3 class="text-[17px] font-semibold text-gray-900 mb-1">
                                Uw contactgegevens ontbreken
                            </h3>
                            <p class="text-[17px] text-gray-900 mb-3">
                                Uw e-mailadres of telefoonnummer komt niet voor in onze administratie.
                                Gelieve uw gegevens door te geven aan het kerkelijk bureau.
                            </p>
                            <Link :href="route('contact-information.create')"
                                class="inline-flex items-center text-[17px] font-medium text-gray-900 hover:text-gray-900 underline">
                                Gegevens doorgeven
                                <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7" />
                                </svg>
                            </Link>
                        </div>
                    </div>
                </div> -->

            <!-- Zaaier Subscription CTA Card -->
            <!-- <div v-if="!props.hasZaaier"
                    class="border-t-2 border-primary-600 py-6">
                    <div>
                        <div class="flex items-start">
                            <svg class="mr-3 h-5 w-5 text-gray-900 shrink-0 mt-0.5"
                                fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z"
                                    clip-rule="evenodd" />
                            </svg>
                            <div class="flex-1">
                                <h3 class="text-2xl font-semibold text-primary-600 mb-2">Abonnement De
                                    Zaaier</h3>
                                <p class="text-gray-900 mb-4">
                                    U heeft nog geen machtiging voor De Zaaier afgegeven. Wilt u toch de Zaaier
                                    ontvangen en/of
                                    een machtiging afgeven? Geef dit dan eenvoudig door via het formulier hieronder.
                                </p>
                                <Link :href="route('zaaier-authorizations.create')"
                                    class="inline-flex items-center site-link">
                                    Machtiging afgeven
                                    <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5l7 7-7 7" />
                                    </svg>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div> -->

            <!-- Solidarity Fund CTA Card -->
            <!-- <div v-if="!props.hasSolidarityFund"
                    class="border-t-2 border-primary-600 py-6">
                    <div>
                        <div class="flex items-start">
                            <svg class="mr-3 h-5 w-5 text-gray-900 shrink-0 mt-0.5"
                                fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z"
                                    clip-rule="evenodd" />
                            </svg>
                            <div class="flex-1">
                                <h3 class="text-2xl font-semibold text-primary-600 mb-2">Solidariteitsfonds
                                </h3>
                                <p class="text-gray-900 mb-4">
                                    U heeft nog geen machtiging voor het Solidariteitsfonds afgegeven. Wilt u toch een
                                    machtiging afgeven? Geef dit dan eenvoudig door via het formulier hieronder.
                                </p>
                                <Link :href="route('solidarity-fund-authorizations.create')"
                                    class="inline-flex items-center site-link">
                                    Machtiging afgeven
                                    <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5l7 7-7 7" />
                                    </svg>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div> -->

            <h2 class="mb-7 site-heading">Wat wilt u regelen?</h2>
            <div
                class="grid grid-cols-[repeat(auto-fit,minmax(min(300px,100%),1fr))] gap-x-12 gap-y-2"
            >
                <Link
                    v-for="link in quickLinks"
                    :key="link.title"
                    :href="link.href"
                    class="group flex flex-col gap-1.5 border-t-2 border-primary-600 py-6"
                >
                    <span
                        class="text-[23px] leading-snug font-semibold text-primary-600 group-hover:underline"
                        >{{ link.title }}</span
                    >
                    <span class="text-[17px]">{{ link.description }}</span>
                </Link>
            </div>

            <!-- Voluntary Contribution CTA -->
            <section
                class="mt-10 rounded-md bg-primary-600 p-7 text-white sm:p-9"
            >
                <h2 class="mb-2 text-[28px] leading-tight font-semibold">
                    Vrijwillige bijdrage 2026
                </h2>
                <p class="mb-6 max-w-[620px] text-lg/relaxed">
                    Ondersteun onze kerkelijke gemeente in 2026 met een
                    vrijwillige bijdrage. U kunt uw bijdrage eenvoudig online
                    instellen.
                </p>
                <Link
                    :href="route('voluntary-contributions.index')"
                    class="btn btn-white"
                    >Meer informatie</Link
                >
            </section>

            <section class="mt-12">
                <h2 class="mb-2 text-2xl font-semibold text-primary-600">
                    Vragen of opmerkingen?
                </h2>
                <p class="max-w-[620px] text-lg/relaxed">
                    Stel ze gerust via het
                    <Link href="/contact" class="site-link"
                        >contactformulier</Link
                    >
                    of mail naar
                    <a
                        href="mailto:hhhazelhorst@hhgrijssen.nl"
                        class="site-link"
                        >hhhazelhorst@hhgrijssen.nl</a
                    >.
                </p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
