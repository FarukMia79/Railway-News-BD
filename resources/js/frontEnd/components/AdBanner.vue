<template>
    <div v-if="ads && ads.length" :class="wrap">
        <a v-for="ad in ads" :key="ad.id" :href="ad.url || '#'" target="_blank" rel="noopener sponsored" class="flex items-center justify-center flex-1 overflow-hidden">
            <img :src="ad.image" :alt="ad.name" class="w-full h-auto object-contain" :class="imgClass" loading="lazy">
        </a>
    </div>
</template>

<script setup>
defineProps({
    ads: { type: Array, default: () => [] },
    wrap: { type: String, default: 'w-full mb-7 flex flex-col md:flex-row gap-7' },
    imgClass: { type: String, default: '' },
});
</script>
