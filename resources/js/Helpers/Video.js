export function parseVideoUrl(url) {
    if (!url || typeof url !== 'string') return null;
    const trimmed = url.trim();
    if (!trimmed) return null;

    // YouTube (watch, youtu.be, shorts, live, embed)
    const ytMatch = trimmed.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/|v\/))([A-Za-z0-9_-]{11})/);
    if (ytMatch && ytMatch[1]) {
        return {
            platform: 'youtube',
            id: ytMatch[1],
            embedUrl: `https://www.youtube.com/embed/${ytMatch[1]}`,
        };
    }

    // Facebook (facebook.com, fb.watch, fb.com)
    if (/^https?:\/\/(?:www\.|m\.|web\.)?(?:facebook\.com|fb\.watch|fb\.com)\/.+/i.test(trimmed)) {
        const fbNum = trimmed.match(/(?:videos|reel|watch\/?\?v=)\/?(\d+)/);
        const id = fbNum ? `fb_${fbNum[1]}` : `fb_${Math.abs(hashCode(trimmed))}`;
        return {
            platform: 'facebook',
            id,
            embedUrl: `https://www.facebook.com/plugins/video.php?href=${encodeURIComponent(trimmed)}&show_text=false&width=560`,
        };
    }

    return null;
}

export function videoEmbedSrc(video) {
    if (!video) return '';
    const parsed = parseVideoUrl(video.video_url);
    if (parsed) return parsed.embedUrl;
    if (video.video_id && !String(video.video_id).startsWith('fb_')) {
        return `https://www.youtube.com/embed/${video.video_id}`;
    }
    return '';
}

export function isFacebookVideo(video) {
    if (!video) return false;
    if (video.video_id && String(video.video_id).startsWith('fb_')) return true;
    return /facebook\.com|fb\.watch|fb\.com/i.test(String(video.video_url || ''));
}

function hashCode(str) {
    let h = 0;
    for (let i = 0; i < str.length; i++) {
        h = (h << 5) - h + str.charCodeAt(i);
        h |= 0;
    }
    return h;
}
