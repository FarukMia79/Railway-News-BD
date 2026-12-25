<template>
    <div class="group flex gap-3 items-start">
        <router-link :to="newsLink(n)" class="shrink-0 rn-img-zoom" :class="thumb">
            <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
        </router-link>
        <div class="min-w-0 flex-1">
            <router-link :to="newsLink(n)"
                class="block leading-[26px] transition-colors duration-300 group-hover:text-accent"
                :class="[
                    dark ? 'text-white' : 'text-[#222]',
                    normalWeight ? 'font-normal' : 'font-semibold',
                    small ? 'text-[16px] leading-[24px]' : 'text-[17px] md:text-[18px]',
                    lines
                ]">
                {{ n.title }}
            </router-link>
            <p v-if="excerpt && n.excerpt"
                class="hidden md:line-clamp-2 text-[15px] leading-[24px] mt-1"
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
    excerpt: { type: Boolean, default: false },
    small: { type: Boolean, default: false },
    normalWeight: { type: Boolean, default: false },
    thumb: { type: String, default: 'w-[42%] max-w-[160px]' },
    lines: { type: String, default: 'line-clamp-3' },
});
</script>
