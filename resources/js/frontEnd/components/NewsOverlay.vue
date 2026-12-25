<template>
    <router-link :to="newsLink(n)" class="relative block rn-img-zoom rn-overlay-gradient group bg-gray-200" :class="ratio">
        <NewsImage :src="n.image" :alt="n.title" class="absolute inset-0 w-full h-full object-cover" />
        <div class="absolute inset-x-0 bottom-0 z-10 p-3 md:p-4">
            <h3 class="text-white font-semibold leading-[30px] line-clamp-3 transition-colors duration-300 group-hover:text-accent"
                :class="size === 'lg' ? 'text-[20px] md:text-[22px]' : 'text-[17px]'">
                {{ n.title }}
            </h3>
        </div>
    </router-link>
</template>

<script setup>
import NewsImage from './NewsImage.vue';
import { newsLink } from '../../Helpers/Links';

defineProps({
    n: { type: Object, required: true },
    size: { type: String, default: 'lg' },
    ratio: { type: String, default: 'aspect-[16/9]' },
});
</script>
