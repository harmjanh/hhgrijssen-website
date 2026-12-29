<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useForm } from '@inertiajs/vue3';

interface Props {
    registrationNumber?: string | null;
}

const props = defineProps<Props>();
const page = usePage<PageProps>();

const form = useForm({});

const requestRegistrationNumber = () => {
    if (
        confirm(
            'Weet u zeker dat u een verzoek wilt sturen naar de penningmeester?',
        )
    ) {
        form.post(
            route('voluntary-contributions.request-registration-number'),
            {
                preserveScroll: true,
            },
        );
    }
};
</script>

<template>
    <Head title="Vrijwillige Bijdragen" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader title="Vrijwillige Bijdragen" />
        </template>

        <div class="max-w-[860px]">
            <div>
                <!-- Uitleg -->
                <div class="mb-8">
                    <h2
                        class="mb-3 text-[28px] leading-tight font-semibold text-primary-600"
                    >
                        Wat is een vrijwillige bijdrage?
                    </h2>
                    <p class="mb-4 max-w-[700px] text-lg/relaxed">
                        Net zoals voorgaande jaren vraagt het college van
                        kerkvoogden u om onze kerkelijke gemeente in 2026
                        financieel te ondersteunen. De actie vrijwillige
                        bijdrage 2026 loopt van januari tot en met december. In
                        de brief die als bijlage aan deze mail is toegevoegd
                        kunt u er meer over lezen.
                    </p>
                    <p class="mb-4 max-w-[700px] text-lg/relaxed">
                        Een korte samenvatting: het college van kerkvoogden is
                        voor de inkomsten vrijwel geheel aangewezen op bijdragen
                        en giften uit de gemeente. Een groot deel daarvan is
                        afkomstig uit de jaarlijkse vrijwillige bijdragen.
                    </p>
                    <p class="mb-4 max-w-[700px] text-lg/relaxed">
                        Daar staat tegenover dat u als gemeente ons tot op dit
                        moment nog altijd in staat hebt gesteld om aan alle
                        financiële verplichtingen te kunnen voldoen. De
                        kerkvoogdij is u hier erg dankbaar voor en we hopen dat
                        u dit wilt blijven doen.
                    </p>
                </div>

                <!-- Instructies -->
                <div class="mb-8">
                    <h2
                        class="mb-3 text-[28px] leading-tight font-semibold text-primary-600"
                    >
                        Instructies
                    </h2>
                    <ol class="text-lg">
                        <li>
                            Ga naar
                            <a
                                href="https://bijdragen.hhgrijssen.nl/"
                                target="_blank"
                                class="site-link"
                                >https://bijdragen.hhgrijssen.nl/</a
                            >
                        </li>
                        <li>Vul uw postcode, huisnummer en geboortedatum in</li>
                        <li>Vul uw registratienummer in</li>
                        <li>Klik op 'Aanmelden'</li>
                        <li>Voer nu uw toezegging in</li>
                        <li>Klik op 'Bevestigen'</li>
                    </ol>
                </div>

                <!-- Registratienummer -->
                <div class="mb-8 rounded-md bg-primary-100 p-6">
                    <h3 class="mb-2 text-2xl font-semibold text-primary-600">
                        Uw registratienummer
                    </h3>
                    <div v-if="props.registrationNumber" class="mb-4">
                        <p class="mb-2 text-[17px] text-gray-900">
                            Uw registratienummer is:
                        </p>
                        <p
                            class="text-3xl font-semibold text-primary-600 tabular-nums"
                        >
                            {{ props.registrationNumber }}
                        </p>
                    </div>
                    <div v-else class="mb-4">
                        <p class="mb-4 text-[17px] text-gray-900">
                            Uw registratienummer kon niet worden gevonden in
                            onze database.
                        </p>
                    </div>
                    <PrimaryButton
                        @click="requestRegistrationNumber"
                        :disabled="form.processing"
                        class="w-full sm:w-auto"
                    >
                        Ik weet mijn registratienummer niet
                    </PrimaryButton>
                </div>

                <!-- Success message -->
                <div
                    v-if="page.props.flash?.success"
                    class="mb-4 rounded-md bg-primary-100 p-5"
                >
                    <p class="text-gray-900">
                        {{ page.props.flash.success }}
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
