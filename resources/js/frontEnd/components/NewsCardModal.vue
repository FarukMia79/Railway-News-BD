<template>
    <div v-if="show" @click.self="$emit('close')"
        class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-xl w-full overflow-hidden flex flex-col">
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

            <!-- Style selector + Canvas preview -->
            <div class="p-4 sm:p-5 bg-gray-100 flex flex-col items-center gap-3 overflow-y-auto max-h-[75vh]">
                <div class="flex items-center gap-2 text-xs">
                    <button v-for="v in variants" :key="v.id" type="button" @click="variant = v.id"
                        class="px-3 py-1.5 rounded-full font-medium transition cursor-pointer border"
                        :class="variant === v.id
                            ? 'bg-accent text-white border-accent'
                            : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'">
                        {{ v.label }}
                    </button>
                </div>

                <div class="relative rounded-xl overflow-hidden shadow-lg bg-white">
                    <canvas ref="canvasRef" width="1080" height="1350"
                        class="block max-h-[58vh] w-auto h-auto"></canvas>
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
import { ref, watch, nextTick } from 'vue';
import { site } from '../../Helpers/Site';
import { formatDate } from '../../Helpers/Format';
import defaultLogo from '../../../../public/uploads/logo/logo.png';

const props = defineProps({
    show: { type: Boolean, default: false },
    news: { type: Object, default: null },
});

defineEmits(['close']);

const variants = [
    { id: 'theme', label: 'থিম কার্ড' },
    { id: 'light', label: 'হালকা কার্ড' },
    { id: 'dark', label: 'ডার্ক কার্ড' },
];

const variant = ref('theme');
const canvasRef = ref(null);
const downloading = ref(false);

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

async function drawCard() {
    const canvas = canvasRef.value;
    if (!canvas || !props.news) return;

    const ctx = canvas.getContext('2d');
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

    // Background
    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, W, H);

    // Subtle decorative top & bottom accent bar
    ctx.fillStyle = accent;
    ctx.fillRect(0, 0, W, 14);

    // Load logo & news image
    const logoSrc = site.settings?.logo_url || defaultLogo;
    const newsImgSrc = props.news.image ? `/${String(props.news.image).replace(/^\/+/, '')}` : null;
    const [logoImg, newsImg] = await Promise.all([loadImg(logoSrc), loadImg(newsImgSrc)]);

    // Top bar: Logo + Site Name + Date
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

    // Category pill on top right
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

    // News Image box (16:9 area)
    const imgX = pad;
    const imgY = 200;
    const imgW = W - pad * 2;
    const imgH = 560;

    ctx.save();
    roundRect(ctx, imgX, imgY, imgW, imgH, 24);
    ctx.clip();

    if (newsImg) {
        const coverScale = Math.max(imgW / newsImg.width, imgH / newsImg.height);
        const dw = newsImg.width * coverScale;
        const dh = newsImg.height * coverScale;
        ctx.drawImage(newsImg, imgX + (imgW - dw) / 2, imgY + (imgH - dh) / 2, dw, dh);
    } else {
        ctx.fillStyle = isDark || isTheme ? 'rgba(255,255,255,0.08)' : '#e2e8f0';
        ctx.fillRect(imgX, imgY, imgW, imgH);
        ctx.fillStyle = mutedColor;
        ctx.font = 'bold 34px "Noto Sans Bengali", sans-serif';
        const placeholder = site.settings?.site_name || 'সংবাদ';
        const pw = ctx.measureText(placeholder).width;
        ctx.fillText(placeholder, imgX + (imgW - pw) / 2, imgY + imgH / 2);
    }
    ctx.restore();

    // Subtle border around image
    roundRect(ctx, imgX, imgY, imgW, imgH, 24);
    ctx.strokeStyle = isTheme || isDark ? 'rgba(255,255,255,0.18)' : '#cbd5e1';
    ctx.lineWidth = 3;
    ctx.stroke();

    // Headline
    ctx.fillStyle = titleColor;
    ctx.font = 'bold 52px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    const lines = wrapLines(ctx, props.news.title, W - pad * 2, 4);
    let textY = 845;
    for (const line of lines) {
        ctx.fillText(line, pad, textY);
        textY += 72;
    }

    // Accent divider
    ctx.fillStyle = accent;
    roundRect(ctx, pad, 1135, 140, 8, 4);
    ctx.fill();

    // Reporter name
    ctx.fillStyle = mutedColor;
    ctx.font = '28px "Noto Sans Bengali", "SolaimanLipi", sans-serif';
    const reporter = props.news.reporter?.name ? `রিপোর্টার: ${props.news.reporter.name}` : '';
    if (reporter) {
        ctx.fillText(reporter, pad, 1195);
    }

    // Bottom bar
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

watch([() => props.show, () => props.news, variant], async ([show]) => {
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
        link.download = `news-card-${props.news.slug || props.news.id || 'post'}.png`;
        link.href = canvasRef.value.toDataURL('image/png');
        link.click();
    } finally {
        downloading.value = false;
    }
}
</script>
