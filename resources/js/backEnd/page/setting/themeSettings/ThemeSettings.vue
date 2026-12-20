<template>
    <div class="w-full font-sans">
        <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-pink-500 to-orange-400 text-white flex items-center justify-center"><i class="fa-solid fa-palette"></i></span>
                    থিম ও কালার
                </h1>
                <p class="text-sm text-slate-500 mt-2">ওয়েবসাইটের (ফ্রন্টএন্ড) রং এখান থেকে বদলান। সেভ করলেই পাঠকরা নতুন রং দেখতে পাবেন।</p>
            </div>
            <a href="/" target="_blank" class="text-sm font-bold text-sky-600 hover:underline inline-flex items-center gap-2">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> লাইভ সাইট দেখুন
            </a>
        </div>

        <div v-if="loading" class="h-96 bg-white rounded-3xl border border-slate-100 animate-pulse"></div>

        <div v-else class="grid grid-cols-1 xl:grid-cols-5 gap-6">
            <!-- controls -->
            <div class="xl:col-span-2 space-y-6">
                <!-- presets -->
                <section class="card">
                    <header class="card-head"><i class="fa-solid fa-swatchbook text-pink-500"></i> রেডিমেড থিম</header>
                    <div class="p-5 grid grid-cols-2 gap-3">
                        <button v-for="p in PRESETS" :key="p.key" type="button" @click="usePreset(p)"
                            :class="form.preset === p.key ? 'border-sky-500 ring-4 ring-sky-500/10' : 'border-slate-200 hover:border-slate-300'"
                            class="text-left rounded-2xl border-2 p-3 transition cursor-pointer bg-white">
                            <div class="flex h-8 rounded-lg overflow-hidden mb-2">
                                <span v-for="c in Object.values(p.colors)" :key="c" class="flex-1" :style="{ background: c }"></span>
                            </div>
                            <p class="text-sm font-bold text-slate-700 flex items-center justify-between">
                                {{ p.name }}
                                <i v-if="form.preset === p.key" class="fa-solid fa-circle-check text-sky-500"></i>
                            </p>
                        </button>
                    </div>
                </section>

                <!-- custom colors -->
                <section class="card">
                    <header class="card-head"><i class="fa-solid fa-eye-dropper text-sky-500"></i> নিজের পছন্দের রং
                        <span v-if="form.preset === 'custom'" class="ml-auto text-[10px] bg-violet-100 text-violet-700 px-2 py-0.5 rounded-full font-black">CUSTOM</span>
                    </header>
                    <div class="p-5 space-y-4">
                        <div v-for="f in FIELDS" :key="f.key">
                            <div class="flex items-center gap-3">
                                <label class="relative w-12 h-12 rounded-xl overflow-hidden border-2 border-white shadow ring-1 ring-slate-200 cursor-pointer shrink-0" :style="{ background: colors[f.key] }">
                                    <input type="color" v-model="colors[f.key]" @input="touch" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full">
                                </label>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-slate-700">{{ f.label }}</p>
                                    <p class="text-[11px] text-slate-400">{{ f.hint }}</p>
                                </div>
                                <input :value="colors[f.key]" @input="setHex(f.key, $event.target.value)" maxlength="7"
                                    class="w-24 text-center font-mono text-sm uppercase bg-slate-50 border border-slate-200 rounded-lg py-2 outline-none focus:border-sky-500"
                                    :class="isHex(colors[f.key]) ? '' : 'border-rose-300 text-rose-500'">
                            </div>
                            <p v-if="f.key === 'primary' && lowContrast" class="text-[11px] text-amber-600 mt-1 ml-15">
                                <i class="fa-solid fa-triangle-exclamation"></i> রংটি খুব হালকা, সাদা লেখা পড়তে সমস্যা হতে পারে।
                            </p>
                        </div>
                        <p v-if="err" class="text-rose-500 text-sm">{{ err }}</p>
                    </div>
                </section>
            </div>

            <!-- live preview -->
            <div class="xl:col-span-3">
                <section class="card sticky top-2">
                    <header class="card-head"><i class="fa-solid fa-display text-emerald-500"></i> লাইভ প্রিভিউ
                        <span class="ml-auto text-[11px] font-medium text-slate-400">সেভ করার আগেই দেখুন</span>
                    </header>

                    <div class="p-4 md:p-6 bg-slate-100">
                        <div class="bg-[#f2f2f2] rounded-xl overflow-hidden shadow-lg border border-slate-200 text-[13px]" :style="previewVars">
                            <!-- top bar -->
                            <div class="flex items-center justify-between bg-[#faf6f6] border-b border-slate-200 p-1">
                                <span class="px-3 py-1.5 text-white text-xs font-bold" :style="{ background: 'var(--theme-secondary)' }">English Version</span>
                                <span class="text-[11px] text-slate-500">শনিবার, ১৯ ডিসেম্বর ২০২৬</span>
                                <span class="flex gap-1.5 pr-1">
                                    <i class="w-6 h-6 rounded-full inline-flex items-center justify-center text-white text-[10px] fa-brands fa-facebook-f" :style="{ background: 'var(--theme-secondary)' }"></i>
                                    <i class="w-6 h-6 rounded-full inline-flex items-center justify-center text-white text-[10px] fa-brands fa-x-twitter" :style="{ background: 'var(--theme-secondary)' }"></i>
                                </span>
                            </div>

                            <!-- logo -->
                            <div class="bg-white px-4 py-4 flex items-center justify-between">
                                <p class="text-xl font-black" :style="{ color: 'var(--theme-primary)' }">{{ siteName }}</p>
                                <span class="text-[11px] text-slate-400 italic">{{ tagline }}</span>
                            </div>

                            <!-- ticker + search -->
                            <div class="bg-white px-4 pb-3 flex gap-2 text-xs">
                                <div class="flex flex-1">
                                    <span class="text-white px-3 py-1.5 font-bold" :style="{ background: 'var(--theme-secondary)' }">শিরোনাম :</span>
                                    <span class="flex-1 bg-[#f1f7fb] px-2 py-1.5 border border-slate-200 truncate">
                                        <i class="fa fa-square text-[8px] mr-1" :style="{ color: 'var(--theme-primary-dark)' }"></i>এখানে ব্রেকিং নিউজের শিরোনাম চলবে
                                    </span>
                                </div>
                                <span class="text-white px-3 py-1.5 font-bold" :style="{ background: 'var(--theme-highlight)' }">খুঁজুন</span>
                            </div>

                            <!-- nav -->
                            <div class="bg-white px-4 pb-3">
                                <ul class="flex flex-wrap text-white text-xs" :style="{ background: 'var(--theme-primary)' }">
                                    <li class="px-3 py-2 font-bold" :style="{ background: 'var(--theme-highlight)' }">প্রচ্ছদ</li>
                                    <li v-for="m in ['জাতীয়', 'রাজনীতি', 'অর্থনীতি', 'খেলাধুলা', 'বিনোদন']" :key="m"
                                        class="px-3 py-2 border-l" :style="{ borderColor: 'var(--theme-primary-dark)' }">{{ m }}</li>
                                </ul>
                            </div>

                            <!-- content -->
                            <div class="bg-white px-4 pb-4 grid grid-cols-3 gap-4">
                                <div class="col-span-2">
                                    <div class="flex items-center border-b-2 mb-2" :style="{ borderColor: 'var(--theme-accent)' }">
                                        <span class="text-white px-3 py-1.5 font-bold text-sm" :style="{ background: 'var(--theme-accent)' }"><i class="fa-solid fa-bars mr-1"></i> জাতীয়</span>
                                        <span class="flex-1 py-3" :style="{ background: 'var(--theme-accent-soft)' }"></span>
                                    </div>
                                    <div class="flex gap-3">
                                        <div class="w-24 h-16 rounded bg-gradient-to-br from-slate-300 to-slate-200 shrink-0"></div>
                                        <div>
                                            <p class="font-bold text-slate-800 leading-snug">রাজধানীতে নতুন বাস রুট চালু</p>
                                            <a class="text-xs font-bold" :style="{ color: 'var(--theme-highlight)' }">বিস্তারিত...</a>
                                        </div>
                                    </div>
                                    <div class="flex gap-3 mt-3">
                                        <div class="w-24 h-16 rounded bg-gradient-to-br from-slate-300 to-slate-200 shrink-0"></div>
                                        <div>
                                            <p class="font-bold text-slate-800 leading-snug">শীতের শুরুতেই উত্তরাঞ্চলে কুয়াশা</p>
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold text-white" :style="{ background: 'var(--theme-highlight)' }">বাটন</span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <div class="border-l-4 bg-slate-100 px-2 py-1.5 font-bold text-slate-700 mb-2" :style="{ borderColor: 'var(--theme-accent)' }">ফেসবুকে আমরা</div>
                                    <div class="h-20 rounded bg-slate-100"></div>
                                </div>
                            </div>

                            <!-- footer -->
                            <div class="text-white px-4 py-4 text-center text-xs" :style="{ background: 'var(--theme-footer)' }">
                                <div class="flex justify-center gap-6 pb-3 border-b" :style="{ borderColor: 'var(--theme-footer-line)' }">
                                    <span>আমাদের পরিবার</span><span>ফটো গ্যালারি</span><span>ভিডিও গ্যালারি</span>
                                </div>
                                <p class="pt-3 opacity-80">{{ footerText }}</p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- actions -->
        <div v-if="!loading" class="sticky bottom-4 z-10 mt-6 bg-white/80 backdrop-blur-md p-4 rounded-2xl border border-slate-100 shadow-2xl flex flex-wrap justify-center gap-3">
            <button type="button" @click="resetDefault" :disabled="saving"
                class="px-6 py-3 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 transition cursor-pointer disabled:opacity-60">
                <i class="fa-solid fa-rotate-left mr-2"></i> ডিফল্টে ফিরুন
            </button>
            <button type="button" @click="save" :disabled="saving || !!err" class="btn-primary">
                <i class="fa-solid" :class="saving ? 'fa-circle-notch animate-spin' : 'fa-floppy-disk'"></i>
                {{ saving ? 'সেভ হচ্ছে...' : 'থিম সেভ করুন' }}
            </button>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { PRESETS, DEFAULT_THEME } from '../../../../Helpers/Theme';
