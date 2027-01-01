<script setup>
import { Head, router } from '@inertiajs/vue3';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';
import AudioPlayer from '@/Components/AudioPlayer.vue';
import Toast from '@/Components/Toast.vue';
import { ref, computed, onBeforeUnmount } from 'vue';
import { ChevronDownIcon } from '@heroicons/vue/24/outline';
import axios from 'axios';

const props = defineProps({
    page: {
        type: Object,
        required: true
    },
    pages: {
        type: Array,
        default: () => [],
    },
    services: {
        type: Array,
        default: () => [],
    },
    pastors: {
        type: Array,
        default: () => [],
    },
    availableYears: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            pastor: null,
            date: null,
            year: null,
        }),
    },
});

const selectedPastor = ref(props.filters.pastor || '');
const selectedDate = ref(props.filters.date || '');
const selectedYear = ref(props.filters.year || '');
const searchTerm = ref(props.filters.search || '');
const requestingServiceId = ref(null);
// Bij een zoekopdracht staat de liturgie van de resultaten meteen open
const openServiceIds = ref(props.filters.search ? props.services.map((service) => service.id) : []);
const toast = ref(null);
const playingService = ref(null);

const applyFilters = () => {
    const params = {};

    if (selectedYear.value) {
        params.year = selectedYear.value;
    }

    if (selectedPastor.value) {
        params.pastor = selectedPastor.value;
    }

    if (selectedDate.value) {
        params.date = selectedDate.value;
    }

    if (searchTerm.value.trim()) {
        params.zoek = searchTerm.value.trim();
    }

    router.get(window.location.pathname, params, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            selectedYear.value = props.filters.year || '';
            openServiceIds.value = props.filters.search ? props.services.map((service) => service.id) : [];
        },
    });
};

// Zoek in alle jaren; daarna kan de bezoeker alsnog een jaar kiezen
const searchLiturgy = () => {
    selectedYear.value = '';
    applyFilters();
};

const clearFilters = () => {
    selectedPastor.value = '';
    selectedDate.value = '';
    selectedYear.value = '';
    searchTerm.value = '';
    router.get(window.location.pathname, {}, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            selectedYear.value = props.filters.year || '';
            openServiceIds.value = [];
        },
    });
};

const requestAudio = async (service) => {
    requestingServiceId.value = service.id;

    try {
        await axios.post(`/audio/${service.id}/opvragen`);

        toast.value = {
            type: 'success',
            title: 'De audio wordt opgehaald',
            message: `Dit duurt enkele minuten. Daarna kunt u de dienst van ${service.date} om ${service.time} hier beluisteren.`,
        };
        router.reload({ only: ['services'] });
    } catch (error) {
        console.error('Audio request error:', error);
        toast.value = {
            type: 'error',
            title: 'De audio kan nu niet worden opgehaald',
            message: error.response?.status === 429
                ? 'Er zijn net te veel aanvragen gedaan. Probeer het over een kwartier opnieuw.'
                : 'Er ging iets mis. Probeer het later opnieuw.',
        };
    } finally {
        requestingServiceId.value = null;
    }
};

// Ververs de lijst zolang er audio wordt opgehaald, zodat 'Luisteren' vanzelf verschijnt
const refreshTimer = setInterval(() => {
    if (!document.hidden && props.services.some((service) => service.youtube_video?.is_downloading)) {
        router.reload({ only: ['services'] });
    }
}, 15000);

onBeforeUnmount(() => clearInterval(refreshTimer));

const toggleLiturgy = (service) => {
    openServiceIds.value = openServiceIds.value.includes(service.id)
        ? openServiceIds.value.filter((id) => id !== service.id)
        : [...openServiceIds.value, service.id];
};

// Group services by year
const servicesByYear = computed(() => {
    const grouped = {};
    props.services.forEach(service => {
        const year = service.year;
        if (!grouped[year]) {
            grouped[year] = [];
        }
        grouped[year].push(service);
    });

    // Sort years in descending order
    const sortedYears = Object.keys(grouped).sort((a, b) => b - a);
    const result = {};
    sortedYears.forEach(year => {
        result[year] = grouped[year];
    });
    return result;
});
</script>

