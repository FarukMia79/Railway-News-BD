<template>
    <div class="flex flex-col md:flex-row w-full gap-7">
        <div class="w-full md:w-2/3 mb-5">
            <!-- breadcrumb -->
            <div class="w-full border-b-2 border-[#666666] text-lg">
                <div class="flex items-center whitespace-nowrap bg-[#EEEEEE] py-1 px-2">
                    <router-link :to="{ name: 'home' }">
                        <i class="fa-solid fa-house text-[12px] text-highlight hover:text-secondary pr-2"></i>
                    </router-link>
                    <i class="fa-solid fa-angle-right pr-2"></i>{{ heading }}
                </div>
            </div>

            <!-- loading -->
            <div v-if="loading" class="animate-pulse space-y-4 mt-4">
                <div class="aspect-video bg-gray-200"></div>
                <div class="h-6 bg-gray-200 w-3/4"></div>
            </div>

            <div v-else-if="notFound" class="py-24 text-center text-gray-500">
                <i class="fa-regular fa-face-frown text-5xl mb-4 block"></i>
                <p class="text-2xl">ক্যাটাগরিটি খুঁজে পাওয়া যায়নি।</p>
            </div>

            <div v-else-if="!items.length" class="py-24 text-center text-gray-500">
                <i class="fa-solid fa-train text-5xl mb-4 block text-primary"></i>
                <p class="text-2xl">কোনো খবর পাওয়া যায়নি।</p>
            </div>

            <template v-else>
                <!-- first page: highlighted block -->
                <template v-if="meta.current_page === 1 && items.length > 0">
                    <div class="w-full flex flex-col md:flex-row gap-7">
                        <div class="w-full md:w-2/3 mt-4">
                            <div class="w-full group overflow-hidden">
                                <router-link :to="newsLink(items[0])" class="block overflow-hidden">
                                    <NewsImage :src="items[0].image" :alt="items[0].title" class="w-full transition-transform duration-600 group-hover:scale-110" />
                                </router-link>
                                <div class="w-full p-2">
                                    <router-link :to="newsLink(items[0])"
                                        class="text-xl md:text-2xl font-medium transition-colors duration-600 text-highlight hover:text-accent inline">
                                        {{ items[0].title }}
                                    </router-link>
                                    <p class="text-base md:text-lg text-[#333] pt-2 line-clamp-3 md:line-clamp-6">{{ items[0].excerpt }}
                                        <router-link :to="newsLink(items[0])" class="text-highlight hover:text-accent pl-1">বিস্তারিত...</router-link>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="w-full md:w-1/3">
                            <div v-for="n in items.slice(1, 3)" :key="n.id" class="w-full group overflow-hidden">
                                <router-link :to="newsLink(n)" class="block overflow-hidden mt-4">
                                    <NewsImage :src="n.image" :alt="n.title" class="w-full h-auto group-hover:scale-105 transition-transform duration-600" />
                                </router-link>
                                <h2 class="text-lg font-medium mt-2">
                                    <router-link :to="newsLink(n)" class="text-highlight hover:text-accent">{{ n.title }}</router-link>
                                </h2>
                            </div>
                        </div>
                    </div>

                    <div v-if="items.length > 3" class="w-full grid grid-cols-1 md:grid-cols-3 gap-7 mb-7">
                        <div v-for="n in items.slice(3, 6)" :key="n.id" class="w-full group overflow-hidden">
                            <router-link :to="newsLink(n)" class="block overflow-hidden mt-4">
                                <NewsImage :src="n.image" :alt="n.title" class="w-full h-auto group-hover:scale-105 transition-transform duration-600" />
                            </router-link>
                            <h2 class="text-lg font-medium mt-2">
                                <router-link :to="newsLink(n)" class="text-highlight hover:text-accent">{{ n.title }}</router-link>
                            </h2>
                        </div>
                    </div>
                </template>

                <!-- list rows -->
                <div v-for="n in rows" :key="n.id" class="w-full flex flex-col md:flex-row bg-[#EDF3F5] px-5 py-2 mb-2 gap-0 md:gap-7 mt-2">
                    <router-link :to="newsLink(n)" class="w-full md:w-1/3 block">
                        <NewsImage :src="n.image" :alt="n.title" class="w-full h-auto" />
                    </router-link>
                    <div class="w-full p-2">
                        <router-link :to="newsLink(n)"
                            class="text-xl md:text-2xl font-medium transition-colors duration-600 text-highlight hover:text-accent inline">
                            {{ n.title }}
                        </router-link>
                        <p class="text-xs text-gray-500 mt-1">{{ formatDate(n.created_at) }}</p>
                        <p class="text-base md:text-lg text-[#333] pt-2 line-clamp-3">{{ n.excerpt }}</p>
                        <router-link :to="newsLink(n)"
                            class="inline-block mt-2 bg-highlight hover:bg-secondary transition-all duration-500 px-3 rounded-md text-white py-1">বিস্তারিত...</router-link>
                    </div>
                </div>

                <!-- pagination -->
                <div v-if="meta.last_page > 1" class="flex flex-wrap justify-center items-center gap-2 my-6">
                    <button @click="go(meta.current_page - 1)" :disabled="meta.current_page <= 1" class="pg">← আগের</button>
                    <button v-for="p in pageList" :key="p" @click="go(p)" class="pg" :class="p === meta.current_page ? 'bg-primary text-white border-primary' : ''">{{ bn(p) }}</button>
                    <button @click="go(meta.current_page + 1)" :disabled="meta.current_page >= meta.last_page" class="pg">পরের →</button>
                </div>
            </template>
        </div>

        <div class="flex-1">
            <SidebarTabs />
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import NewsImage from '../components/NewsImage.vue';
import SidebarTabs from '../components/SidebarTabs.vue';
import { newsLink } from '../../Helpers/Links';
import { bn, formatDate } from '../../Helpers/Format';
import { site } from '../../Helpers/Site';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const notFound = ref(false);
const items = ref([]);
const meta = ref({ current_page: 1, last_page: 1 });
const category = ref(null);
const division = ref(null);

