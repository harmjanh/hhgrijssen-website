<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps<{
    pages: Array<{ id: number; title: string; slug: string }>;
}>();

const page = usePage<PageProps>();

const form = useForm({
    name: '',
    email: '',
    phone_number: '',
    website: '', // Honeypot: blijft leeg; bots vullen dit vaak in
});

const submit = () => {
    form.post(route('church-administration-contact.store'), {
        preserveScroll: false,
        onSuccess: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <Head title="Kerkelijke Administratie Contact" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Kerkelijke administratie"
            intro="Laat hier uw gegevens achter voor de kerkelijke administratie. We nemen zo spoedig mogelijk contact met u op." />

        <div class="site-container flex flex-wrap gap-x-24 gap-y-14 pb-20 pt-12 lg:pb-24 lg:pt-[72px]">
            <div class="min-w-0 flex-[1.7_1_min(480px,100%)]">
                <div v-if="page.props.flash?.error" role="alert"
                    class="mb-8 rounded-md border border-red-700 p-5 text-lg text-red-700">
                    {{ page.props.flash.error }}
                </div>

                <div v-if="page.props.flash?.success" role="status" class="rounded-md bg-primary-100 p-7">
                    <h2 class="mb-1 text-[26px] font-semibold leading-tight text-primary-600">Bedankt!</h2>
                    <p class="text-lg">{{ page.props.flash?.success }}</p>
                </div>

                <form v-show="!page.props.flash?.success" @submit.prevent="submit" class="space-y-6">
                    <!-- Honeypot: verborgen voor bezoekers, zichtbaar voor bots -->
                    <div class="absolute left-[-9999px] top-0 opacity-0 pointer-events-none" aria-hidden="true">
                        <label for="website">Website</label>
                        <input id="website" type="text" name="website" v-model="form.website" tabindex="-1" autocomplete="off" />
                    </div>

                    <div>
                        <InputLabel for="name" value="Naam *" />
                        <TextInput 
                            id="name" 
                            type="text" 
                            class="mt-1 block w-full" 
                            v-model="form.name"
                            required 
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
                        <InputLabel for="phone_number" value="06-nummer *" />
                        <TextInput 
                            id="phone_number" 
                            type="tel" 
                            class="mt-1 block w-full"
                            v-model="form.phone_number" 
                            placeholder="Bijvoorbeeld: 0612345678"
                            required 
                        />
                        <InputError :message="form.errors.phone_number" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-start">
                        <PrimaryButton :disabled="form.processing">
                            Verzenden
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
