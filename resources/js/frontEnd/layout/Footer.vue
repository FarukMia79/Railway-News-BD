<template>
    <!-- Floating WhatsApp button -->
    <a v-if="whatsappHref" :href="whatsappHref" target="_blank" rel="noopener"
        :class="showTop ? 'bottom-[118px] md:bottom-[128px]' : 'bottom-[64px] md:bottom-[68px]'"
        class="fixed right-[18px] md:right-[26px] z-40 w-10 h-10 md:w-[50px] md:h-[50px] rounded-full bg-[#25D366] hover:bg-[#1ebe57] text-white border border-white flex items-center justify-center transition-all duration-300 shadow-lg"
        aria-label="WhatsApp" title="WhatsApp">
        <i class="fa-brands fa-whatsapp text-[22px] md:text-[26px]"></i>
    </a>

    <!-- Back to top button -->
    <button type="button" @click="scrollTop"
        :class="showTop ? 'opacity-100 visible' : 'opacity-0 invisible'"
        class="fixed bottom-[64px] right-[18px] md:bottom-[68px] md:right-[26px] z-40 w-10 h-10 md:w-[50px] md:h-[50px] rounded-full bg-primary hover:bg-[#333] text-white border border-white flex items-center justify-center transition-all duration-300 cursor-pointer shadow-lg"
        aria-label="Back to top">
        <i class="fas fa-angle-double-up text-[18px] md:text-[24px]"></i>
    </button>

    <!-- Footer (.footer-area) -->
    <footer class="footer-area">
        <div class="DFooterBg">
            <div class="rn-container grid grid-cols-1 lg:grid-cols-3 items-center gap-6">
                <!-- Center Logo -->
                <div class="order-1 lg:order-2 flex justify-center items-center">
                    <div class="footer-info">
                        <div class="footer-logo">
                            <router-link :to="{ name: 'home' }">
                                <img :src="site.settings?.logo_url || defaultLogo" :alt="site.settings?.site_name">
                            </router-link>
                        </div>
                    </div>
                </div>

                <!-- Left Info -->
                <div class="order-2 lg:order-1 flex justify-center items-center text-center">
                    <div class="footer-info">
                        <p>সম্পাদক ও প্রকাশক:</p>
                        <p class="font-semibold">{{ site.settings?.editor_name || 'পাভেল' }}</p>
                    </div>
                </div>

                <!-- Right Social + About -->
                <div class="order-3 flex flex-col justify-center items-center text-center">
                    <div v-if="socials.length" class="HeaderTopSocialIcon">
                        <a v-for="s in socials" :key="s.icon" :href="s.url" target="_blank" rel="noopener">
                            <i :class="s.icon" :style="{ background: s.color }"></i>
                        </a>
                    </div>
                    <p class="mt-3 text-[19px]">
                        <router-link :to="{ name: 'home' }" class="hover:text-accent transition-colors">আমাদের সম্পর্কে</router-link>
                    </p>
                </div>
            </div>
        </div>

        <div class="DFooterBottomBg">
            <div class="rn-container text-center">
                <h2 v-if="contact.address">{{ contact.address }}</h2>
                <h2 v-if="contact.phone || contact.email">
                    <template v-if="contact.phone">ফোন: <a :href="'tel:' + contact.phone" class="hover:text-accent">{{ contact.phone }}</a></template>
                    <template v-if="contact.phone && contact.email"> | </template>
                    <template v-if="contact.email">ই-মেইল: <a :href="'mailto:' + contact.email" class="hover:text-accent">{{ contact.email }}</a></template>
                </h2>
                <p>
                    <template v-if="site.settings?.footer_text">{{ site.settings?.footer_text }} | </template>
                    Developed by: <a href="https://farukmia.com" target="_blank" rel="noopener" class="hover:text-accent">farukmia.com</a>
                </p>
            </div>
        </div>
    </footer>

    <!-- Fixed Bottom Breaking News Ticker (.DScroll) -->
    <div v-if="site.breaking.length" class="DScroll">
        <div class="DScrollSection">
            <div class="ScrollHeading">
                <p>শিরোনাম</p>
            </div>
            <div class="ScrollSubject">
                <marquee onmouseover="this.stop();" onmouseout="this.start();" scrollamount="6">
                    <router-link v-for="b in site.breaking" :key="b.id" :to="newsLink(b)">
                        <span><div class="SquareIcon"></div>{{ b.title }}</span>
                    </router-link>
                </marquee>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from 'vue';
import defaultLogo from '../../../../public/uploads/logo/logo.png';
import { site } from '../../Helpers/Site';
import { newsLink } from '../../Helpers/Links';

const contact = computed(() => ({
    address: site.settings?.contact?.address || '',
    phone: site.settings?.contact?.phone || '',
    email: site.settings?.contact?.email || '',
}));

const whatsappHref = computed(() => {
    const raw = (site.settings?.social?.whatsapp || site.settings?.contact?.phone || '').trim();
    if (!raw) return '';
    if (/^https?:\/\//i.test(raw)) return raw;
    const digits = raw.replace(/[^0-9]/g, '');
    if (!digits) return '';
    const num = digits.startsWith('01') ? '88' + digits : digits;
    return `https://wa.me/${num}`;
});

const socials = computed(() => {
    const s = site.settings?.social || {};
    if (Array.isArray(s.links)) {
        return s.links
            .map((i) => {
                if (i.platform !== 'whatsapp' || /^https?:\/\//i.test(i.url)) return i;
                const digits = (i.url || '').replace(/[^0-9]/g, '');
                return { ...i, url: digits ? `https://wa.me/${digits.startsWith('01') ? '88' + digits : digits}` : '' };
            })
            .filter((i) => i.url);
    }
    return [
        { url: s.facebook, icon: 'fa-brands fa-facebook-f', color: '#4267B2' },
        { url: s.youtube, icon: 'fa-brands fa-youtube', color: '#FF0000' },
        { url: whatsappHref.value, icon: 'fa-brands fa-whatsapp', color: '#25D366' },
        { url: s.twitter, icon: 'fa-brands fa-x-twitter', color: '#14171A' },
        { url: s.instagram, icon: 'fa-brands fa-instagram', color: '#C13584' },
        { url: s.tiktok, icon: 'fa-brands fa-tiktok', color: '#080808' },
    ].filter((i) => i.url);
});

const showTop = ref(false);
const onScroll = () => { showTop.value = window.scrollY > 300; };
const scrollTop = () => window.scrollTo({ top: 0, behavior: 'smooth' });

onMounted(() => window.addEventListener('scroll', onScroll, { passive: true }));
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));
</script>
