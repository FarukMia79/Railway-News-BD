<template>
    <aside :class="isOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-30 w-72 lg:w-64 bg-gradient-to-b from-secondary to-footer text-white/90 transition-transform duration-300 lg:translate-x-0 lg:static flex flex-col shadow-2xl lg:shadow-none border-r border-white/10 font-sans">

        <!-- brand -->
        <div class="h-16 shrink-0 px-5 flex items-center justify-between border-b border-white/15">
            <router-link to="/admin" class="flex items-center gap-3 min-w-0">
                <img :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name || 'Logo'" class="w-10 h-10 object-contain shrink-0">
                <div class="min-w-0">
                    <p class="text-white font-black leading-tight truncate">{{ site.settings?.site_name || 'নিউজ পোর্টাল' }}</p>
                    <p class="text-[10px] uppercase tracking-[2px] text-white/60">Admin Panel</p>
                </div>
            </router-link>
            <button @click="$emit('close')" class="lg:hidden text-white/75 hover:text-white p-2">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- navigation -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5 scrollbar-thin">
            <div v-for="section in visibleSections" :key="section.title">
                <p v-if="section.title" class="px-3 mb-2 text-[10px] font-black text-white/55 uppercase tracking-[2px]">
                    {{ section.title }}
                </p>
                <div class="space-y-0.5">
                    <router-link v-for="item in section.items" :key="item.to" :to="item.to"
                        :class="isActive(item)
                            ? 'bg-white/15 text-white shadow-sm'
                            : 'text-white/80 hover:text-white hover:bg-white/10'"
                        class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-[14px] font-medium transition-all">
                        <span v-if="isActive(item)" class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-accent"></span>
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[13px] transition"
                            :class="isActive(item) ? item.bg + ' text-white' : 'bg-white/10 ' + item.color">
                            <i :class="item.icon"></i>
                        </span>
                        <span class="flex-1 truncate">{{ item.label }}</span>
                        <span v-if="badge(item)"
                            class="min-w-5 h-5 px-1.5 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center">
                            {{ badge(item) }}
                        </span>
                    </router-link>
                </div>
            </div>
        </nav>

        <!-- user + logout -->
        <div class="shrink-0 p-3 border-t border-white/15 bg-black/15">
            <router-link to="/admin/profile" class="flex items-center gap-3 p-2 rounded-xl hover:bg-white/10 transition">
                <img :src="avatar(admin.user)" class="w-10 h-10 rounded-full object-cover ring-2 ring-white/30" alt="">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-white truncate">{{ admin.user?.name }}</p>
                    <p class="text-[11px] text-white/65">{{ ROLE_LABEL[admin.user?.role] }}</p>
                </div>
            </router-link>
            <button @click="logout"
                class="mt-2 w-full flex items-center justify-center gap-2 py-2.5 rounded-xl text-rose-200 hover:bg-rose-500/20 hover:text-white text-sm font-bold transition cursor-pointer">
                <i class="fa-solid fa-right-from-bracket"></i> লগআউট
            </button>
        </div>
    </aside>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import defaultLogo from '../../../../public/uploads/logo/logo.png';
import AppStorage from '../../Helpers/AppStorage';
import { site } from '../../Helpers/Site';
import { admin, can } from '../../Helpers/AdminStore';
import { avatar, bn, ROLE_LABEL } from '../../Helpers/Format';

defineProps({ isOpen: Boolean });
defineEmits(['close']);

const route = useRoute();
const router = useRouter();

const ALL = ['admin', 'editor', 'reporter'];
const STAFF = ['admin', 'editor'];
const ADMIN = ['admin'];

