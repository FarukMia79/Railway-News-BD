<template>
    <div class="min-h-screen grid lg:grid-cols-2 font-sans bg-slate-50">

        <!-- brand panel -->
        <div class="hidden lg:flex relative overflow-hidden bg-slate-900 text-white p-12 flex-col justify-between">
            <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-sky-500/20 blur-3xl"></div>
            <div class="absolute bottom-0 right-0 w-[28rem] h-[28rem] rounded-full bg-indigo-600/20 blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.04]"
                style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 22px 22px;"></div>

            <div class="relative flex items-center gap-3">
                <img v-if="site.settings?.logo_url" :src="site.settings.logo_url" class="h-12 object-contain bg-white/95 rounded-xl p-2" alt="Logo">
                <template v-else>
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 flex items-center justify-center text-xl shadow-lg">
                        <i class="fa-solid fa-newspaper"></i>
                    </div>
                    <span class="text-2xl font-black tracking-tight">{{ siteName }}</span>
                </template>
            </div>

            <div class="relative max-w-md">
                <h1 class="text-4xl font-black leading-tight">নিউজ পোর্টাল<br>কন্ট্রোল প্যানেল</h1>
                <p class="mt-4 text-slate-400 leading-relaxed">
                    খবর, ক্যাটাগরি, মন্তব্য, বিজ্ঞাপন ও সাইট সেটিংস — সবকিছু এক জায়গা থেকে নিয়ন্ত্রণ করুন।
                </p>
                <ul class="mt-8 space-y-3 text-sm text-slate-300">
                    <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-emerald-400"></i> রিয়েল-টাইম ড্যাশবোর্ড ও পরিসংখ্যান</li>
                    <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-emerald-400"></i> রোল ভিত্তিক নিরাপদ অ্যাক্সেস (অ্যাডমিন / সম্পাদক / রিপোর্টার)</li>
                    <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-emerald-400"></i> এক ক্লিকে ওয়েবসাইটের থিম কালার পরিবর্তন</li>
                </ul>
            </div>

            <p class="relative text-xs text-slate-500">{{ site.settings?.footer_text }}</p>
        </div>

        <!-- form -->
        <div class="flex items-center justify-center p-6 sm:p-10">
            <div class="w-full max-w-md">
                <!-- mobile brand -->
                <div class="lg:hidden text-center mb-8">
                    <img v-if="site.settings?.logo_url" :src="site.settings.logo_url" class="h-12 mx-auto object-contain" alt="Logo">
                    <div v-else class="inline-flex items-center gap-3">
                        <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white flex items-center justify-center"><i class="fa-solid fa-newspaper"></i></span>
                        <span class="text-2xl font-black text-slate-800">{{ siteName }}</span>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-2xl shadow-slate-300/40 border border-slate-100 p-8 sm:p-10">
                    <div class="mb-8">
                        <h2 class="text-2xl font-black text-slate-800 tracking-tight">অ্যাডমিন লগইন</h2>
                        <p class="text-sm text-slate-400 mt-1">আপনার প্যানেলে প্রবেশ করতে তথ্য দিন</p>
                    </div>

                    <div v-if="serverError" class="mb-5 flex items-start gap-3 bg-rose-50 border border-rose-100 text-rose-700 text-sm rounded-xl p-3">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i><span>{{ serverError }}</span>
                    </div>

                    <form @submit.prevent="login" class="space-y-5" novalidate>
                        <div>
                            <label class="text-sm font-bold text-slate-700 mb-1.5 block">ইমেইল ঠিকানা</label>
                            <div class="relative group">
                                <i class="fa-solid fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-sky-500 transition-colors"></i>
                                <input v-model.trim="form.email" type="email" autocomplete="username" placeholder="admin@example.com"
                                    :class="errors.email ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-slate-50'"
                                    class="w-full pl-11 pr-4 py-3.5 border rounded-xl outline-none focus:bg-white focus:ring-4 focus:ring-sky-500/10 focus:border-sky-500 transition-all">
                            </div>
                            <p v-if="errors.email" class="text-rose-500 text-xs mt-1.5">{{ errors.email[0] }}</p>
                        </div>

                        <div>
                            <label class="text-sm font-bold text-slate-700 mb-1.5 block">পাসওয়ার্ড</label>
                            <div class="relative group">
                                <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-sky-500 transition-colors"></i>
                                <input v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="••••••••"
                                    :class="errors.password ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-slate-50'"
                                    class="w-full pl-11 pr-12 py-3.5 border rounded-xl outline-none focus:bg-white focus:ring-4 focus:ring-sky-500/10 focus:border-sky-500 transition-all">
                                <button @click="showPassword = !showPassword" type="button" tabindex="-1"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i :class="showPassword ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye'"></i>
                                </button>
                            </div>
                            <p v-if="errors.password" class="text-rose-500 text-xs mt-1.5">{{ errors.password[0] }}</p>
                        </div>

                        <button type="submit" :disabled="loading"
                            class="w-full bg-gradient-to-r from-sky-600 to-indigo-600 hover:from-sky-500 hover:to-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed text-white py-3.5 rounded-xl font-black text-base shadow-lg shadow-indigo-500/25 transition-all active:scale-[0.98] flex items-center justify-center gap-3 cursor-pointer">
                            <i v-if="loading" class="fa-solid fa-circle-notch animate-spin"></i>
                            <span>{{ loading ? 'যাচাই করা হচ্ছে...' : 'প্যানেলে প্রবেশ করুন' }}</span>
                            <i v-if="!loading" class="fa-solid fa-arrow-right-to-bracket text-sm"></i>
                        </button>
                    </form>

                    <div class="mt-8 text-center">
                        <router-link to="/" class="text-slate-400 hover:text-slate-700 text-sm font-bold inline-flex items-center gap-2 transition">
                            <i class="fa-solid fa-house text-xs"></i> মূল ওয়েবসাইটে ফিরে যান
                        </router-link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import AppStorage from '../../Helpers/AppStorage';
import { site } from '../../Helpers/Site';
import { setUser } from '../../Helpers/AdminStore';

const router = useRouter();

const form = reactive({ email: '', password: '' });
const errors = ref({});
const serverError = ref('');
const showPassword = ref(false);
const loading = ref(false);

const siteName = computed(() => site.settings?.site_name || 'নিউজ পোর্টাল');

onMounted(() => {
    document.title = `অ্যাডমিন লগইন | ${siteName.value}`;
});

async function login() {
    errors.value = {};
    serverError.value = '';
    loading.value = true;

    try {
        const { data } = await window.axios.post('/api/admin/login', form);

        AppStorage.store(data.access_token, data.user);
        window.axios.defaults.headers.common['Authorization'] = `Bearer ${data.access_token}`;
        setUser(data.user);

        window.Notification.success('লগইন সফল হয়েছে');
        router.push({ name: 'adminDashboard' });
    } catch (error) {
        const res = error.response;
        if (!res) {
            serverError.value = 'সার্ভারের সাথে সংযোগ করা যাচ্ছে না।';
        } else if (res.status === 422) {
            errors.value = res.data.errors || {};
        } else if (res.status === 401) {
            serverError.value = res.data.message || 'ইমেইল অথবা পাসওয়ার্ড সঠিক নয়।';
        } else if (res.status === 429) {
            serverError.value = 'অনেকবার চেষ্টা করা হয়েছে। এক মিনিট পর আবার চেষ্টা করুন।';
        } else {
            serverError.value = 'সার্ভারে সমস্যা হয়েছে, আবার চেষ্টা করুন।';
        }
    } finally {
        loading.value = false;
    }
}
</script>
