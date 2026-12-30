<template>
    <div class="flex h-screen bg-slate-100 font-sans overflow-hidden">

        <!-- mobile overlay -->
        <transition name="fade">
            <div v-if="isSidebarOpen" @click="isSidebarOpen = false"
                class="fixed inset-0 z-20 bg-slate-900/60 backdrop-blur-sm lg:hidden"></div>
        </transition>

        <SideBar :isOpen="isSidebarOpen" @close="isSidebarOpen = false" />

        <div class="flex-1 flex flex-col overflow-hidden w-full min-w-0">
            <Navbar @toggle-sidebar="isSidebarOpen = !isSidebarOpen" />

            <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 md:p-6" id="admin-main">
                <router-view />
            </main>
        </div>
    </div>
</template>

<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import Navbar from '../backEnd/layout/Navbar.vue';
import SideBar from '../backEnd/layout/SideBar.vue';
import { refreshUser, startNotificationPolling, stopNotificationPolling } from '../Helpers/AdminStore';
import { site } from '../Helpers/Site';

const isSidebarOpen = ref(false);
const route = useRoute();

// close the mobile menu after navigating + keep the tab title tidy
watch(() => route.fullPath, () => {
    isSidebarOpen.value = false;
    document.getElementById('admin-main')?.scrollTo({ top: 0 });
});

watch(() => site.settings?.site_name, (name) => {
    if (name) document.title = `অ্যাডমিন প্যানেল | ${name}`;
}, { immediate: true });

onMounted(() => {
    refreshUser();
    startNotificationPolling();
});
onBeforeUnmount(stopNotificationPolling);
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