<template>

    <Head :title="page.title" />

    <NavBar :pages="pages" />

    <main>
        <PageTitle :title="page.title" />

        <div class="site-container pb-20 pt-12 lg:pb-24 lg:pt-16">
        <p class="mb-10 max-w-[720px] border-l-4 border-primary-600 pl-5 text-lg">
            <strong>Let op:</strong>
            Het prekenarchief is nog onder handen. De historische agenda is al wel inzichtelijk. De audiobestanden
            volgen binnenkort.
        </p>

        <!-- Filters Section -->
        <div class="mb-12 rounded-md bg-primary-100 p-6 sm:p-8">
            <h2 class="mb-4 text-[26px] font-semibold leading-tight text-primary-600">Filter diensten</h2>
            <form role="search" class="mb-4 md:mb-6" @submit.prevent="searchLiturgy">
                <label for="liturgy-search" class="mb-2 block text-[17px] font-semibold">
                    Zoeken in de liturgie
                </label>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input id="liturgy-search" v-model="searchTerm" type="search" maxlength="100"
                        placeholder="Bijbelboek, hoofdstuk of thema, bijvoorbeeld Lukas 2" class="field w-full" />
                    <button type="submit" class="btn btn-primary shrink-0">Zoeken</button>
                </div>
            </form>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4 md:gap-6">
                <!-- Year Filter -->
                <div>
                    <label for="year-filter" class="mb-2 block text-[17px] font-semibold">
                        Jaar
                    </label>
                    <select id="year-filter" v-model="selectedYear" @change="applyFilters"
                        class="field w-full">
                        <option value="">Alle jaren</option>
                        <option v-for="year in availableYears" :key="year" :value="year">
                            {{ year }}
                        </option>
                    </select>
                </div>

                <!-- Pastor Filter -->
                <div>
                    <label for="pastor-filter" class="mb-2 block text-[17px] font-semibold">
                        Predikant
                    </label>
                    <select id="pastor-filter" v-model="selectedPastor" @change="applyFilters"
                        class="field w-full">
                        <option value="">Alle predikanten</option>
                        <option v-for="pastor in pastors" :key="pastor" :value="pastor">
                            {{ pastor }}
                        </option>
                    </select>
                </div>

                <!-- Date Filter -->
                <div>
                    <label for="date-filter" class="mb-2 block text-[17px] font-semibold">
                        Datum
                    </label>
                    <input id="date-filter" v-model="selectedDate" type="date" @change="applyFilters"
                        class="field w-full" />
                </div>

                <!-- Clear Filters Button -->
                <div class="flex items-end">
                    <button @click="clearFilters"
                        class="btn btn-outline w-full">
                        Filters wissen
                    </button>
                </div>
            </div>
        </div>

        <!-- Services List -->
        <div v-if="services.length > 0">
            <div v-for="(yearServices, year) in servicesByYear" :key="year"
                class="mb-12">
                <div class="border-b-2 border-primary-600 pb-3">
                    <h2 class="site-heading">{{ year }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead>
                            <tr>
                                <th
                                    class="py-3 pr-6 text-left text-base font-semibold text-gray-500">
                                    Predikant
                                </th>
                                <th
                                    class="py-3 pr-6 text-left text-base font-semibold text-gray-500">
                                    Datum
                                </th>
                                <th
                                    class="py-3 pr-6 text-left text-base font-semibold text-gray-500">
                                    Tijd
                                </th>
                                <th
                                    class="py-3 pr-6 text-left text-base font-semibold text-gray-500">
                                    Acties
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-300">
                            <template v-for="service in yearServices" :key="service.id">
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap py-3.5 pr-6 text-lg">
                                    <button v-if="service.liturgy" type="button" @click="toggleLiturgy(service)"
                                        :aria-expanded="openServiceIds.includes(service.id)"
                                        :aria-controls="`liturgie-${service.id}`" title="Liturgie bekijken"
                                        class="inline-flex items-center gap-2 text-left transition-colors hover:text-primary-700">
                                        {{ service.pastor || '-' }}
                                        <ChevronDownIcon class="size-5 shrink-0 text-primary-600 transition-transform"
                                            :class="{ 'rotate-180': openServiceIds.includes(service.id) }" aria-hidden="true" />
                                    </button>
                                    <template v-else>{{ service.pastor || '-' }}</template>
                                </td>
                                <td class="whitespace-nowrap py-3.5 pr-6 text-lg">
                                    {{ service.date }}
                                </td>
                                <td class="whitespace-nowrap py-3.5 pr-6 text-lg">
                                    {{ service.time }}
                                </td>
                                <td class="whitespace-nowrap py-3.5 pr-6 text-lg">
                                    <div class="flex items-center gap-2">
                                        <!-- Audio link (for all users if audio exists) -->
                                        <button type="button" v-if="service.youtube_video && service.youtube_video.has_audio"
                                            @click="playingService = service"
                                            class="inline-flex items-center gap-1.5 text-base font-semibold text-primary-600 underline-offset-4 transition-colors hover:text-primary-800 hover:underline"
                                            :aria-label="`Luisteren naar de dienst van ${service.date} om ${service.time}`">
                                            <svg class="size-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path
                                                    d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" />
                                            </svg>
                                            Luisteren
                                        </button>
                                        <span v-else-if="service.youtube_video?.is_downloading"
                                            class="text-base text-gray-500">Audio wordt opgehaald…</span>
                                        <button type="button" v-else-if="service.can_request_audio"
                                            @click="requestAudio(service)" :disabled="requestingServiceId === service.id"
                                            class="text-base text-gray-600 underline underline-offset-4 transition-colors hover:text-primary-700 disabled:cursor-wait disabled:opacity-50"
                                            :aria-label="`Audio opvragen van de dienst van ${service.date} om ${service.time}`">
                                            Audio opvragen
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="service.liturgy && openServiceIds.includes(service.id)" :id="`liturgie-${service.id}`">
                                <td colspan="4" class="bg-primary-100 px-6 py-5">
                                    <h3 class="mb-2 text-[22px] font-semibold text-primary-600">Liturgie</h3>
                                    <div class="prose liturgy max-w-none text-[19px]/relaxed" v-html="service.liturgy"></div>
                                </td>
                            </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- No Services Message -->
        <div v-else class="border-t-2 border-primary-600 pt-6">
            <p class="text-lg">Geen diensten gevonden met de geselecteerde filters.</p>
            <p v-if="filters.search" class="mt-2 text-lg text-gray-600">
                Niet bij elke dienst is een liturgie ingevuld. Die diensten kunt u wel op datum of predikant vinden.
            </p>
        </div>

        <!-- Page Content -->
        <div v-if="page.content" class="mt-12">
            <div class="prose max-w-[720px] text-[19px]/relaxed" v-html="page.content"></div>
        </div>
    </div>
    </main>

    <PageFooter :pages="pages" />

    <AudioPlayer :service="playingService" @close="playingService = null" />

    <Toast :toast="toast" @close="toast = null" />
</template>
