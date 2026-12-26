<script setup>
import { DocumentArrowDownIcon } from '@heroicons/vue/24/outline';

defineProps({
    files: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <div v-if="files.length" class="mt-12 border-t-2 border-primary-600 pt-5">
        <h2 class="mb-4 text-2xl font-semibold text-primary-600">Documenten</h2>
        <ul class="space-y-3 !ml-0 !list-none">
            <li v-for="file in files" :key="file.id">
                <a
                    :href="'/storage/' + file.file_path"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 text-lg font-semibold text-primary-600 underline underline-offset-4 hover:text-primary-700"
                >
                    <DocumentArrowDownIcon class="size-5 shrink-0" />
                    {{ file.name }}
                </a>
            </li>
        </ul>
    </div>
</template>
