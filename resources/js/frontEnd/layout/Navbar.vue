<template>
    <nav class="flex flex-col">
        <!-- top bar -->
        <div class="flex flex-col md:flex-row justify-between bg-[#faf6f6] items-center border-b border-[#bec9d2] p-1 gap-2">
            <button class="bg-secondary text-white font-medium text-base md:text-lg cursor-pointer py-2 px-5 w-full md:w-auto">English Version</button>
            <div class="text-sm md:text-lg text-center">
                <p>{{ now }}</p>
            </div>
            <div class="flex gap-2 items-center">
                <a v-for="s in socials" :key="s.icon" :href="s.url" target="_blank" rel="noopener"
                    class="bg-secondary flex justify-center items-center rounded-full w-9 h-9">
                    <i :class="s.icon" class="text-white cursor-pointer"></i>
                </a>
            </div>
        </div>

        <!-- logo + banner -->
        <div class="flex flex-col md:flex-row justify-between py-6 items-center gap-6 md:gap-10">
            <div class="w-full md:w-1/3 cursor-pointer">
                <router-link :to="{ name: 'home' }">
                    <img :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name" class="mx-auto md:mx-0 max-h-28 md:max-h-36 w-auto object-contain">
                </router-link>
            </div>
            <div class="w-full md:w-2/3 hidden md:block">
                <img src="../../../../public/uploads/bannar/bannar.jpeg" class="w-full">
            </div>
        </div>

        <!-- breaking ticker + search -->
        <div class="flex flex-col md:flex-row justify-between items-stretch mb-4 gap-2">
            <div class="flex flex-1 w-full text-lg">
                <button class="bg-secondary text-white py-2 px-4 whitespace-nowrap">শিরোনাম :</button>
                <div class="flex-1 flex items-center bg-[#f1f7fb] px-2 overflow-hidden border-y border-r border-[#bec9d2] lg:border-none">
                    <marquee v-if="site.breaking.length">
                        <template v-for="b in site.breaking" :key="b.id">
                            <i class="fa fa-square text-primary-dark"></i><router-link :to="newsLink(b)" class="cursor-pointer px-1 hover:text-accent">{{ b.title }}</router-link>
                        </template>
                    </marquee>
                    <marquee v-else>
                        <i class="fa fa-square text-primary-dark"></i><a href="#" class="cursor-pointer px-1">{{ site.settings?.tagline || 'সর্বশেষ খবরের জন্য আমাদের সাথেই থাকুন' }}</a>
                    </marquee>
                </div>
            </div>
            <div class="flex w-full md:w-auto text-lg">
                <input v-model.trim="term" @keyup.enter="search" type="search" placeholder="এখানে লিখুন.."
                    class="flex-1 md:w-64 border border-[#bec9d2] focus:outline-none focus:ring-1 focus:ring-highlight py-2 px-2">
                <button @click="search" class="bg-highlight text-white hover:bg-secondary transition py-2 px-6 cursor-pointer">খুজুন</button>
            </div>
        </div>

        <!-- main menu (dynamic: categories + divisions from the admin panel) -->
        <div class="mb-4 text-lg">
            <ul class="flex flex-wrap items-center bg-primary w-full">
                <li class="text-white bg-highlight border-r border-primary-dark py-2 px-4">
                    <router-link :to="{ name: 'home' }">প্রচ্ছদ</router-link>
                </li>

                <li v-for="c in mainMenu" :key="c.id" class="group text-white hover:bg-primary-dark border-r border-primary-dark relative py-2 px-4">
                    <router-link :to="categoryLink(c)">{{ c.name }}</router-link>
                    <template v-if="c.sub_categories?.length">
                        <i class="fa-solid fa-angle-down ml-1"></i>
                        <ul class="absolute invisible group-hover:visible w-44 z-10 left-0 top-full bg-primary shadow-lg">
                            <li v-for="s in c.sub_categories" :key="s.id"
                                class="text-white hover:bg-[#DCDCDC] hover:text-black border-b border-r border-primary-dark">
                                <router-link :to="categoryLink(c)" class="block py-2 px-4">{{ s.name }}</router-link>
                            </li>
                        </ul>
                    </template>
                </li>

                <li v-if="site.divisions.length" class="group text-white hover:bg-primary-dark border-r border-primary-dark relative py-2 px-4">
                    সারাদেশে <i class="fa-solid fa-angle-down"></i>
                    <ul class="absolute invisible group-hover:visible w-44 z-10 left-0 top-full bg-primary shadow-lg">
                        <li v-for="d in site.divisions" :key="d.id"
                            class="text-white hover:bg-[#DCDCDC] hover:text-black border-b border-r border-primary-dark">
                            <router-link :to="divisionLink(d)" class="block py-2 px-4">{{ d.name }} বিভাগ</router-link>
                        </li>
                    </ul>
                </li>

                <li v-if="moreMenu.length" class="group relative text-white hover:bg-primary-dark border-r border-primary-dark py-2 px-4">
                    অন্যান্য <i class="fa-solid fa-angle-down"></i>
                    <ul class="absolute invisible group-hover:visible z-10 w-44 left-0 top-full bg-primary shadow-lg">
                        <li v-for="c in moreMenu" :key="c.id"
                            class="text-white hover:bg-[#DCDCDC] hover:text-black border-b border-r border-primary-dark">
                            <router-link :to="categoryLink(c)" class="block py-2 px-4">{{ c.name }}</router-link>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>
</template>

<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import defaultLogo from '../../../../public/uploads/logo/logo.png';
import { site } from '../../Helpers/Site';
import { bn } from '../../Helpers/Format';
import { newsLink, categoryLink, divisionLink } from '../../Helpers/Links';

const router = useRouter();
const term = ref('');
function search() {
    if (term.value) router.push({ name: 'newsSearch', query: { q: term.value } });
}

const MAX_VISIBLE = 8;

const mainMenu = computed(() => site.menu.slice(0, MAX_VISIBLE));
const moreMenu = computed(() => site.menu.slice(MAX_VISIBLE));

const socials = computed(() => {
    const s = site.settings?.social || {};
    const list = [
        { url: s.facebook, icon: 'fa-brands fa-facebook-f' },
        { url: s.twitter, icon: 'fa-brands fa-x-twitter' },
        { url: s.youtube, icon: 'fa-brands fa-youtube' },
        { url: s.instagram, icon: 'fa-brands fa-instagram' },
    ].filter((i) => i.url);
    return list.length ? list : [{ url: '#', icon: 'fa-brands fa-facebook-f' }, { url: '#', icon: 'fa-brands fa-x-twitter' }];
});

const now = ref('');
let timer;
function tick() {
    const d = new Date();
    const date = d.toLocaleDateString('bn-BD', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const time = bn(d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }));
    now.value = `${date}, ${time}`;
}
onMounted(() => { tick(); timer = setInterval(tick, 30000); });
onBeforeUnmount(() => clearInterval(timer));
</script>
