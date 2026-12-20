<template>
    <img v-if="src" :src="src" :alt="alt" loading="lazy">
    <div v-else
        class="w-full aspect-video bg-linear-to-br from-secondary to-primary flex items-center justify-center text-white/60">
        <i class="fa-solid fa-train text-3xl"></i>
    </div>
</template>

<script setup>
defineProps({
    src: { type: String, default: null },
    alt: { type: String, default: '' },
});
</script>
