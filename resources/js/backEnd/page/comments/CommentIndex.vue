<template>
    <div class="font-sans w-full">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm"><i class="fa-solid fa-comments"></i></span>
                    মন্তব্য ব্যবস্থাপনা
                </h1>
                <p class="text-sm text-slate-500 mt-2">পাঠকদের মন্তব্য অনুমোদন, স্প্যাম চিহ্নিত বা মুছে ফেলুন।</p>
            </div>
        </div>

        <!-- stats / quick filter -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <button v-for="t in tabs" :key="t.key" @click="status = t.key"
                :class="status === t.key ? 'ring-2 ring-offset-2 ' + t.ring : ''"
                class="bg-white rounded-2xl border border-slate-100 p-4 text-left shadow-sm hover:shadow-md transition cursor-pointer">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold text-slate-400 uppercase">{{ t.label }}</p>
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center text-sm" :class="t.cls"><i :class="t.icon"></i></span>
                </div>
                <p class="text-2xl font-black text-slate-800 mt-2">{{ bn(stats[t.stat] ?? 0) }}</p>
            </button>
        </div>

        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
            <!-- toolbar -->
            <div class="p-4 md:p-5 border-b border-slate-100 flex flex-col lg:flex-row gap-3 justify-between">
                <div class="relative w-full lg:w-96">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input v-model="search" type="text" placeholder="মন্তব্য, নাম বা ইমেইল দিয়ে খুঁজুন..."
                        class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary transition-all">
                </div>
                <div v-if="selected.length" class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm font-bold text-slate-500">{{ bn(selected.length) }}টি নির্বাচিত:</span>
                    <button @click="bulk('approve')" class="bulk bg-emerald-50 text-emerald-700 hover:bg-emerald-100"><i class="fa-solid fa-check"></i> অনুমোদন</button>
                    <button @click="bulk('spam')" class="bulk bg-amber-50 text-amber-700 hover:bg-amber-100"><i class="fa-solid fa-triangle-exclamation"></i> স্প্যাম</button>
                    <button @click="bulk('delete')" class="bulk bg-rose-50 text-rose-700 hover:bg-rose-100"><i class="fa-solid fa-trash-can"></i> ডিলিট</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider">
                            <th class="px-5 py-3 w-10"><input type="checkbox" :checked="allSelected" @change="toggleAll" class="accent-primary cursor-pointer"></th>
                            <th class="px-4 py-3">মন্তব্যকারী</th>
                            <th class="px-4 py-3">মন্তব্য ও খবর</th>
                            <th class="px-4 py-3">অবস্থা</th>
                            <th class="px-4 py-3">সময়</th>
                            <th class="px-4 py-3 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <tr v-if="loading"><td colspan="6" class="py-16 text-center text-slate-400"><i class="fa-solid fa-circle-notch animate-spin"></i> লোড হচ্ছে...</td></tr>
                        <tr v-else-if="!comments.length"><td colspan="6" class="py-16 text-center text-slate-400"><i class="fa-regular fa-comment-dots text-3xl block mb-2"></i> কোনো মন্তব্য পাওয়া যায়নি</td></tr>
                        <tr v-for="c in comments" :key="c.id" @click="openComment(c.id)"
                            class="hover:bg-slate-50/60 transition-colors cursor-pointer"
                            :class="!c.is_read ? 'bg-sky-50/40' : ''">
                            <td class="px-5 py-4" @click.stop><input type="checkbox" :value="c.id" v-model="selected" class="accent-primary cursor-pointer"></td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-black">{{ c.name.charAt(0) }}</span>
                                    <div>
                                        <p class="text-sm text-slate-800" :class="!c.is_read ? 'font-black' : 'font-bold'">
                                            {{ c.name }}
                                            <span v-if="!c.is_read" class="inline-block w-2 h-2 rounded-full bg-rose-500 ml-1 align-middle"></span>
                                        </p>
                                        <p class="text-[11px] text-slate-400">{{ c.email || c.ip_address }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 min-w-[300px] max-w-md">
                                <p class="text-sm text-slate-700 leading-relaxed line-clamp-2 mb-1">{{ c.body }}</p>
                                <router-link v-if="c.news_id" :to="`/admin/news/${c.news_id}/show`" @click.stop class="text-[11px] font-bold text-sky-600 hover:underline flex items-center gap-1 truncate">
                                    <i class="fa-solid fa-link text-[9px]"></i> {{ c.news_title }}
                                </router-link>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black" :class="badge(c.status).cls">
                                    <i :class="badge(c.status).icon"></i> {{ badge(c.status).label }}
                                </span>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-xs text-slate-500 font-medium">{{ timeAgo(c.created_at) }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-right" @click.stop>
                                <div class="flex justify-end gap-1">
                                    <button v-if="c.status !== 'approved'" @click="setStatus(c, 'approved')" class="act hover:text-emerald-600 hover:bg-emerald-50" title="অনুমোদন দিন"><i class="fa-solid fa-check"></i></button>
                                    <button v-if="c.status !== 'pending'" @click="setStatus(c, 'pending')" class="act hover:text-blue-600 hover:bg-blue-50" title="পেন্ডিংয়ে রাখুন"><i class="fa-solid fa-clock"></i></button>
                                    <button v-if="c.status !== 'spam'" @click="setStatus(c, 'spam')" class="act hover:text-amber-600 hover:bg-amber-50" title="স্প্যাম"><i class="fa-solid fa-triangle-exclamation"></i></button>
                                    <button @click="remove(c)" class="act hover:text-rose-600 hover:bg-rose-50" title="ডিলিট"><i class="fa-solid fa-trash-can"></i></button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="meta.total" class="px-5 py-4 bg-slate-50/60 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-3 text-sm text-slate-500">
                <p class="font-medium">মোট {{ bn(meta.total) }}টির মধ্যে {{ bn(meta.from) }}-{{ bn(meta.to) }}টি দেখানো হচ্ছে</p>
                <div class="flex gap-2">
                    <button @click="load(meta.current_page - 1)" :disabled="meta.current_page <= 1" class="pg">← আগের</button>
                    <span class="px-3 py-2 font-bold text-slate-700">{{ bn(meta.current_page) }} / {{ bn(meta.last_page) }}</span>
                    <button @click="load(meta.current_page + 1)" :disabled="meta.current_page >= meta.last_page" class="pg">পরের →</button>
                </div>
            </div>
        </div>

        <!-- Comment Detail Modal -->
        <div v-if="activeComment" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="closeModal">
            <div class="w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-black">{{ activeComment.name?.charAt(0) }}</span>
                        <div>
                            <p class="font-black text-slate-800">{{ activeComment.name }}</p>
                            <p class="text-xs text-slate-400">{{ activeComment.email || activeComment.ip_address }} · {{ timeAgo(activeComment.created_at) }}</p>
                        </div>
                    </div>
                    <button @click="closeModal" class="w-9 h-9 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black" :class="badge(activeComment.status).cls">
                            <i :class="badge(activeComment.status).icon"></i> {{ badge(activeComment.status).label }}
                        </span>
                        <router-link v-if="activeComment.news_id" :to="`/admin/news/${activeComment.news_id}/show`" @click="closeModal"
                            class="text-xs font-bold text-sky-600 hover:underline flex items-center gap-1 truncate max-w-[70%]">
                            <i class="fa-solid fa-link text-[10px]"></i> {{ activeComment.news_title }}
                        </router-link>
                    </div>
                    <div class="bg-slate-50 rounded-2xl p-4 text-sm text-slate-700 leading-7 whitespace-pre-line">
                        {{ activeComment.body }}
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap justify-end gap-2">
                    <button v-if="activeComment.status !== 'approved'" @click="setStatus(activeComment, 'approved')"
                        class="bulk bg-emerald-600 text-white hover:bg-emerald-700"><i class="fa-solid fa-check"></i> অনুমোদন</button>
                    <button v-if="activeComment.status !== 'pending'" @click="setStatus(activeComment, 'pending')"
                        class="bulk bg-blue-100 text-blue-700 hover:bg-blue-200"><i class="fa-solid fa-clock"></i> পেন্ডিং</button>
                    <button v-if="activeComment.status !== 'spam'" @click="setStatus(activeComment, 'spam')"
                        class="bulk bg-amber-100 text-amber-700 hover:bg-amber-200"><i class="fa-solid fa-triangle-exclamation"></i> স্প্যাম</button>
                    <button @click="remove(activeComment)"
                        class="bulk bg-rose-100 text-rose-700 hover:bg-rose-200"><i class="fa-solid fa-trash-can"></i> ডিলিট</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { bn, timeAgo } from '../../../Helpers/Format';
import { refreshNotifications } from '../../../Helpers/AdminStore';

const route = useRoute();
const router = useRouter();
const activeComment = ref(null);

const tabs = [
    { key: '', label: 'সব মন্তব্য', stat: 'total', icon: 'fa-solid fa-comments', cls: 'bg-slate-100 text-slate-600', ring: 'ring-slate-400' },
    { key: 'pending', label: 'পেন্ডিং', stat: 'pending', icon: 'fa-solid fa-clock', cls: 'bg-amber-100 text-amber-600', ring: 'ring-amber-400' },
    { key: 'approved', label: 'অনুমোদিত', stat: 'approved', icon: 'fa-solid fa-circle-check', cls: 'bg-emerald-100 text-emerald-600', ring: 'ring-emerald-400' },
    { key: 'spam', label: 'স্প্যাম', stat: 'spam', icon: 'fa-solid fa-ban', cls: 'bg-rose-100 text-rose-600', ring: 'ring-rose-400' },
];

const BADGES = {
    approved: { label: 'অনুমোদিত', icon: 'fa-solid fa-circle-check', cls: 'bg-emerald-100 text-emerald-700' },
    pending: { label: 'পেন্ডিং', icon: 'fa-solid fa-clock', cls: 'bg-amber-100 text-amber-700' },
    spam: { label: 'স্প্যাম', icon: 'fa-solid fa-ban', cls: 'bg-rose-100 text-rose-700' },
};
const badge = (s) => BADGES[s] || BADGES.pending;

const comments = ref([]);
const meta = ref({});
const stats = ref({});
const loading = ref(true);
const status = ref('');
const search = ref('');
const selected = ref([]);

const allSelected = computed(() => comments.value.length > 0 && selected.value.length === comments.value.length);
const toggleAll = (e) => (selected.value = e.target.checked ? comments.value.map((c) => c.id) : []);

async function load(page = 1) {
    loading.value = true;
    try {
        const { data } = await window.axios.get('/api/comments', { params: { page, status: status.value, search: search.value } });
        comments.value = data.data;
        meta.value = data.meta;
        stats.value = data.stats;
        selected.value = [];
    } catch (e) {
        window.Notification.error('মন্তব্য লোড করা যায়নি');
    } finally {
        loading.value = false;
    }
}

let timer;
watch(search, () => { clearTimeout(timer); timer = setTimeout(() => load(), 350); });
watch(status, () => load());
watch(() => route.query.open, (id) => { if (id) openComment(id); });
onMounted(() => {
    load();
    if (route.query.open) openComment(route.query.open);
});

async function openComment(id) {
    try {
        const { data } = await window.axios.get(`/api/comments/${id}`);
        activeComment.value = data.data;
        const row = comments.value.find((x) => x.id === Number(id));
        if (row) row.is_read = true;
        refreshNotifications();
    } catch (e) {
        window.Notification.error('মন্তব্যটি লোড করা যায়নি');
    }
}

function closeModal() {
    activeComment.value = null;
    if (route.query.open) router.replace({ query: { ...route.query, open: undefined } });
}

async function setStatus(c, s) {
    try {
        await window.axios.put(`/api/comments/${c.id}/status`, { status: s });
        window.Notification.success('মন্তব্য আপডেট হয়েছে');
        if (activeComment.value?.id === c.id) activeComment.value.status = s;
        await load(meta.value.current_page);
        refreshNotifications();
    } catch (e) {
        window.Notification.error('আপডেট করা যায়নি');
    }
}

async function confirm(title) {
    const r = await window.Swal.fire({
        title, text: 'এই কাজটি আর ফেরানো যাবে না!', icon: 'warning', showCancelButton: true,
        confirmButtonColor: '#e11d48', cancelButtonColor: '#64748b', confirmButtonText: 'হ্যাঁ, ডিলিট করুন', cancelButtonText: 'বাতিল',
    });
    return r.isConfirmed;
}

async function remove(c) {
    if (!(await confirm('মন্তব্যটি ডিলিট করবেন?'))) return;
    try {
        await window.axios.delete(`/api/comments/${c.id}`);
        window.Notification.success('মন্তব্য ডিলিট হয়েছে');
        if (activeComment.value?.id === c.id) closeModal();
        await load(meta.value.current_page);
        refreshNotifications();
    } catch (e) {
        window.Notification.error('ডিলিট করা যায়নি');
    }
}

async function bulk(action) {
    if (action === 'delete' && !(await confirm(`${bn(selected.value.length)}টি মন্তব্য ডিলিট করবেন?`))) return;
    try {
        await window.axios.post('/api/comments/bulk', { ids: selected.value, action });
        window.Notification.success('কাজ সম্পন্ন হয়েছে');
        await load(1);
        refreshNotifications();
    } catch (e) {
        window.Notification.error('কাজটি করা যায়নি');
    }
}
</script>

<style scoped>
.act { padding: .5rem .65rem; color: #94a3b8; border-radius: .6rem; transition: all .15s; cursor: pointer; }
.bulk { padding: .45rem .9rem; border-radius: .7rem; font-size: .8rem; font-weight: 800; display: inline-flex; gap: .4rem; align-items: center; cursor: pointer; transition: background .15s; }
.pg { padding: .5rem 1rem; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; font-weight: 700; color: #475569; cursor: pointer; }
.pg:disabled { opacity: .4; cursor: not-allowed; }
.pg:not(:disabled):hover { border-color: #0ea5e9; color: #0284c7; }
</style>
