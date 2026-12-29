<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

defineProps<{
    authorizations: {
        data: Array<{
            id: number;
            name: string;
            initials: string;
            street: string;
            zipcode: string;
            city: string;
            submission_date: string;
            created_at: string;
        }>;
        current_page: number;
        last_page: number;
    };
    hasAuthorization: boolean;
}>();
</script>

<template>
    <Head title="Machtigingen Solidariteitsfonds" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Machtigingen Solidariteitsfonds"
                description="Overzicht van uw ingediende machtigingen voor het Solidariteitsfonds"
            />
        </template>

        <div>
            <div v-if="!hasAuthorization" class="mb-6 flex justify-end">
                <Link :href="route('solidarity-fund-authorizations.create')">
                    <PrimaryButton> Nieuwe Machtiging </PrimaryButton>
                </Link>
            </div>

            <div v-if="authorizations.data.length === 0">
                <div class="text-center">
                    <p class="mb-4 text-gray-500">
                        Hier kunt u een machtiging afgeven, als u nog niet
                        eerder een machtiging hebt afgegeven'
                    </p>
                    <Link
                        v-if="!hasAuthorization"
                        :href="route('solidarity-fund-authorizations.create')"
                    >
                        <PrimaryButton>
                            Eerste Machtiging Indienen
                        </PrimaryButton>
                    </Link>
                </div>
            </div>

            <div v-else>
                <div>
                    <div class="overflow-x-auto">
                        <table class="portal-table w-full">
                            <thead class="border-b-2 border-primary-600">
                                <tr>
                                    <th
                                        scope="col"
                                        class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                                    >
                                        Naam
                                    </th>
                                    <th
                                        scope="col"
                                        class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                                    >
                                        Adres
                                    </th>
                                    <th
                                        scope="col"
                                        class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                                    >
                                        Datum Machtiging
                                    </th>
                                    <th
                                        scope="col"
                                        class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                                    >
                                        Ingediend op
                                    </th>
                                    <th
                                        scope="col"
                                        class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                                    >
                                        Acties
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-300">
                                <tr
                                    v-for="authorization in authorizations.data"
                                    :key="authorization.id"
                                >
                                    <td
                                        data-label="Naam"
                                        class="py-4 pr-6 text-[17px]"
                                    >
                                        <div class="text-[17px] font-semibold">
                                            {{ authorization.name }}
                                        </div>
                                        <div class="text-[17px] text-gray-500">
                                            {{ authorization.initials }}
                                        </div>
                                    </td>
                                    <td
                                        data-label="Adres"
                                        class="py-4 pr-6 text-[17px]"
                                    >
                                        <div class="text-lg">
                                            {{ authorization.street }}
                                        </div>
                                        <div class="text-[17px] text-gray-500">
                                            {{ authorization.zipcode }}
                                            {{ authorization.city }}
                                        </div>
                                    </td>
                                    <td
                                        data-label="Datum Machtiging"
                                        class="py-4 pr-6 text-[17px]"
                                    >
                                        {{
                                            new Date(
                                                authorization.submission_date,
                                            ).toLocaleDateString('nl-NL')
                                        }}
                                    </td>
                                    <td
                                        data-label="Ingediend op"
                                        class="py-4 pr-6 text-[17px]"
                                    >
                                        {{
                                            new Date(
                                                authorization.created_at,
                                            ).toLocaleDateString('nl-NL')
                                        }}
                                    </td>
                                    <td
                                        class="py-4 text-right text-[17px] whitespace-nowrap"
                                    >
                                        <Link
                                            :href="
                                                route(
                                                    'solidarity-fund-authorizations.show',
                                                    authorization.id,
                                                )
                                            "
                                            class="site-link"
                                        >
                                            Details
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        class="mt-4 flex justify-center"
                        v-if="authorizations.last_page > 1"
                    >
                        <Link
                            v-for="page in authorizations.last_page"
                            :key="page"
                            :href="
                                route('solidarity-fund-authorizations.index', {
                                    page,
                                })
                            "
                            :class="{
                                'bg-primary-600 text-white':
                                    page === authorizations.current_page,
                                'text-primary-600 hover:bg-primary-100':
                                    page !== authorizations.current_page,
                            }"
                            class="mx-1 rounded-md px-4 py-2 font-medium"
                        >
                            {{ page }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
