<template>
    <div class="font-sans max-w-4xl mx-auto">
        <router-link to="/admin/messages" class="inline-flex items-center gap-2 text-sm font-bold text-slate-500 hover:text-sky-600 mb-5">
            <i class="fa-solid fa-arrow-left"></i> ইনবক্সে ফিরে যান
        </router-link>

        <div v-if="loading" class="h-80 bg-white rounded-3xl border border-slate-100 animate-pulse"></div>

        <div v-else-if="!msg" class="bg-white rounded-3xl border border-slate-100 p-16 text-center text-slate-400">
            <i class="fa-regular fa-face-frown text-4xl block mb-3"></i> বার্তাটি পাওয়া যায়নি
        </div>

        <template v-else>
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="p-6 md:p-8 border-b border-slate-100">
                    <div class="flex items-start justify-between gap-4">
                        <h1 class="text-xl md:text-2xl font-black text-slate-800 leading-snug">{{ msg.subject }}</h1>
                        <button @click="remove" class="shrink-0 w-10 h-10 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer" title="ডিলিট">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                    <div class="flex items-center gap-4 mt-6">
                        <span class="w-14 h-14 rounded-full bg-gradient-to-br from-fuchsia-500 to-pink-500 text-white text-xl font-black flex items-center justify-center">{{ msg.name.charAt(0) }}</span>
                        <div class="min-w-0">
                            <p class="font-black text-slate-800">{{ msg.name }}</p>
                            <p class="text-sm text-slate-500 flex flex-wrap gap-x-4 gap-y-1">
                                <a :href="`mailto:${msg.email}`" class="hover:text-sky-600"><i class="fa-regular fa-envelope mr-1"></i>{{ msg.email }}</a>
                                <a v-if="msg.phone" :href="`tel:${msg.phone}`" class="hover:text-sky-600"><i class="fa-solid fa-phone mr-1"></i>{{ msg.phone }}</a>
                            </p>
                        </div>
                        <p class="ml-auto text-xs text-slate-400 text-right hidden sm:block">
                            {{ formatDateTime(msg.created_at) }}<br>
                            <span v-if="msg.ip_address">IP: {{ msg.ip_address }}</span>
                        </p>
                    </div>
                </div>

                <div class="p-6 md:p-8">
                    <p class="text-slate-700 leading-8 whitespace-pre-line text-[15px]">{{ msg.body }}</p>
                </div>

                <div v-if="msg.replied_at" class="mx-6 md:mx-8 mb-6 bg-emerald-50 text-emerald-700 text-sm font-bold rounded-xl px-4 py-3">
                    <i class="fa-solid fa-circle-check mr-2"></i> {{ formatDateTime(msg.replied_at) }} এ উত্তর পাঠানো হয়েছে
                </div>

                <!-- reply -->
                <div class="p-6 md:p-8 bg-slate-50 border-t border-slate-100">
                    <h3 class="font-black text-slate-800 mb-3 flex items-center gap-2"><i class="fa-solid fa-reply text-sky-500"></i> উত্তর লিখুন</h3>
                    <textarea v-model="reply" rows="5" placeholder="আপনার উত্তর এখানে লিখুন..."
                        class="w-full bg-white border border-slate-200 rounded-2xl p-4 outline-none focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10 transition-all"></textarea>
                    <div class="flex flex-wrap justify-between items-center gap-3 mt-4">
                        <p class="text-xs text-slate-400">উত্তর {{ msg.email }} ঠিকানায় ইমেইল হিসেবে যাবে।</p>
                        <button @click="sendReply" :disabled="sending || !reply.trim()"
                            class="px-8 py-3 rounded-xl bg-gradient-to-r from-sky-600 to-indigo-600 text-white font-black shadow-lg shadow-indigo-500/20 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer flex items-center gap-2">
                            <i class="fa-solid" :class="sending ? 'fa-circle-notch animate-spin' : 'fa-paper-plane'"></i>
                            {{ sending ? 'পাঠানো হচ্ছে...' : 'উত্তর পাঠান' }}
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { formatDateTime } from '../../../Helpers/Format';
import { refreshNotifications } from '../../../Helpers/AdminStore';

const route = useRoute();
const router = useRouter();

const msg = ref(null);
const loading = ref(true);
const reply = ref('');
const sending = ref(false);

onMounted(async () => {
    try {
        const { data } = await window.axios.get(`/api/messages/${route.params.id}`);
        msg.value = data.data;
        reply.value = '';
        refreshNotifications(); // it is marked as read now
    } catch (e) {
        msg.value = null;
    } finally {
        loading.value = false;
    }
});

async function sendReply() {
    sending.value = true;
    try {
        const { data } = await window.axios.post(`/api/messages/${msg.value.id}/reply`, { body: reply.value });
        msg.value.replied_at = data.replied_at;
        reply.value = '';
        window.Notification.success('উত্তর পাঠানো হয়েছে');
    } catch (e) {
        window.Notification.error(e.response?.data?.message || 'উত্তর পাঠানো যায়নি');
    } finally {
        sending.value = false;
    }
}

async function remove() {
    const r = await window.Swal.fire({
        title: 'বার্তাটি ডিলিট করবেন?', icon: 'warning', showCancelButton: true,
        confirmButtonColor: '#e11d48', confirmButtonText: 'হ্যাঁ, ডিলিট করুন', cancelButtonText: 'বাতিল',
    });
    if (!r.isConfirmed) return;
    try {
        await window.axios.delete(`/api/messages/${msg.value.id}`);
        window.Notification.success('বার্তা ডিলিট হয়েছে');
        router.push('/admin/messages');
    } catch (e) {
        window.Notification.error('ডিলিট করা যায়নি');
    }
}
</script>
