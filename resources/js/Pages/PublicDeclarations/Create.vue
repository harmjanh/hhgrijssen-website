<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';

defineProps<{
    pages: Array<{ id: number; title: string; slug: string }>;
}>();

const form = useForm({
    name: '',
    email: '',
    street: '',
    number: '',
    zipcode: '',
    city: '',
    bankaccountnumber: '',
    date_of_service: '',
    time_of_service_1: '',
    time_of_service_2: '',
    kilometers: '0',
});

// Pricing constants
const TIMESLOT_PRICE = 130.00;
const KILOMETER_PRICE = 0.35;

// Calculate the number of timeslots (1 if only time_of_service_1, 2 if both are filled)
const numberOfTimeslots = computed(() => {
    return form.time_of_service_1 && form.time_of_service_2 ? 2 : (form.time_of_service_1 ? 1 : 0);
});

// Calculate timeslot total
const timeslotTotal = computed(() => {
    return numberOfTimeslots.value * TIMESLOT_PRICE;
});

// Calculate kilometer total
const kilometerTotal = computed(() => {
    return (parseInt(form.kilometers) || 0) * KILOMETER_PRICE;
});

// Calculate grand total
const grandTotal = computed(() => {
    return timeslotTotal.value + kilometerTotal.value;
});

const submit = () => {
    form.post(route('public-declarations.store'), {
        preserveScroll: true,
    });
};
</script>

<template>

    <Head title="Declaratie Indienen" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Declaratie indienen"
            intro="Vul het onderstaande formulier in om een declaratie in te dienen voor uw preekbeurt. U ontvangt een bevestigingsmail na het indienen." />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <div class="max-w-5xl">
                <form @submit.prevent="submit" class="space-y-10">
            <!-- Personal Information -->
            <div>
                <h2 class="mb-4 text-[26px] font-semibold leading-tight text-primary-600">Persoonlijke Gegevens</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div>
                        <InputLabel for="name" value="Naam *" />
                        <TextInput id="name" type="text" class="mt-1 block w-full" v-model="form.name" required />
                        <InputError :message="form.errors.name" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="email" value="E-mailadres *" />
                        <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required />
                        <InputError :message="form.errors.email" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="street" value="Straat *" />
                        <TextInput id="street" type="text" class="mt-1 block w-full" v-model="form.street" required />
                        <InputError :message="form.errors.street" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="number" value="Huisnummer *" />
                        <TextInput id="number" type="text" class="mt-1 block w-full" v-model="form.number" required />
                        <InputError :message="form.errors.number" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="zipcode" value="Postcode *" />
                        <TextInput id="zipcode" type="text" class="mt-1 block w-full" v-model="form.zipcode" required />
                        <InputError :message="form.errors.zipcode" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="city" value="Plaats *" />
                        <TextInput id="city" type="text" class="mt-1 block w-full" v-model="form.city" required />
                        <InputError :message="form.errors.city" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="bankaccountnumber" value="Bankrekeningnummer (IBAN) *" />
                        <TextInput id="bankaccountnumber" type="text" class="mt-1 block w-full"
                            v-model="form.bankaccountnumber" required placeholder="NL91 ABNA 0417 1643 00" />
                        <InputError :message="form.errors.bankaccountnumber" class="mt-2" />
                    </div>
                </div>
            </div>

            <!-- Service Information -->
            <div>
                <h2 class="mb-4 text-[26px] font-semibold leading-tight text-primary-600">Dienst Informatie</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div>
                        <InputLabel for="date_of_service" value="Datum van dienst *" />
                        <TextInput id="date_of_service" type="date" class="mt-1 block w-full"
                            v-model="form.date_of_service" required />
                        <InputError :message="form.errors.date_of_service" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="time_of_service_1" value="Tijd van dienst 1 *" />
                        <TextInput id="time_of_service_1" type="time" class="mt-1 block w-full"
                            v-model="form.time_of_service_1" required />
                        <InputError :message="form.errors.time_of_service_1" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="time_of_service_2" value="Tijd van dienst 2 (optioneel)" />
                        <TextInput id="time_of_service_2" type="time" class="mt-1 block w-full"
                            v-model="form.time_of_service_2" />
                        <InputError :message="form.errors.time_of_service_2" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="kilometers" value="Aantal kilometers *" />
                        <TextInput id="kilometers" type="number" min="0" class="mt-1 block w-full"
                            v-model.number="form.kilometers" required />
                        <InputError :message="form.errors.kilometers" class="mt-2" />
                    </div>
                </div>
            </div>

            <!-- Calculation Summary -->
            <div class="rounded-md bg-primary-100 p-6">
                <h2 class="mb-4 text-[26px] font-semibold leading-tight text-primary-600">Declaratie Overzicht</h2>
                <div class="space-y-2 text-lg">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Aantal diensten:</span>
                        <span class="font-medium">{{ numberOfTimeslots }} x €{{
                            TIMESLOT_PRICE.toFixed(2)
                        }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Totaal diensten:</span>
                        <span class="font-medium">€{{ timeslotTotal.toFixed(2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Kilometers ({{ form.kilometers }} km):</span>
                        <span class="font-medium">€{{ kilometerTotal.toFixed(2) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-gray-200 pt-2">
                        <span class="text-lg font-medium text-gray-900">Totaal declaratie:</span>
                        <span class="text-lg font-medium text-gray-900">€{{ grandTotal.toFixed(2)
                        }}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-start">
                <PrimaryButton :disabled="form.processing">
                    Declaratie Indienen
                </PrimaryButton>
            </div>
        </form>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
