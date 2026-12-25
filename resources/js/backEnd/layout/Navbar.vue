<template>
    <header class="h-16 shrink-0 bg-white/90 backdrop-blur border-b border-slate-200 flex items-center justify-between px-4 md:px-8 relative z-10">
        <div class="flex items-center gap-3 min-w-0">
            <button @click="$emit('toggle-sidebar')" class="lg:hidden p-2 rounded-lg hover:bg-slate-100 cursor-pointer">
                <i class="fa-solid fa-bars text-lg text-slate-600"></i>
            </button>
            <div class="min-w-0">
                <h2 class="text-lg font-black text-slate-800 truncate leading-tight">{{ pageTitle }}</h2>
                <p class="text-[11px] text-slate-400 hidden sm:block">{{ today }}</p>
            </div>
        </div>

        <div class="flex items-center gap-1 sm:gap-3">
            <!-- view website -->
            <a href="/" target="_blank"
                class="hidden md:flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-bold text-slate-600 hover:bg-slate-100 transition">
                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i> সাইট দেখুন
            </a>

            <!-- notifications -->
            <div class="relative" ref="bellBox">
                <button @click="toggle('bell')"
                    class="relative w-10 h-10 flex items-center justify-center rounded-xl bg-slate-100/70 hover:bg-slate-200/70 text-slate-600 hover:text-slate-900 transition cursor-pointer">
                    <i class="fa-regular fa-bell text-lg"></i>
                    <span v-if="totalNotifications"
                        class="absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center ring-2 ring-white">
                        {{ bn(totalNotifications > 99 ? '99+' : totalNotifications) }}
                    </span>
                </button>

                <transition name="pop">
                    <div v-if="open === 'bell'"
                        class="absolute right-0 mt-2 w-80 max-w-[90vw] bg-white rounded-2xl shadow-2xl border border-slate-100 overflow-hidden">
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                            <p class="font-black text-slate-800">নোটিফিকেশন</p>
                            <span class="text-xs text-slate-400">{{ bn(totalNotifications) }}টি নতুন</span>
                        </div>
                        <div v-if="!admin.items.length" class="py-10 text-center text-sm text-slate-400">
                            <i class="fa-regular fa-bell-slash text-2xl mb-2 block"></i> কোনো নতুন নোটিফিকেশন নেই
                        </div>
                        <ul v-else class="max-h-80 overflow-y-auto divide-y divide-slate-50">
                            <li v-for="n in admin.items" :key="n.type + n.id">
                                <router-link :to="n.type === 'comment' ? `/admin/comments?open=${n.id}` : `/admin/messages/${n.id}/show`"
                                    @click="open = ''" class="flex gap-3 px-4 py-3 hover:bg-slate-50 transition">
                                    <span class="w-9 h-9 rounded-full flex items-center justify-center shrink-0"
                                        :class="n.type === 'comment' ? 'bg-blue-100 text-blue-600' : 'bg-fuchsia-100 text-fuchsia-600'">
                                        <i :class="n.type === 'comment' ? 'fa-solid fa-comment' : 'fa-solid fa-envelope'"></i>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold text-slate-700 truncate">{{ n.title }}</span>
                                        <span class="block text-xs text-slate-500 truncate">{{ n.text }}</span>
                                        <span class="block text-[10px] text-slate-400 mt-0.5">{{ timeAgo(n.created_at) }}</span>
                                    </span>
                                </router-link>
                            </li>
                        </ul>
                        <div class="grid grid-cols-2 border-t border-slate-100 text-center text-xs font-bold">
                            <router-link to="/admin/comments" @click="open = ''" class="py-3 text-blue-600 hover:bg-blue-50">
                                মন্তব্য ({{ bn(admin.pendingComments) }})
                            </router-link>
                            <router-link to="/admin/messages" @click="open = ''" class="py-3 text-fuchsia-600 hover:bg-fuchsia-50 border-l border-slate-100">
                                মেসেজ ({{ bn(admin.unreadMessages) }})
                            </router-link>
                        </div>
                    </div>
                </transition>
            </div>

            <!-- profile -->
            <div class="relative" ref="profileBox">
                <button @click="toggle('profile')" class="flex items-center gap-3 pl-2 pr-1 py-1 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <div class="text-right hidden md:block">
                        <p class="text-sm font-bold text-slate-700 leading-tight">{{ admin.user?.name }}</p>
                        <span class="text-[11px] text-slate-400">{{ ROLE_LABEL[admin.user?.role] }}</span>
                    </div>
                    <img :src="avatar(admin.user)" class="w-10 h-10 rounded-full object-cover ring-2 ring-sky-500/40" alt="Profile">
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 hidden sm:block"></i>
                </button>

                <transition name="pop">
                    <div v-if="open === 'profile'"
                        class="absolute right-0 mt-2 w-60 bg-white rounded-2xl shadow-2xl border border-slate-100 overflow-hidden">
                        <div class="px-4 py-4 bg-slate-50 border-b border-slate-100">
                            <p class="font-black text-slate-800 truncate">{{ admin.user?.name }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ admin.user?.email }}</p>
                        </div>
                        <router-link to="/admin/profile" @click="open = ''" class="flex items-center gap-3 px-4 py-3 text-sm text-slate-600 hover:bg-slate-50">
                            <i class="fa-regular fa-user w-4 text-slate-400"></i> আমার প্রোফাইল
                        </router-link>
                        <router-link v-if="can('admin')" to="/admin/settings" @click="open = ''" class="flex items-center gap-3 px-4 py-3 text-sm text-slate-600 hover:bg-slate-50">
                            <i class="fa-solid fa-gears w-4 text-slate-400"></i> সেটিংস
                        </router-link>
                        <a href="/" target="_blank" class="flex items-center gap-3 px-4 py-3 text-sm text-slate-600 hover:bg-slate-50 md:hidden">
                            <i class="fa-solid fa-globe w-4 text-slate-400"></i> সাইট দেখুন
                        </a>
                        <button @click="logout" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-bold text-rose-600 hover:bg-rose-50 border-t border-slate-100 cursor-pointer">
                            <i class="fa-solid fa-right-from-bracket w-4"></i> লগআউট
                        </button>
                    </div>
                </transition>
            </div>
        </div>
    </header>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppStorage from '../../Helpers/AppStorage';