import { site, loadSite } from '../../../../Helpers/Site';

const FIELDS = [
    { key: 'primary', label: 'প্রাইমারি কালার', hint: 'মেনু বার ও মূল ব্র্যান্ড রং' },
    { key: 'secondary', label: 'সেকেন্ডারি কালার', hint: 'টপ বার ও শিরোনাম বাটন' },
    { key: 'accent', label: 'অ্যাকসেন্ট কালার', hint: 'সেকশন হেডিং ও হোভার' },
    { key: 'highlight', label: 'হাইলাইট কালার', hint: 'লিংক, সার্চ বাটন, অ্যাক্টিভ মেনু' },
    { key: 'footer', label: 'ফুটার কালার', hint: 'ওয়েবসাইটের ফুটার ব্যাকগ্রাউন্ড' },
];

const loading = ref(true);
const saving = ref(false);
const colors = reactive({ ...DEFAULT_THEME });
const form = reactive({ preset: 'railway' });

const siteName = computed(() => site.settings?.site_name || 'আজকের নিউজ');
const tagline = computed(() => site.settings?.tagline || '');
const footerText = computed(() => site.settings?.footer_text || '');

const isHex = (v) => /^#[0-9a-fA-F]{6}$/.test(v || '');
const err = computed(() => (FIELDS.some((f) => !isHex(colors[f.key])) ? 'সব রঙের HEX কোড সঠিক হতে হবে (যেমন #b30e0e)' : ''));

