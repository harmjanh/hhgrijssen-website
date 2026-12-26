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
import TextArea from '@/Components/TextArea.vue';

defineProps<{
    pages: Array<{ id: number; title: string; slug: string }>;
}>();

const page = usePage<PageProps>();

const recipients = ['Dominee', 'Koster', 'Kerkenraad', 'Kerkvoogdij', 'Webmaster', 'Overige'];

const form = useForm({
    name: '',
    email: '',
    recipient: '',
    subject: '',
    message: '',
    website: '', // Honeypot: blijft leeg; bots vullen dit vaak in
});

const submit = () => {
    form.post(route('contact.store'), {
        preserveScroll: false,
        onSuccess: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <Head title="Contact" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle title="Contact"
            intro="Heeft u een vraag of opmerking? Neem gerust contact met ons op via onderstaand formulier." />

        <div class="site-container flex flex-wrap gap-x-24 gap-y-14 pb-20 pt-12 lg:pb-24 lg:pt-[72px]">
            <div class="min-w-0 flex-[1.7_1_min(480px,100%)]">
                <div v-if="page.props.flash?.error" role="alert"
                    class="mb-8 rounded-md border border-red-700 p-5 text-lg text-red-700">
                    {{ page.props.flash.error }}
                </div>

                <div v-if="page.props.flash?.success" role="status" class="rounded-md bg-primary-100 p-7">
                    <h2 class="mb-1 text-[26px] font-semibold leading-tight text-primary-600">Bedankt voor uw bericht!</h2>
                    <p class="text-lg">{{ page.props.flash?.success }}</p>
                </div>

                <form v-show="!page.props.flash?.success" @submit.prevent="submit" class="space-y-6">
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

                    <!-- Honeypot: verborgen voor bezoekers, zichtbaar voor bots -->
                    <div class="absolute -left-[9999px] top-0 opacity-0 pointer-events-none" aria-hidden="true">
                        <label for="website">Website</label>
                        <input id="website" type="text" name="website" v-model="form.website" tabindex="-1" autocomplete="off" />
                    </div>

                    <div>
                        <InputLabel for="recipient" value="Ik heb een vraag voor *" />
                        <select
                            id="recipient"
                            v-model="form.recipient"
                            required
                            class="field mt-1 block w-full"
                        >
                            <option value="" disabled>Kies een ontvanger</option>
                            <option v-for="r in recipients" :key="r" :value="r">{{ r }}</option>
                        </select>
                        <InputError :message="form.errors.recipient" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="subject" value="Onderwerp *" />
                        <TextInput 
                            id="subject" 
                            type="text" 
                            class="mt-1 block w-full"
                            v-model="form.subject" 
                            required 
                        />
                        <InputError :message="form.errors.subject" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="message" value="Bericht *" />
                        <TextArea 
                            id="message" 
                            class="mt-1 block w-full"
                            v-model="form.message"
                            :rows="6"
                            required 
                        />
                        <InputError :message="form.errors.message" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-start">
                        <PrimaryButton :disabled="form.processing">
                            Verzenden
                        </PrimaryButton>
                    </div>
                </form>
            </div>

            <div class="flex min-w-0 flex-[1_1_min(300px,100%)] flex-col gap-8 text-[19px]/relaxed">
                <div class="border-t-2 border-primary-600 pt-4">
                    <h2 class="mb-1.5 text-[23px] font-semibold text-primary-600">Westerkerk</h2>
                    <address class="not-italic">Haarstraat 95<br>7462 AL Rijssen</address>
                    <a href="/dienst-bijwonen#parkeren" class="text-primary-600 underline underline-offset-4">Parkeren
                        rondom de kerk</a>
                </div>
                <div class="border-t-2 border-primary-600 pt-4">
                    <h2 class="mb-1.5 text-[23px] font-semibold text-primary-600">Kerkvoogdij</h2>
                    <a href="tel:+31643116776" class="text-primary-600 underline underline-offset-4">+31 6 43 11 67
                        76</a><br>
                    <a href="mailto:kerkvoogdij@hhgrijssen.nl"
                        class="text-primary-600 underline underline-offset-4">kerkvoogdij@hhgrijssen.nl</a>
                </div>
                <div class="border-t-2 border-primary-600 pt-4">
                    <h2 class="mb-1.5 text-[23px] font-semibold text-primary-600">Website</h2>
                    <a href="mailto:webmaster@hhgrijssen.nl"
                        class="text-primary-600 underline underline-offset-4">webmaster@hhgrijssen.nl</a>
                </div>
            </div>
        </div>
    </main>

    <PageFooter :pages="pages" />
</template>
