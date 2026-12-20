<template>
    <div class="font-sans max-w-[1200px] mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-fuchsia-600 text-white flex items-center justify-center"><i class="fa-solid fa-envelope"></i></span>
                ইনবক্স
                <span v-if="stats.unread" class="text-xs bg-fuchsia-100 text-fuchsia-700 px-3 py-1 rounded-full font-black">{{ bn(stats.unread) }}টি অপঠিত</span>
            </h1>
            <p class="text-sm text-slate-500 mt-2">ওয়েবসাইটের কন্টাক্ট ফর্ম থেকে আসা বার্তাগুলো এখানে দেখুন।</p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="p-4 md:p-5 border-b border-slate-100 flex flex-col md:flex-row gap-3 justify-between">
                <div class="flex bg-slate-100 rounded-xl p-1 w-fit">
                    <button v-for="t in tabs" :key="t.key" @click="status = t.key"
                        :class="status === t.key ? 'bg-white shadow text-slate-800' : 'text-slate-500'"
                        class="px-4 py-1.5 rounded-lg text-sm font-bold transition cursor-pointer">{{ t.label }}</button>
                </div>
                <div class="relative w-full md:w-80">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input v-model="search" type="text" placeholder="নাম, ইমেইল বা বিষয়..."
                        class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none focus:bg-white focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10 transition-all">
                </div>
            </div>

            <div v-if="loading" class="py-20 text-center text-slate-400"><i class="fa-solid fa-circle-notch animate-spin"></i> লোড হচ্ছে...</div>
            <div v-else-if="!messages.length" class="py-20 text-center text-slate-400">
                <i class="fa-regular fa-envelope-open text-4xl block mb-3"></i> কোনো বার্তা নেই
            </div>

            <ul v-else class="divide-y divide-slate-50">
                <li v-for="m in messages" :key="m.id" class="group flex items-center gap-4 px-5 py-4 hover:bg-slate-50 transition"
                    :class="m.is_read ? '' : 'bg-fuchsia-50/40'">
                    <router-link :to="`/admin/messages/${m.id}/show`" class="flex items-center gap-4 flex-1 min-w-0">
                        <span class="relative shrink-0">
                            <span class="w-11 h-11 rounded-full flex items-center justify-center font-black text-white"
                                :class="m.is_read ? 'bg-slate-300' : 'bg-gradient-to-br from-fuchsia-500 to-pink-500'">{{ m.name.charAt(0) }}</span>
                            <i v-if="!m.is_read" class="absolute -top-0.5 -right-0.5 w-3 h-3 rounded-full bg-fuchsia-600 ring-2 ring-white"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="text-sm truncate" :class="m.is_read ? 'text-slate-600 font-medium' : 'text-slate-900 font-black'">{{ m.name }}</span>
                                <span v-if="m.replied_at" class="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-black"><i class="fa-solid fa-reply"></i> উত্তর দেওয়া হয়েছে</span>
                            </span>
                            <span class="block text-sm truncate" :class="m.is_read ? 'text-slate-500' : 'text-slate-800 font-bold'">{{ m.subject }}</span>
                            <span class="block text-xs text-slate-400 truncate">{{ m.body }}</span>
                        </span>
                    </router-link>
                    <div class="text-right shrink-0">
                        <p class="text-[11px] text-slate-400 font-medium mb-1">{{ timeAgo(m.created_at) }}</p>
                        <div class="flex justify-end gap-1 opacity-0 group-hover:opacity-100 transition">
                            <button @click="toggleRead(m)" class="act hover:text-sky-600" :title="m.is_read ? 'অপঠিত করুন' : 'পঠিত করুন'">
                                <i :class="m.is_read ? 'fa-regular fa-envelope' : 'fa-regular fa-envelope-open'"></i>
                            </button>
                            <button @click="remove(m)" class="act hover:text-rose-600" title="ডিলিট"><i class="fa-solid fa-trash-can"></i></button>
                        </div>
                    </div>
                </li>
            </ul>

            <div v-if="meta.total" class="px-5 py-4 bg-slate-50/60 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-3 text-sm text-slate-500">
                <p class="font-medium">মোট {{ bn(meta.total) }}টি বার্তা</p>
                <div class="flex gap-2 items-center">
                    <button @click="load(meta.current_page - 1)" :disabled="meta.current_page <= 1" class="pg">← আগের</button>
                    <span class="px-3 font-bold text-slate-700">{{ bn(meta.current_page) }} / {{ bn(meta.last_page) }}</span>
                    <button @click="load(meta.current_page + 1)" :disabled="meta.current_page >= meta.last_page" class="pg">পরের →</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import { bn, timeAgo } from '../../../Helpers/Format';
import { refreshNotifications } from '../../../Helpers/AdminStore';

const tabs = [{ key: '', label: 'সব' }, { key: 'unread', label: 'অপঠিত' }, { key: 'read', label: 'পঠিত' }];

const messages = ref([]);
const meta = ref({});
const stats = ref({ total: 0, unread: 0 });
const loading = ref(true);
const status = ref('');
const search = ref('');

async function load(page = 1) {
    loading.value = true;
    try {
        const { data } = await window.axios.get('/api/messages', { params: { page, status: status.value, search: search.value } });
        messages.value = data.data;
        meta.value = data.meta;
        stats.value = data.stats;
    } catch (e) {
        window.Notification.error('বার্তা লোড করা যায়নি');
    } finally {
        loading.value = false;
    }
}

let timer;
watch(search, () => { clearTimeout(timer); timer = setTimeout(() => load(), 350); });
watch(status, () => load());
onMounted(() => load());

async function toggleRead(m) {
    try {
        await window.axios.put(`/api/messages/${m.id}/read`, { is_read: !m.is_read });
        await load(meta.value.current_page);
        refreshNotifications();
    } catch (e) {
        window.Notification.error('আপডেট করা যায়নি');
    }
}

async function remove(m) {
    const r = await window.Swal.fire({
        title: 'বার্তাটি ডিলিট করবেন?', text: 'এটি আর ফেরানো যাবে না!', icon: 'warning', showCancelButton: true,
        confirmButtonColor: '#e11d48', cancelButtonColor: '#64748b', confirmButtonText: 'হ্যাঁ, ডিলিট করুন', cancelButtonText: 'বাতিল',
    });
    if (!r.isConfirmed) return;
    try {
        await window.axios.delete(`/api/messages/${m.id}`);
        window.Notification.success('বার্তা ডিলিট হয়েছে');
        await load(1);
        refreshNotifications();
    } catch (e) {
        window.Notification.error('ডিলিট করা যায়নি');
    }
}
</script>

<style scoped>
.act { padding: .45rem .6rem; color: #94a3b8; border-radius: .6rem; cursor: pointer; transition: all .15s; }
.act:hover { background: #f1f5f9; }
.pg { padding: .5rem 1rem; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; font-weight: 700; color: #475569; cursor: pointer; }
.pg:disabled { opacity: .4; cursor: not-allowed; }
</style>