import { admin, can } from '../../Helpers/AdminStore';
import { avatar, bn, timeAgo, ROLE_LABEL } from '../../Helpers/Format';

defineEmits(['toggle-sidebar']);

const route = useRoute();
const router = useRouter();
const open = ref('');
const bellBox = ref(null);
const profileBox = ref(null);

const TITLES = {
    adminDashboard: 'ড্যাশবোর্ড', adminProfile: 'আমার প্রোফাইল',
    adminNews: 'নিউজ ম্যানেজমেন্ট', adminCreateNews: 'নতুন খবর লিখুন', adminEditNews: 'খবর এডিট', adminShowNews: 'খবর বিস্তারিত',
    adminCategories: 'ক্যাটাগরি', adminCreateCategory: 'নতুন ক্যাটাগরি', adminEditCategory: 'ক্যাটাগরি এডিট',
    adminSubCategories: 'সাব ক্যাটাগরি', adminCreateSubCategory: 'নতুন সাব ক্যাটাগরি', adminEditSubCategory: 'সাব ক্যাটাগরি এডিট',
    adminDivisions: 'বিভাগ', adminCreateDivision: 'নতুন বিভাগ', adminEditDivision: 'বিভাগ এডিট', adminTags: 'ট্যাগ',
    adminPhotoGallery: 'ফটো গ্যালারি', adminPhotoUpload: 'ছবি আপলোড',
    adminVideoCreate: 'নতুন ভিডিও', adminVideoGalleryIndex: 'ভিডিও গ্যালারি', adminVideoEdit: 'ভিডিও এডিট',
    adminComments: 'মন্তব্য ব্যবস্থাপনা', adminMessages: 'ইনবক্স', adminShowMessage: 'বার্তা পড়ুন',
    adminAdvertisements: 'বিজ্ঞাপন', adminCreateAdvertisement: 'নতুন বিজ্ঞাপন', adminEditAdvertisement: 'বিজ্ঞাপন এডিট',
    adminPolls: 'অনলাইন জরিপ', adminCreatePoll: 'নতুন জরিপ', adminEditPoll: 'জরিপ এডিট',
    adminUsers: 'ইউজার ম্যানেজমেন্ট', adminCreateUser: 'নতুন ইউজার', adminEditUser: 'ইউজার এডিট', adminResetPassword: 'পাসওয়ার্ড রিসেট',
    adminSettings: 'জেনারেল সেটিংস', adminThemeSettings: 'থিম ও কালার', adminSeoSettings: 'এসইও সেটিংস',
};

const pageTitle = computed(() => TITLES[route.name] || 'অ্যাডমিন প্যানেল');

const today = computed(() =>
    new Date().toLocaleDateString('bn-BD', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
);

const totalNotifications = computed(() => admin.pendingComments + admin.unreadMessages);

function toggle(name) {
    open.value = open.value === name ? '' : name;
}

function outside(e) {
    if (bellBox.value && !bellBox.value.contains(e.target) && profileBox.value && !profileBox.value.contains(e.target)) {
        open.value = '';
    }
}

onMounted(() => document.addEventListener('click', outside));
onBeforeUnmount(() => document.removeEventListener('click', outside));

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
.pop-enter-active, .pop-leave-active { transition: all .15s ease; }
.pop-enter-from, .pop-leave-to { opacity: 0; transform: translateY(-6px) scale(.98); }
</style>
