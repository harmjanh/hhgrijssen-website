<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    submissions: {
        data: Array<{
            id: number;
            user: {
                name: string;
                email: string;
            };
            new_street: string;
            new_number: string;
            new_zipcode: string;
            new_city: string;
            old_street: string;
            old_number: string;
            old_zipcode: string;
            old_city: string;
            created_at: string;
        }>;
        current_page: number;
        last_page: number;
    };
}>();
</script>

<template>
    <Head title="Adreswijzigingen" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Adreswijzigingen"
                description="Overzicht van alle ingediende adreswijzigingen"
            />
        </template>

        <div>
            <div class="overflow-x-auto">
                <table class="portal-table w-full">
                    <thead class="border-b-2 border-primary-600">
                        <tr>
                            <th
                                scope="col"
                                class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                            >
                                Gebruiker
                            </th>
                            <th
                                scope="col"
                                class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                            >
                                Oud Adres
                            </th>
                            <th
                                scope="col"
                                class="py-3 pr-6 text-left text-[17px] font-semibold text-gray-900"
                            >
                                Nieuw Adres
                            </th>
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
                                Acties
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-300">
                        <tr
                            v-for="submission in submissions.data"
                            :key="submission.id"
                        >
                            <td
                                data-label="Gebruiker"
                                class="py-4 pr-6 text-[17px]"
                            >
                                <div class="text-[17px] font-semibold">
                                    {{ submission.user.name }}
                                </div>
                                <div class="text-[17px] text-gray-500">
                                    {{ submission.user.email }}
                                </div>
                            </td>
                            <td
                                data-label="Oud Adres"
                                class="py-4 pr-6 text-[17px]"
                            >
                                <div class="text-lg">
                                    {{ submission.old_street }}
                                    {{ submission.old_number }}
                                </div>
                                <div class="text-[17px] text-gray-500">
                                    {{ submission.old_zipcode }}
                                    {{ submission.old_city }}
                                </div>
                            </td>
                            <td
                                data-label="Nieuw Adres"
                                class="py-4 pr-6 text-[17px]"
                            >
                                <div class="text-lg">
                                    {{ submission.new_street }}
                                    {{ submission.new_number }}
                                </div>
                                <div class="text-[17px] text-gray-500">
                                    {{ submission.new_zipcode }}
                                    {{ submission.new_city }}
                                </div>
                            </td>
                            <td
                                data-label="Datum"
                                class="py-4 pr-6 text-[17px]"
                            >
                                {{
                                    new Date(
                                        submission.created_at,
                                    ).toLocaleDateString()
                                }}
                            </td>
                            <td
                                class="py-4 text-right text-[17px] whitespace-nowrap"
                            >
                                <Link
                                    :href="
                                        route(
                                            'address-submissions.show',
                                            submission.id,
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
                v-if="submissions.last_page > 1"
            >
                <Link
                    v-for="page in submissions.last_page"
                    :key="page"
                    :href="route('address-submissions.index', { page })"
                    :class="{
                        'bg-primary-600 text-white':
                            page === submissions.current_page,
                        'text-primary-600 hover:bg-primary-100':
                            page !== submissions.current_page,
                    }"
                    class="mx-1 rounded-md px-4 py-2 font-medium"
                >
                    {{ page }}
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
