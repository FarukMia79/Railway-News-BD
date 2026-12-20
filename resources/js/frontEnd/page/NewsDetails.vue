<template>
    <div class="flex flex-col md:flex-row w-full gap-7">
        <div class="w-full md:w-2/3 mb-7">

            <!-- loading -->
            <div v-if="loading" class="animate-pulse space-y-4 mt-5">
                <div class="h-10 bg-gray-200 w-3/4"></div>
                <div class="h-5 bg-gray-200 w-1/2"></div>
                <div class="aspect-video bg-gray-200"></div>
                <div class="h-4 bg-gray-200"></div><div class="h-4 bg-gray-200"></div><div class="h-4 bg-gray-200 w-2/3"></div>
            </div>

            <!-- not found -->
            <div v-else-if="notFound" class="py-24 text-center text-gray-500">
                <i class="fa-regular fa-face-frown text-5xl mb-4 block"></i>
                <p class="text-2xl">দুঃখিত, খবরটি খুঁজে পাওয়া যায়নি।</p>
                <router-link :to="{ name: 'home' }" class="inline-block mt-5 bg-highlight text-white px-6 py-2">প্রচ্ছদে ফিরে যান</router-link>
            </div>

            <template v-else-if="news">
                <!-- breadcrumb -->
                <div class="flex w-full items-stretch border-b-2 border-primary text-lg">
                    <router-link :to="{ name: 'home' }"
                        class="flex items-center whitespace-nowrap bg-primary hover:bg-primary-dark text-white py-1 px-2">
                        <i class="fa-solid fa-house pr-2"></i>প্রচ্ছদ
                    </router-link>
                    <router-link v-if="news.category" :to="categoryLink(news.category)"
                        class="flex items-center whitespace-nowrap bg-[#666666] text-white py-1 px-2">
                        <i class="fa-solid fa-bars pr-2"></i>{{ news.category.name }}
                    </router-link>
                    <div class="flex-1 bg-accent-soft"></div>
                </div>

                <!-- article -->
                <article>
                    <h1 class="text-2xl md:text-3xl lg:text-4xl font-bold mt-5 mb-3 leading-snug">{{ news.title }}</h1>
                    <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
                        <div class="flex flex-1 min-w-0">
                            <img class="w-15.5 h-15.5 rounded-full object-cover shrink-0" :src="reporterImage" alt="reporter">
                            <div class="ml-5 flex-1 min-w-0">
                                <span class="text-sm md:text-base lg:text-lg text-gray-600">রিপোর্টার: {{ news.reporter.name }}</span>
                                <div class="flex flex-wrap items-center gap-x-3 border-t border-[#bec9d2] text-sm md:text-base text-gray-600 pt-0.5">
                                    <span>প্রকাশিত: {{ formatDateTime(news.created_at) }}</span>
                                    <span v-if="news.updated_at !== news.created_at">আপডেট: {{ formatDateTime(news.updated_at) }}</span>
                                    <span><i class="fa-regular fa-eye"></i> {{ bn(news.views) }} বার পঠিত</span>
                                </div>
                            </div>
                        </div>
                        <button type="button" @click="showCard = true"
                            class="inline-flex items-center gap-2 bg-accent hover:bg-primary text-white text-sm font-semibold px-4 py-2 rounded-lg shadow-sm transition cursor-pointer shrink-0">
                            <i class="fa-regular fa-image"></i>
                            <span>নিউজ কার্ড</span>
                        </button>
                    </div>

                    <div class="w-full mb-5">
                        <NewsImage :src="news.image" :alt="news.title" class="w-full h-auto" />
                    </div>

                    <div class="news-body text-base md:text-lg text-gray-800 leading-relaxed" v-html="news.content"></div>

                    <div v-if="news.tags.length" class="flex flex-wrap gap-2 mt-5">
                        <router-link v-for="t in news.tags" :key="t.id" :to="{ name: 'newsSearch', query: { q: t.name } }"
                            class="text-sm bg-[#EDF3F5] hover:bg-accent hover:text-white transition px-3 py-1 rounded-full">
                            #{{ t.name }}
                        </router-link>
                    </div>
                </article>

                <!-- share -->
                <div class="border-b border-[#bec9d2] mb-4">
                    <h2 class="text-lg md:text-xl lg:text-2xl font-bold mt-5 mb-2">নিউজটি শেয়ার করুন..</h2>
                </div>
                <div class="flex flex-wrap gap-3 mb-7">
                    <a :href="share.facebook" target="_blank" rel="noopener" class="share bg-[#3b5998]"><i class="fa-brands fa-facebook-f"></i> Facebook</a>
                    <a :href="share.twitter" target="_blank" rel="noopener" class="share bg-[#1da1f2]"><i class="fa-brands fa-x-twitter"></i> Twitter</a>
                    <a :href="share.whatsapp" target="_blank" rel="noopener" class="share bg-[#25d366]"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                    <button @click="copyLink" class="share bg-gray-700 cursor-pointer"><i class="fa-regular fa-copy"></i> {{ copied ? 'কপি হয়েছে' : 'লিংক কপি' }}</button>
                </div>

                <!-- comments -->
                <div v-if="news.allow_comment" class="w-full shadow-lg p-5 md:p-10 mb-7">
                    <h2 class="text-lg md:text-xl lg:text-2xl font-bold mb-4">মন্তব্য করুন..</h2>

                    <div v-if="done" class="bg-green-50 text-green-700 border border-green-200 p-4 rounded mb-4">
                        <i class="fa-solid fa-circle-check mr-2"></i>{{ done }}
                    </div>

                    <form @submit.prevent="submitComment" class="flex flex-col gap-4">
                        <div>
                            <textarea v-model="form.body" class="input h-24" placeholder="আপনার মন্তব্য লিখুন..."></textarea>
                            <p v-if="err('body')" class="text-red-600 text-sm">{{ err('body') }}</p>
                        </div>
                        <div>
                            <input v-model="form.name" class="input" type="text" placeholder="আপনার নাম">
                            <p v-if="err('name')" class="text-red-600 text-sm">{{ err('name') }}</p>
                        </div>
                        <div>
                            <input v-model="form.email" class="input" type="email" placeholder="আপনার ইমেইল (ঐচ্ছিক)">
                            <p v-if="err('email')" class="text-red-600 text-sm">{{ err('email') }}</p>
                        </div>
                        <button :disabled="sending" class="self-end bg-highlight text-white py-2 px-6 rounded hover:bg-highlight-dark transition disabled:opacity-60 cursor-pointer">
                            {{ sending ? 'পাঠানো হচ্ছে...' : 'মন্তব্য করুন' }}
                        </button>
                    </form>

                    <div v-if="comments.length" class="mt-8 space-y-4">
                        <h3 class="font-bold text-lg border-b pb-2">{{ bn(comments.length) }}টি মন্তব্য</h3>
                        <div v-for="c in comments" :key="c.id" class="flex gap-3">
                            <span class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center font-bold shrink-0">{{ c.name.charAt(0) }}</span>
                            <div>
                                <p class="font-bold">{{ c.name }} <span class="text-xs font-normal text-gray-500">• {{ timeAgo(c.created_at) }}</span></p>
                                <p class="text-gray-700 whitespace-pre-line">{{ c.body }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- related -->
                <div v-if="related.length">
                    <h2 class="text-base lg:text-lg text-white bg-primary font-bold py-1 px-2 mt-5 mb-3">এ জাতীয় আরো খবর..</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <router-link v-for="r in related" :key="r.id" :to="newsLink(r)" class="relative block overflow-hidden group">
                            <NewsImage :src="r.image" :alt="r.title" class="w-full object-cover transition-transform duration-600 group-hover:scale-110" />
                            <div class="absolute bottom-0 left-0 w-full bg-black/50 text-white px-3 py-2">
                                <h3 class="text-base md:text-sm lg:text-base font-medium leading-tight line-clamp-2">{{ r.title }}</h3>
                            </div>
                        </router-link>
                    </div>
                </div>
            </template>
        </div>

        <div class="flex-1">
            <SidebarTabs />
        </div>
    </div>

    <NewsCardModal :show="showCard" :news="news" @close="showCard = false" />
</template>

<script setup>
import { ref, reactive, computed, watch, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import NewsImage from '../components/NewsImage.vue';
import NewsCardModal from '../components/NewsCardModal.vue';
import SidebarTabs from '../components/SidebarTabs.vue';
import { newsLink, categoryLink } from '../../Helpers/Links';
import { bn, formatDateTime, timeAgo } from '../../Helpers/Format';
import { site } from '../../Helpers/Site';

const route = useRoute();

const loading = ref(true);
const notFound = ref(false);
const news = ref(null);
const related = ref([]);
const comments = ref([]);

const form = reactive({ name: '', email: '', body: '' });
const errors = ref({});
const sending = ref(false);
const done = ref('');
const copied = ref(false);
const showCard = ref(false);

const err = (k) => errors.value[k]?.[0];
const originalTitle = document.title;

const reporterImage = computed(() => news.value?.reporter?.image
    || `https://ui-avatars.com/api/?background=0d2557&color=fff&size=80&name=${encodeURIComponent(news.value?.reporter?.name || 'R')}`);

const pageUrl = computed(() => window.location.href);
const share = computed(() => {
    const u = encodeURIComponent(pageUrl.value);
    const t = encodeURIComponent(news.value?.title || '');
    return {
        facebook: `https://www.facebook.com/sharer/sharer.php?u=${u}`,
        twitter: `https://twitter.com/intent/tweet?url=${u}&text=${t}`,
        whatsapp: `https://wa.me/?text=${t}%20${u}`,
    };
});

async function load() {
    loading.value = true;
    notFound.value = false;
    done.value = '';
    try {
        const res = await window.axios.get(`/api/public/news/${encodeURIComponent(route.params.slug)}`);
        news.value = res.data.data;
        related.value = res.data.related;
        comments.value = res.data.comments;
        document.title = `${news.value.title} | ${site.settings?.site_name || ''}`;
        window.scrollTo({ top: 0 });
    } catch (e) {
        notFound.value = true;
        news.value = null;
    } finally {
        loading.value = false;
    }
}
watch(() => route.params.slug, load, { immediate: true });
onBeforeUnmount(() => (document.title = originalTitle));

async function submitComment() {
    sending.value = true;
    errors.value = {};
    try {
        const res = await window.axios.post('/api/public/comments', { ...form, news_id: news.value.id });
        done.value = res.data.message;
        form.body = '';
    } catch (e) {
        if (e.response?.status === 422) errors.value = e.response.data.errors || {};
        else if (e.response?.status === 429) done.value = '';
        window.Notification?.error(e.response?.data?.message || 'মন্তব্য পাঠানো যায়নি');
    } finally {
        sending.value = false;
    }
}

async function copyLink() {
    try {
        await navigator.clipboard.writeText(pageUrl.value);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch (e) { /* ignore */ }
}
</script>

<style scoped>
.share { display: inline-flex; align-items: center; gap: .5rem; color: #fff; padding: .5rem 1rem; border-radius: .25rem; transition: opacity .2s; }
.share:hover { opacity: .85; }
.input { width: 100%; padding: .5rem; border: 1px solid #bec9d2; border-radius: .25rem; outline: none; }
.input:focus { box-shadow: 0 0 0 1px var(--theme-highlight); }

/* article body (Tailwind resets lists/headings, so restore them here) */
.news-body :deep(p) { margin-bottom: 1rem; }
.news-body :deep(h2), .news-body :deep(h3), .news-body :deep(h4) { font-weight: 700; margin: 1.25rem 0 .5rem; }
.news-body :deep(h2) { font-size: 1.5rem; }
.news-body :deep(h3) { font-size: 1.25rem; }
.news-body :deep(ul) { list-style: disc; margin: 0 0 1rem 1.5rem; }
.news-body :deep(ol) { list-style: decimal; margin: 0 0 1rem 1.5rem; }
.news-body :deep(a) { color: var(--theme-highlight); text-decoration: underline; }
.news-body :deep(img) { max-width: 100%; height: auto; margin: 1rem 0; }
.news-body :deep(figure) { margin: 1rem 0 1.25rem; }
.news-body :deep(figure img) { margin: 0; }
.news-body :deep(figcaption) { font-size: 0.875rem; color: #475569; padding: 0.5rem 0 0.6rem; border-bottom: 1px solid #e2e8f0; line-height: 1.5; }
.news-body :deep(blockquote) { border-left: 4px solid var(--theme-accent); padding-left: 1rem; color: #555; margin: 1rem 0; font-style: italic; }
.news-body :deep(table) { width: 100%; border-collapse: collapse; margin-bottom: 1rem; }
.news-body :deep(td), .news-body :deep(th) { border: 1px solid #bec9d2; padding: .4rem .6rem; }
</style>