function luminance(hex) {
    if (!isHex(hex)) return 0;
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
        .map((c) => (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4)));
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}
const lowContrast = computed(() => luminance(colors.primary) > 0.5);

// CSS variables for the preview box only (the real site gets them after saving)
const previewVars = computed(() => ({
    '--theme-primary': colors.primary,
    '--theme-secondary': colors.secondary,
    '--theme-accent': colors.accent,
    '--theme-highlight': colors.highlight,
    '--theme-footer': colors.footer,
    '--theme-primary-dark': `color-mix(in srgb, ${colors.primary} 78%, black)`,
    '--theme-accent-soft': `color-mix(in srgb, ${colors.accent} 12%, white)`,
    '--theme-footer-line': `color-mix(in srgb, ${colors.footer} 78%, white)`,
}));

function usePreset(p) {
    Object.assign(colors, p.colors);
    form.preset = p.key;
}

function setHex(key, value) {
    colors[key] = value.startsWith('#') ? value : '#' + value;
    touch();
}

function touch() {
    // does the current selection still equal a preset?
    const same = PRESETS.find((p) => FIELDS.every((f) => (colors[f.key] || '').toLowerCase() === p.colors[f.key].toLowerCase()));
    form.preset = same ? same.key : 'custom';
}

function fill(theme) {
    FIELDS.forEach((f) => (colors[f.key] = theme[f.key] || DEFAULT_THEME[f.key]));
    form.preset = theme.preset || 'railway';
}

