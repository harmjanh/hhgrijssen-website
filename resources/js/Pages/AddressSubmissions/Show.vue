<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    submission: {
        id: number;
        user: {
            name: string;
            email: string;
            phonenumber: string;
            date_of_birth: string;
        };
        new_street: string;
        new_number: string;
        new_zipcode: string;
        new_city: string;
        old_street: string;
        old_number: string;
        old_zipcode: string;
        old_city: string;
        other_people: string | null;
        note: string | null;
        created_at: string;
    };
}>();
</script>

<template>
    <Head title="Adreswijziging Details" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Adreswijziging Details"
                description="Bekijk de details van uw ingediende adreswijziging"
            />
        </template>

        <div class="max-w-[860px]">
            <div>
                <div class="mb-4 flex justify-end">
                    <Link
                        :href="route('address-submissions.index')"
                        class="site-link"
                    >
                        Terug naar overzicht
                    </Link>
                </div>
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- User Information -->
                    <div class="border-t-2 border-primary-600 pt-5">
                        <h3
                            class="mb-4 text-2xl font-semibold text-primary-600"
                        >
                            Gebruikersinformatie
                        </h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-[17px] font-semibold">Naam</dt>
                                <dd class="text-lg">
                                    {{ submission.user.name }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">Email</dt>
                                <dd class="text-lg">
                                    {{ submission.user.email }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Telefoonnummer
                                </dt>
                                <dd class="text-lg">
                                    {{ submission.user.phonenumber }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Geboortedatum
                                </dt>
                                <dd class="text-lg">
                                    {{
                                        new Date(
                                            submission.user.date_of_birth,
                                        ).toLocaleDateString()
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
                            Adresinformatie
                        </h3>
                        <div class="mb-4">
                            <h4 class="mb-1 text-[17px] font-semibold">
                                Oud Adres
                            </h4>
                            <p class="text-lg">
                                {{ submission.old_street }}
                                {{ submission.old_number }}<br />
                                {{ submission.old_zipcode }}
                                {{ submission.old_city }}
                            </p>
                        </div>
                        <div>
                            <h4 class="mb-1 text-[17px] font-semibold">
                                Nieuw Adres
                            </h4>
                            <p class="text-lg">
                                {{ submission.new_street }}
                                {{ submission.new_number }}<br />
                                {{ submission.new_zipcode }}
                                {{ submission.new_city }}
                            </p>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div
                        class="border-t-2 border-primary-600 pt-5 md:col-span-2"
                    >
                        <h3
                            class="mb-4 text-2xl font-semibold text-primary-600"
                        >
                            Aanvullende Informatie
                        </h3>
                        <div class="mb-4">
                            <h4 class="mb-1 text-[17px] font-semibold">
                                Andere Personen
                            </h4>
                            <p class="text-lg">
                                {{
                                    submission.other_people ||
                                    'Geen andere personen opgegeven'
                                }}
                            </p>
                        </div>
                        <div>
                            <h4 class="mb-1 text-[17px] font-semibold">
                                Opmerking
                            </h4>
                            <p class="text-lg">
                                {{ submission.note || 'Geen opmerkingen' }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 text-[17px] text-gray-500">
                    Aangemaakt op:
                    {{ new Date(submission.created_at).toLocaleString() }}
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
