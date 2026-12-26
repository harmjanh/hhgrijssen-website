<script setup lang="ts">
defineProps<{
    title: string;
    intro?: string;
}>();
</script>

<template>
    <section class="bg-primary-100">
        <div class="site-container flex items-stretch justify-between gap-8">
            <div class="flex min-w-0 flex-1 flex-col justify-center gap-3.5 py-12 lg:min-h-[300px] lg:py-[60px]">
                <h1
                    class="text-balance wrap-break-word text-[clamp(34px,4.4vw,62px)] font-semibold leading-[1.1] tracking-[-0.02em] text-primary-600">
                    {{ title }}
                </h1>
                <p v-if="intro" class="max-w-[620px] text-xl/relaxed">{{ intro }}</p>
                <slot />
            </div>
            <div class="relative hidden w-[380px] shrink-0 overflow-hidden lg:block" aria-hidden="true">
                <img src="/images/westerkerk-potlood.webp" alt="" width="1157" height="1718"
                    class="absolute right-0 top-6 h-auto w-[380px] max-w-none" />
            </div>
        </div>
    </section>
</template>
