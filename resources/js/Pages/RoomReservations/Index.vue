<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';

interface Room {
    id: number;
    name: string;
    description?: string;
}

interface Reservation {
    id: number;
    subject: string;
    number_of_people: number;
    start_time: string;
    end_time: string;
    room: Room;
}

interface Props {
    reservations: Reservation[];
}

const props = defineProps<Props>();
const page = usePage<PageProps>();

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleString('nl-NL', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatTimeRange = (startTime: string, endTime: string) => {
    const start = new Date(startTime).toLocaleString('nl-NL', {
        hour: '2-digit',
        minute: '2-digit',
    });
    const end = new Date(endTime).toLocaleString('nl-NL', {
        hour: '2-digit',
        minute: '2-digit',
    });
    return `${start} - ${end}`;
};

const deleteReservation = (reservationId: number) => {
    if (confirm('Weet je zeker dat je deze reservering wilt annuleren?')) {
        router.delete(route('room-reservations.destroy', reservationId), {
            preserveScroll: false,
        });
    }
};
</script>

<template>
    <Head title="Zaalreserveringen" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Mijn Zaalreserveringen"
                description="Beheer je zaalreserveringen"
            />
        </template>

        <div>
            <div
                v-if="page.props.flash?.success"
                class="mb-6 rounded-md bg-primary-100 p-5"
            >
                <div class="flex">
                    <div class="shrink-0">
                        <svg
                            class="size-6 text-primary-600"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                            aria-hidden="true"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-[17px] text-gray-900">
                            {{ page.props.flash?.success }}
                        </p>
                    </div>
                </div>
            </div>

            <div>
                <div
                    class="mb-6 flex flex-wrap items-center justify-between gap-4"
                >
                    <h2 class="text-2xl font-semibold text-primary-600">
                        Komende Zaalreserveringen
                    </h2>
                    <div class="flex flex-wrap gap-3">
                        <Link
                            :href="route('room-reservations.history')"
                            class="btn btn-outline"
                        >
                            Historische Reserveringen
                        </Link>
                        <Link :href="route('room-reservations.create')">
                            <PrimaryButton> Nieuwe Reservering </PrimaryButton>
                        </Link>
                    </div>
                </div>

                <div v-if="reservations.length === 0">
                    <p class="mb-4 text-gray-500">
                        Je hebt geen komende zaalreserveringen.
                    </p>
                    <div class="flex flex-wrap justify-center gap-3">
                        <Link
                            :href="route('room-reservations.history')"
                            class="btn btn-outline"
                        >
                            Bekijk Historische Reserveringen
                        </Link>
                        <Link :href="route('room-reservations.create')">
                            <PrimaryButton>
                                Maak je eerste reservering
                            </PrimaryButton>
                        </Link>
                    </div>
                </div>

                <div v-else class="space-y-4">
                    <div
                        v-for="reservation in reservations"
                        :key="reservation.id"
                        class="border-t-2 border-primary-600 py-5"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-x-8 gap-y-3"
                        >
                            <div class="flex-1">
                                <h3
                                    class="text-2xl font-semibold text-primary-600"
                                >
                                    {{ reservation.subject }}
                                </h3>
                                <p class="mt-1 text-[17px] text-gray-900">
                                    {{ reservation.room.name }}
                                </p>
                                <p class="mt-1 text-[17px] text-gray-500">
                                    {{ formatDate(reservation.start_time) }}
                                </p>
                                <p class="text-[17px] text-gray-500">
                                    {{
                                        formatTimeRange(
                                            reservation.start_time,
                                            reservation.end_time,
                                        )
                                    }}
                                </p>
                                <p class="text-[17px] text-gray-500">
                                    {{ reservation.number_of_people }}
                                    {{
                                        reservation.number_of_people === 1
                                            ? 'persoon'
                                            : 'personen'
                                    }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-x-5 gap-y-1">
                                <Link
                                    :href="
                                        route(
                                            'room-reservations.show',
                                            reservation.id,
                                        )
                                    "
                                    class="site-link"
                                >
                                    Bekijken
                                </Link>
                                <Link
                                    :href="
                                        route(
                                            'room-reservations.edit',
                                            reservation.id,
                                        )
                                    "
                                    class="site-link"
                                >
                                    Bewerken
                                </Link>
                                <button
                                    @click="deleteReservation(reservation.id)"
                                    class="font-semibold text-red-700 underline underline-offset-4 hover:text-red-800"
                                >
                                    Annuleren
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
