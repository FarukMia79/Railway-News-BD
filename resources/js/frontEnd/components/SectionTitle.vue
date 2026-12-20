<template>
    <div class="flex w-full items-center text-xl border-b-2 border-accent" :class="mb">
        <component :is="to ? 'router-link' : 'div'" :to="to"
            class="whitespace-nowrap bg-accent text-white p-2 flex items-center">
            <i class="fa-solid fa-bars pr-2"></i>{{ title }}
        </component>
        <div class="flex-1 bg-accent-soft py-2.5"></div>
    </div>
</template>

<script setup>
defineProps({
    title: { type: String, required: true },
    to: { type: [Object, String], default: null },
    mb: { type: String, default: 'mb-2' },
});
</script>