const sections = [
    {
        title: '',
        items: [
            { to: '/admin', label: 'ড্যাশবোর্ড', icon: 'fa-solid fa-gauge-high', color: 'text-sky-400', bg: 'bg-sky-500', roles: ALL, match: (p) => p === '/admin' },
        ],
    },
    {
        title: 'কন্টেন্ট ম্যানেজমেন্ট',
        items: [
            { to: '/admin/news', label: 'সব খবর', icon: 'fa-solid fa-newspaper', color: 'text-amber-400', bg: 'bg-amber-500', roles: ALL, match: (p) => p.startsWith('/admin/news') && p !== '/admin/news/create' },
            { to: '/admin/news/create', label: 'নতুন খবর লিখুন', icon: 'fa-solid fa-pen-nib', color: 'text-rose-400', bg: 'bg-rose-500', roles: ALL, match: (p) => p === '/admin/news/create' },
            { to: '/admin/categories', label: 'ক্যাটাগরি', icon: 'fa-solid fa-layer-group', color: 'text-emerald-400', bg: 'bg-emerald-500', roles: ADMIN, match: (p) => p.startsWith('/admin/categories') },
            { to: '/admin/sub-categories', label: 'সাব ক্যাটাগরি', icon: 'fa-solid fa-list-check', color: 'text-violet-400', bg: 'bg-violet-500', roles: ADMIN, match: (p) => p.startsWith('/admin/sub-categories') },
            { to: '/admin/divisions', label: 'বিভাগ', icon: 'fa-solid fa-earth-asia', color: 'text-indigo-400', bg: 'bg-indigo-500', roles: ADMIN, match: (p) => p.startsWith('/admin/divisions') },
            { to: '/admin/tags', label: 'ট্যাগ', icon: 'fa-solid fa-tags', color: 'text-pink-400', bg: 'bg-pink-500', roles: STAFF, match: (p) => p.startsWith('/admin/tags') },
        ],
    },
    {
        title: 'মিডিয়া গ্যালারি',
        items: [
            { to: '/admin/photo-gallery', label: 'ফটো গ্যালারি', icon: 'fa-solid fa-images', color: 'text-cyan-400', bg: 'bg-cyan-500', roles: STAFF, match: (p) => p.startsWith('/admin/photo-gallery') },
            { to: '/admin/video-gallery/index', label: 'ভিডিও গ্যালারি', icon: 'fa-solid fa-circle-play', color: 'text-red-400', bg: 'bg-red-500', roles: STAFF, match: (p) => p.startsWith('/admin/video-gallery') },
        ],
    },
    {
        title: 'ইউজার ইন্টারঅ্যাকশন',
        items: [
            { to: '/admin/comments', label: 'খবরের মন্তব্য', icon: 'fa-solid fa-comments', color: 'text-blue-400', bg: 'bg-blue-500', roles: STAFF, badge: 'pendingComments', match: (p) => p.startsWith('/admin/comments') },
            { to: '/admin/messages', label: 'কন্টাক্ট মেসেজ', icon: 'fa-solid fa-envelope', color: 'text-fuchsia-400', bg: 'bg-fuchsia-500', roles: STAFF, badge: 'unreadMessages', match: (p) => p.startsWith('/admin/messages') },
        ],
    },
    {
        title: 'মার্কেটিং',
        items: [
            { to: '/admin/advertisements', label: 'বিজ্ঞাপন', icon: 'fa-solid fa-rectangle-ad', color: 'text-orange-400', bg: 'bg-orange-500', roles: ADMIN, match: (p) => p.startsWith('/admin/advertisements') },
            { to: '/admin/polls', label: 'অনলাইন জরিপ', icon: 'fa-solid fa-square-poll-vertical', color: 'text-lime-400', bg: 'bg-lime-500', roles: STAFF, match: (p) => p.startsWith('/admin/polls') },
        ],
    },
    {
        title: 'সিস্টেম',
        items: [
            { to: '/admin/users', label: 'ইউজার ম্যানেজমেন্ট', icon: 'fa-solid fa-user-gear', color: 'text-slate-300', bg: 'bg-slate-500', roles: ADMIN, match: (p) => p.startsWith('/admin/users') },
            { to: '/admin/settings', label: 'জেনারেল সেটিংস', icon: 'fa-solid fa-gears', color: 'text-slate-300', bg: 'bg-slate-500', roles: ADMIN, match: (p) => p === '/admin/settings' },
            { to: '/admin/settings/theme', label: 'থিম ও কালার', icon: 'fa-solid fa-palette', color: 'text-pink-300', bg: 'bg-pink-500', roles: ADMIN, match: (p) => p.startsWith('/admin/settings/theme') },
            { to: '/admin/settings/seo', label: 'এসইও সেটিংস', icon: 'fa-solid fa-magnifying-glass-chart', color: 'text-green-300', bg: 'bg-green-500', roles: ADMIN, match: (p) => p.startsWith('/admin/settings/seo') },
        ],
    },
];

const visibleSections = computed(() =>
    sections
        .map((s) => ({ ...s, items: s.items.filter((i) => can(...i.roles)) }))
        .filter((s) => s.items.length)
);

const isActive = (item) => item.match(route.path);

const badge = (item) => {
    const n = item.badge ? admin[item.badge] : 0;
    return n > 0 ? bn(n > 99 ? '99+' : n) : '';
};

function logout() {
    window.axios.post('/api/admin/logout')
        .catch(() => { })
        .finally(() => {
            AppStorage.clear();
            router.push({ name: 'adminLogin' });
        });
}
</script>

<style scoped>
.scrollbar-thin::-webkit-scrollbar { width: 4px; }
.scrollbar-thin::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, .12); border-radius: 10px; }
</style>
