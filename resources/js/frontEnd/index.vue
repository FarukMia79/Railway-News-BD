<template>
    <!-- loading -->
    <div v-if="loading" class="animate-pulse space-y-7 mb-7">
        <div class="flex flex-col md:flex-row gap-7">
            <div class="w-full md:w-1/2 aspect-video bg-gray-200"></div>
            <div class="w-full md:w-1/2 h-80 bg-gray-200"></div>
        </div>
        <div class="h-10 bg-gray-200"></div>
        <div class="h-64 bg-gray-200"></div>
    </div>

    <!-- error -->
    <div v-else-if="error" class="py-24 text-center text-gray-500">
        <i class="fa-solid fa-triangle-exclamation text-4xl mb-3 block"></i>
        <p class="text-xl">সংবাদ লোড করা যায়নি।</p>
        <button @click="load" class="mt-4 bg-highlight text-white px-6 py-2 cursor-pointer">আবার চেষ্টা করুন</button>
    </div>

    <!-- empty -->
    <div v-else-if="!data.sections.length && !data.slider.length" class="py-24 text-center text-gray-500">
        <i class="fa-solid fa-train text-5xl mb-4 block text-primary"></i>
        <p class="text-2xl">এখনো কোনো খবর প্রকাশিত হয়নি।</p>
        <p class="mt-2">অ্যাডমিন প্যানেল থেকে প্রথম খবরটি প্রকাশ করুন।</p>
    </div>

    <template v-else>
        <!-- ================= hero ================= -->
        <div class="w-full flex flex-col md:flex-row justify-between gap-7 mb-7">
            <div class="w-full md:w-1/2 relative group shadow-md p-1 bg-white h-full">
                <swiper :modules="modules" :slides-per-view="1" :loop="data.slider.length > 1" :speed="800"
                    :autoplay="{ delay: 3500, disableOnInteraction: false }"
                    :navigation="{ nextEl: '.hero-next', prevEl: '.hero-prev' }" class="w-full">
                    <swiper-slide v-for="n in data.slider" :key="n.id">
                        <router-link :to="newsLink(n)" class="relative block w-full">
                            <NewsImage :src="n.image" :alt="n.title" class="w-full object-cover" />
                            <div class="absolute bottom-0 left-0 w-full bg-black/50 text-white px-6 py-2">
                                <h2 class="text-lg md:text-xl lg:text-2xl font-medium leading-tight">{{ n.title }}</h2>
                            </div>
                        </router-link>
                    </swiper-slide>
                </swiper>

                <button class="hero-prev absolute left-2 top-1/3 z-10 w-10 h-12 flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-angle-left text-white text-3xl"></i>
                </button>
                <button class="hero-next absolute right-2 top-1/3 z-10 w-10 h-12 flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-angle-right text-white text-3xl"></i>
                </button>
            </div>

            <div class="w-full md:w-1/2 flex flex-col md:flex-row gap-7">
                <!-- latest / popular -->
                <div class="w-full md:w-1/2 md:h-77.5 lg:h-95 xl:h-96.25 2xl:h-105 overflow-hidden flex flex-col bg-white">
                    <div class="flex text-sm md:text-base lg:text-lg font-bold">
                        <button v-for="t in tabs" :key="t.key" @click="activeTab = t.key" :aria-selected="activeTab === t.key"
                            class="w-1/2 aria-selected:border-t-3 aria-selected:border-accent aria-selected:bg-[#f0f0f0] bg-[#d2d5db] py-1 aria-selected:text-black text-gray-600 cursor-pointer">
                            {{ t.label }}
                        </button>
                    </div>
                    <div class="overflow-y-auto border-x border-b border-[#bec9d2] px-1">
                        <div v-for="n in data[activeTab]" :key="n.id" class="flex border-b border-[#bec9d2] py-2 gap-3">
                            <router-link :to="newsLink(n)" class="w-42.5 md:w-15.5 lg:w-20.5 xl:w-32.5 shrink-0">
                                <NewsImage :src="n.image" :alt="n.title" class="w-full h-auto" />
                            </router-link>
                            <div class="flex-1 overflow-hidden pr-2">
                                <router-link :to="newsLink(n)"
                                    class="text-base lg:text-lg font-medium w-fit cursor-pointer hover:text-accent transition-colors duration-600 leading-snug">
                                    {{ n.title }}
                                </router-link>
                                <p v-if="activeTab === 'popular'" class="text-xs text-gray-500 mt-1"><i class="fa-regular fa-eye"></i> {{ bn(n.views) }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- featured -->
                <div v-if="data.featured" class="group w-full md:w-1/2 h-fit shadow-lg overflow-hidden">
                    <router-link :to="newsLink(data.featured)" class="block overflow-hidden">
                        <NewsImage :src="data.featured.image" :alt="data.featured.title"
                            class="w-full h-full transition-transform duration-600 group-hover:scale-110" />
                    </router-link>
                    <div class="py-4 px-2">
                        <router-link :to="newsLink(data.featured)"
                            class="block text-lg md:text-xl lg:text-2xl font-medium transition-colors duration-600 hover:text-highlight pb-2">
                            {{ data.featured.title }}
                        </router-link>
                        <p class="text-sm lg:text-base text-[#333] line-clamp-4">{{ data.featured.excerpt }}</p>
                        <router-link :to="newsLink(data.featured)" class="text-highlight hover:text-accent cursor-pointer pl-1">বিস্তারিত...</router-link>
                    </div>
                </div>
            </div>
        </div>

        <!-- header ads -->
        <AdBanner :ads="data.ads.header" />

        <div class="flex w-full gap-7">
            <!-- ================= main column ================= -->
            <div class="w-full md:w-2/3">

                <!-- block 1: list grid -->
                <template v-if="first">
                    <SectionTitle :title="first.name" :to="categoryLink(first)" mb="" />
                    <div class="w-full mb-7">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-7 w-full">
                            <div v-for="n in first.items" :key="n.id" class="flex border-b border-[#bec9d2] py-2 gap-3">
                                <router-link :to="newsLink(n)" class="w-42.5 md:w-32.5 shrink-0">
                                    <NewsImage :src="n.image" :alt="n.title" class="w-full h-auto" />
                                </router-link>
                                <div class="flex-1 overflow-hidden pr-2">
                                    <router-link :to="newsLink(n)"
                                        class="text-base lg:text-lg font-medium w-fit cursor-pointer hover:text-accent transition-colors duration-600 leading-snug">
                                        {{ n.title }}
                                    </router-link>
                                    <p class="text-xs text-gray-500 mt-1">{{ formatDate(n.created_at) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <AdBanner :ads="data.ads.content_top" wrap="w-full mb-7 flex flex-col gap-4" />

                <!-- block 2: 3-column cards -->
                <template v-if="second">
                    <SectionTitle :title="second.name" :to="categoryLink(second)" mb="" />
                    <div class="w-full mb-7">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-x-7 gap-y-2 w-full">
                            <div v-for="n in second.items.slice(0, 6)" :key="n.id" class="group overflow-hidden shadow-lg/5 py-2">
                                <router-link :to="newsLink(n)" class="block overflow-hidden">
                                    <NewsImage :src="n.image" :alt="n.title"
                                        class="w-full h-full object-cover transition-transform duration-600 group-hover:scale-110" />
                                </router-link>
                                <div class="p-2">
                                    <router-link :to="newsLink(n)"
                                        class="text-base lg:text-lg font-medium cursor-pointer hover:text-accent transition-colors duration-600">
                                        {{ n.title }}
                                    </router-link>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <AdBanner :ads="data.ads.content_bottom" wrap="w-full mb-7 flex flex-col gap-4" />

                <!-- pairs of category blocks -->
                <template v-for="(pair, pi) in pairs" :key="pi">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-7">
                        <CategoryBlock v-for="s in pair" :key="s.id" :section="s" />
                    </div>

                    <!-- photo + video galleries after the first pair row -->
                    <template v-if="pi === 0">
                        <div v-if="data.photos.length" class="mb-7">
                            <SectionTitle title="ফটো গ্যালারি" />
                            <div class="relative">
                                <swiper :modules="modules" :slides-per-view="1" :loop="data.photos.length > 1" :speed="800"
                                    :autoplay="{ delay: 3500, disableOnInteraction: false }"
                                    :navigation="{ nextEl: '.photo-next', prevEl: '.photo-prev' }">
                                    <swiper-slide v-for="p in data.photos" :key="p.id">
                                        <div class="relative w-full">
                                            <img :src="p.image" :alt="p.caption" class="w-full" loading="lazy">
                                            <div v-if="p.caption" class="absolute bottom-0 left-0 w-full bg-black/50 text-white py-3">
                                                <h3 class="text-lg md:text-xl lg:text-2xl px-6">{{ p.caption }}</h3>
                                            </div>
                                        </div>
                                    </swiper-slide>
                                </swiper>
                                <button class="photo-prev absolute left-2 top-1/2 -translate-y-1/2 z-10 w-10 h-12 flex items-center justify-center cursor-pointer">
                                    <i class="fa-solid fa-angle-left text-white text-3xl"></i>
                                </button>
                                <button class="photo-next absolute right-2 top-1/2 -translate-y-1/2 z-10 w-10 h-12 flex items-center justify-center cursor-pointer">
                                    <i class="fa-solid fa-angle-right text-white text-3xl"></i>
                                </button>
                            </div>
                        </div>

                        <div v-if="data.videos.length" class="mb-7">
                            <SectionTitle title="ভিডিও গ্যালারি" />
                            <div class="relative group/vid">
                                <swiper :modules="modules"
                                    :breakpoints="{ 0: { slidesPerView: 1, spaceBetween: 16 }, 768: { slidesPerView: 2, spaceBetween: 20 }, 1024: { slidesPerView: 3, spaceBetween: 20 } }"
                                    :loop="data.videos.length > 3" :speed="700"
                                    :autoplay="{ delay: 3500, disableOnInteraction: true, pauseOnMouseEnter: true }"
                                    :navigation="{ nextEl: '.video-next', prevEl: '.video-prev' }">
                                    <swiper-slide v-for="v in data.videos" :key="v.id">
                                        <div class="bg-white shadow-md overflow-hidden h-full">
                                            <div class="aspect-video w-full bg-black">
                                                <iframe class="w-full h-full" :src="videoEmbedSrc(v)" :title="v.title"
                                                    frameborder="0" loading="lazy"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                    allowfullscreen></iframe>
                                            </div>
                                            <p class="p-2 font-medium line-clamp-2">{{ v.title }}</p>
                                        </div>
                                    </swiper-slide>
                                </swiper>
                                <button v-if="data.videos.length > 1" type="button"
                                    class="video-prev absolute left-2 top-1/2 -translate-y-1/2 z-10 w-9 h-9 rounded-full bg-black/60 hover:bg-accent text-white flex items-center justify-center shadow transition cursor-pointer">
                                    <i class="fa-solid fa-angle-left text-lg"></i>
                                </button>
                                <button v-if="data.videos.length > 1" type="button"
                                    class="video-next absolute right-2 top-1/2 -translate-y-1/2 z-10 w-9 h-9 rounded-full bg-black/60 hover:bg-accent text-white flex items-center justify-center shadow transition cursor-pointer">
                                    <i class="fa-solid fa-angle-right text-lg"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </template>

                <!-- galleries when there are not enough categories for a pair row -->
                <template v-if="!pairs.length">
                    <div v-if="data.videos.length" class="mb-7">
                        <SectionTitle title="ভিডিও গ্যালারি" />
                        <div class="relative group/vid">
                            <swiper :modules="modules"
                                :breakpoints="{ 0: { slidesPerView: 1, spaceBetween: 16 }, 768: { slidesPerView: 2, spaceBetween: 20 }, 1024: { slidesPerView: 3, spaceBetween: 20 } }"
                                :loop="data.videos.length > 3" :speed="700"
                                :autoplay="{ delay: 3500, disableOnInteraction: true, pauseOnMouseEnter: true }"
                                :navigation="{ nextEl: '.video-fallback-next', prevEl: '.video-fallback-prev' }">
                                <swiper-slide v-for="v in data.videos" :key="v.id">
                                    <div class="bg-white shadow-md overflow-hidden h-full">
                                        <div class="aspect-video w-full bg-black">
                                            <iframe class="w-full h-full" :src="videoEmbedSrc(v)" :title="v.title" frameborder="0" loading="lazy" allowfullscreen></iframe>
                                        </div>
                                        <p class="p-2 font-medium line-clamp-2">{{ v.title }}</p>
                                    </div>
                                </swiper-slide>
                            </swiper>
                            <button v-if="data.videos.length > 1" type="button"
                                class="video-fallback-prev absolute left-2 top-1/2 -translate-y-1/2 z-10 w-9 h-9 rounded-full bg-black/60 hover:bg-accent text-white flex items-center justify-center shadow transition cursor-pointer">
                                <i class="fa-solid fa-angle-left text-lg"></i>
                            </button>
                            <button v-if="data.videos.length > 1" type="button"
                                class="video-fallback-next absolute right-2 top-1/2 -translate-y-1/2 z-10 w-9 h-9 rounded-full bg-black/60 hover:bg-accent text-white flex items-center justify-center shadow transition cursor-pointer">
                                <i class="fa-solid fa-angle-right text-lg"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- ================= sidebar ================= -->
            <div class="overflow-hidden hidden md:block flex-1">
                <div class="mb-7">
                    <div class="flex items-center bg-[#f7f7f7] text-[#333] text-lg border-l-5 border-accent p-2 mb-2">
                        <h4>ফেসবুকে আমরা...</h4>
                    </div>
                    <div v-if="site.settings?.social?.facebook" ref="fbWrap" class="mb-4 flex justify-center w-full">
                        <iframe v-if="fbSrc" :src="fbSrc" :width="fbWidth" height="380" style="border:none;overflow:hidden" scrolling="no"
                            frameborder="0" allowfullscreen="true" loading="lazy"
                            allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>
                    </div>

                    <div class="flex items-center bg-[#f7f7f7] text-[#333] text-lg border-l-5 border-accent p-2 mb-2">
                        <h4>পুরাতন খবর</h4>
                    </div>
                    <form @submit.prevent="searchByDate" class="flex text-lg">
                        <input v-model="oldDate" type="date"
                            class="flex-1 min-w-0 border border-[#bec9d2] focus:outline-none focus:ring-1 focus:ring-highlight py-2 px-2">
                        <button type="submit" class="bg-highlight text-white hover:bg-secondary transition py-2 px-6 cursor-pointer">খুজুন</button>
                    </form>
                </div>

                <CategoryBlock v-for="s in sideSections" :key="s.id" :section="s" />

                <AdBanner :ads="data.ads.sidebar" wrap="w-full mb-7 flex flex-col gap-4" />
            </div>
        </div>

        <!-- news stories rail -->
        <NewsStories :stories="stories" />
    </template>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { useRouter } from 'vue-router';
import { Autoplay, Pagination, Navigation } from 'swiper/modules';
import NewsImage from './components/NewsImage.vue';
import NewsStories from './components/NewsStories.vue';
import SectionTitle from './components/SectionTitle.vue';
import CategoryBlock from './components/CategoryBlock.vue';
import AdBanner from './components/AdBanner.vue';
import { site } from '../Helpers/Site';
import { newsLink, categoryLink } from '../Helpers/Links';
import { videoEmbedSrc } from '../Helpers/Video';
import { bn, formatDate } from '../Helpers/Format';

const modules = [Autoplay, Pagination, Navigation];
const router = useRouter();

const tabs = [{ key: 'latest', label: 'সর্বশেষ সংবাদ' }, { key: 'popular', label: 'জনপ্রিয় সংবাদ' }];
const activeTab = ref('latest');

const loading = ref(true);
const error = ref(false);
const oldDate = ref('');
const data = ref({
    slider: [], latest: [], popular: [], featured: null, sections: [], photos: [], videos: [],
    ads: { header: [], sidebar: [], content_top: [], content_bottom: [] },
});

async function load() {
    loading.value = true;
    error.value = false;
    try {
        const res = await window.axios.get('/api/public/home');
        data.value = res.data;
    } catch (e) {
        error.value = true;
    } finally {
        loading.value = false;
    }
}
onMounted(load);

// ---- stories: combine latest & slider news (preferring ones with images) ----
const stories = computed(() => {
    const seen = new Set();
    const pool = [...(data.value.latest || []), ...(data.value.slider || []), ...(data.value.popular || [])]
        .filter((n) => n && !seen.has(n.id) && seen.add(n.id));
    const withImages = pool.filter((n) => n.image);
    return (withImages.length >= 4 ? withImages : pool).slice(0, 10);
});

// ---- layout: first two categories get special blocks, the rest are paired / go to the sidebar ----
const first = computed(() => data.value.sections[0] || null);
const second = computed(() => data.value.sections[1] || null);
const rest = computed(() => data.value.sections.slice(2));

const sideCount = computed(() => (rest.value.length >= 4 ? Math.floor(rest.value.length / 3) : 0));
const mainRest = computed(() => rest.value.slice(0, rest.value.length - sideCount.value));
const sideSections = computed(() => (sideCount.value ? rest.value.slice(-sideCount.value) : []));

const pairs = computed(() => {
    const out = [];
    for (let i = 0; i < mainRest.value.length; i += 2) out.push(mainRest.value.slice(i, i + 2));
    return out;
});

const fbWrap = ref(null);
const fbWidth = ref(0);
let fbObserver = null;

watch(fbWrap, (el) => {
    if (fbObserver) {
        fbObserver.disconnect();
        fbObserver = null;
    }
    if (!el) return;
    const sync = () => {
        const w = Math.min(500, Math.max(180, Math.floor(el.clientWidth)));
        if (w && Math.abs(w - fbWidth.value) >= 4) fbWidth.value = w;
    };
    sync();
    fbObserver = new ResizeObserver(sync);
    fbObserver.observe(el);
});

onBeforeUnmount(() => fbObserver?.disconnect());

const fbSrc = computed(() => {
    const url = site.settings?.social?.facebook;
    if (!url || !fbWidth.value) return '';
    return `https://www.facebook.com/plugins/page.php?href=${encodeURIComponent(url)}&tabs=timeline&width=${fbWidth.value}&height=380&small_header=true&adapt_container_width=true&hide_cover=false&show_facepile=true`;
});

function searchByDate() {
    if (oldDate.value) router.push({ name: 'newsSearch', query: { date: oldDate.value } });
}
</script>
