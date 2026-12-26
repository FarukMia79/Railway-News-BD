<template>
    <div class="w-full font-sans">
        <div class="mb-8">
            <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center"><i class="fa-solid fa-magnifying-glass-chart"></i></span>
                এসইও (SEO) কনফিগারেশন
            </h1>
            <p class="text-sm text-slate-500 mt-2">সার্চ ইঞ্জিন ও সোশ্যাল মিডিয়ায় আপনার সাইট কীভাবে দেখাবে তা ঠিক করুন।</p>
        </div>

        <div v-if="loading" class="space-y-6"><div v-for="i in 3" :key="i" class="h-48 bg-white rounded-3xl border border-slate-100 animate-pulse"></div></div>

        <form v-else @submit.prevent="save" class="space-y-6">

            <!-- google preview -->
            <section class="card">
                <header class="card-head"><i class="fa-brands fa-google text-sky-500"></i> গুগল সার্চ প্রিভিউ (লাইভ)</header>
                <div class="p-6 md:p-8">
                    <div class="max-w-2xl bg-white border border-slate-200 p-4 rounded-xl shadow-sm">
                        <p class="text-[#1a0dab] text-xl font-medium mb-1 line-clamp-1">{{ form.seo_meta_title || 'মেটা টাইটেল এখানে দেখাবে' }}</p>
                        <p class="text-[#006621] text-sm mb-1">{{ origin }}</p>
                        <p class="text-[#4d5156] text-sm leading-relaxed line-clamp-2">{{ form.seo_meta_description || 'মেটা ডেসক্রিপশন এখানে দেখাবে...' }}</p>
                    </div>
                </div>
            </section>

            <!-- meta -->
            <section class="card">
                <header class="card-head"><i class="fa-solid fa-code text-indigo-500"></i> মেটা ইনফরমেশন</header>
                <div class="p-6 md:p-8 space-y-5">
                    <div>
                        <label class="lbl flex justify-between">মেটা টাইটেল <span :class="form.seo_meta_title.length > 60 ? 'text-amber-500' : 'text-slate-400'">{{ form.seo_meta_title.length }}/60</span></label>
                        <input v-model="form.seo_meta_title" type="text" maxlength="120" class="inp font-bold">
                    </div>
                    <div>
                        <label class="lbl flex justify-between">মেটা ডেসক্রিপশন <span :class="form.seo_meta_description.length > 160 ? 'text-amber-500' : 'text-slate-400'">{{ form.seo_meta_description.length }}/160</span></label>
                        <textarea v-model="form.seo_meta_description" rows="3" maxlength="320" class="inp"></textarea>
                    </div>
                    <div>
                        <label class="lbl">মেটা কি-ওয়ার্ডস (কমা দিয়ে আলাদা করুন)</label>
                        <input v-model="form.seo_meta_keywords" type="text" placeholder="news, bangladesh, politics" class="inp">
                    </div>
                </div>
            </section>

            <!-- og -->
            <section class="card">
                <header class="card-head"><i class="fa-solid fa-share-nodes text-pink-500"></i> সোশ্যাল শেয়ার (Open Graph)</header>
                <div class="p-6 md:p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-5">
                        <div>
                            <label class="lbl">শেয়ার টাইটেল</label>
                            <input v-model="form.seo_og_title" type="text" placeholder="ফাঁকা থাকলে মেটা টাইটেল ব্যবহার হবে" class="inp">
                        </div>
                        <div>
                            <label class="lbl">শেয়ার ছবি (OG Image) — ১২০০×৬৩০ আদর্শ</label>
                            <label class="block border-2 border-dashed border-slate-200 rounded-2xl p-4 text-center hover:border-sky-400 transition cursor-pointer">
                                <input type="file" accept="image/*" class="hidden" @change="pickOg">
                                <i class="fa-solid fa-cloud-arrow-up text-2xl text-slate-300"></i>
                                <p class="text-xs font-bold text-slate-400 mt-1">ছবি বেছে নিন (সর্বোচ্চ ২ এমবি)</p>
                            </label>
                            <button v-if="ogPreview" type="button" @click="removeOg" class="text-[11px] text-rose-500 hover:underline mt-2 cursor-pointer">ছবি মুছে ফেলুন</button>
                        </div>
                    </div>
                    <div class="bg-slate-100 rounded-2xl p-4 border border-slate-200">
                        <p class="text-[10px] font-bold text-slate-400 uppercase mb-3 tracking-widest">ফেসবুক প্রিভিউ</p>
                        <div class="bg-white border border-slate-300 rounded overflow-hidden">
                            <div class="bg-slate-200 h-36 flex items-center justify-center overflow-hidden">
                                <img v-if="ogPreview" :src="ogPreview" class="w-full h-full object-cover" alt="">
                                <i v-else class="fa-solid fa-image text-slate-400 text-3xl"></i>
                            </div>
                            <div class="p-3">
                                <p class="text-[10px] text-slate-500 uppercase">{{ host }}</p>
                                <p class="text-sm font-bold text-slate-800 line-clamp-1">{{ form.seo_og_title || form.seo_meta_title || 'শেয়ার টাইটেল' }}</p>
                                <p class="text-xs text-slate-500 line-clamp-2">{{ form.seo_meta_description }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- analytics -->
            <section class="card">
                <header class="card-head"><i class="fa-solid fa-chart-line text-blue-500"></i> ওয়েবমাস্টার, ট্যাগ ও অ্যানালিটিক্স</header>
                <div class="p-6 md:p-8 grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="lbl">Google Tag Manager (GTM ID)</label>
                        <input v-model="form.seo_gtm_id" type="text" placeholder="GTM-XXXXXXX" class="inp font-mono">
                        <p v-if="err('seo_gtm_id')" class="text-rose-500 text-xs mt-1">{{ err('seo_gtm_id') }}</p>
                    </div>
                    <div>
                        <label class="lbl">Google Analytics ID (GA4)</label>
                        <input v-model="form.seo_ga_id" type="text" placeholder="G-XXXXXXXXXX" class="inp font-mono">
                        <p v-if="err('seo_ga_id')" class="text-rose-500 text-xs mt-1">{{ err('seo_ga_id') }}</p>
                    </div>
                    <div>
                        <label class="lbl">Google Search Console ভেরিফিকেশন</label>
                        <input v-model="form.seo_gsc_code" type="text" placeholder='কোড অথবা পুরো <meta ... content="..."> ট্যাগ পেস্ট করুন' class="inp font-mono">
                        <p class="text-[11px] text-slate-400 mt-1">পুরো ট্যাগ পেস্ট করলেও শুধু কোডটুকু সেভ হবে।</p>
                    </div>
                    <div>
                        <label class="lbl">Bing Webmaster ভেরিফিকেশন</label>
                        <input v-model="form.seo_bing_code" type="text" placeholder='কোড অথবা <meta name="msvalidate.01" content="..."> পেস্ট করুন' class="inp font-mono">
                        <p class="text-[11px] text-slate-400 mt-1">পুরো ট্যাগ পেস্ট করলেও শুধু কোডটুকু সেভ হবে।</p>
                    </div>
                    <div>
                        <label class="lbl">Facebook / Meta Pixel ID</label>
                        <input v-model="form.seo_fb_pixel_id" type="text" placeholder="123456789012345" class="inp font-mono">
                        <p v-if="err('seo_fb_pixel_id')" class="text-rose-500 text-xs mt-1">{{ err('seo_fb_pixel_id') }}</p>
                    </div>
                    <div>
                        <label class="lbl">Google AdSense Client ID</label>
                        <input v-model="form.seo_adsense_id" type="text" placeholder="ca-pub-XXXXXXXXXXXXXXXX" class="inp font-mono">
                        <p v-if="err('seo_adsense_id')" class="text-rose-500 text-xs mt-1">{{ err('seo_adsense_id') }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="lbl">কাস্টম হেড স্ক্রিপ্ট / API / ভেরিফিকেশন কোড (&lt;head&gt;)</label>
                        <textarea v-model="form.seo_custom_head" rows="4"
                            placeholder="অতিরিক্ত Google API, Schema JSON-LD, বা যেকোনো <meta>/<script> কোড এখানে পেস্ট করুন..."
                            class="inp font-mono text-xs"></textarea>
                        <p v-if="err('seo_custom_head')" class="text-rose-500 text-xs mt-1">{{ err('seo_custom_head') }}</p>
                    </div>
                </div>
            </section>

            <div class="sticky bottom-4 z-10 bg-white/80 backdrop-blur-md p-4 rounded-2xl border border-slate-100 shadow-2xl flex justify-center">
                <button type="submit" :disabled="saving" class="btn-primary">
                    <i class="fa-solid" :class="saving ? 'fa-circle-notch animate-spin' : 'fa-floppy-disk'"></i>
                    {{ saving ? 'সেভ হচ্ছে...' : 'এসইও সেটিংস আপডেট করুন' }}
                </button>
            </div>
        </form>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { loadSite } from '../../../../Helpers/Site';

const KEYS = [
    'seo_meta_title', 'seo_meta_description', 'seo_meta_keywords', 'seo_og_title',
    'seo_ga_id', 'seo_gtm_id', 'seo_gsc_code', 'seo_bing_code', 'seo_fb_pixel_id', 'seo_adsense_id', 'seo_custom_head',
];
const form = reactive({});
KEYS.forEach((k) => (form[k] = ''));

const loading = ref(true);
const saving = ref(false);
const errors = ref({});
const ogFile = ref(null);
const removeOgFlag = ref(false);
const ogPreview = ref(null);

const origin = window.location.origin;
const host = window.location.host;
const err = (k) => errors.value[k]?.[0];

onMounted(async () => {
    try {
        const { data } = await window.axios.get('/api/settings');
        KEYS.forEach((k) => (form[k] = data.data[k] ?? ''));
        ogPreview.value = data.data.seo_og_image_url;
    } catch (e) {
        window.Notification.error('সেটিংস লোড করা যায়নি');
    } finally {
        loading.value = false;
    }
});

function pickOg(e) {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        window.Notification.image_validation('ছবির সাইজ ২ মেগাবাইটের কম হতে হবে');
        e.target.value = '';
        return;
    }
    ogFile.value = file;
    removeOgFlag.value = false;
    ogPreview.value = URL.createObjectURL(file);
}

function removeOg() {
    ogFile.value = null;
    removeOgFlag.value = true;
    ogPreview.value = null;
}

async function save() {
    saving.value = true;
    errors.value = {};
    const fd = new FormData();
    KEYS.forEach((k) => fd.append(k, form[k] ?? ''));
    if (ogFile.value) fd.append('seo_og_image', ogFile.value);
    if (removeOgFlag.value) fd.append('remove_og_image', '1');

    try {
        await window.axios.post('/api/settings', fd);
        ogFile.value = null;
        removeOgFlag.value = false;
        await loadSite();
        window.Notification.success('এসইও সেটিংস আপডেট হয়েছে');
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {};
            window.Notification.error('ফর্মে ভুল আছে');
        } else {
            window.Notification.error('সেভ করা যায়নি');
        }
    } finally {
        saving.value = false;
    }
}
</script>

