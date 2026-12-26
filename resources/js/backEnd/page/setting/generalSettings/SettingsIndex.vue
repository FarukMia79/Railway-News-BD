<template>
    <div class="w-full font-sans">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-slate-800 text-white flex items-center justify-center"><i class="fa-solid fa-gears"></i></span>
                    জেনারেল সেটিংস
                </h1>
                <p class="text-sm text-slate-500 mt-1.5">ওয়েবসাইটের নাম, লোগো, যোগাযোগের তথ্য এবং সোশ্যাল লিঙ্ক এখান থেকে ম্যানেজ করুন।</p>
            </div>
        </div>

        <div v-if="loading" class="space-y-6">
            <div v-for="i in 3" :key="i" class="h-48 bg-white rounded-3xl border border-slate-100 animate-pulse"></div>
        </div>

        <form v-else @submit.prevent="save" class="space-y-6">

            <!-- identity -->
            <section class="card">
                <header class="card-head"><i class="fa-solid fa-id-card text-sky-500"></i> সাইটের পরিচয়</header>
                <div class="p-6 md:p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-5">
                        <div>
                            <label class="lbl">ওয়েবসাইটের নাম <span class="text-rose-500">*</span></label>
                            <input v-model="form.site_name" type="text" class="inp font-bold">
                            <p v-if="err('site_name')" class="errtxt">{{ err('site_name') }}</p>
                        </div>
                        <div>
                            <label class="lbl">ট্যাগলাইন (Slogan)</label>
                            <input v-model="form.site_tagline" type="text" class="inp">
                        </div>
                        <div>
                            <label class="lbl">সম্পাদক ও প্রকাশক</label>
                            <input v-model="form.editor_name" type="text" class="inp" placeholder="যেমন: পাভেল">
                        </div>
                        <div>
                            <label class="lbl">ফুটার কপিরাইট লেখা</label>
                            <input v-model="form.footer_text" type="text" class="inp">
                        </div>
                        <div class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3.5">
                            <div>
                                <p class="text-sm font-bold text-slate-800">লোগোর পাশে সাইটের নাম দেখান</p>
                                <p class="text-xs text-slate-500 mt-0.5">বন্ধ করলে হেডারে শুধু লোগো দেখা যাবে, সাইটের নাম লুকানো থাকবে।</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input v-model="form.show_site_name_with_logo" type="checkbox" class="sr-only peer">
                                <div class="w-12 h-6 bg-slate-300 rounded-full peer peer-checked:bg-primary after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-6"></div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <!-- logo -->
                        <div class="upload-box">
                            <p class="upload-title">লোগো</p>
                            <div class="h-20 flex items-center justify-center">
                                <img v-if="logoPreview" :src="logoPreview" class="max-h-20 max-w-full object-contain" alt="">
                                <i v-else class="fa-regular fa-image text-3xl text-slate-300"></i>
                            </div>
                            <label class="upload-btn">
                                <input type="file" accept="image/*" class="hidden" @change="pick($event, 'logo')">
                                <i class="fa-solid fa-cloud-arrow-up"></i> আপলোড
                            </label>
                            <button v-if="logoPreview" type="button" @click="removeImg('logo')" class="text-[11px] text-rose-500 hover:underline cursor-pointer">মুছে ফেলুন</button>
                            <p v-if="err('logo')" class="errtxt">{{ err('logo') }}</p>
                        </div>
                        <!-- favicon -->
                        <div class="upload-box">
                            <p class="upload-title">ফেভিকন</p>
                            <div class="h-20 flex items-center justify-center">
                                <img v-if="faviconPreview" :src="faviconPreview" class="w-12 h-12 object-contain" alt="">
                                <i v-else class="fa-solid fa-globe text-3xl text-slate-300"></i>
                            </div>
                            <label class="upload-btn">
                                <input type="file" accept="image/png,image/jpeg,image/webp,.ico" class="hidden" @change="pick($event, 'favicon')">
                                <i class="fa-solid fa-cloud-arrow-up"></i> আপলোড
                            </label>
                            <button v-if="faviconPreview" type="button" @click="removeImg('favicon')" class="text-[11px] text-rose-500 hover:underline cursor-pointer">মুছে ফেলুন</button>
                            <p v-if="err('favicon')" class="errtxt">{{ err('favicon') }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- contact + social side-by-side on desktop -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
                <!-- contact -->
                <section class="card h-full">
                    <header class="card-head"><i class="fa-solid fa-address-book text-emerald-500"></i> যোগাযোগের তথ্য</header>
                    <div class="p-6 md:p-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="lbl">অফিস ইমেইল</label>
                            <input v-model="form.contact_email" type="email" class="inp">
                            <p v-if="err('contact_email')" class="errtxt">{{ err('contact_email') }}</p>
                        </div>
                        <div>
                            <label class="lbl">ফোন নম্বর</label>
                            <input v-model="form.contact_phone" type="text" class="inp">
                        </div>
                        <div class="md:col-span-2">
                            <label class="lbl">অফিসের ঠিকানা</label>
                            <textarea v-model="form.contact_address" rows="2" class="inp"></textarea>
                        </div>
                    </div>
                </section>

                <!-- social -->
                <section class="card h-full">
                    <header class="card-head justify-between">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-share-nodes text-pink-500"></i> সোশ্যাল মিডিয়া প্রোফাইল</span>
                        <button type="button" @click="addSocial"
                            class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer transition">
                            <i class="fa-solid fa-plus"></i> যোগ করুন
                        </button>
                    </header>
                    <div class="p-6 md:p-8 space-y-3">
                        <div v-if="!socialLinks.length" class="text-center py-8 text-sm text-slate-400 border-2 border-dashed border-slate-200 rounded-2xl">
                            কোনো সোশ্যাল লিংক নেই। উপরে <b>+ যোগ করুন</b> বাটনে ক্লিক করে যোগ করুন।
                        </div>
                        <div v-for="(s, idx) in socialLinks" :key="idx"
                            class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 p-3 rounded-2xl border transition"
                            :class="s.enabled ? 'bg-slate-50/70 border-slate-200' : 'bg-slate-100/60 border-slate-200/70 opacity-60'">
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center shrink-0">
                                    <i :class="platformMeta(s.platform).icon"></i>
                                </span>
                                <select v-model="s.platform" class="bg-white border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-bold text-slate-700 outline-none cursor-pointer">
                                    <option v-for="p in PLATFORMS" :key="p.key" :value="p.key">{{ p.label }}</option>
                                </select>
                            </div>
                            <input v-model.trim="s.url" :type="s.platform === 'whatsapp' ? 'text' : 'url'"
                                :placeholder="s.platform === 'whatsapp' ? 'WhatsApp URL বা নম্বর (017...)' : 'https://...'"
                                class="flex-1 min-w-0 bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm outline-none focus:border-slate-400">
                            <div class="flex items-center justify-end gap-2 shrink-0">
                                <label class="relative inline-flex items-center cursor-pointer" :title="s.enabled ? 'বন্ধ করুন' : 'চালু করুন'">
                                    <input v-model="s.enabled" type="checkbox" class="sr-only peer">
                                    <div class="w-10 h-5 bg-slate-300 rounded-full peer peer-checked:bg-emerald-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-5"></div>
                                </label>
                                <button type="button" @click="removeSocial(idx)"
                                    class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center cursor-pointer transition"
                                    title="মুছে ফেলুন">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- maintenance -->
            <section class="card" :class="form.maintenance_mode ? 'ring-2 ring-rose-300' : ''">
                <div class="p-6 md:p-8 flex flex-col md:flex-row justify-between items-center gap-6">
                    <div class="flex items-start gap-4">
                        <div class="bg-rose-100 p-3 rounded-2xl text-rose-600 mt-1"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                        <div>
                            <h4 class="font-bold text-slate-800">মেইনটেন্যান্স মোড</h4>
                            <p class="text-sm text-slate-400">চালু করলে সাধারণ পাঠকরা সাইটের বদলে "রক্ষণাবেক্ষণ চলছে" পেজ দেখবেন। অ্যাডমিন প্যানেল স্বাভাবিক থাকবে।</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input v-model="form.maintenance_mode" type="checkbox" class="sr-only peer">
                        <div class="w-14 h-7 bg-slate-200 rounded-full peer peer-checked:bg-rose-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:after:translate-x-7"></div>
                    </label>
                </div>
            </section>

            <div class="sticky bottom-4 z-10 bg-white/10 backdrop-blur-sm p-4 rounded-2xl border border-white/80 ring-1 ring-slate-900/10 shadow-[0_8px_30px_rgba(15,23,42,0.12),inset_0_1px_0_rgba(255,255,255,0.7)] flex justify-end">
                <button type="submit" :disabled="saving" class="btn-primary">
                    <i class="fa-solid" :class="saving ? 'fa-circle-notch animate-spin' : 'fa-cloud-arrow-up'"></i>
                    {{ saving ? 'সেভ হচ্ছে...' : 'সব সেটিংস সেভ করুন' }}
                </button>
            </div>
        </form>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { loadSite } from '../../../../Helpers/Site';

const KEYS = ['site_name', 'site_tagline', 'editor_name', 'footer_text', 'contact_email', 'contact_phone', 'contact_address'];

const PLATFORMS = [
    { key: 'facebook',  label: 'Facebook',    icon: 'fa-brands fa-facebook text-blue-600' },
    { key: 'youtube',   label: 'YouTube',     icon: 'fa-brands fa-youtube text-red-600' },
    { key: 'whatsapp',  label: 'WhatsApp',    icon: 'fa-brands fa-whatsapp text-emerald-500' },
    { key: 'twitter',   label: 'Twitter / X', icon: 'fa-brands fa-x-twitter text-slate-800' },
    { key: 'instagram', label: 'Instagram',   icon: 'fa-brands fa-instagram text-pink-600' },
    { key: 'tiktok',    label: 'TikTok',      icon: 'fa-brands fa-tiktok text-slate-900' },
    { key: 'linkedin',  label: 'LinkedIn',    icon: 'fa-brands fa-linkedin text-sky-700' },
    { key: 'telegram',  label: 'Telegram',    icon: 'fa-brands fa-telegram text-sky-500' },
    { key: 'website',   label: 'Website',     icon: 'fa-solid fa-globe text-slate-600' },
];

const socialLinks = ref([]);
const platformMeta = (key) => PLATFORMS.find((p) => p.key === key) || PLATFORMS[PLATFORMS.length - 1];
const addSocial = () => socialLinks.value.push({ platform: 'facebook', url: '', enabled: true });
const removeSocial = (idx) => socialLinks.value.splice(idx, 1);

const form = reactive({ maintenance_mode: false, show_site_name_with_logo: true });
KEYS.forEach((k) => (form[k] = ''));

const loading = ref(true);
const saving = ref(false);
const errors = ref({});

const files = reactive({ logo: null, favicon: null });
const remove = reactive({ logo: false, favicon: false });
const logoPreview = ref(null);
const faviconPreview = ref(null);

const err = (k) => errors.value[k]?.[0];

onMounted(async () => {
    try {
        const { data } = await window.axios.get('/api/settings');
        KEYS.forEach((k) => (form[k] = data.data[k] ?? ''));
        form.maintenance_mode = !!data.data.maintenance_mode;
        form.show_site_name_with_logo = data.data.show_site_name_with_logo !== false;
        socialLinks.value = Array.isArray(data.data.social_links) ? data.data.social_links : [];
        logoPreview.value = data.data.logo_url;
        faviconPreview.value = data.data.favicon_url;
    } catch (e) {
        window.Notification.error('সেটিংস লোড করা যায়নি। মাইগ্রেশন চালিয়েছেন তো?');
    } finally {
        loading.value = false;
    }
});

function pick(e, key) {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        window.Notification.image_validation('ছবির সাইজ ২ মেগাবাইটের কম হতে হবে');
        e.target.value = '';
        return;
    }
    files[key] = file;
    remove[key] = false;
    const url = URL.createObjectURL(file);
    if (key === 'logo') logoPreview.value = url; else faviconPreview.value = url;
}

