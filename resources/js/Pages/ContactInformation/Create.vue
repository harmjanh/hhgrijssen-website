<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

interface Props {
    user: {
        name: string;
        email: string;
        phonenumber: string | null;
        street?: string | null;
        number?: string | null;
        city?: string | null;
    };
}

const props = defineProps<Props>();

const page = usePage<PageProps>();

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    phonenumber: props.user.phonenumber || '',
    street: props.user.street || '',
    number: props.user.number || '',
    city: props.user.city || '',
});

const submit = () => {
    form.post(route('contact-information.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Contactgegevens Doorgeven" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader title="Contactgegevens Doorgeven" />
        </template>

        <div class="max-w-[860px]">
            <div>
                <div class="mb-6">
                    <p class="text-gray-900">
                        Uw e-mailadres of telefoonnummer komt niet voor in onze
                        administratie. Vul hieronder uw gegevens in zodat het
                        kerkelijk bureau deze kan verwerken.
                    </p>
                </div>

                <!-- Success message -->
                <div
                    v-if="page.props.flash?.success"
                    class="mb-6 rounded-md bg-primary-100 p-5"
                >
                    <p class="text-gray-900">
                        {{ page.props.flash.success }}
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <div>
                        <InputLabel for="name" value="Naam *" />
                        <TextInput
                            id="name"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.name"
                            required
                            autofocus
                        />
                        <InputError :message="form.errors.name" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="email" value="E-mailadres *" />
                        <TextInput
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="form.email"
                            required
                        />
                        <InputError :message="form.errors.email" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel
                            for="phonenumber"
                            value="Telefoonnummer *"
                        />
                        <TextInput
                            id="phonenumber"
                            type="tel"
                            class="mt-1 block w-full"
                            v-model="form.phonenumber"
                            placeholder="Bijvoorbeeld: 0612345678"
                            required
                        />
                        <InputError
                            :message="form.errors.phonenumber"
                            class="mt-2"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <InputLabel for="street" value="Straat" />
                            <TextInput
                                id="street"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="form.street"
                                placeholder="Straatnaam"
                            />
                            <InputError
                                :message="form.errors.street"
                                class="mt-2"
                            />
                        </div>
                        <div>
                            <InputLabel for="number" value="Huisnummer" />
                            <TextInput
                                id="number"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="form.number"
                                placeholder="Nr."
                            />
                            <InputError
                                :message="form.errors.number"
                                class="mt-2"
                            />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="city" value="Plaats" />
                        <TextInput
                            id="city"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.city"
                            placeholder="Plaatsnaam"
                        />
                        <InputError :message="form.errors.city" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end space-x-4">
                        <Link :href="route('dashboard')" class="site-link">
                            Annuleren
                        </Link>
                        <PrimaryButton :disabled="form.processing">
                            Verzenden
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
