<script setup>
import { Head } from '@inertiajs/vue3';
import { DocumentArrowDownIcon } from '@heroicons/vue/24/outline';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';
import { formatServiceDate, formatServiceTime, serviceOccasion } from '@/lib/dates';

const props = defineProps({
    page: {
        type: Object,
        required: true
    },
    pages: {
        type: Array,
        default: () => [],
    },
    upcomingServices: {
        type: Array,
        default: () => [],
    }
});

// Een leeggemaakt tekstveld uit het beheer bevat nog lege opmaak, zoals '<p></p>'
const hasContent = (html) => /<img\b/i.test(html ?? '') || (html ?? '').replace(/<[^>]*>|&nbsp;|\s/g, '') !== '';

const hasQuestions = (service) => hasContent(service.vragen);

// Alleen de vragen worden afgedrukt; zonder vragen is er geen afdrukknop
const printService = (service) => {
    const pastor = service.pastor && service.pastor !== service.title
        ? ` &mdash; ${service.pastor}`
        : '';

    const html = `<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <title>${service.title}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Georgia, serif; font-size: 9.5pt; line-height: 1.6; color: #111; padding: 12mm 14mm; }
        .header { border-bottom: 1px solid #555; padding-bottom: 3mm; margin-bottom: 6mm; }
        .header h1 { font-size: 14pt; font-weight: bold; margin-bottom: 1mm; }
        .header p { font-size: 9pt; color: #444; }
        h2 { font-size: 10pt; font-weight: bold; margin: 2mm 0 2mm; }
        h3 { font-size: 10pt; font-weight: bold; margin: 2mm 0 1mm; }
        p { margin-bottom: 1.5mm; }
        ul, ol { padding-left: 5mm; margin-bottom: 1.5mm; }
        li { margin-bottom: 1mm; padding-bottom: 21mm; list-style-position: outside; }
        strong { font-weight: bold; }
        em { font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <h1>${service.title}</h1>
        <p>${service.start_date} om ${service.start_time}${pastor}</p>
    </div>
    <h2>Vragen bij de dienst</h2>${service.vragen}
</body>
</html>`;

    const win = window.open('', '_blank', 'width=900,height=700');
    win.document.write(html);
    win.document.close();
    win.document.querySelectorAll('p').forEach(p => {
        if (p.textContent.trim().toLowerCase().includes('overige vragen')) {
            p.style.pageBreakBefore = 'always';
            p.style.paddingTop = '10mm';
        }
    });
    win.focus();
    win.print();
    win.close();
};

// Check if service is still active (not ended yet)
const isServiceActive = (service) => {
    if (!service.end_date) {
        return false;
    }
    const now = Math.floor(Date.now() / 1000); // Current time in seconds
    return service.end_date > now;
};
</script>

