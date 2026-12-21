<template>
    <div v-if="show" @click.self="$emit('close')"
        class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full overflow-hidden flex flex-col">
            <!-- Modal header -->
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                    <i class="fa-regular fa-image text-accent"></i>
                    নিউজ কার্ড প্রিভিউ
                </h3>
                <button type="button" @click="$emit('close')"
                    class="w-8 h-8 rounded-full hover:bg-gray-100 flex items-center justify-center text-gray-500 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Body: Left Design Menu + Right Canvas Preview -->
            <div class="flex flex-col md:flex-row bg-gray-100 max-h-[78vh] overflow-y-auto">
                <!-- Left menu -->
                <aside class="w-full md:w-52 shrink-0 bg-white border-b md:border-b-0 md:border-r border-gray-200 p-3 flex md:flex-col gap-2">
                    <p class="hidden md:block text-[11px] font-bold text-gray-400 uppercase tracking-wider px-2 mb-1">
                        ডিজাইন বেছে নিন
                    </p>
                    <button v-for="d in designs" :key="d.id" type="button" @click="design = d.id"
                        :class="design === d.id
                            ? 'bg-primary text-white border-primary shadow-sm'
                            : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                        class="flex-1 md:flex-none text-left px-3 py-2.5 rounded-xl border transition cursor-pointer flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-full text-xs font-extrabold flex items-center justify-center shrink-0"
                            :class="design === d.id ? 'bg-white/20 text-white' : 'bg-gray-200 text-gray-700'">
                            {{ d.num }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold leading-tight truncate">{{ d.label }}</p>
                            <p class="text-[10px] opacity-75 truncate hidden md:block">{{ d.sub }}</p>
                        </div>
                    </button>

                    <!-- Headline font size slider -->
                    <div class="pt-3 mt-1 border-t border-gray-100 space-y-2">
                        <div class="flex items-center justify-between px-1">
                            <span class="text-[11px] font-bold text-gray-500">শিরোনামের সাইজ</span>
                            <span class="text-[11px] font-extrabold text-primary">{{ titleSize }}px</span>
                        </div>
                        <input v-model.number="titleSize" type="range" min="30" max="64" step="1"
                            class="w-full accent-primary cursor-pointer">
                    </div>

                    <!-- Badge text selector (Design 2) -->
                    <div v-if="design === 'design2'" class="pt-3 mt-1 border-t border-gray-100 space-y-2">
                        <p class="text-[11px] font-bold text-gray-500 px-1">ব্যাজ টেক্সট</p>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button v-for="b in badgePresets" :key="b.value" type="button"
                                @click="badgeMode = b.value; customBadge = ''"
                                :class="badgeMode === b.value && !customBadge
                                    ? 'bg-accent text-white border-accent'
                                    : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                                class="px-2 py-1.5 rounded-lg border text-[11px] font-bold truncate cursor-pointer transition">
                                {{ b.label }}
                            </button>
                        </div>
                        <input v-model="customBadge" type="text" placeholder="অথবা নিজে লিখুন..."
                            class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 bg-gray-50 text-xs outline-none focus:bg-white focus:border-primary">
                    </div>

                    <!-- Color variants for Design 3 -->
                    <div v-if="design === 'design3'" class="hidden md:block pt-3 mt-2 border-t border-gray-100 space-y-1.5">
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider px-1">কালার</p>
                        <button v-for="v in variants" :key="v.id" type="button" @click="variant = v.id"
                            :class="variant === v.id ? 'bg-accent text-white border-accent' : 'bg-gray-50 text-gray-700 border-gray-200'"
                            class="w-full text-left px-3 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer">
                            {{ v.label }}
                        </button>
                    </div>
                </aside>

                <!-- Right preview -->
                <div class="flex-1 p-4 sm:p-6 flex flex-col items-center justify-center gap-3">
                    <div v-if="design === 'design3'" class="flex md:hidden items-center gap-2 text-xs">
                        <button v-for="v in variants" :key="v.id" type="button" @click="variant = v.id"
                            class="px-3 py-1 rounded-full font-medium border cursor-pointer"
                            :class="variant === v.id ? 'bg-accent text-white border-accent' : 'bg-white text-gray-700 border-gray-300'">
                            {{ v.label }}
                        </button>
                    </div>

                    <div class="relative rounded-xl overflow-hidden shadow-lg bg-white max-w-full">
                        <canvas ref="canvasRef" :width="canvasW" :height="canvasH"
                            class="block max-w-full max-h-[60vh] w-auto h-auto"></canvas>
                    </div>
                </div>
            </div>

            <!-- Modal footer -->
            <div class="flex items-center justify-end gap-3 px-5 py-3.5 border-t border-gray-200 bg-white">
                <button type="button" @click="$emit('close')"
                    class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-medium cursor-pointer">
                    বন্ধ করুন
                </button>
                <button type="button" @click="downloadCard" :disabled="downloading"
                    class="px-5 py-2 rounded-lg bg-accent hover:bg-primary text-white text-sm font-bold flex items-center gap-2 transition cursor-pointer disabled:opacity-60">
                    <i class="fa-solid fa-download"></i>
                    {{ downloading ? 'তৈরি হচ্ছে...' : 'ডাউনলোড করুন' }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue';
import { site } from '../../Helpers/Site';
import { formatDate } from '../../Helpers/Format';
import defaultLogo from '../../../../public/uploads/logo/logo.png';

const props = defineProps({
    show: { type: Boolean, default: false },
    news: { type: Object, default: null },
});

defineEmits(['close']);

const designs = [
    { id: 'design1', num: '১', label: 'ডিজাইন ১', sub: 'ক্লাসিক ফটোকার্ড' },
    { id: 'design2', num: '২', label: 'ডিজাইন ২', sub: 'ব্রেকিং ও বিস্তারিত' },
    { id: 'design3', num: '৩', label: 'ডিজাইন ৩', sub: 'মডার্ন পোর্টাল' },
];

const variants = [
    { id: 'theme', label: 'থিম কার্ড' },
    { id: 'light', label: 'হালকা কার্ড' },
    { id: 'dark', label: 'ডার্ক কার্ড' },
];

const design = ref('design1');
const variant = ref('theme');
const titleSize = ref(48);
const badgeMode = ref('category');
const customBadge = ref('');
const canvasRef = ref(null);

const badgePresets = [
    { value: 'category', label: 'ক্যাটাগরি' },
    { value: 'ব্রেকিং নিউজ', label: 'ব্রেকিং নিউজ' },
    { value: 'তাজা নিউজ', label: 'তাজা নিউজ' },
    { value: 'বিশেষ সংবাদ', label: 'বিশেষ সংবাদ' },
];

const badgeLabel = computed(() => {
    if (customBadge.value.trim()) return customBadge.value.trim();
    if (badgeMode.value === 'category') {
        return props.news?.category?.name || 'সর্বশেষ সংবাদ';
    }
    return badgeMode.value;
});
const downloading = ref(false);

const canvasW = 1080;
const canvasH = computed(() => (design.value === 'design3' ? 1350 : 1080));

function loadImg(src) {
    return new Promise((resolve) => {
        if (!src) return resolve(null);
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = src;
    });
}

function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

function wrapLines(ctx, text, maxWidth, maxLines = 4) {
    const words = String(text || '').trim().split(/\s+/);
    const lines = [];
    let current = '';

    for (const word of words) {
        const test = current ? `${current} ${word}` : word;
        if (ctx.measureText(test).width <= maxWidth) {
            current = test;
        } else {
            if (current) lines.push(current);
            current = word;
            if (lines.length === maxLines) break;
        }
    }
    if (current && lines.length < maxLines) lines.push(current);
    if (lines.length === maxLines && words.length > 0) {
        const last = lines[maxLines - 1];
        if (ctx.measureText(last).width > maxWidth - 20) {
            lines[maxLines - 1] = last.slice(0, -3) + '...';
        }
    }
    return lines;
}

function stripHtml(html) {
    const div = document.createElement('div');
    div.innerHTML = html || '';
    return (div.textContent || div.innerText || '').replace(/\s+/g, ' ').trim();
}

function resolveNewsImage() {
    const rawImg = props.news?.image ? String(props.news.image).trim() : '';
    if (!rawImg) return null;
    return /^(https?:|data:|\/)/i.test(rawImg) ? rawImg : `/${rawImg}`;
}

function drawCoverImage(ctx, img, x, y, w, h, fallbackBg) {
    if (img) {
        const scale = Math.max(w / img.width, h / img.height);
        const dw = img.width * scale;
        const dh = img.height * scale;
        ctx.save();
        ctx.beginPath();
        ctx.rect(x, y, w, h);
        ctx.clip();
        ctx.drawImage(img, x + (w - dw) / 2, y + (h - dh) / 2, dw, dh);
        ctx.restore();
    } else {
        ctx.fillStyle = fallbackBg;
        ctx.fillRect(x, y, w, h);
    }
}

function drawBrandStrip(ctx, logoImg, y, h, siteName, tagline) {
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, y, 1080, h);

    if (logoImg) {
        const size = h - 22;
        const lx = 70;
        const ly = y + 11;
        const scale = Math.min(size / logoImg.width, size / logoImg.height);
        const lw = logoImg.width * scale;
        const lh = logoImg.height * scale;
        ctx.drawImage(logoImg, lx + (size - lw) / 2, ly + (size - lh) / 2, lw, lh);
    }

    ctx.textAlign = 'right';
    ctx.fillStyle = '#0f172a';
    ctx.font = 'bold 42px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    ctx.fillText(siteName, 1010, y + h / 2 + 4);

    if (tagline) {
        ctx.fillStyle = '#475569';
        ctx.font = '20px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
        ctx.fillText(tagline, 1010, y + h / 2 + 34);
    }
    ctx.textAlign = 'left';
}

function drawBottomRedBar(ctx, y, h, siteName) {
    ctx.fillStyle = '#c8102e';
    ctx.fillRect(0, y, 1080, h);

    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 26px sans-serif';
    ctx.fillText(window.location.host, 45, y + 40);

    // Center bright red pill
    roundRect(ctx, 355, y + 8, 370, h - 16, (h - 16) / 2);
    ctx.fillStyle = '#ef233c';
    ctx.fill();
    ctx.fillStyle = '#ffffff';
    ctx.textAlign = 'center';
    ctx.font = 'bold 25px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    ctx.fillText('বিস্তারিত কমেন্টে', 540, y + 39);

    // Right site name with play badge
    ctx.textAlign = 'right';
    ctx.font = 'bold 24px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    ctx.fillText(`▶  ${siteName}`, 1035, y + 39);
    ctx.textAlign = 'left';
}

async function drawDesign1(ctx, logoImg, newsImg) {
    const W = 1080;
    const H = 1080;
    const siteName = site.settings?.site_name || 'রেলওয়ে নিউজ বিডি';
    const tagline = site.settings?.tagline || 'সঠিক সংবাদ সবার আগে';

    // Top photo (0..540)
    drawCoverImage(ctx, newsImg, 0, 0, W, 540, '#1e3a5f');

    // Red divider line
    ctx.fillStyle = '#d7262d';
    ctx.fillRect(0, 536, W, 8);

    // White brand strip (544..684)
    drawBrandStrip(ctx, logoImg, 544, 140, siteName, tagline);

    // Dark navy body (684..1018)
    ctx.fillStyle = '#07223e';
    ctx.fillRect(0, 684, W, 334);

    // Golden centered headline
    const fs = titleSize.value;
    const lh = Math.round(fs * 1.35);
    ctx.textAlign = 'center';
    ctx.fillStyle = '#f5c451';
    ctx.font = `bold ${fs}px "Noto Sans Bengali", "SolaimanLipi", sans-serif`;
    const lines = wrapLines(ctx, props.news.title, W - 120, 4);
    const totalH = lines.length * lh;
    let ty = Math.max(684 + fs + 28, 684 + (256 - totalH) / 2 + fs);
    for (const line of lines) {
        ctx.fillText(line, W / 2, ty);
        ty += lh;
    }

    // White date
    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 30px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    ctx.fillText(formatDate(props.news.created_at), W / 2, 975);
    ctx.textAlign = 'left';

    // Bottom red bar (1018..1080)
    drawBottomRedBar(ctx, 1018, H - 1018, siteName);
}

async function drawDesign2(ctx, logoImg, newsImg) {
    const W = 1080;
    const H = 1080;
    const siteName = site.settings?.site_name || 'রেলওয়ে নিউজ বিডি';
    const tagline = site.settings?.tagline || 'সঠিক সংবাদ সবার আগে';

    // Top photo (0..380)
    drawCoverImage(ctx, newsImg, 0, 0, W, 380, '#1e3a5f');

    // Top-left red badge on photo
    const badgeText = badgeLabel.value;
    ctx.font = 'bold 26px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    const topBw = Math.max(200, ctx.measureText(badgeText).width + 44);
    roundRect(ctx, 0, 26, topBw, 48, 8);
    ctx.fillStyle = '#d7262d';
    ctx.fill();
    ctx.fillStyle = '#ffffff';
    ctx.fillText(badgeText, 20, 59);

    // Red divider line
    ctx.fillStyle = '#d7262d';
    ctx.fillRect(0, 376, W, 8);

    // White brand strip (384..504)
    drawBrandStrip(ctx, logoImg, 384, 120, siteName, tagline);

    // Dark navy body (504..1018)
    ctx.fillStyle = '#07223e';
    ctx.fillRect(0, 504, W, 514);

    // Center red tag box
    ctx.font = 'bold 32px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    const bw = Math.max(250, ctx.measureText(badgeText).width + 60);
    roundRect(ctx, (W - bw) / 2, 524, bw, 54, 6);
    ctx.fillStyle = '#c8102e';
    ctx.fill();
    ctx.strokeStyle = 'rgba(255,255,255,0.65)';
    ctx.lineWidth = 2;
    ctx.stroke();

    ctx.textAlign = 'center';
    ctx.fillStyle = '#ffffff';
    ctx.fillText(badgeText, W / 2, 562);

    // Headline (first line golden, rest white)
    const fs2 = Math.min(titleSize.value, 54);
    const lh2 = Math.round(fs2 * 1.3);
    ctx.font = `bold ${fs2}px "Noto Sans Bengali", "SolaimanLipi", sans-serif`;
    const lines = wrapLines(ctx, props.news.title, W - 100, 3);
    let ty = 648;
    lines.forEach((line, idx) => {
        ctx.fillStyle = idx === 0 ? '#f5c451' : '#ffffff';
        ctx.fillText(line, W / 2, ty);
        ty += lh2;
    });

    // Excerpt snippet with crisp readable white text inside subtle highlight box
    const bodyText = props.news.excerpt || stripHtml(props.news.content);
    if (bodyText) {
        ctx.font = '600 29px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
        const subLines = wrapLines(ctx, bodyText, W - 140, 2);
        const boxY = Math.max(ty + 6, 790);
        const boxH = subLines.length * 42 + 28;
        roundRect(ctx, 54, boxY, W - 108, boxH, 12);
        ctx.fillStyle = 'rgba(255, 255, 255, 0.08)';
        ctx.fill();
        ctx.strokeStyle = 'rgba(245, 196, 81, 0.45)';
        ctx.lineWidth = 2;
        ctx.stroke();

        let sy = boxY + 42;
        ctx.fillStyle = '#ffffff';
        for (const sl of subLines) {
            ctx.fillText(sl, W / 2, sy);
            sy += 42;
        }
    }

    // Golden date
    ctx.fillStyle = '#f5c451';
    ctx.font = 'bold 30px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    ctx.fillText(formatDate(props.news.created_at), W / 2, 982);
    ctx.textAlign = 'left';

    // Bottom red bar (1018..1080)
    drawBottomRedBar(ctx, 1018, H - 1018, siteName);
}

async function drawDesign3(ctx, logoImg, newsImg) {
    const W = 1080;
    const H = 1350;

    const theme = site.settings?.theme || {};
    const primary = theme.primary || '#0e4c66';
    const accent = theme.accent || '#16769c';

    const isDark = variant.value === 'dark';
    const isTheme = variant.value === 'theme';

    const bg = isTheme ? primary : isDark ? '#0f172a' : '#ffffff';
    const titleColor = isTheme || isDark ? '#ffffff' : '#0f172a';
    const mutedColor = isTheme || isDark ? 'rgba(255,255,255,0.78)' : '#475569';
    const badgeBg = isTheme ? accent : primary;
    const footerBg = isTheme ? 'rgba(0,0,0,0.22)' : isDark ? '#1e293b' : '#f1f5f9';

    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = accent;
    ctx.fillRect(0, 0, W, 14);

    const pad = 64;
    if (logoImg) {
        roundRect(ctx, pad, 52, 110, 110, 20);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.save();
        roundRect(ctx, pad + 8, 60, 94, 94, 14);
        ctx.clip();
        const scale = Math.min(94 / logoImg.width, 94 / logoImg.height);
        const lw = logoImg.width * scale;
        const lh = logoImg.height * scale;
        ctx.drawImage(logoImg, pad + 8 + (94 - lw) / 2, 60 + (94 - lh) / 2, lw, lh);
        ctx.restore();
    }

    const textStartX = logoImg ? pad + 134 : pad;
    ctx.fillStyle = titleColor;
    ctx.font = 'bold 38px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    ctx.fillText(site.settings?.site_name || 'রেলওয়ে নিউজ বিডি', textStartX, 102);

    ctx.fillStyle = mutedColor;
    ctx.font = '24px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    ctx.fillText(formatDate(props.news.created_at), textStartX, 144);

    if (props.news.category?.name) {
        const catText = props.news.category.name;
        ctx.font = 'bold 26px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
        const tw = ctx.measureText(catText).width;
        const bw = tw + 44;
        const bx = W - pad - bw;
        roundRect(ctx, bx, 76, bw, 52, 26);
        ctx.fillStyle = badgeBg;
        ctx.fill();
        ctx.fillStyle = '#ffffff';
        ctx.fillText(catText, bx + 22, 111);
    }

    const imgX = pad;
    const imgY = 200;
    const imgW = W - pad * 2;
    const imgH = 560;

    ctx.save();
    roundRect(ctx, imgX, imgY, imgW, imgH, 24);
    ctx.clip();
    drawCoverImage(ctx, newsImg, imgX, imgY, imgW, imgH, isDark || isTheme ? 'rgba(255,255,255,0.08)' : '#e2e8f0');
    ctx.restore();

    roundRect(ctx, imgX, imgY, imgW, imgH, 24);
    ctx.strokeStyle = isTheme || isDark ? 'rgba(255,255,255,0.18)' : '#cbd5e1';
    ctx.lineWidth = 3;
    ctx.stroke();

    ctx.fillStyle = titleColor;
    const fs3 = titleSize.value;
    const lh3 = Math.round(fs3 * 1.38);
    ctx.font = `bold ${fs3}px "Noto Sans Bengali", "SolaimanLipi", sans-serif`;
    const lines = wrapLines(ctx, props.news.title, W - pad * 2, 4);
    let textY = 845;
    for (const line of lines) {
        ctx.fillText(line, pad, textY);
        textY += lh3;
    }

    ctx.fillStyle = accent;
    roundRect(ctx, pad, 1135, 140, 8, 4);
    ctx.fill();

    ctx.fillStyle = mutedColor;
    ctx.font = '28px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    if (props.news.reporter?.name) {
        ctx.fillText(`রিপোর্টার: ${props.news.reporter.name}`, pad, 1195);
    }

    ctx.fillStyle = footerBg;
    ctx.fillRect(0, H - 105, W, 105);

    ctx.fillStyle = titleColor;
    ctx.font = 'bold 28px sans-serif';
    ctx.fillText(window.location.host, pad, H - 43);

    ctx.fillStyle = mutedColor;
    ctx.font = '26px "Noto Sans Bengali", sans-serif';
    const cta = 'বিস্তারিত পড়তে ভিজিট করুন';
    const ctaW = ctx.measureText(cta).width;
    ctx.fillText(cta, W - pad - ctaW, H - 43);
}

async function drawCard() {
    const canvas = canvasRef.value;
    if (!canvas || !props.news) return;
    const ctx = canvas.getContext('2d');

    const [logoImg, newsImg] = await Promise.all([
        loadImg(site.settings?.logo_url || defaultLogo),
        loadImg(resolveNewsImage()),
    ]);

    if (design.value === 'design1') {
        await drawDesign1(ctx, logoImg, newsImg);
    } else if (design.value === 'design2') {
        await drawDesign2(ctx, logoImg, newsImg);
    } else {
        await drawDesign3(ctx, logoImg, newsImg);
    }
}

watch([() => props.show, () => props.news, design, variant, titleSize, badgeMode, customBadge], async ([show]) => {
    if (show) {
        await nextTick();
        drawCard();
    }
});

async function downloadCard() {
    if (!canvasRef.value || !props.news) return;
    downloading.value = true;
    try {
        await drawCard();
        const link = document.createElement('a');
        link.download = `news-card-${design.value}-${props.news.slug || props.news.id || 'post'}.png`;
        link.href = canvasRef.value.toDataURL('image/png');
        link.click();
    } finally {
        downloading.value = false;
    }
}
</script>
