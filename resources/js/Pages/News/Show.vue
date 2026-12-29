<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import NavBar from "@/Components/NavBar.vue";
import PageFooter from "@/Components/PageFooter.vue";
import PageTitle from "@/Components/PageTitle.vue";
import NewsCard from "@/Components/NewsCard.vue";
import type { NewsSummary } from '@/types/news';
import { formatNewsDate } from '@/lib/dates';
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import TextArea from "@/Components/TextArea.vue";

const props = defineProps<{
    pages: { id: number; title: string; slug: string }[];
    newsItem: {
        id: number;
        slug: string;
        title: string;
        content: string;
        description: string;
        image: string;
        created_at: string;
        updated_at: string;
        visible_from: string;
        visible_until: string;
        contact_form_enabled: boolean;
    };
    moreNews: NewsSummary[];
}>();

const page = usePage<PageProps>();

const form = useForm({
    name: '',
    email: '',
    phone: '',
    remarks: '',
    website: '', // honeypot
});

const submit = () => {
    form.post(route('news.contact.store', props.newsItem.slug), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>

    <Head :title="newsItem.title" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle :title="newsItem.title">
            <time :datetime="newsItem.updated_at" class="text-lg text-gray-500">
                {{ formatNewsDate(newsItem.updated_at) }}
            </time>
        </PageTitle>

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
            <!-- Niet bijgesneden: op posters staan vaak gegevens of een QR-code -->
            <img v-if="newsItem.image" :src="'/storage/' + newsItem.image" alt=""
                class="mb-10 h-auto max-h-[640px] w-auto max-w-full" />
            <div class="max-w-[720px]">
        <div class="prose max-w-none text-[19px]/relaxed" v-html="newsItem.content"></div>

        <!-- Contactformulier -->
        <div v-if="newsItem.contact_form_enabled" class="mt-14 border-t-2 border-primary-600 pt-6">
            <h2 class="mb-2 text-[30px] font-semibold leading-tight text-primary-600">Neem contact op</h2>
            <p class="mb-6 text-lg">Heeft u een vraag of opmerking over dit bericht? Vul het formulier in en wij nemen contact met u op.</p>

            <div v-if="page.props.flash?.success" class="mb-6 rounded-lg bg-green-50 border border-green-200 p-5 flex gap-3">
                <svg class="h-5 w-5 text-green-400 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                </svg>
                <p class="text-sm text-green-700">{{ page.props.flash.success }}</p>
            </div>

            <form v-show="!page.props.flash?.success" @submit.prevent="submit" class="space-y-5">
                <!-- Honeypot -->
                <div class="absolute left-[-9999px] top-0 opacity-0 pointer-events-none" aria-hidden="true">
                    <label for="cf_website">Website</label>
                    <input id="cf_website" type="text" name="website" v-model="form.website" tabindex="-1" autocomplete="off" />
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <InputLabel for="cf_name" value="Naam *" />
                        <TextInput id="cf_name" type="text" class="mt-1 block w-full" v-model="form.name" required />
                        <InputError :message="form.errors.name" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="cf_email" value="E-mailadres *" />
                        <TextInput id="cf_email" type="email" class="mt-1 block w-full" v-model="form.email" required />
                        <InputError :message="form.errors.email" class="mt-2" />
                    </div>
                </div>

                <div>
                    <InputLabel for="cf_phone" value="Telefoonnummer" />
                    <TextInput id="cf_phone" type="tel" class="mt-1 block w-full" v-model="form.phone" />
                    <InputError :message="form.errors.phone" class="mt-2" />
                </div>

                <div>
                    <InputLabel for="cf_remarks" value="Opmerkingen *" />
                    <TextArea id="cf_remarks" class="mt-1 block w-full" v-model="form.remarks" :rows="5" required />
                    <InputError :message="form.errors.remarks" class="mt-2" />
                </div>

                <div class="flex justify-end">
                    <PrimaryButton :disabled="form.processing">
                        Versturen
                    </PrimaryButton>
                </div>
            </form>
        </div>

            </div>
        </div>

        <section class="bg-primary-100">
            <div class="site-container py-16 lg:py-20">
                <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-3">
                    <h2 v-if="moreNews.length" class="site-heading">Meer berichten</h2>
                    <Link :href="route('news.index')" class="site-link text-lg">Alle berichten</Link>
                </div>
                <div v-if="moreNews.length" class="mt-8 grid gap-5 lg:grid-cols-2">
                    <NewsCard v-for="item in moreNews" :key="item.id" :news="item" class="bg-white" />
                </div>
            </div>
        </section>
    </main>

    <PageFooter :pages="pages" />
</template>
