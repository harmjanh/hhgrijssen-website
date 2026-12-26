<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';

type GroupOption = {
    value: string;
    time: string;
    age: string;
};

type GroupDay = {
    day: string;
    options: GroupOption[];
};

defineProps<{
    pages: Array<{ id: number; title: string; slug: string }>;
    season: string;
    groups: GroupDay[];
}>();

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    group: '',
    website: '',
});

const submit = () => {
    form.post(route('catechesis-registrations.store'), {
        preserveScroll: true,
    });
};
</script>

<template>

    <Head title="Inschrijven catechisatie" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Inschrijven catechisatie" :intro="`Seizoen ${season}`" />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <div class="max-w-3xl">
                <div class="mb-10 space-y-4 text-lg leading-relaxed">
            <p>
                Schrijf je in voor catechisatie door onderstaand formulier in te vullen.
                Kies de groep die bij je leeftijd past.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-8">
            <div>
                <h2 class="mb-4 text-[26px] font-semibold leading-tight text-primary-600">Gegevens</h2>
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <InputLabel for="first_name" value="Voornaam *" />
                        <TextInput id="first_name" type="text" class="mt-1 block w-full" v-model="form.first_name"
                            autocomplete="given-name" required />
                        <InputError :message="form.errors.first_name" class="mt-2" />
                    </div>
                    <div>
                        <InputLabel for="last_name" value="Achternaam *" />
                        <TextInput id="last_name" type="text" class="mt-1 block w-full" v-model="form.last_name"
                            autocomplete="family-name" required />
                        <InputError :message="form.errors.last_name" class="mt-2" />
                    </div>
                    <div>
                        <InputLabel for="email" value="E-mailadres *" />
                        <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email"
                            autocomplete="email" required />
                        <InputError :message="form.errors.email" class="mt-2" />
                    </div>
                    <div>
                        <InputLabel for="phone" value="Telefoonnummer *" />
                        <TextInput id="phone" type="tel" class="mt-1 block w-full" v-model="form.phone"
                            autocomplete="tel" required />
                        <InputError :message="form.errors.phone" class="mt-2" />
                    </div>
                </div>
            </div>

            <div>
                <h2 class="mb-2 text-[26px] font-semibold leading-tight text-primary-600">Groep *</h2>
                <p class="mb-4 text-base text-gray-500">
                    Kies één groep. Per persoon is één inschrijving nodig.
                </p>

                <div class="space-y-8">
                    <fieldset v-for="dayGroup in groups" :key="dayGroup.day" class="space-y-3">
                        <legend class="text-xl font-semibold">
                            {{ dayGroup.day }}
                        </legend>
                        <label v-for="option in dayGroup.options" :key="option.value"
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition" :class="form.group === option.value
                                ? 'border-primary-600 bg-primary-100 ring-1 ring-primary-600'
                                : 'border-gray-300 bg-white hover:border-gray-400'">
                            <input type="radio" name="group"
                                class="mt-1 size-5 border-gray-400 text-primary-600 focus:ring-primary-600"
                                :value="option.value" v-model="form.group" required />
                            <span>
                                <span class="block text-lg font-semibold">
                                    {{ option.time }}
                                </span>
                                <span class="block text-base text-gray-500">
                                    {{ option.age }}
                                </span>
                            </span>
                        </label>
                    </fieldset>
                </div>
                <InputError :message="form.errors.group" class="mt-3" />
            </div>

            <div class="hidden" aria-hidden="true">
                <InputLabel for="website" value="Website" />
                <TextInput id="website" type="text" v-model="form.website" tabindex="-1" autocomplete="off" />
            </div>

            <div class="flex justify-start">
                <PrimaryButton :disabled="form.processing">
                    Inschrijven
                </PrimaryButton>
            </div>
        </form>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
