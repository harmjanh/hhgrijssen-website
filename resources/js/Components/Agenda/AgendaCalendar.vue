<template>
    <div class="flex flex-col gap-7">
        <div class="flex flex-wrap items-center justify-between gap-5">
            <div class="flex items-center gap-3">
                <button type="button" aria-label="Vorige maand" class="flex size-12 shrink-0 items-center justify-center rounded-md border-[1.5px] border-primary-600 bg-white text-primary-600 hover:bg-primary-100" @click="previousMonth">
                    <ChevronLeftIcon class="size-6" aria-hidden="true" />
                </button>
                <button type="button" aria-label="Volgende maand" class="flex size-12 shrink-0 items-center justify-center rounded-md border-[1.5px] border-primary-600 bg-white text-primary-600 hover:bg-primary-100" @click="nextMonth">
                    <ChevronRightIcon class="size-6" aria-hidden="true" />
                </button>
                <h2 class="ml-2 text-[26px] font-semibold leading-tight text-primary-600 sm:text-[34px]" aria-live="polite">
                    {{ currentMonthName }} {{ currentYear }}
                </h2>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <select v-model="selectedMonth" aria-label="Maand" class="field min-h-12 py-2 text-[17px]!"
                    @change="goToSelectedDate">
                    <option v-for="month in months" :key="month.value" :value="month.value">{{ month.label }}</option>
                </select>
                <select v-model="selectedYear" aria-label="Jaar" class="field min-h-12 py-2 text-[17px]!"
                    @change="goToSelectedDate">
                    <option v-for="year in years" :key="year" :value="year">{{ year }}</option>
                </select>
                <button type="button" class="min-h-12 rounded-md border-[1.5px] border-primary-600 px-3 text-[17px] sm:px-5 font-semibold bg-white text-primary-600 hover:bg-primary-100"
                    @click="goToCurrentMonth">
                    Huidige maand
                </button>
                <button v-for="view in views" :key="view.value" type="button" :aria-pressed="viewMode === view.value"
                    class="min-h-12 rounded-md border-[1.5px] border-primary-600 px-3 text-[17px] sm:px-5 font-semibold"
                    :class="viewMode === view.value ? 'bg-primary-600 text-white' : 'bg-white text-primary-600 hover:bg-primary-100'"
                    @click="setView(view.value)">
                    {{ view.label }}
                </button>
            </div>
        </div>

        <!-- Maand -->
        <div v-if="viewMode === 'month'" class="relative overflow-x-auto" tabindex="0" role="region"
            :aria-label="`Maandoverzicht ${currentMonthName} ${currentYear}`">
            <div class="grid min-w-[1120px] grid-cols-7 gap-px border border-gray-300 bg-gray-300">
                <div v-for="day in weekDays" :key="day" class="bg-white px-2.5 py-3 text-base font-semibold">
                    {{ day }}
                </div>
                <div v-for="(day, index) in calendarDays" :key="index"
                    class="flex min-h-[118px] min-w-0 flex-col gap-1.5 p-2.5"
                    :class="day.isCurrentMonth ? 'bg-white' : 'bg-gray-50'">
                    <span class="text-[17px] font-semibold" :class="[
                        day.isCurrentMonth ? 'text-primary-600' : 'text-gray-500',
                        day.isToday ? 'flex size-8 items-center justify-center rounded-full border-2 border-primary-600' : ''
                    ]">
                        {{ day.date }}
                        <span v-if="day.isToday" class="sr-only">(vandaag)</span>
                    </span>
                    <div v-for="item in day.agendaItems" :key="item.id"
                        class="wrap-break-word rounded px-2 py-1.5 text-[15px]/snug [hyphens:auto]" :class="itemClass(item)">
                        <strong v-if="!isAllDay(item)">{{ formatTime(item.start_date) }}</strong>
                        {{ capitalizeFirst(shortTitle(item)) }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Tijdlijn -->
        <div v-else class="flex flex-col">
            <p v-if="timelineDays.length === 0" class="border-t-2 border-primary-600 pt-5 text-lg">
                Geen activiteiten in deze maand.
            </p>
            <section v-for="day in timelineDays" :key="day.date"
                class="flex flex-col gap-x-12 gap-y-3 border-t-2 border-primary-600 pb-9 pt-5 md:flex-row">
                <h3 class="shrink-0 text-xl font-semibold md:w-64">
                    {{ capitalizeFirst(formatTimelineDate(day.date)) }}
                </h3>
                <div class="flex min-w-0 flex-1 flex-col gap-3">
                    <div v-for="item in day.agendaItems" :key="item.id" class="flex items-baseline gap-5">
                        <span class="w-[72px] shrink-0 text-[26px] font-semibold leading-tight tabular-nums text-primary-600">
                            <template v-if="!isAllDay(item)">{{ formatTime(item.start_date) }}</template>
                            <span v-else class="text-base">Hele dag</span>
                        </span>
                        <div class="min-w-0 text-lg">
                            <p :class="item.is_service ? 'font-semibold' : ''">{{ capitalizeFirst(item.title) }}</p>
                            <p v-if="item.description" class="text-base text-gray-500">{{ item.description }}</p>
                            <p v-if="!isAllDay(item) || item.location" class="text-base text-gray-500">
                                <template v-if="!isAllDay(item)">{{ formatTimeRange(item.start_date, item.end_date)
                                    }}</template><template v-if="!isAllDay(item) && item.location">, </template>{{
                                        item.location }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div v-if="viewMode === 'month'" class="flex flex-wrap gap-x-7 gap-y-2 text-[17px]">
            <span class="flex items-center gap-2.5"><span class="size-[18px] rounded bg-primary-600"
                    aria-hidden="true" />Kerkdienst</span>
            <span class="flex items-center gap-2.5"><span class="size-[18px] rounded bg-primary-200"
                    aria-hidden="true" />Overige activiteiten</span>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import { ChevronLeftIcon, ChevronRightIcon } from '@heroicons/vue/24/outline'

const views = [
    { value: 'month', label: 'Maand' },
    { value: 'timeline', label: 'Tijdlijn' },
]

const currentDate = ref(new Date())
const selectedMonth = ref(new Date().getMonth())
const selectedYear = ref(new Date().getFullYear())
const agendaItems = ref([])
const viewMode = ref('month')

const weekDays = ['Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag', 'Zondag']
const months = [
    { value: 0, label: 'Januari' },
    { value: 1, label: 'Februari' },
    { value: 2, label: 'Maart' },
    { value: 3, label: 'April' },
    { value: 4, label: 'Mei' },
    { value: 5, label: 'Juni' },
    { value: 6, label: 'Juli' },
    { value: 7, label: 'Augustus' },
    { value: 8, label: 'September' },
    { value: 9, label: 'Oktober' },
    { value: 10, label: 'November' },
    { value: 11, label: 'December' }
]

const years = computed(() => {
    const currentYear = new Date().getFullYear()
    return Array.from({ length: 10 }, (_, i) => currentYear - 5 + i)
})

const currentMonthName = computed(() => {
    return months[currentDate.value.getMonth()].label
})

const currentYear = computed(() => {
    return currentDate.value.getFullYear()
})

const timelineDays = computed(() => {
    const year = currentDate.value.getFullYear()
    const month = currentDate.value.getMonth()
    const firstDay = new Date(year, month, 1)
    const lastDay = new Date(year, month + 1, 0)

    const days = []

    // Add all days of the current month
    for (let i = 1; i <= lastDay.getDate(); i++) {
        const date = new Date(year, month, i)
        const items = getAgendaItemsForDate(date)

        // Only include days that have agenda items
        if (items.length > 0) {
            days.push({
                date: date,
                agendaItems: items
            })
        }
    }

    return days
})

const calendarDays = computed(() => {
    const year = currentDate.value.getFullYear()
    const month = currentDate.value.getMonth()
    const firstDay = new Date(year, month, 1)
    const lastDay = new Date(year, month + 1, 0)

    const days = []

    // Add days from previous month
    const firstDayOfWeek = mondayIndex(firstDay)
    for (let i = firstDayOfWeek - 1; i >= 0; i--) {
        const date = new Date(year, month, -i)
        days.push({
            date: date.getDate(),
            isCurrentMonth: false,
            isToday: false,
            agendaItems: getAgendaItemsForDate(date)
        })
    }

    // Add days from current month
    for (let i = 1; i <= lastDay.getDate(); i++) {
        const date = new Date(year, month, i)
        days.push({
            date: i,
            isCurrentMonth: true,
            isToday: isToday(date),
            agendaItems: getAgendaItemsForDate(date)
        })
    }

    // Add days from next month
    const remainingDays = 42 - days.length // 6 rows of 7 days
    for (let i = 1; i <= remainingDays; i++) {
        const date = new Date(year, month + 1, i)
        days.push({
            date: date.getDate(),
            isCurrentMonth: false,
            isToday: false,
            agendaItems: getAgendaItemsForDate(date)
        })
    }

    return days
})

// Plaats van een dag in de week, met maandag als eerste dag
function mondayIndex(date) {
    return (date.getDay() + 6) % 7
}

function isToday(date) {
    const today = new Date()
    return date.getDate() === today.getDate() &&
        date.getMonth() === today.getMonth() &&
        date.getFullYear() === today.getFullYear()
}

function getAgendaItemsForDate(date) {
    return agendaItems.value.filter(item => {
        const itemStartDate = new Date(item.start_date);
        const itemEndDate = new Date(item.end_date);

        // Set all dates to start of day for proper comparison
        const compareDate = new Date(date.getFullYear(), date.getMonth(), date.getDate());
        const startDate = new Date(itemStartDate.getFullYear(), itemStartDate.getMonth(), itemStartDate.getDate());
        const endDate = new Date(itemEndDate.getFullYear(), itemEndDate.getMonth(), itemEndDate.getDate());

        // Check if the date falls within the item's date range
        return compareDate >= startDate && compareDate <= endDate;
    });
}

function formatTime(time) {
    if (!time) return ''
    const date = new Date(time)
    return date.toLocaleTimeString('nl-NL', { hour: '2-digit', minute: '2-digit' }).replace(':', '.')
}

function formatTimeRange(startDate, endDate) {
    const start = new Date(startDate);
    const end = new Date(endDate);

    // If start and end are on the same day, show time range
    if (start.toDateString() === end.toDateString()) {
        return `${start.toLocaleTimeString('nl-NL', { hour: '2-digit', minute: '2-digit' }).replace(':', '.')} - ${end.toLocaleTimeString('nl-NL', { hour: '2-digit', minute: '2-digit' }).replace(':', '.')}`;
    }

    // If different days, show start time
    return start.toLocaleTimeString('nl-NL', { hour: '2-digit', minute: '2-digit' }).replace(':', '.');
}

function formatTimelineDate(date) {
    const options = { weekday: 'long', day: 'numeric', month: 'long' };
    return date.toLocaleDateString('nl-NL', options);
}

function capitalizeFirst(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function setView(mode) {
    viewMode.value = mode;
    // Store the preference in localStorage
    localStorage.setItem('agendaViewMode', mode);
}

// Agendapunten zonder tijd beginnen om middernacht
function isAllDay(item) {
    const start = new Date(item.start_date);
    return start.getHours() === 0 && start.getMinutes() === 0;
}

// In de maandweergave is weinig ruimte: 'Reguliere dienst' voegt daar niets toe
function shortTitle(item) {
    return (item.title ?? '').replace(/\s+-\s+reguliere dienst$/i, '');
}

function itemClass(item) {
    return item.is_service ? 'bg-primary-600 text-white' : 'bg-primary-200 text-gray-900';
}

// Format as YYYY-MM-DD in local time (toISOString() converts to UTC and shifts the day)
function toLocalDateString(date) {
    const y = date.getFullYear()
    const m = String(date.getMonth() + 1).padStart(2, '0')
    const d = String(date.getDate()).padStart(2, '0')
    return `${y}-${m}-${d}`
}

let latestRequest = 0

async function fetchAgendaItems() {
    const request = ++latestRequest
    const year = currentDate.value.getFullYear()
    const month = currentDate.value.getMonth()
    // Fetch the whole visible grid (6 weeks, incl. days of adjacent months)
    const firstDayOfWeek = mondayIndex(new Date(year, month, 1))
    const gridStart = new Date(year, month, 1 - firstDayOfWeek)
    const gridEnd = new Date(year, month, 1 - firstDayOfWeek + 41)

    try {
        const response = await axios.get('/api/agenda/items', {
            params: {
                start_date: toLocalDateString(gridStart),
                end_date: toLocalDateString(gridEnd)
            }
        })
        // Bij snel doorklikken kan een ouder antwoord later binnenkomen
        if (request === latestRequest) {
            agendaItems.value = response.data
        }
    } catch (error) {
        console.error('Error fetching agenda items:', error)
    }
}

function previousMonth() {
    currentDate.value = new Date(
        currentDate.value.getFullYear(),
        currentDate.value.getMonth() - 1,
        1
    )
}

function nextMonth() {
    currentDate.value = new Date(
        currentDate.value.getFullYear(),
        currentDate.value.getMonth() + 1,
        1
    )
}

function goToSelectedDate() {
    currentDate.value = new Date(selectedYear.value, selectedMonth.value, 1)
}

function goToCurrentMonth() {
    const now = new Date();
    currentDate.value = new Date(now.getFullYear(), now.getMonth(), 1);
    selectedMonth.value = now.getMonth();
    selectedYear.value = now.getFullYear();
}

// Watch for changes in the current date to fetch new agenda items
watch(currentDate, (date) => {
    selectedMonth.value = date.getMonth()
    selectedYear.value = date.getFullYear()
    fetchAgendaItems()
})

onMounted(() => {
    // Op een telefoon of kleine tablet past de maandweergave niet; daar is de tijdlijn de standaard
    viewMode.value = localStorage.getItem('agendaViewMode')
        || (window.matchMedia('(max-width: 1023px)').matches ? 'timeline' : 'month')

    // Initialize the calendar with current date
    selectedMonth.value = currentDate.value.getMonth()
    selectedYear.value = currentDate.value.getFullYear()
    fetchAgendaItems()
})
</script>
