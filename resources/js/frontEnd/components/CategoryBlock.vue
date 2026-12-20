<template>
    <div>
        <SectionTitle :title="section.name" :to="categoryLink(section)" />

        <div class="w-full group overflow-hidden shadow-lg/5 mb-7">
            <!-- lead story -->
            <div v-if="lead">
                <div class="w-full overflow-hidden">
                    <router-link :to="newsLink(lead)">
                        <NewsImage :src="lead.image" :alt="lead.title"
                            class="w-full transition-transform duration-600 group-hover:scale-110" />
                    </router-link>
                </div>
                <div class="w-full p-2">
                    <router-link :to="newsLink(lead)"
                        class="text-lg md:text-xl lg:text-2xl font-medium transition-colors duration-600 hover:text-highlight inline">
                        {{ lead.title }}
                    </router-link>
                    <p class="text-sm lg:text-base text-[#333] pt-2 line-clamp-3">
                        {{ lead.excerpt }}
                        <router-link :to="newsLink(lead)" class="text-highlight hover:text-accent cursor-pointer pl-1">বিস্তারিত...</router-link>
                    </p>
                </div>
            </div>

            <!-- list -->
            <div>
                <div v-for="n in rest" :key="n.id" class="flex border-b border-[#bec9d2] gap-3 py-2 items-start">
                    <router-link :to="newsLink(n)" class="w-30 shrink-0">
                        <NewsImage :src="n.image" :alt="n.title" class="w-full h-auto" />
                    </router-link>
                    <div class="flex-1 overflow-hidden pr-2">
                        <router-link :to="newsLink(n)"
                            class="text-base lg:text-lg font-medium w-fit cursor-pointer transition-colors duration-600 hover:text-accent leading-tight">
                            {{ n.title }}
                        </router-link>
                        <p class="text-xs text-gray-500 mt-1">{{ formatDate(n.created_at) }}</p>
                    </div>
                </div>
                <div class="flex justify-end items-center transition-colors duration-600 hover:text-accent p-3">
                    <router-link :to="categoryLink(section)" class="text-base cursor-pointer">আরো খবর..</router-link>
                    <i class="fa fa-angle-double-right text-sm cursor-pointer ml-1"></i>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import SectionTitle from './SectionTitle.vue';
import NewsImage from './NewsImage.vue';
import { newsLink, categoryLink } from '../../Helpers/Links';
import { formatDate } from '../../Helpers/Format';

const props = defineProps({
    section: { type: Object, required: true },
    max: { type: Number, default: 4 },
});

const lead = computed(() => props.section.items[0]);
const rest = computed(() => props.section.items.slice(1, 1 + props.max));
</script>
