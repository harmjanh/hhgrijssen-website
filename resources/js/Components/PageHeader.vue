<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <section class="bg-primary-100">
        <div class="site-container flex items-stretch justify-between gap-8">
            <div
                class="flex min-w-0 flex-1 flex-col justify-center gap-2.5 py-9 lg:min-h-[190px]"
            >
                <h1
                    class="text-[clamp(32px,3.4vw,48px)] leading-[1.1] font-semibold tracking-[-0.02em] text-balance wrap-break-word text-primary-600"
                >
                    {{ title }}
                </h1>
                <p v-if="description" class="max-w-[620px] text-xl/relaxed">
                    {{ description }}
                </p>
            </div>
            <div
                class="relative hidden w-[260px] shrink-0 overflow-hidden lg:block"
                aria-hidden="true"
            >
                <img
                    src="/images/westerkerk-potlood.webp"
                    alt=""
                    width="1157"
                    height="1718"
                    class="absolute top-5 right-0 h-auto w-[260px] max-w-none"
                />
            </div>
        </div>
    </section>
</template>
