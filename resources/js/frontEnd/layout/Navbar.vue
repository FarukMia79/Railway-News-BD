<template>
    <!-- Desktop Offcanvas Left Menu -->
    <div v-if="offcanvasOpen" class="fixed inset-0 z-[100] flex">
        <div class="fixed inset-0 bg-black/40 transition-opacity" @click="offcanvasOpen = false"></div>
        <aside class="relative z-10 w-[300px] max-w-[85vw] bg-white h-full shadow-2xl flex flex-col overflow-y-auto">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200">
                <router-link :to="{ name: 'home' }" @click="offcanvasOpen = false" class="flex items-center gap-2.5 min-w-0">
                    <img :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name" class="h-10 w-auto object-contain shrink-0">
                    <span v-if="showSiteName" class="text-[20px] font-bold text-primary leading-tight truncate">{{ site.settings?.site_name }}</span>
                </router-link>
                <button type="button" @click="offcanvasOpen = false" class="text-gray-500 hover:text-accent text-xl cursor-pointer" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="px-5 py-4">
                <ul class="space-y-1">
                    <li>
                        <router-link :to="{ name: 'home' }" @click="offcanvasOpen = false"
                            class="block py-1.5 text-[18px] text-[#222] hover:text-accent transition-colors">প্রচ্ছদ</router-link>
                    </li>
                    <li v-for="c in site.menu" :key="'oc-' + c.id">
                        <router-link :to="categoryLink(c)" @click="offcanvasOpen = false"
                            class="block py-1.5 text-[18px] text-[#222] hover:text-accent transition-colors">{{ c.name }}</router-link>
                    </li>
                    <li v-for="d in site.divisions" :key="'ocd-' + d.id">
                        <router-link :to="{ name: 'newsDivision', params: { slug: d.slug || String(d.id) } }" @click="offcanvasOpen = false"
                            class="block py-1.5 text-[18px] text-[#222] hover:text-accent transition-colors">{{ d.name }} বিভাগ</router-link>
                    </li>
                </ul>
            </div>
        </aside>
    </div>

    <!-- Desktop Header -->
    <header class="header-area hidden lg:block bg-white">
        <!-- Header Top -->
        <div class="header-top">
            <div class="rn-container grid grid-cols-12 items-center gap-2">
                <div class="col-span-3 flex items-center justify-start">
                    <div class="dataATime">
                        <p>ঢাকা, {{ dateText }}</p>
                        <p>{{ banglaCalText }}</p>
                    </div>
                </div>

                <div class="col-span-6 flex justify-center">
                    <router-link :to="{ name: 'home' }" :class="showSiteName ? 'brand-with-name' : 'logo'">
                        <img :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name">
                        <div v-if="showSiteName" class="brand-text">
                            <span class="brand-title">{{ site.settings?.site_name }}</span>
                            <span v-if="site.settings?.tagline" class="brand-tagline">{{ site.settings?.tagline }}</span>
                        </div>
                    </router-link>
                </div>

                <div class="col-span-3 flex items-center justify-end">
                    <div class="flex items-center gap-3">
                        <div class="HeaderTopSocialIcon">
                            <a v-for="s in socials" :key="s.icon" :href="s.url" target="_blank" rel="noopener" :title="s.name">
                                <i :class="s.icon" :style="{ background: s.color }"></i>
                            </a>
                        </div>

                        <div class="relative">
                            <button type="button" @click="toggleDesktopSearch"
                                class="px-3 py-0.5 text-primary text-[20px] font-semibold cursor-pointer" title="খুঁজুন">
                                <i class="fas fa-search"></i>
                            </button>

                            <div v-if="showDesktopSearch"
                                class="absolute right-0 top-[34px] w-[300px] z-50 bg-white shadow-lg border border-gray-200 p-1.5">
                                <form @submit.prevent="search" class="flex items-center">
                                    <button type="button" @click="showDesktopSearch = false"
                                        class="mr-2 text-primary text-[18px] cursor-pointer" title="বন্ধ করুন">
                                        <i class="far fa-times-circle"></i>
                                    </button>
                                    <input ref="desktopBox" v-model.trim="term" type="text" placeholder="লিখুন..."
                                        class="flex-1 min-w-0 border border-primary px-2.5 py-1.5 text-[15px] focus:outline-none">
                                    <button type="submit"
                                        class="bg-primary text-white px-3 py-1.5 text-[15px] cursor-pointer shrink-0">খুঁজুন</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Desktop Main Menu -->
        <div v-if="isSticky" class="h-[48px]"></div>
        <div :class="isSticky ? 'sticky-menu' : 'main-menu'">
            <div class="rn-container">
                <nav class="flex items-center justify-center">
                    <router-link v-if="isSticky" :to="{ name: 'home' }" class="logo shrink-0 mr-4 py-1.5">
                        <img :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name"
                            class="drop-shadow-sm">
                    </router-link>

                    <ul class="flex flex-nowrap items-center justify-center text-white whitespace-nowrap">
                        <li>
                            <button type="button" @click="offcanvasOpen = true" class="nav-link-rn cursor-pointer" aria-label="Menu">
                                <i class="fa-solid fa-bars"></i>
                            </button>
                        </li>
                        <li>
                            <router-link :to="{ name: 'home' }" class="nav-link-rn">প্রচ্ছদ</router-link>
                        </li>
                        <li v-for="c in mainMenu" :key="c.id" class="group relative">
                            <router-link :to="categoryLink(c)" class="nav-link-rn">
                                {{ c.name }}<i v-if="c.sub_categories?.length" class="fa-solid fa-caret-down text-[11px] ml-1"></i>
                            </router-link>
                            <ul v-if="c.sub_categories?.length"
                                class="hidden group-hover:block absolute left-0 top-full z-40 min-w-[190px] bg-primary text-white shadow-lg">
                                <li v-for="s in c.sub_categories" :key="s.id" class="border-b border-white/20 last:border-b-0">
                                    <router-link :to="categoryLink(c)"
                                        class="block px-4 py-2.5 text-[20px] hover:bg-primary-dark whitespace-nowrap transition-colors">
                                        {{ s.name }}
                                    </router-link>
                                </li>
                            </ul>
                        </li>
                        <li v-if="moreMenu.length || site.divisions.length" class="group relative">
                            <span class="nav-link-rn cursor-pointer">
                                অন্যান্য <i class="fa-solid fa-caret-down text-[11px] ml-0.5"></i>
                            </span>
                            <ul class="hidden group-hover:block absolute right-0 xl:left-0 xl:right-auto top-full z-40 min-w-[190px] bg-primary text-white shadow-lg">
                                <li v-for="c in moreMenu" :key="'m-' + c.id" class="border-b border-white/20">
                                    <router-link :to="categoryLink(c)"
                                        class="block px-4 py-2.5 text-[20px] hover:bg-primary-dark whitespace-nowrap transition-colors">
                                        {{ c.name }}
                                    </router-link>
                                </li>
                                <li v-for="d in site.divisions" :key="'d-' + d.id" class="border-b border-white/20 last:border-b-0">
                                    <router-link :to="{ name: 'newsDivision', params: { slug: d.slug || String(d.id) } }"
                                        class="block px-4 py-2.5 text-[20px] hover:bg-primary-dark whitespace-nowrap transition-colors">
                                        {{ d.name }} বিভাগ
                                    </router-link>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <!-- Mobile Navbar -->
    <div class="lg:hidden">
        <div class="h-[58px]"></div>
        <div class="fixed top-0 left-0 right-0 z-40 bg-white px-5 border-b border-[#434343] shadow-[0_0_10px_0_rgba(0,0,0,0.1)]">
            <div class="flex items-center justify-between py-2">
                <button type="button" @click="mobileMenuOpen = true" class="text-primary text-[20px] cursor-pointer" aria-label="Menu">
                    <i class="fas fa-bars"></i>
                </button>
                <router-link :to="{ name: 'home' }" class="flex items-center gap-2 min-w-0 max-w-[75%]">
                    <template v-if="showSiteName">
                        <img :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name" class="h-9 w-auto object-contain shrink-0">
                        <span class="text-[20px] font-bold text-primary leading-tight truncate">{{ site.settings?.site_name }}</span>
                    </template>
                    <img v-else :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name" class="w-[185px] max-h-10 object-contain">
                </router-link>
                <button type="button" @click="toggleMobileSearch" class="text-primary text-[18px] cursor-pointer" aria-label="Search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Slide-in Menu -->
        <div v-if="mobileMenuOpen" class="fixed inset-0 z-[100]">
            <div class="fixed inset-0 bg-black/60" @click="mobileMenuOpen = false"></div>
            <div class="fixed top-0 right-0 w-[320px] max-w-[85vw] h-full bg-white z-10 overflow-y-auto shadow-2xl">
                <div class="p-5 flex items-center justify-between border-b border-gray-100">
                    <router-link :to="{ name: 'home' }" @click="mobileMenuOpen = false" class="flex items-center gap-2.5 min-w-0">
                        <template v-if="showSiteName">
                            <img :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name" class="h-10 w-auto object-contain shrink-0">
                            <span class="text-[20px] font-bold text-primary leading-tight truncate">{{ site.settings?.site_name }}</span>
                        </template>
                        <img v-else :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name" class="w-[180px] object-contain">
                    </router-link>
                    <button type="button" @click="mobileMenuOpen = false" class="w-10 h-10 text-[#222] hover:text-accent text-[18px] cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="pt-2">
                    <ul>
                        <li>
                            <router-link :to="{ name: 'home' }" @click="mobileMenuOpen = false"
                                class="block px-5 py-2.5 text-[16px] font-medium text-[#222] hover:text-accent border-b border-gray-100">প্রচ্ছদ</router-link>
                        </li>
                        <li v-for="c in site.menu" :key="'mb-' + c.id">
                            <router-link :to="categoryLink(c)" @click="mobileMenuOpen = false"
                                class="block px-5 py-2.5 text-[16px] font-medium text-[#222] hover:text-accent border-b border-gray-100">{{ c.name }}</router-link>
                        </li>
                        <li v-for="d in site.divisions" :key="'mbd-' + d.id">
                            <router-link :to="{ name: 'newsDivision', params: { slug: d.slug || String(d.id) } }" @click="mobileMenuOpen = false"
                                class="block px-5 py-2.5 text-[16px] font-medium text-[#222] hover:text-accent border-b border-gray-100">{{ d.name }} বিভাগ</router-link>
                        </li>
                    </ul>
                </div>
                <div v-if="socials.length" class="p-5 flex justify-center gap-2">
                    <a v-for="s in socials" :key="'ms-' + s.icon" :href="s.url" target="_blank" rel="noopener"
                        class="w-9 h-9 rounded text-[#222] border border-gray-200 flex items-center justify-center hover:bg-primary hover:text-white hover:border-primary transition">
                        <i :class="s.icon"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Mobile Fullscreen Search Overlay -->
        <div v-if="showMobileSearch" class="fixed inset-0 z-[110] bg-[rgba(50,33,58,0.92)] flex items-center justify-center px-5">
            <button type="button" @click="showMobileSearch = false"
                class="absolute top-6 right-6 w-10 h-10 rounded-full bg-primary text-white text-lg font-bold flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <form @submit.prevent="search" class="w-full max-w-xl relative flex">
                <input ref="mobileBox" v-model.trim="term" type="text" placeholder="লিখুন..."
                    class="w-full h-[50px] bg-white px-4 text-[18px] border-b-2 border-[#999] focus:border-primary focus:outline-none">
                <button type="submit" class="bg-primary text-white px-6 text-[16px] cursor-pointer shrink-0">খুঁজুন</button>
            </form>
        </div>
    </div>

    <!-- Header Leaderboard Ad -->
    <AdBanner v-if="headerAds.length" :ads="headerAds" wrap="rn-container my-3 flex items-center justify-center" imgClass="w-full max-h-[130px] mx-auto object-contain" />
