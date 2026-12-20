<template>
    <div class="font-sans max-w-5xl mx-auto">
        <div v-if="loading" class="h-96 bg-white rounded-3xl border border-slate-100 animate-pulse"></div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- profile card -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden h-fit">
                <div class="h-24 bg-gradient-to-r from-sky-600 to-indigo-600"></div>
                <div class="px-6 pb-6 -mt-12 text-center">
                    <div class="relative w-24 h-24 mx-auto">
                        <img :src="preview || avatar(user, 200)" class="w-24 h-24 rounded-full object-cover border-4 border-white shadow-lg" alt="">
                        <label class="absolute bottom-0 right-0 w-8 h-8 rounded-full bg-slate-900 text-white flex items-center justify-center cursor-pointer hover:bg-sky-600 transition shadow">
                            <i class="fa-solid fa-camera text-xs"></i>
                            <input type="file" accept="image/*" class="hidden" @change="pick">
                        </label>
                    </div>
                    <h2 class="mt-3 text-xl font-black text-slate-800">{{ user.name }}</h2>
                    <p class="text-sm text-slate-500">{{ user.email }}</p>
                    <span class="inline-block mt-2 px-3 py-1 rounded-full bg-sky-100 text-sky-700 text-xs font-black">{{ ROLE_LABEL[user.role] }}</span>

                    <div class="grid grid-cols-2 gap-3 mt-6 text-center">
                        <div class="bg-slate-50 rounded-2xl p-3">
                            <p class="text-xl font-black text-slate-800">{{ bn(user.news_count) }}</p>
                            <p class="text-[11px] text-slate-400">লেখা খবর</p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-3">
                            <p class="text-sm font-black text-slate-800 leading-7">{{ formatDate(user.joined_at) }}</p>
                            <p class="text-[11px] text-slate-400">যোগদান</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- form -->
            <form @submit.prevent="save" class="lg:col-span-2 space-y-6">
                <section class="card">
                    <header class="card-head"><i class="fa-regular fa-user text-sky-500"></i> ব্যক্তিগত তথ্য</header>
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="lbl">নাম</label>
                            <input v-model="form.name" type="text" class="inp">
                            <p v-if="err('name')" class="errtxt">{{ err('name') }}</p>
                        </div>
                        <div>
                            <label class="lbl">ইমেইল</label>
                            <input v-model="form.email" type="email" class="inp">
                            <p v-if="err('email')" class="errtxt">{{ err('email') }}</p>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <header class="card-head"><i class="fa-solid fa-lock text-amber-500"></i> পাসওয়ার্ড পরিবর্তন
                        <span class="ml-auto text-[11px] font-medium text-slate-400">পরিবর্তন না করতে চাইলে ফাঁকা রাখুন</span>
                    </header>
                    <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div>
                            <label class="lbl">বর্তমান পাসওয়ার্ড</label>
                            <input v-model="form.current_password" type="password" autocomplete="current-password" class="inp">
                            <p v-if="err('current_password')" class="errtxt">{{ err('current_password') }}</p>
                        </div>
                        <div>
                            <label class="lbl">নতুন পাসওয়ার্ড</label>
                            <input v-model="form.password" type="password" autocomplete="new-password" class="inp">
                            <p v-if="err('password')" class="errtxt">{{ err('password') }}</p>
                        </div>
                        <div>
                            <label class="lbl">নিশ্চিত করুন</label>
                            <input v-model="form.password_confirmation" type="password" autocomplete="new-password" class="inp">
                        </div>
                    </div>
                </section>

                <div class="flex justify-end">
                    <button type="submit" :disabled="saving" class="btn-primary">
                        <i class="fa-solid" :class="saving ? 'fa-circle-notch animate-spin' : 'fa-floppy-disk'"></i>
                        {{ saving ? 'সেভ হচ্ছে...' : 'প্রোফাইল আপডেট করুন' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { setUser } from '../../../Helpers/AdminStore';
import { avatar, bn, formatDate, ROLE_LABEL } from '../../../Helpers/Format';

const loading = ref(true);
const saving = ref(false);
const user = ref({});
const errors = ref({});
const imageFile = ref(null);
const preview = ref(null);

const form = reactive({ name: '', email: '', current_password: '', password: '', password_confirmation: '' });
const err = (k) => errors.value[k]?.[0];

onMounted(async () => {
    try {
        const { data } = await window.axios.get('/api/profile');
        user.value = data.user;
        form.name = data.user.name;
        form.email = data.user.email;
    } catch (e) {
        window.Notification.error('প্রোফাইল লোড করা যায়নি');
    } finally {
        loading.value = false;
    }
});

function pick(e) {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        window.Notification.image_validation('ছবির সাইজ ২ মেগাবাইটের কম হতে হবে');
        e.target.value = '';
        return;
    }
    imageFile.value = file;
    preview.value = URL.createObjectURL(file);
}

async function save() {
    saving.value = true;
    errors.value = {};

    const fd = new FormData();
    fd.append('name', form.name);
    fd.append('email', form.email);
    if (form.password) {
        fd.append('current_password', form.current_password);
        fd.append('password', form.password);
        fd.append('password_confirmation', form.password_confirmation);
    }
    if (imageFile.value) fd.append('image', imageFile.value);

    try {
        const { data } = await window.axios.post('/api/profile', fd);
        user.value = data.user;
        setUser(data.user); // top bar + sidebar update instantly
        imageFile.value = null;
        preview.value = null;
        form.current_password = form.password = form.password_confirmation = '';
        window.Notification.success('প্রোফাইল আপডেট হয়েছে');
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {};
            window.Notification.error('ফর্মে ভুল আছে');
        } else {
            window.Notification.error('আপডেট করা যায়নি');
        }
    } finally {
        saving.value = false;
    }
}
</script>

<style scoped>
.card { background: #fff; border-radius: 1.5rem; border: 1px solid #f1f5f9; box-shadow: 0 10px 30px -12px rgba(15, 23, 42, .08); overflow: hidden; }
.card-head { background: #f8fafc; padding: 1rem 1.5rem; border-bottom: 1px solid #f1f5f9; font-weight: 800; color: #334155; display: flex; align-items: center; gap: .6rem; }
.lbl { display: block; font-size: .8rem; font-weight: 700; color: #475569; margin-bottom: .4rem; }
.inp { width: 100%; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: .9rem; padding: .75rem 1rem; outline: none; transition: all .2s; }
.inp:focus { background: #fff; border-color: var(--theme-primary, #143478); box-shadow: 0 0 0 4px color-mix(in srgb, var(--theme-primary, #143478) 12%, transparent); }
.errtxt { color: #f43f5e; font-size: .75rem; margin-top: .3rem; }
.btn-primary { background: linear-gradient(135deg, var(--theme-primary, #143478), var(--theme-secondary, #0d2557)); color: #fff; padding: .85rem 2.5rem; border-radius: 1rem; font-weight: 800; display: inline-flex; align-items: center; gap: .6rem; box-shadow: 0 10px 25px -8px color-mix(in srgb, var(--theme-primary, #143478) 45%, transparent); cursor: pointer; }
.btn-primary:disabled { opacity: .6; cursor: not-allowed; }
</style>