<style scoped>
.card { background: #fff; border-radius: 1.5rem; border: 1px solid #f1f5f9; box-shadow: 0 10px 30px -12px rgba(15, 23, 42, .08); overflow: hidden; }
.card-head { background: #f8fafc; padding: 1rem 2rem; border-bottom: 1px solid #f1f5f9; font-weight: 800; color: #334155; display: flex; align-items: center; gap: .6rem; }
.lbl { display: block; font-size: .8rem; font-weight: 700; color: #475569; margin-bottom: .4rem; }
.inp { width: 100%; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: .9rem; padding: .75rem 1rem; outline: none; transition: all .2s; }
.inp:focus { background: #fff; border-color: var(--theme-primary, #143478); box-shadow: 0 0 0 4px color-mix(in srgb, var(--theme-primary, #143478) 12%, transparent); }
.btn-primary { background: linear-gradient(135deg, var(--theme-primary, #143478), var(--theme-secondary, #0d2557)); color: #fff; padding: .9rem 3rem; border-radius: 1rem; font-weight: 800; display: inline-flex; align-items: center; gap: .6rem; box-shadow: 0 10px 25px -8px color-mix(in srgb, var(--theme-primary, #143478) 45%, transparent); cursor: pointer; }
.btn-primary:disabled { opacity: .6; cursor: not-allowed; }
</style>
