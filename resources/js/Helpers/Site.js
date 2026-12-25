// Shared reactive store for public site settings (name, logo, theme, contact ...),
// the navigation menu and breaking news. Used by the website AND the admin panel.
import { reactive } from 'vue';
import { applyTheme } from './Theme';

export const site = reactive({
    loaded: false,
    settings: window.__SITE__ || null,
    menu: [],
    divisions: [],
    breaking: [],
    ads: { header: [], sidebar: [], content_top: [], content_bottom: [] },
});

function sync() {
    const s = site.settings;
    if (!s) return;
    applyTheme(s.theme);

    // keep the browser tab title/favicon in sync (admin pages add their own suffix)
    if (!document.title || document.title === 'Laravel') {
        document.title = s.seo?.meta_title || s.site_name;
    }
    if (s.favicon_url) {
        let link = document.querySelector('link[rel="icon"]');
        if (!link) {
            link = document.createElement('link');
            link.rel = 'icon';
            document.head.appendChild(link);
        }
        link.href = s.favicon_url;
    }
}

export async function loadSite() {
    try {
        const { data } = await window.axios.get('/api/public/site');
        site.settings = data.settings;
        site.menu = data.menu || [];
        site.divisions = data.divisions || [];
        site.breaking = data.breaking || [];
        site.ads = data.ads || site.ads;
        site.loaded = true;
        sync();
    } catch (e) {
        // the site still works with the server-rendered settings
        console.warn('Could not load site settings', e);
    }
}

export function initSite() {
    sync();
    return loadSite();
}