function removeImg(key) {
    files[key] = null;
    remove[key] = true;
    if (key === 'logo') logoPreview.value = null; else faviconPreview.value = null;
}

async function save() {
    saving.value = true;
    errors.value = {};

    const fd = new FormData();
    KEYS.forEach((k) => fd.append(k, form[k] ?? ''));
    fd.append('social_links', JSON.stringify(socialLinks.value.filter((s) => s.url?.trim())));
    fd.append('maintenance_mode', form.maintenance_mode ? '1' : '0');
    fd.append('show_site_name_with_logo', form.show_site_name_with_logo ? '1' : '0');
    if (files.logo) fd.append('logo', files.logo);
    if (files.favicon) fd.append('favicon', files.favicon);
    if (remove.logo) fd.append('remove_logo', '1');
    if (remove.favicon) fd.append('remove_favicon', '1');

    try {
        await window.axios.post('/api/settings', fd);
        files.logo = files.favicon = null;
        remove.logo = remove.favicon = false;
        await loadSite();
        window.Notification.success('সেটিংস সেভ হয়েছে');
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {};
            window.Notification.error('ফর্মে ভুল আছে, অনুগ্রহ করে ঠিক করুন');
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
.inp.inp-icon { padding-left: 3rem; }
.inp:focus { background: #fff; border-color: var(--theme-primary, #143478); box-shadow: 0 0 0 4px color-mix(in srgb, var(--theme-primary, #143478) 12%, transparent); }
.errtxt { color: #f43f5e; font-size: .75rem; margin-top: .3rem; }
.upload-box { border: 2px dashed #e2e8f0; border-radius: 1.25rem; padding: 1rem; display: flex; flex-direction: column; align-items: center; gap: .5rem; background: #f8fafc; }
.upload-title { font-size: .65rem; font-weight: 800; letter-spacing: .15em; color: #94a3b8; text-transform: uppercase; }
.upload-btn { font-size: .8rem; font-weight: 700; color: var(--theme-primary, #143478); cursor: pointer; display: inline-flex; align-items: center; gap: .4rem; }
.upload-btn:hover { text-decoration: underline; }
.btn-primary { background: linear-gradient(135deg, var(--theme-primary, #143478), var(--theme-secondary, #0d2557)); color: #fff; padding: .9rem 3rem; border-radius: 1rem; font-weight: 800; display: inline-flex; align-items: center; gap: .6rem; box-shadow: 0 10px 25px -8px color-mix(in srgb, var(--theme-primary, #143478) 45%, transparent); cursor: pointer; transition: transform .15s, opacity .15s; }
.btn-primary:active { transform: scale(.97); }
.btn-primary:disabled { opacity: .6; cursor: not-allowed; }
</style>
