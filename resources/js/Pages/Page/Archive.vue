<script setup>
import { Head, router } from '@inertiajs/vue3';
import NavBar from '@/Components/NavBar.vue';
import PageFooter from '@/Components/PageFooter.vue';
import PageTitle from '@/Components/PageTitle.vue';
import Toast from '@/Components/Toast.vue';
import { ref, computed } from 'vue';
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
    isAdmin: {
        type: Boolean,
        default: false,
    },
});

const selectedPastor = ref(props.filters.pastor || '');
const selectedDate = ref(props.filters.date || '');
const selectedYear = ref(props.filters.year || '');
const downloadingServiceId = ref(null);
const toast = ref(null);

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

    router.get(window.location.pathname, params, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    selectedPastor.value = '';
    selectedDate.value = '';
    selectedYear.value = '';
    router.get(window.location.pathname, {}, {
        preserveState: true,
        preserveScroll: true,
    });
};

const downloadVideo = async (service) => {
    if (!service.youtube_video) {
        return;
    }

    downloadingServiceId.value = service.id;

    try {
        await axios.post(`/services/${service.id}/download-video`);

        toast.value = {
            type: 'success',
            title: 'Download gestart',
            message: `De audio van ${service.date} om ${service.time} komt binnenkort in het archief.`,
        };

        // Reload the page after a short delay to update the status
        setTimeout(() => {
            router.reload({ only: ['services'] });
        }, 2000);
    } catch (error) {
        console.error('Download error:', error);
        toast.value = {
            type: 'error',
            title: 'Download niet gestart',
            message: error.response?.data?.message || 'Er ging iets mis. Probeer het later opnieuw.',
        };
    } finally {
        downloadingServiceId.value = null;
    }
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
                            <tr v-for="service in yearServices" :key="service.id" class="hover:bg-gray-50">
                                <td class="whitespace-nowrap py-3.5 pr-6 text-lg">
                                    {{ service.pastor || '-' }}
                                </td>
                                <td class="whitespace-nowrap py-3.5 pr-6 text-lg">
                                    {{ service.date }}
                                </td>
                                <td class="whitespace-nowrap py-3.5 pr-6 text-lg">
                                    {{ service.time }}
                                </td>
                                <td class="whitespace-nowrap py-3.5 pr-6 text-lg">
                                    <div class="flex items-center gap-2">
                                        <!-- YouTube icon (only for admin users) -->
                                        <a v-if="isAdmin && service.youtube_video" :href="service.youtube_video.url"
                                            target="_blank" rel="noopener noreferrer"
                                            class="text-red-600 hover:text-red-800 transition-colors"
                                            title="Bekijk op YouTube">
                                            <svg class="size-6" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
                                            </svg>
                                        </a>
                                        <!-- Download button (only for admin users) -->
                                        <button
                                            v-if="isAdmin && service.youtube_video && service.youtube_video.download_status !== 'completed'"
                                            @click="downloadVideo(service)"
                                            :disabled="downloadingServiceId === service.id"
                                            class="text-primary-600 hover:text-primary-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                            :title="downloadingServiceId === service.id ? 'Download wordt verwerkt...' : 'Download audio'">
                                            <svg v-if="downloadingServiceId !== service.id" class="size-6"
                                                fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                                            </svg>
                                            <svg v-else class="size-6 animate-spin" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                    stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor"
                                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                                </path>
                                            </svg>
                                        </button>
                                        <!-- Audio icon (for all users if audio exists) -->
                                        <a v-if="service.youtube_video && service.youtube_video.has_audio"
                                            :href="`/audio/${service.id}`"
                                            class="text-primary-600 hover:text-primary-800 transition-colors"
                                            title="Luister naar audio">
                                            <svg class="size-6" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" />
                                            </svg>
                                        </a>
                                        <span v-else class="text-base text-gray-500">
                                            Audio volgt
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- No Services Message -->
        <div v-else class="border-t-2 border-primary-600 pt-6">
            <p class="text-lg">Geen diensten gevonden met de geselecteerde filters.</p>
        </div>

        <!-- Page Content -->
        <div v-if="page.content" class="mt-12">
            <div class="prose max-w-[720px] text-[19px]/relaxed" v-html="page.content"></div>
        </div>
    </div>
    </main>

    <PageFooter :pages="pages" />

    <Toast :toast="toast" @close="toast = null" />
</template>
