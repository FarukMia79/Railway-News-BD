<template>
    <div>
        <div class="w-full mb-4 overflow-hidden flex flex-col bg-white max-h-105">
            <div class="flex text-sm md:text-base lg:text-lg font-bold">
                <button v-for="t in tabs" :key="t.key" @click="active = t.key" :aria-selected="active === t.key"
                    class="w-1/2 aria-selected:border-t-3 aria-selected:border-accent aria-selected:bg-[#f0f0f0] bg-[#d2d5db] py-1 aria-selected:text-black text-gray-600 cursor-pointer">
                    {{ t.label }}
                </button>
            </div>
            <div class="overflow-y-auto border-x border-b border-[#bec9d2] px-1">
                <div v-if="!list.length" class="py-10 text-center text-gray-400">কোনো খবর নেই</div>
                <div v-for="n in list" :key="n.id" class="flex border-b border-[#bec9d2] py-2 gap-3">
                    <router-link :to="newsLink(n)" class="w-24 shrink-0">
                        <NewsImage :src="n.image" :alt="n.title" class="w-full h-auto" />
                    </router-link>
                    <div class="flex-1 overflow-hidden pr-2">
                        <router-link :to="newsLink(n)"
                            class="text-base lg:text-lg font-medium w-fit cursor-pointer hover:text-accent transition-colors duration-600 leading-snug">
                            {{ n.title }}
                        </router-link>
                        <p v-if="active === 'popular'" class="text-xs text-gray-500 mt-1"><i class="fa-regular fa-eye"></i> {{ bn(n.views) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <AdBanner :ads="ads" wrap="w-full mb-7 flex flex-col gap-4" imgClass="max-w-[300px] max-h-[250px] w-full mx-auto object-contain" />
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import NewsImage from './NewsImage.vue';
import AdBanner from './AdBanner.vue';
import { newsLink } from '../../Helpers/Links';
import { bn } from '../../Helpers/Format';

const tabs = [{ key: 'latest', label: 'সর্বশেষ সংবাদ' }, { key: 'popular', label: 'জনপ্রিয় সংবাদ' }];
const active = ref('latest');
const data = ref({ latest: [], popular: [], ads: {} });

const list = computed(() => data.value[active.value] || []);
const ads = computed(() => [...(data.value.ads?.sidebar || []), ...(data.value.ads?.content_top || [])]);

onMounted(async () => {
    try {
        const res = await window.axios.get('/api/public/sidebar');
        data.value = res.data;
    } catch (e) { /* sidebar is optional */ }
});
</script>
