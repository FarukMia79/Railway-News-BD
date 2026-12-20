<template>
    <!-- maintenance screen (visitors only, logged in admins still see the site) -->
    <div v-if="maintenance" class="min-h-screen flex items-center justify-center bg-slate-50 p-6 text-center site-front">
        <div class="max-w-md">
            <div class="w-20 h-20 rounded-3xl bg-primary text-white flex items-center justify-center text-3xl mx-auto shadow-xl">
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </div>
            <h1 class="mt-6 text-3xl font-black text-slate-800">{{ site.settings?.site_name }}</h1>
            <p class="mt-3 text-lg text-slate-600">আমরা সাইটের রক্ষণাবেক্ষণের কাজ করছি। খুব শিগগিরই আবার ফিরে আসব।</p>
            <p class="mt-6 text-sm text-slate-400">{{ site.settings?.contact?.email }}</p>
        </div>
    </div>

    <div v-else class="container mx-auto site-front">
        <div class="bg-white shadow-xl px-4 min-h-screen">

            <Navbar />

            <main>
                <router-view :key="$route.fullPath" />
            </main>

            <Footer />
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import Navbar from '../frontEnd/layout/Navbar.vue';
import Footer from '../frontEnd/layout/Footer.vue';
import AppStorage from '../Helpers/AppStorage';
import { site } from '../Helpers/Site';

const maintenance = computed(() => !!site.settings?.maintenance_mode && !AppStorage.getToken());
</script>
