// Small formatting helpers (Bangla digits, "x minutes ago", avatars ...)

const BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

export function bn(value) {
    return String(value ?? '').replace(/\d/g, (d) => BN[d]);
}

/** 1250 -> ১.২৫ হা, 1200000 -> ১২ লা (compact, Bangla) */
export function compact(n) {
    n = Number(n) || 0;
    if (n >= 10000000) return bn((n / 10000000).toFixed(1).replace(/\.0$/, '')) + ' কোটি';
    if (n >= 100000) return bn((n / 100000).toFixed(1).replace(/\.0$/, '')) + ' লাখ';
    if (n >= 1000) return bn((n / 1000).toFixed(1).replace(/\.0$/, '')) + ' হাজার';
    return bn(n);
}

export function num(n) {
    return bn((Number(n) || 0).toLocaleString('en-US'));
}

export function timeAgo(iso) {
    if (!iso) return '';
    const diff = Math.floor((Date.now() - new Date(iso).getTime()) / 1000);
    if (diff < 45) return 'এইমাত্র';
    if (diff < 3600) return bn(Math.floor(diff / 60) || 1) + ' মিনিট আগে';
    if (diff < 86400) return bn(Math.floor(diff / 3600)) + ' ঘণ্টা আগে';
    if (diff < 86400 * 30) return bn(Math.floor(diff / 86400)) + ' দিন আগে';
    return formatDate(iso);
}

const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

export function formatDate(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    return `${bn(d.getDate())} ${MONTHS[d.getMonth()]} ${bn(d.getFullYear())}`;
}

export function formatDateShort(iso) {
    const d = new Date(iso);
    return `${bn(d.getDate())} ${MONTHS[d.getMonth()].slice(0, 3)}`;
}

export function formatDateTime(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    let h = d.getHours();
    const m = String(d.getMinutes()).padStart(2, '0');
    const ap = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    return `${formatDate(iso)}, ${bn(h)}:${bn(m)} ${ap}`;
}

export function avatar(user, size = 80) {
    if (user?.image_url) return user.image_url;
    if (user?.image) return user.image.startsWith('http') ? user.image : '/' + user.image;
    const name = encodeURIComponent(user?.name || 'User');
    return `https://ui-avatars.com/api/?background=003557&color=fff&size=${size}&name=${name}`;
}

export const ROLE_LABEL = { admin: 'সুপার অ্যাডমিন', editor: 'সম্পাদক', reporter: 'রিপোর্টার' };
