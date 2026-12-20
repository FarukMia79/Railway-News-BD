// Frontend theme: presets + helper that writes the colors into CSS variables.

export const DEFAULT_THEME = {
    primary: '#143478',
    secondary: '#0d2557',
    accent: '#d7262d',
    highlight: '#1b8a3c',
    footer: '#0b1f4d',
};

export const DEFAULT_PRESET = 'railway';

export const PRESETS = [
    { key: 'railway',  name: 'রেলওয়ে (লোগোর রং)', colors: { ...DEFAULT_THEME } },
    { key: 'classic',  name: 'ক্লাসিক লাল',     colors: { primary: '#b30e0e', secondary: '#0a4466', accent: '#f00f00', highlight: '#1879d0', footer: '#003557' } },
    { key: 'ocean',    name: 'ওশান ব্লু',        colors: { primary: '#0b5394', secondary: '#073763', accent: '#0f9bd8', highlight: '#1976d2', footer: '#06283d' } },
    { key: 'forest',   name: 'ফরেস্ট গ্রিন',     colors: { primary: '#1b6b3a', secondary: '#14532d', accent: '#16a34a', highlight: '#0d9488', footer: '#0f3d24' } },
    { key: 'royal',    name: 'রয়্যাল পার্পল',    colors: { primary: '#5b21b6', secondary: '#3b0f7a', accent: '#9333ea', highlight: '#7c3aed', footer: '#2e1065' } },
    { key: 'sunset',   name: 'সানসেট অরেঞ্জ',    colors: { primary: '#c2410c', secondary: '#7c2d12', accent: '#f97316', highlight: '#ea580c', footer: '#431407' } },
    { key: 'midnight', name: 'মিডনাইট ডার্ক',    colors: { primary: '#1f2937', secondary: '#111827', accent: '#e11d48', highlight: '#3b82f6', footer: '#0b1220' } },
];

export function applyTheme(theme) {
    if (!theme) return;
    const root = document.documentElement.style;
    const map = {
        primary: '--theme-primary',
        secondary: '--theme-secondary',
        accent: '--theme-accent',
        highlight: '--theme-highlight',
        footer: '--theme-footer',
    };
    Object.keys(map).forEach((k) => {
        if (theme[k]) root.setProperty(map[k], theme[k]);
    });

    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta && theme.primary) meta.setAttribute('content', theme.primary);
}
