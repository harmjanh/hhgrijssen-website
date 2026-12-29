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
    coffee_needed?: boolean | null;
    has_break?: boolean | null;
    beamer_needed?: boolean | null;
    guest_speaker?: boolean | null;
    broadcast_needed?: boolean | null;
    other_remarks?: string | null;
    room: Room;
}

interface Props {
    reservation: Reservation;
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

const formatBoolean = (value: boolean | null | undefined) => {
    if (value === true) {
        return 'Ja';
    }

    if (value === false) {
        return 'Nee';
    }

    return 'Onbekend';
};

const deleteReservation = () => {
    if (confirm('Weet je zeker dat je deze reservering wilt annuleren?')) {
        router.delete(
            route('room-reservations.destroy', props.reservation.id),
            {
                preserveScroll: false,
            },
        );
    }
};
</script>

<template>
    <Head title="Zaalreservering Details" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Zaalreservering Details"
                description="Bekijk de details van je zaalreservering"
            />
        </template>

        <div class="max-w-[860px]">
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

            <div class="space-y-6">
                <!-- Reservation Details -->
                <div>
                    <h2 class="mb-4 text-2xl font-semibold text-primary-600">
                        Reservering Details
                    </h2>
                    <dl class="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
                        <div>
                            <dt class="text-[17px] font-semibold">Onderwerp</dt>
                            <dd class="mt-0.5 text-lg">
                                {{ reservation.subject }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[17px] font-semibold">Zaal</dt>
                            <dd class="mt-0.5 text-lg">
                                {{ reservation.room.name }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[17px] font-semibold">Datum</dt>
                            <dd class="mt-0.5 text-lg">
                                {{ formatDate(reservation.start_time) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[17px] font-semibold">Tijd</dt>
                            <dd class="mt-0.5 text-lg">
                                {{
                                    formatTimeRange(
                                        reservation.start_time,
                                        reservation.end_time,
                                    )
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[17px] font-semibold">
                                Aantal personen
                            </dt>
                            <dd class="mt-0.5 text-lg">
                                {{ reservation.number_of_people }}
                                {{
                                    reservation.number_of_people === 1
                                        ? 'persoon'
                                        : 'personen'
                                }}
                            </dd>
                        </div>
                        <template
                            v-if="reservation.coffee_needed !== undefined"
                        >
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Koffie gewenst
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{
                                        formatBoolean(reservation.coffee_needed)
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">Pauze</dt>
                                <dd class="mt-0.5 text-lg">
                                    {{ formatBoolean(reservation.has_break) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Beamer nodig
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{
                                        formatBoolean(reservation.beamer_needed)
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Gastspreker
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{
                                        formatBoolean(reservation.guest_speaker)
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[17px] font-semibold">
                                    Uitzending
                                </dt>
                                <dd class="mt-0.5 text-lg">
                                    {{
                                        formatBoolean(
                                            reservation.broadcast_needed,
                                        )
                                    }}
                                </dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-[17px] font-semibold">
                                    Overige opmerkingen
                                </dt>
                                <dd
                                    class="mt-1 text-[17px] whitespace-pre-wrap text-gray-900"
                                >
                                    {{
                                        reservation.other_remarks || 'Onbekend'
                                    }}
                                </dd>
                            </div>
                        </template>
                    </dl>
                </div>

                <!-- Room Description -->
                <div v-if="reservation.room.description">
                    <h3 class="mb-2 text-2xl font-semibold text-primary-600">
                        Zaal Informatie
                    </h3>
                    <p class="text-[17px] text-gray-900">
                        {{ reservation.room.description }}
                    </p>
                </div>

                <!-- Action Buttons -->
                <div
                    class="flex items-center justify-between border-t border-gray-300 pt-6"
                >
                    <div class="flex space-x-4">
                        <Link
                            :href="route('room-reservations.index')"
                            class="site-link"
                        >
                            ← Terug naar overzicht
                        </Link>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <Link
                            :href="
                                route('room-reservations.edit', reservation.id)
                            "
                        >
                            <PrimaryButton> Bewerken </PrimaryButton>
                        </Link>
                        <DangerButton @click="deleteReservation">
                            Annuleren
                        </DangerButton>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