onMounted(async () => {
    try {
        const { data } = await window.axios.get('/api/settings');
        const d = data.data;
        fill({
            preset: d.theme_preset,
            primary: d.theme_primary, secondary: d.theme_secondary, accent: d.theme_accent,
            highlight: d.theme_highlight, footer: d.theme_footer,
        });
    } catch (e) {
        window.Notification.error('থিম সেটিংস লোড করা যায়নি');
    } finally {
        loading.value = false;
    }
});

async function save() {
    if (err.value) return;
    saving.value = true;
    try {
        const fd = new FormData();
        fd.append('theme_preset', form.preset);
        FIELDS.forEach((f) => fd.append('theme_' + f.key, colors[f.key]));
        await window.axios.post('/api/settings', fd);
        await loadSite(); // applies the new colors instantly
        window.Notification.success('থিম সেভ হয়েছে। ওয়েবসাইটে নতুন রং দেখা যাবে।');
    } catch (e) {
        const msg = e.response?.data?.errors ? Object.values(e.response.data.errors)[0][0] : 'সেভ করা যায়নি';
        window.Notification.error(msg);
    } finally {
        saving.value = false;
    }
}

async function resetDefault() {
    const ok = await window.Swal.fire({
        title: 'ডিফল্ট থিমে ফিরবেন?', text: 'বর্তমান রংগুলো মুছে মূল থিম ফিরে আসবে।', icon: 'question',
        showCancelButton: true, confirmButtonText: 'হ্যাঁ, রিসেট করুন', cancelButtonText: 'বাতিল', confirmButtonColor: '#0284c7',
    });
    if (!ok.isConfirmed) return;

    saving.value = true;
    try {
        await window.axios.post('/api/settings/theme/reset');
        fill({ ...DEFAULT_THEME, preset: 'railway' });
        await loadSite();
        window.Notification.success('ডিফল্ট থিম ফিরে এসেছে');
    } catch (e) {
        window.Notification.error('রিসেট করা যায়নি');
    } finally {
        saving.value = false;
    }
}
</script>

<style scoped>
.card { background: #fff; border-radius: 1.5rem; border: 1px solid #f1f5f9; box-shadow: 0 10px 30px -12px rgba(15, 23, 42, .08); overflow: hidden; }
.card-head { background: #f8fafc; padding: 1rem 1.5rem; border-bottom: 1px solid #f1f5f9; font-weight: 800; color: #334155; display: flex; align-items: center; gap: .6rem; }
.btn-primary { background: linear-gradient(135deg, var(--theme-primary, #143478), var(--theme-secondary, #0d2557)); color: #fff; padding: .8rem 2.5rem; border-radius: .9rem; font-weight: 800; display: inline-flex; align-items: center; gap: .6rem; box-shadow: 0 10px 25px -8px color-mix(in srgb, var(--theme-primary, #143478) 45%, transparent); cursor: pointer; transition: transform .15s; }
.btn-primary:active { transform: scale(.97); }
.btn-primary:disabled { opacity: .5; cursor: not-allowed; }
.ml-15 { margin-left: 3.75rem; }
</style>