</template>

<script setup>
import { computed, ref, nextTick, onMounted, onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import defaultLogo from '../../../../public/uploads/logo/logo.png';
import AdBanner from '../components/AdBanner.vue';
import { site } from '../../Helpers/Site';
import { bn } from '../../Helpers/Format';
import { categoryLink } from '../../Helpers/Links';

const router = useRouter();
const term = ref('');
const showDesktopSearch = ref(false);
const showMobileSearch = ref(false);
const offcanvasOpen = ref(false);
const mobileMenuOpen = ref(false);
const desktopBox = ref(null);
const mobileBox = ref(null);

function toggleDesktopSearch() {
    showDesktopSearch.value = !showDesktopSearch.value;
    if (showDesktopSearch.value) nextTick(() => desktopBox.value?.focus());
}

function toggleMobileSearch() {
    showMobileSearch.value = !showMobileSearch.value;
    if (showMobileSearch.value) nextTick(() => mobileBox.value?.focus());
}

function search() {
    if (!term.value) return;
    router.push({ name: 'newsSearch', query: { q: term.value } });
    showDesktopSearch.value = false;
    showMobileSearch.value = false;
}

const MAX_VISIBLE = 6;
const mainMenu = computed(() => site.menu.slice(0, MAX_VISIBLE));
const moreMenu = computed(() => site.menu.slice(MAX_VISIBLE));
const headerAds = computed(() => site.ads?.header || []);
const showSiteName = computed(() => {
    const s = site.settings;
    if (!s?.site_name) return false;
    return s.show_site_name_with_logo !== false;
});

const formatSocialHref = (platform, raw) => {
    const val = (raw || '').trim();
    if (!val) return '';
    if (platform === 'whatsapp' && !/^https?:\/\//i.test(val)) {
        const digits = val.replace(/[^0-9]/g, '');
        if (!digits) return '';
        return `https://wa.me/${digits.startsWith('01') ? '88' + digits : digits}`;
    }
    return val;
};

const socials = computed(() => {
    const s = site.settings?.social || {};
    if (Array.isArray(s.links)) {
        return s.links
            .map((i) => ({ ...i, url: formatSocialHref(i.platform, i.url) }))
            .filter((i) => i.url);
    }
    return [
        { url: s.facebook, icon: 'fa-brands fa-facebook-f', color: '#4267B2', name: 'Facebook' },
        { url: s.youtube, icon: 'fa-brands fa-youtube', color: '#FF0000', name: 'YouTube' },
        { url: formatSocialHref('whatsapp', s.whatsapp), icon: 'fa-brands fa-whatsapp', color: '#25D366', name: 'WhatsApp' },
        { url: s.twitter, icon: 'fa-brands fa-x-twitter', color: '#14171A', name: 'X' },
        { url: s.instagram, icon: 'fa-brands fa-instagram', color: '#C13584', name: 'Instagram' },
        { url: s.tiktok, icon: 'fa-brands fa-tiktok', color: '#080808', name: 'TikTok' },
    ].filter((i) => i.url);
});

const dateText = ref('');
const banglaCalText = ref('');
let timer;

function toBanglaCalendar(d) {
    const gYear = d.getFullYear();
    const isLeap = (gYear % 4 === 0 && gYear % 100 !== 0) || gYear % 400 === 0;
    const months = ['বৈশাখ', 'জ্যৈষ্ঠ', 'আষাঢ়', 'শ্রাবণ', 'ভাদ্র', 'আশ্বিন', 'কার্তিক', 'অগ্রহায়ণ', 'পৌষ', 'মাঘ', 'ফাল্গুন', 'চৈত্র'];
    const daysInMonth = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, isLeap ? 30 : 29, 30];

    const start = new Date(gYear, 3, 14);
    let bYear = gYear - 593;
    let diff = Math.floor((new Date(gYear, d.getMonth(), d.getDate()) - start) / 86400000);
    if (diff < 0) {
        bYear -= 1;
        const prevLeap = ((gYear - 1) % 4 === 0 && (gYear - 1) % 100 !== 0) || (gYear - 1) % 400 === 0;
        const prevStart = new Date(gYear - 1, 3, 14);
        daysInMonth[10] = prevLeap ? 30 : 29;
        diff = Math.floor((new Date(gYear, d.getMonth(), d.getDate()) - prevStart) / 86400000);
    }

    let m = 0;
    while (m < 11 && diff >= daysInMonth[m]) {
        diff -= daysInMonth[m];
        m++;
    }
    return `${bn(diff + 1)} ${months[m]} ${bn(bYear)}`;
}

function tick() {
    const d = new Date();
    dateText.value = d.toLocaleDateString('bn-BD', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    banglaCalText.value = toBanglaCalendar(d);
}

const isSticky = ref(false);
const onScroll = () => { isSticky.value = window.scrollY > 120; };

onMounted(() => {
    tick();
    timer = setInterval(tick, 60000);
    window.addEventListener('scroll', onScroll, { passive: true });
});

onBeforeUnmount(() => {
    clearInterval(timer);
    window.removeEventListener('scroll', onScroll);
});
</script>