const page = computed(() => Number(route.query.page) || 1);

const heading = computed(() => {
    if (route.query.q) return `অনুসন্ধান: ${route.query.q}`;
    if (route.query.date) return `পুরাতন খবর: ${formatDate(route.query.date)}`;
    if (division.value) return `${division.value.name} বিভাগ`;
    return category.value?.name || '';
});

// the first page shows 6 highlighted stories, the rest go into rows
const rows = computed(() => (meta.value.current_page === 1 ? items.value.slice(6) : items.value));

const pageList = computed(() => {
    const last = meta.value.last_page, cur = meta.value.current_page;
    const from = Math.max(1, cur - 2), to = Math.min(last, cur + 2);
    return Array.from({ length: to - from + 1 }, (_, i) => from + i);
});

async function load() {
    loading.value = true;
    notFound.value = false;
    try {
        const params = { page: page.value };
        if (route.name === 'newsCategory') params.category = route.params.slug;
        if (route.name === 'newsDivision') params.division = route.params.slug;
        if (route.query.q) params.q = route.query.q;
        if (route.query.date) params.date = route.query.date;

        const res = await window.axios.get('/api/public/news-list', { params });
        items.value = res.data.data;
        meta.value = res.data.meta;
        category.value = res.data.category;
        division.value = res.data.division;
        document.title = `${heading.value} | ${site.settings?.site_name || ''}`;
        window.scrollTo({ top: 0 });
    } catch (e) {
        notFound.value = e.response?.status === 404;
        items.value = [];
    } finally {
        loading.value = false;
    }
}

function go(p) {
    router.push({ query: { ...route.query, page: p } });
}

watch(() => route.fullPath, load, { immediate: true });
</script>

<style scoped>
.pg { padding: .4rem .9rem; border: 1px solid #bec9d2; background: #fff; cursor: pointer; transition: all .2s; }
.pg:disabled { opacity: .4; cursor: not-allowed; }
.pg:not(:disabled):hover { border-color: var(--theme-primary); }
</style>
