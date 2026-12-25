<template>
    <div class="group">
        <router-link :to="newsLink(n)" class="block rn-img-zoom">
            <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
        </router-link>
        <div class="pt-2">
            <router-link :to="newsLink(n)"
                class="block font-semibold transition-colors duration-300 group-hover:text-accent"
                :class="[
                    dark ? 'text-white' : 'text-[#222]',
                    big ? 'text-[22px] md:text-[24px] leading-[30px] my-1.5' : 'text-[17px] md:text-[18px] leading-[26px]',
                    lines
                ]">
                {{ n.title }}
            </router-link>
            <p v-if="excerpt && n.excerpt"
                class="text-[15px] leading-[24px] mt-1.5 line-clamp-2"
                :class="dark ? 'text-[#d7d7d7]' : 'text-[#5a5a5a]'">
                {{ n.excerpt }}
            </p>
        </div>
    </div>
</template>

<script setup>
import NewsImage from './NewsImage.vue';
import { newsLink } from '../../Helpers/Links';

defineProps({
    n: { type: Object, required: true },
    dark: { type: Boolean, default: false },
    big: { type: Boolean, default: false },
    excerpt: { type: Boolean, default: false },
    lines: { type: String, default: 'line-clamp-3' },
});
</script>
