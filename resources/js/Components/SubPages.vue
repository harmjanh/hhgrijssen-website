<script setup lang="ts">
import { ArrowRightIcon } from '@heroicons/vue/24/outline';
import { navigationHref, type NavigationItem } from '@/lib/navigation';

defineProps<{
    items: NavigationItem[];
    label: string;
}>();
</script>

<template>
    <nav :aria-label="label">
        <ul
            class="m-0! grid list-none! gap-4 p-0!"
            :class="
                items.length > 4
                    ? 'grid-cols-[repeat(auto-fill,minmax(min(320px,100%),1fr))]'
                    : 'grid-cols-[repeat(auto-fill,minmax(min(270px,100%),1fr))]'
            "
        >
            <li v-for="item in items" :key="item.id" class="m-0!">
                <a
                    :href="navigationHref(item)"
                    class="flex h-full min-h-[84px] items-center justify-between gap-4 rounded-md bg-primary-100 px-6 py-4 text-[21px]/snug font-semibold text-primary-600 hover:bg-primary-600 hover:text-white"
                >
                    <span class="min-w-0 wrap-break-word">{{ item.title }}</span>
                    <ArrowRightIcon class="size-[22px] shrink-0" stroke-width="2" aria-hidden="true" />
                </a>
            </li>
        </ul>
    </nav>
</template>