<template>
    <Head :title="page.title" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle :title="page.title"
            intro="Kijk of luister mee met de diensten in de Westerkerk, elke zondag om 10.00 en 18.30 uur." />

        <div class="site-container flex flex-col gap-20 pb-20 pt-14 lg:pb-24 lg:pt-[72px]">
            <section aria-label="Kijken en luisteren" class="flex flex-col gap-7">
                <div class="grid gap-6 md:grid-cols-2">
                    <div class="flex flex-col items-start gap-2.5 rounded-md bg-primary-600 p-7 text-white sm:p-9">
                        <h2 class="text-[30px] font-semibold leading-tight">Kijken via YouTube</h2>
                        <p class="mb-3.5 text-lg">Bekijk de dienst live via YouTube.</p>
                        <a href="https://www.youtube.com/@hhg_rijssen" target="_blank" rel="noopener"
                            class="btn btn-white mt-auto">Bekijk live</a>
                    </div>
                    <div class="flex flex-col items-start gap-2.5 rounded-md bg-primary-100 p-7 sm:p-9">
                        <h2 class="text-[30px] font-semibold leading-tight">Luisteren via Kerkomroep</h2>
                        <p class="mb-3.5 text-lg">Luister naar de audiostream via Kerkomroep.</p>
                        <a href="https://www.kerkomroep.nl/kerken/21598" target="_blank" rel="noopener"
                            class="btn btn-primary mt-auto">Luister live</a>
                    </div>
                </div>
                <div class="grid gap-6 text-lg md:grid-cols-2">
                    <div class="md:pr-9">
                        <h3 class="text-xl font-semibold text-primary-600">Kerkomroep-app</h3>
                        <p class="mt-1">
                            Te downloaden in de
                            <a href="https://apps.apple.com/nl/app/kerkomroep/id541059718" target="_blank"
                                rel="noopener" class="text-primary-600 underline underline-offset-4">App Store</a>
                            of
                            <a href="https://play.google.com/store/apps/details?id=corp.csnet.nl.kerkomroep&hl=nl"
                                target="_blank" rel="noopener"
                                class="text-primary-600 underline underline-offset-4">Google Play</a>.
                        </p>
                    </div>
                    <div>
                        <h3 class="text-xl font-semibold text-primary-600">Kerkradio en scanner</h3>
                        <p class="mt-1">Frequentie 148,2625 MHz, alleen te ontvangen in de omgeving van Rijssen.</p>
                    </div>
                </div>
            </section>

            <section v-if="upcomingServices.length > 0" id="liturgie" class="flex scroll-mt-6 flex-col gap-8">
                <h2 class="site-heading">Komende diensten</h2>
                <div class="flex flex-col gap-10">
                    <article v-for="service in upcomingServices" :key="service.id"
                        class="grid gap-x-12 gap-y-6 border-t-2 border-primary-600 pt-5 md:grid-cols-2 lg:grid-cols-[270px_minmax(0,3fr)_minmax(0,2fr)]">
                        <div class="flex min-w-0 flex-col items-start gap-4 md:col-span-2 lg:col-span-1">
                            <div>
                                <p class="text-lg">{{ formatServiceDate(service.start_date) }}</p>
                                <h3 class="flex flex-wrap items-baseline gap-x-5">
                                    <span class="text-[38px] font-semibold leading-snug tabular-nums text-primary-600">{{
                                        formatServiceTime(service.start_time) }}</span>
                                    <span class="text-[19px]">{{ service.pastor || service.title }}</span>
                                </h3>
                                <p v-if="serviceOccasion(service.title, service.pastor)" class="text-lg text-gray-500">
                                    {{ serviceOccasion(service.title, service.pastor) }}
                                </p>
                            </div>
                            <a v-if="service.youtube_url && isServiceActive(service)" :href="service.youtube_url"
                                target="_blank" rel="noopener" class="btn btn-primary">
                                Bekijk live
                            </a>
                            <button v-if="service.liturgy && hasQuestions(service)" type="button" class="btn btn-outline btn-sm"
                                @click="printService(service)">
                                Afdrukken
                            </button>
                            <div v-if="service.files && service.files.length" class="flex flex-col items-start gap-2">
                                <a v-for="file in service.files" :key="file.id" :href="'/storage/' + file.file_path"
                                    target="_blank" rel="noopener noreferrer"
                                    class="site-link inline-flex items-center gap-2 text-lg">
                                    <DocumentArrowDownIcon class="size-5 shrink-0" aria-hidden="true" />
                                    {{ file.name }}
                                </a>
                            </div>
                        </div>

                        <template v-if="service.outline">
                            <div v-if="service.outline.sermon" class="min-w-0 wrap-break-word text-[19px]/normal">
                                <h4 class="mb-1.5 text-lg text-gray-500">Preek</h4>
                                <p class="text-[26px] font-semibold leading-tight text-primary-600">
                                    {{ service.outline.sermon.title }}
                                </p>
                                <p v-for="(line, index) in service.outline.sermon.lines" :key="index" class="mt-1.5">
                                    {{ line }}
                                </p>
                                <ol v-if="service.outline.sermon.points.length" class="mt-3.5 ml-6">
                                    <li v-for="(point, index) in service.outline.sermon.points" :key="index"
                                        class="mb-0 pl-1 leading-normal">
                                        {{ point }}
                                    </li>
                                </ol>
                            </div>
                            <div v-if="service.outline.order.length" class="min-w-0 wrap-break-word text-[19px]/normal">
                                <h4 class="mb-1.5 text-lg text-gray-500">Liturgie</h4>
                                <ul class="m-0 list-none">
                                    <li v-for="(line, index) in service.outline.order" :key="index"
                                        class="mb-0 leading-normal" :class="{ 'font-semibold': line.reading }">
                                        <template v-for="(part, partIndex) in line.parts" :key="partIndex"><a
                                            v-if="part.url" :href="part.url" target="_blank" rel="noopener"
                                            class="site-link">{{ part.text }}</a><template v-else>{{ part.text }}</template></template>
                                    </li>
                                </ul>
                            </div>
                        </template>
                        <!-- Liturgie met bijzondere opmaak tonen we zoals die is ingevoerd -->
                        <div v-else-if="hasContent(service.liturgy)" class="min-w-0 md:col-span-2">
                            <h4 class="mb-1.5 text-lg text-gray-500">Liturgie</h4>
                            <div class="prose liturgy max-w-none text-[19px]/relaxed" v-html="service.liturgy"></div>
                        </div>
                        <p v-else class="text-lg text-gray-500 md:col-span-2 lg:pt-1">Nog geen liturgie beschikbaar</p>

                        <div v-if="service.liturgy && hasQuestions(service)"
                            class="min-w-0 md:col-span-2 lg:col-start-2">
                            <h4 class="mb-2 text-[22px] font-semibold text-primary-600">Vragen bij de dienst</h4>
                            <div class="prose max-w-none text-[19px]/relaxed" v-html="service.vragen"></div>
                        </div>
                    </article>
                </div>
            </section>

            <section class="flex flex-wrap gap-x-12 gap-y-5 border-t-2 border-primary-600 pt-5">
                <h2 class="site-heading flex-[0_1_400px]">Collecten</h2>
                <div class="min-w-0 flex-[1_1_min(520px,100%)]">
                    <div class="prose max-w-[720px] text-[19px]/relaxed">
                        <p>Er zijn 3 opties om uw collecten op afstand te kunnen geven.</p>
                        <ol>
                            <li>
                                <a href="https://link.socie.nl/r/sci/c/553EM4YZ4T" target="_blank" rel="noopener">Via het
                                    online collecteformulier.</a>
                            </li>
                            <li>Via de Scipio-app, waarvoor gemeenteleden een uitnodiging hebben ontvangen.</li>
                            <li>
                                Zelf overmaken op het bankrekeningnummer van de kerkvoogdij: NL86 RABO 0347 3572 53
                                t.n.v. Hersteld Hervormde Gemeente Rijssen o.v.v. collecten.<br />
                                Indien niet gespecificeerd, wordt dit ontvangen bedrag verdeeld tussen de kerkvoogdij en
                                diaconie volgens de verdeling zoals deze in de loop van de tijd als een gemiddelde is
                                waargenomen.
                            </li>
                        </ol>
                        <p>Alvast hartelijk dank voor uw steun aan onze gemeente!</p>
                    </div>
                    <a href="https://link.socie.nl/r/sci/c/553EM4YZ4T" target="_blank" rel="noopener"
                        class="btn btn-primary mt-3">
                        Naar het collecteformulier via Scipio
                    </a>
                </div>
            </section>
        </div>

        <section class="bg-primary-100">
            <div class="site-container flex flex-wrap items-center justify-between gap-6 py-14">
                <div class="flex-[1_1_min(380px,100%)]">
                    <h2 class="text-[30px] font-semibold leading-tight text-primary-600">Een dienst gemist?</h2>
                    <p class="mt-1.5 text-[19px]">In het prekenarchief kunt u eerdere diensten terugluisteren.</p>
                </div>
                <a href="/prekenarchief" class="btn btn-primary">Naar het prekenarchief</a>
            </div>
        </section>
    </main>

    <PageFooter :pages="pages" />
</template>
