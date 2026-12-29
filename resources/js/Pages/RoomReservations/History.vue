<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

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
</script>

<template>
    <Head title="Historische Zaalreserveringen" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Historische Zaalreserveringen"
                description="Overzicht van je oude zaalreserveringen"
            />
        </template>

        <div>
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h2 class="text-2xl font-semibold text-primary-600">
                    Historische Zaalreserveringen
                </h2>
                <Link
                    :href="route('room-reservations.index')"
                    class="btn btn-outline"
                >
                    Terug naar Komende Reserveringen
                </Link>
            </div>

            <div v-if="reservations.length === 0">
                <p class="mb-4 text-gray-500">
                    Je hebt geen historische zaalreserveringen.
                </p>
                <Link
                    :href="route('room-reservations.index')"
                    class="btn btn-primary"
                >
                    Terug naar Komende Reserveringen
                </Link>
            </div>

            <div v-else class="space-y-4">
                <div
                    v-for="reservation in reservations"
                    :key="reservation.id"
                    class="border-t-2 border-gray-300 py-5"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-x-8 gap-y-3"
                    >
                        <div class="flex-1">
                            <h3 class="text-2xl font-semibold text-primary-600">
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
                        <div class="ml-4 flex space-x-2">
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
