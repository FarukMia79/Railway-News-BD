<template>
    <section v-if="stories.length" class="mb-7">
        <SectionTitle title="নিউজ স্টোরি" mb="mb-3" />

        <div class="relative group/story">
            <swiper :modules="modules"
                :breakpoints="{
                    0: { slidesPerView: 2.2, spaceBetween: 12 },
                    640: { slidesPerView: 3.3, spaceBetween: 14 },
                    1024: { slidesPerView: 4.5, spaceBetween: 16 },
                    1280: { slidesPerView: 5.2, spaceBetween: 16 }
                }"
                :loop="stories.length > 5"
                :autoplay="{ delay: 2500, disableOnInteraction: false, pauseOnMouseEnter: true }"
                :navigation="{ nextEl: '.story-next', prevEl: '.story-prev' }"
                :speed="700">
                <swiper-slide v-for="s in stories" :key="s.id">
                    <router-link :to="newsLink(s)"
                        class="group relative block aspect-[3/4] rounded-2xl overflow-hidden shadow-md bg-gradient-to-br from-secondary to-primary border border-slate-200/60">
                        <img v-if="s.image" :src="s.image" :alt="s.title" loading="lazy"
                            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        <div v-else class="w-full h-full flex items-center justify-center text-white/30">
                            <i class="fa-solid fa-train text-4xl"></i>
                        </div>

                        <!-- Gradient overlay -->
                        <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/30 to-black/15"></div>

                        <!-- Top badge -->
                        <div class="absolute top-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-accent text-white text-[10px] font-bold truncate shadow-sm">
                                {{ s.category?.name || 'সংবাদ' }}
                            </span>
                            <span class="w-6 h-6 rounded-full bg-white/20 backdrop-blur-xs text-white flex items-center justify-center text-[10px] shrink-0">
                                <i class="fa-solid fa-bolt"></i>
                            </span>
                        </div>

                        <!-- Bottom title -->
                        <div class="absolute bottom-0 inset-x-0 p-3">
                            <h3 class="text-white text-sm font-bold leading-snug line-clamp-3 group-hover:text-amber-300 transition-colors">
                                {{ s.title }}
                            </h3>
                            <p v-if="s.created_at" class="text-[11px] text-white/75 mt-1.5 flex items-center gap-1">
                                <i class="fa-regular fa-clock text-[10px]"></i>
                                {{ formatDate(s.created_at) }}
                            </p>
                        </div>
                    </router-link>
                </swiper-slide>
            </swiper>

            <button v-if="stories.length > 2" type="button"
                class="story-prev absolute left-2 top-1/2 -translate-y-1/2 z-10 w-9 h-9 rounded-full bg-black/60 hover:bg-accent text-white flex items-center justify-center shadow-lg opacity-90 md:opacity-0 md:group-hover/story:opacity-100 transition cursor-pointer">
                <i class="fa-solid fa-angle-left"></i>
            </button>
            <button v-if="stories.length > 2" type="button"
                class="story-next absolute right-2 top-1/2 -translate-y-1/2 z-10 w-9 h-9 rounded-full bg-black/60 hover:bg-accent text-white flex items-center justify-center shadow-lg opacity-90 md:opacity-0 md:group-hover/story:opacity-100 transition cursor-pointer">
                <i class="fa-solid fa-angle-right"></i>
            </button>
        </div>
    </section>
</template>

<script setup>
import { Autoplay, Navigation } from 'swiper/modules';
import SectionTitle from './SectionTitle.vue';
import { newsLink } from '../../Helpers/Links';
import { formatDate } from '../../Helpers/Format';

defineProps({
    stories: { type: Array, default: () => [] },
});

const modules = [Autoplay, Navigation];
</script>
