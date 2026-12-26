<template>
    <!-- loading -->
    <div v-if="loading" class="rn-container py-8 animate-pulse">
        <div class="grid lg:grid-cols-12 gap-5">
            <div class="lg:col-span-4 space-y-3"><div v-for="i in 4" :key="i" class="h-16 bg-gray-200 rounded-xl"></div></div>
            <div class="lg:col-span-8 aspect-[16/9] bg-gray-200 rounded-2xl"></div>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mt-8">
            <div v-for="i in 4" :key="i" class="aspect-[16/9] bg-gray-200 rounded-2xl"></div>
        </div>
    </div>

    <!-- error -->
    <div v-else-if="error" class="rn-container py-24 text-center text-gray-500">
        <i class="fa-solid fa-triangle-exclamation text-4xl mb-3 block text-accent"></i>
        <p class="text-xl">সংবাদ লোড করা যায়নি।</p>
        <button @click="load" class="mt-4 bg-highlight text-white px-6 py-2 cursor-pointer">আবার চেষ্টা করুন</button>
    </div>

    <!-- empty -->
    <div v-else-if="!data.sections.length && !data.latest.length" class="rn-container py-24 text-center text-gray-500">
        <i class="fa-solid fa-train-subway text-5xl mb-4 block text-primary"></i>
        <p class="text-2xl">এখনো কোনো খবর প্রকাশিত হয়নি।</p>
        <p class="mt-2">অ্যাডমিন প্যানেল থেকে প্রথম খবরটি প্রকাশ করুন।</p>
    </div>

    <div v-else>
        <!-- ================= Lead News Area (.lead-news-area) ================= -->
        <section class="lead-news-area">
            <div class="rn-container">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-9">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                            <!-- 4 Lead List Items -->
                            <div class="lg:col-span-5 order-2 lg:order-1">
                                <div v-for="n in heroList" :key="n.id" class="lead-news-list">
                                    <router-link :to="newsLink(n)" class="grid grid-cols-12 gap-2 items-start">
                                        <div class="col-span-5 lead-list-img">
                                            <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
                                        </div>
                                        <div class="col-span-7 Desc">
                                            <h3 class="Title line-clamp-3">{{ n.title }}</h3>
                                        </div>
                                    </router-link>
                                </div>
                            </div>

                            <!-- Main Lead Story -->
                            <div v-if="heroLead" class="lg:col-span-7 order-1 lg:order-2">
                                <div class="lead-news">
                                    <router-link :to="newsLink(heroLead)">
                                        <div class="lead-img">
                                            <NewsImage :src="heroLead.image" :alt="heroLead.title" class="w-full aspect-[16/9] object-cover" />
                                        </div>
                                        <div class="Desc">
                                            <h1 class="Title">{{ heroLead.title }}</h1>
                                            <div v-if="heroLead.excerpt" class="Brief">
                                                <p>{{ heroLead.excerpt }}</p>
                                            </div>
                                        </div>
                                    </router-link>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Ad Slot -->
                    <div class="lg:col-span-3 order-3 flex items-center justify-center">
                        <AdBanner v-if="data.ads.content_top.length" :ads="data.ads.content_top" wrap="flex flex-col gap-4 items-center" />
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= SpecialTwo 8-Card Grid (.specialTwo-area) ================= -->
        <section v-if="grid8.length" class="specialTwo-area">
            <div class="rn-container">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-5">
                    <div v-for="n in grid8" :key="n.id" class="spc-two-list">
                        <router-link :to="newsLink(n)" class="flex sm:block gap-3.5 items-start">
                            <div class="spc-two-img w-[140px] sm:w-full shrink-0">
                                <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
                            </div>
                            <div class="Desc min-w-0">
                                <h3 class="Title line-clamp-3">{{ n.title }}</h3>
                            </div>
                        </router-link>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= Category Blocks ================= -->
        <template v-for="(s, i) in data.sections" :key="s.id">
            <div :class="sectionClass(i)">
                <div class="rn-container">
                    <CategoryBlock :section="s" :layout="layoutOf(i)" :latest="data.latest" :popular="data.popular" />
                </div>
            </div>

            <div v-if="i === 1 && data.ads.content_bottom.length" class="rn-container my-5">
                <AdBanner :ads="data.ads.content_bottom" wrap="flex flex-col md:flex-row gap-4 justify-center" />
            </div>
        </template>

        <!-- ================= Video Section (.entertainment-area) ================= -->
        <section v-if="videoItems.length" class="entertainment-area">
            <div class="rn-container">
                <SectionTitle title="ভিডিও" dark />
                <div class="flex flex-col lg:flex-row gap-5">
                    <!-- Main Video (55%) -->
                    <div class="w-full lg:w-[55%]">
                        <div class="DVideoTop cursor-pointer" @click="activeVideo = videoItems[0]">
                            <div class="relative overflow-hidden aspect-[16/9] bg-black">
                                <div v-if="videoItems[0].isFb" class="w-full h-full bg-gradient-to-br from-[#1877F2] via-[#1255b8] to-[#0a2d6b] flex flex-col items-center justify-center text-white gap-3 p-4 text-center">
                                    <div class="w-16 h-16 rounded-full bg-white/15 border border-white/30 flex items-center justify-center">
                                        <i class="fa-solid fa-play text-2xl ml-1"></i>
                                    </div>
                                    <div class="flex items-center gap-2 text-sm font-bold tracking-wide opacity-95">
                                        <i class="fa-brands fa-facebook text-lg"></i>
                                        <span>{{ videoItems[0].video_url?.includes('/reel/') ? 'Facebook Reel' : 'Facebook Video' }}</span>
                                    </div>
                                </div>
                                <img v-else :src="videoThumb(videoItems[0])" :alt="videoItems[0].title" class="w-full h-full object-cover">
                                <span class="videoIcon">
                                    <i :class="videoItems[0].isFb ? 'fa-brands fa-facebook-f' : 'fab fa-youtube'"></i>
                                </span>
                            </div>
                            <div class="Desc">
                                <h3 class="Title">{{ videoItems[0].title }}</h3>
                            </div>
                        </div>
                    </div>

                    <!-- 4 Side Videos (45%) -->
                    <div class="w-full lg:w-[45%] grid grid-cols-2 gap-4 content-start">
                        <div v-for="v in videoItems.slice(1, 5)" :key="v.id" class="DVideoListItem cursor-pointer" @click="activeVideo = v">
                            <div class="relative overflow-hidden aspect-[16/9] bg-black">
                                <div v-if="v.isFb" class="w-full h-full bg-gradient-to-br from-[#1877F2] via-[#1255b8] to-[#0a2d6b] flex flex-col items-center justify-center text-white gap-1.5 p-2 text-center">
                                    <div class="w-10 h-10 rounded-full bg-white/15 border border-white/30 flex items-center justify-center">
                                        <i class="fa-solid fa-play text-sm ml-0.5"></i>
                                    </div>
                                    <span class="text-[11px] font-bold tracking-wide opacity-95 flex items-center gap-1">
                                        <i class="fa-brands fa-facebook"></i>
                                        {{ v.video_url?.includes('/reel/') ? 'Reel' : 'Video' }}
                                    </span>
                                </div>
                                <img v-else :src="videoThumb(v)" :alt="v.title" class="w-full h-full object-cover">
                                <span class="videoIcon">
                                    <i :class="v.isFb ? 'fa-brands fa-facebook-f' : 'fab fa-youtube'"></i>
                                </span>
                            </div>
                            <div class="Desc">
                                <h3 class="Title">{{ v.title }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= Photo Gallery (.VideoSection) ================= -->
        <section v-if="data.photos.length" class="VideoSection">
            <div class="rn-container">
                <SectionTitle title="ফটো গ্যালারি" />
                <div class="flex flex-col lg:flex-row gap-5">
                    <!-- Main Photo (55%) -->
                    <div class="w-full lg:w-[55%]">
                        <div class="DVideoTop cursor-pointer" @click="activePhoto = data.photos[0]">
                            <div class="relative overflow-hidden aspect-[16/9] bg-gray-200">
                                <img :src="data.photos[0].image" :alt="data.photos[0].caption" loading="lazy" class="w-full h-full object-cover">
                                <span class="videoIcon">
                                    <i class="fas fa-camera"></i>
                                </span>
                            </div>
                            <div class="Desc">
                                <h3 class="Title">{{ data.photos[0].caption }}</h3>
                            </div>
                        </div>
                    </div>

                    <!-- 4 Side Photos (45%) -->
                    <div class="w-full lg:w-[45%] grid grid-cols-2 gap-4 content-start">
                        <div v-for="p in data.photos.slice(1, 5)" :key="p.id" class="DVideoListItem cursor-pointer" @click="activePhoto = p">
                            <div class="relative overflow-hidden aspect-[16/9] bg-gray-200">
                                <img :src="p.image" :alt="p.caption" loading="lazy" class="w-full h-full object-cover">
                                <span class="videoIcon">
                                    <i class="fas fa-camera"></i>
                                </span>
                            </div>
                            <div class="Desc">
                                <h3 class="Title">{{ p.caption }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Video Player Modal -->
        <div v-if="activeVideo" class="fixed inset-0 z-[120] bg-black/80 flex items-center justify-center p-4" @click.self="activeVideo = null">
            <div class="w-full max-w-3xl bg-[#232327] rounded-xl overflow-hidden shadow-2xl">
                <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-gray-700">
                    <h3 class="text-white font-semibold text-lg line-clamp-1">{{ activeVideo.title }}</h3>
                    <div class="flex items-center gap-3 shrink-0">
                        <a v-if="activeVideo.isFb && activeVideo.video_url" :href="activeVideo.video_url" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#1877F2] hover:bg-[#1255b8] text-white text-xs font-semibold transition">
                            <i class="fa-brands fa-facebook-f"></i> ফেসবুকে খুলুন
                        </a>
                        <button type="button" @click="activeVideo = null" class="text-gray-300 hover:text-accent text-xl cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>
                <div class="aspect-video w-full bg-black">
                    <iframe class="w-full h-full" :src="activeVideo.src" :title="activeVideo.title" frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen></iframe>
                </div>
            </div>
        </div>

        <!-- Photo Lightbox Modal -->
        <div v-if="activePhoto" class="fixed inset-0 z-[120] bg-black/85 flex items-center justify-center p-4" @click.self="activePhoto = null">
            <div class="w-full max-w-3xl bg-white rounded-xl overflow-hidden shadow-2xl">
                <div class="relative bg-black">
                    <img :src="activePhoto.image" :alt="activePhoto.caption" class="w-full max-h-[75vh] object-contain mx-auto">
                    <button type="button" @click="activePhoto = null"
                        class="absolute top-3 right-3 w-9 h-9 rounded-full bg-accent text-white flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <p v-if="activePhoto.caption" class="p-4 text-[18px] font-semibold text-[#222]">{{ activePhoto.caption }}</p>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import SectionTitle from './components/SectionTitle.vue';
import CategoryBlock from './components/CategoryBlock.vue';
import NewsImage from './components/NewsImage.vue';
import AdBanner from './components/AdBanner.vue';
import { newsLink } from '../Helpers/Links';
import { videoEmbedSrc, isFacebookVideo } from '../Helpers/Video';

const loading = ref(true);
const error = ref(false);
const activeVideo = ref(null);
const activePhoto = ref(null);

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

const heroLead = computed(() => data.value.slider[0] || data.value.latest[0] || null);
const pool = computed(() => data.value.latest.filter((n) => n.id !== heroLead.value?.id));
const heroList = computed(() => pool.value.slice(0, 4));
const grid8 = computed(() => pool.value.slice(4, 12));

const SUB_LAYOUTS = ['lifestyle', 'bigGrid', 'dark'];
const layoutOf = (i) => (i === 0 ? 'split' : SUB_LAYOUTS[(i - 1) % SUB_LAYOUTS.length]);
const sectionClass = (i) => {
    const l = layoutOf(i);
    if (l === 'split') return 'dhaka-express-spc';
    if (l === 'dark') return 'entertainment-area';
    return 'lifestyle-area';
};

const videoItems = computed(() =>
    (data.value.videos || [])
        .map((v) => ({
            id: v.id,
            title: v.title,
            video_id: v.video_id,
            video_url: v.video_url,
            isFb: isFacebookVideo(v),
            src: videoEmbedSrc(v),
        }))
        .filter((v) => v.src)
        .slice(0, 5)
);

function videoThumb(v) {
    if (v.isFb) return '';
    if (v.video_id) return `https://img.youtube.com/vi/${v.video_id}/hqdefault.jpg`;
    const match = v.src?.match(/embed\/([^?]+)/);
    return match ? `https://img.youtube.com/vi/${match[1]}/hqdefault.jpg` : '';
}
</script>
