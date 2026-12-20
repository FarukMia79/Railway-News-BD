<template>
    <footer class="bg-footer text-white px-4">
        <div class="grid grid-cols-3 md:grid-cols-6 py-12">
            <div v-for="i in 6" :key="i"
                class="flex flex-col space-y-2 text-base items-center border-r border-footer-line [&:nth-child(3n)]:border-r-0 md:[&:nth-child(3n)]:border-r md:[&:nth-child(6n)]:border-r-0 my-4">
                <a href="#">আমাদের পরিবার</a>
                <a href="#">ফটো গ্যালারি</a>
                <a href="#">ভিডিও গ্যালারি</a>
            </div>
        </div>

        <div class="grid grid-row-2 md:grid-cols-2 justify-items-center text-lg">
            <div class="w-full text-center md:text-end border-b md:border-b-0 md:border-r-2 border-white pr-3 xl:pl-50 pb-3 md:pb-0">
                <p>অফিস : {{ contact.address }}</p>
            </div>
            <div class="w-full text-center md:text-start pl-3 pt-3 md:pt-0 xl:pr-50">
                <p v-if="contact.phone || contact.email">
                    <template v-if="contact.phone">মোবাইল নং: {{ contact.phone }} </template>
                    <template v-if="contact.email">ইমেইল: {{ contact.email }}</template>
                </p>
                <p v-else>{{ site.settings?.site_name }}</p>
            </div>
        </div>

        <div v-if="socials.length" class="flex justify-center gap-3 mt-8">
            <a v-for="s in socials" :key="s.icon" :href="s.url" target="_blank" rel="noopener"
                class="w-10 h-10 rounded-full border border-footer-line flex items-center justify-center hover:bg-white hover:text-footer transition">
                <i :class="s.icon"></i>
            </a>
        </div>

        <div class="border-t border-footer-line py-3 mt-10">
            <p class="text-center text-lg">{{ site.settings?.footer_text || '© 2026 Ajker News. All rights reserved.' }}</p>
        </div>
    </footer>
</template>

<script setup>
import { computed } from 'vue';
import { site } from '../../Helpers/Site';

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
</script>
