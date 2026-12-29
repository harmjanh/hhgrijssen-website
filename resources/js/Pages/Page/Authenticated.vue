<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageFiles from '@/Components/PageFiles.vue';
import PageHeader from '@/Components/PageHeader.vue';

defineProps({
    page: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head :title="page.title" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader :title="page.title" />
        </template>

        <div class="py-6">
            <div>
                <div v-if="page.header_image" class="mb-6">
                    <img
                        :src="'/storage/' + page.header_image"
                        :alt="page.title"
                        class="h-64 w-full rounded-md object-cover"
                    />
                </div>
                <div
                    class="prose max-w-none text-gray-900"
                    v-html="page.content"
                ></div>
                <PageFiles :files="page.files ?? []" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
