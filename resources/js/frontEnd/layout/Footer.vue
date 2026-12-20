<template>
    <footer class="relative overflow-hidden bg-footer text-white border-t-4 border-accent">
        <div
            class="pointer-events-none absolute inset-0 bg-contain bg-center bg-no-repeat opacity-10 mix-blend-screen"
            style="background-image: url('/images/footer-map.jpg')"
            aria-hidden="true"
        ></div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 pt-12 pb-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-10">
                <!-- Brand & Social -->
                <div class="lg:col-span-4 space-y-4">
                    <router-link :to="{ name: 'home' }" class="inline-flex items-center gap-3 group">
                        <div class="bg-white/95 rounded-xl p-2 shadow-sm shrink-0">
                            <img :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name"
                                class="h-14 w-auto object-contain">
                        </div>
                        <div>
                            <h3 class="text-xl font-bold tracking-tight group-hover:text-white/90">
                                {{ site.settings?.site_name || 'রেলওয়ে নিউজ বিডি' }}
                            </h3>
                            <p v-if="site.settings?.tagline" class="text-xs text-white/75 mt-0.5 leading-relaxed">
                                {{ site.settings.tagline }}
                            </p>
                        </div>
                    </router-link>

                    <div v-if="socials.length" class="flex flex-wrap items-center gap-2.5 pt-2">
                        <a v-for="s in socials" :key="s.icon" :href="s.url" target="_blank" rel="noopener"
                            class="w-9 h-9 rounded-full bg-white/10 border border-footer-line flex items-center justify-center hover:bg-accent hover:border-accent transition">
                            <i :class="s.icon" class="text-sm"></i>
                        </a>
                    </div>
                </div>

                <!-- Categories -->
                <div class="lg:col-span-4">
                    <h4 class="text-base font-bold pb-2 mb-4 border-b border-footer-line flex items-center gap-2">
                        <span class="w-1.5 h-4 bg-accent rounded-full"></span>
                        সংবাদ বিভাগ
                    </h4>
                    <div class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-sm text-white/85">
                        <router-link v-for="c in footerCategories" :key="c.id" :to="categoryLink(c)"
                            class="hover:text-white hover:translate-x-1 transition inline-flex items-center gap-1.5 truncate">
                            <i class="fa-solid fa-angle-right text-[10px] text-white/50"></i>
                            <span class="truncate">{{ c.name }}</span>
                        </router-link>
                    </div>
                </div>

                <!-- Quick Links & Contact -->
                <div class="lg:col-span-4 space-y-5">
                    <div>
                        <h4 class="text-base font-bold pb-2 mb-4 border-b border-footer-line flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-accent rounded-full"></span>
                            যোগাযোগ ও লিংক
                        </h4>
                        <ul class="space-y-2.5 text-sm text-white/85">
                            <li class="flex items-start gap-2.5">
                                <i class="fa-solid fa-location-dot mt-1 text-white/60 shrink-0"></i>
                                <span>অফিস: {{ contact.address }}</span>
                            </li>
                            <li v-if="contact.phone" class="flex items-center gap-2.5">
                                <i class="fa-solid fa-phone text-white/60 shrink-0"></i>
                                <a :href="`tel:${contact.phone}`" class="hover:text-white transition">{{ contact.phone }}</a>
                            </li>
                            <li v-if="contact.email" class="flex items-center gap-2.5">
                                <i class="fa-solid fa-envelope text-white/60 shrink-0"></i>
                                <a :href="`mailto:${contact.email}`" class="hover:text-white transition">{{ contact.email }}</a>
                            </li>
                        </ul>
                    </div>

                    <div class="flex flex-wrap gap-4 text-sm text-white/80 pt-1">
                        <router-link :to="{ name: 'home' }" class="hover:text-white transition">প্রচ্ছদ</router-link>
                        <router-link :to="{ name: 'newsSearch' }" class="hover:text-white transition">সর্বশেষ সংবাদ</router-link>
                    </div>
                </div>
            </div>

            <!-- Bottom copyright bar -->
            <div class="border-t border-footer-line mt-10 pt-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm text-white/80">
                <p class="text-center sm:text-left">{{ site.settings?.footer_text || '© 2026 রেলওয়ে নিউজ বিডি। সর্বস্বত্ব সংরক্ষিত।' }}</p>
                <button type="button" @click="scrollToTop"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-accent text-white text-xs transition cursor-pointer">
                    <i class="fa-solid fa-arrow-up"></i> উপরে যান
                </button>
            </div>
        </div>
    </footer>
</template>

<script setup>
import { computed } from 'vue';
import { site } from '../../Helpers/Site';
import { categoryLink } from '../../Helpers/Links';
import defaultLogo from '../../../../public/uploads/logo/logo.png';

const footerCategories = computed(() => (site.menu || []).slice(0, 8));

const contact = computed(() => ({
    address: site.settings?.contact?.address || 'ঢাকা, বাংলাদেশ',
    phone: site.settings?.contact?.phone || '',
    email: site.settings?.contact?.email || '',
}));

const socials = computed(() => {
    const s = site.settings?.social || {};
    return [
        { url: s.facebook, icon: 'fa-brands fa-facebook-f' },
        { url: s.twitter, icon: 'fa-brands fa-x-twitter' },
        { url: s.youtube, icon: 'fa-brands fa-youtube' },
        { url: s.instagram, icon: 'fa-brands fa-instagram' },
    ].filter((i) => i.url);
});

function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
