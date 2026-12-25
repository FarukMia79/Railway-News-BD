<template>
    <section>
        <SectionTitle :title="section.name" :to="categoryLink(section)" :dark="layout === 'dark'" />

        <!-- ===== split (.dhaka-express-spc) ===== -->
        <div v-if="layout === 'split'" class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-9">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                    <div class="lg:col-span-4 order-2 lg:order-1">
                        <div v-for="n in pick(1, 5)" :key="n.id" class="DhakaExSpc-list">
                            <router-link :to="newsLink(n)" class="grid grid-cols-12 gap-2 items-start">
                                <div class="col-span-5 DhakaExSpc-img">
                                    <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[1.51] object-cover" />
                                </div>
                                <div class="col-span-7 Desc">
                                    <h3 class="Title line-clamp-3">{{ n.title }}</h3>
                                </div>
                            </router-link>
                        </div>
                    </div>
                    <div class="lg:col-span-8 order-1 lg:order-2">
                        <div v-if="lead" class="DhakaExSpc-lead-wrap">
                            <router-link :to="newsLink(lead)">
                                <div class="DhakaExSpc-lead-img">
                                    <NewsImage :src="lead.image" :alt="lead.title" class="w-full aspect-[1.51] object-cover" />
                                    <div class="Desc">
                                        <h3 class="Title line-clamp-2">{{ lead.title }}</h3>
                                    </div>
                                </div>
                            </router-link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Latest / Popular Tabs (.LatestNews) -->
            <div class="lg:col-span-3 LatestNews">
                <div class="grid grid-cols-2 border border-white">
                    <button v-for="t in tabs" :key="t.key" type="button" @click="tab = t.key"
                        class="nav-link-tab" :class="{ active: tab === t.key }">
                        {{ t.label }}
                    </button>
                </div>
                <div class="LatestNewsWrap">
                    <ul>
                        <li v-for="(n, i) in tabList" :key="n.id">
                            <router-link :to="newsLink(n)" class="LastestNewsList">
                                <div class="count">{{ bn(i + 1) }}</div>
                                <div class="Desc">
                                    <h3 class="Title line-clamp-2">{{ n.title }}</h3>
                                </div>
                            </router-link>
                        </li>
                        <li v-if="!tabList.length" class="p-6 text-center text-sm text-gray-400">কোনো খবর নেই</li>
                    </ul>
                </div>
                <div class="allnews">
                    <router-link :to="categoryLink(section)">
                        সব খবর <i class="fa-solid fa-angles-right text-xs"></i>
                    </router-link>
                </div>
            </div>
        </div>

        <!-- ===== lifestyle (.lifestyle-area / .others-two-area) ===== -->
        <template v-else-if="layout === 'lifestyle'">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-5 order-2 lg:order-1">
                    <div v-for="n in pick(1, 4)" :key="n.id" class="othersTwo-list">
                        <router-link :to="newsLink(n)" class="grid grid-cols-12 gap-3 items-start">
                            <div class="col-span-5 othersTwo-list-img">
                                <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
                            </div>
                            <div class="col-span-7 Desc">
                                <h2 class="Title">{{ n.title }}</h2>
                                <div v-if="n.excerpt" class="Brief hidden md:block">
                                    <p>{{ n.excerpt }}</p>
                                </div>
                            </div>
                        </router-link>
                    </div>
                </div>
                <div class="lg:col-span-7 order-1 lg:order-2">
                    <div v-if="lead" class="others-Two-lead">
                        <router-link :to="newsLink(lead)">
                            <div class="other-Two-lead-img">
                                <NewsImage :src="lead.image" :alt="lead.title" class="w-full aspect-[16/9] object-cover" />
                                <div class="Desc">
                                    <h3 class="Title line-clamp-2">{{ lead.title }}</h3>
                                </div>
                            </div>
                        </router-link>
                    </div>
                </div>
            </div>
            <div v-if="pick(4, 8).length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-6">
                <div v-for="n in pick(4, 8)" :key="n.id" class="others-two-list-two">
                    <router-link :to="newsLink(n)" class="flex sm:block gap-3.5 items-start">
                        <div class="others-two-list-two-img w-[140px] sm:w-full shrink-0">
                            <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
                        </div>
                        <div class="Desc">
                            <h3 class="Title line-clamp-3">{{ n.title }}</h3>
                        </div>
                    </router-link>
                </div>
            </div>
        </template>

        <!-- ===== bigGrid (.lifestyle-area with 7-col lead left + 5-col 2x2 grid right, like প্রোগ্রাম) ===== -->
        <div v-else-if="layout === 'bigGrid'" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-7">
                <div v-if="lead" class="others-Two-lead">
                    <router-link :to="newsLink(lead)">
                        <div class="other-Two-lead-img">
                            <NewsImage :src="lead.image" :alt="lead.title" class="w-full aspect-[16/10] object-cover" />
                            <div class="Desc">
                                <h3 class="Title line-clamp-2">{{ lead.title }}</h3>
                            </div>
                        </div>
                    </router-link>
                </div>
            </div>
            <div class="lg:col-span-5 grid grid-cols-2 gap-x-4 gap-y-5">
                <div v-for="n in pick(1, 5)" :key="n.id" class="others-two-list-two">
                    <router-link :to="newsLink(n)" class="block">
                        <div class="others-two-list-two-img">
                            <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
                        </div>
                        <div class="Desc mt-1.5">
                            <h3 class="Title line-clamp-3">{{ n.title }}</h3>
                        </div>
                    </router-link>
                </div>
            </div>
        </div>

        <!-- ===== dark (.entertainment-area) ===== -->
        <template v-else>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-3 grid grid-cols-2 lg:grid-cols-1 gap-4 content-start order-2 lg:order-1">
                    <div v-for="n in pick(1, 3)" :key="n.id" class="enMent-list">
                        <router-link :to="newsLink(n)">
                            <div class="enMent-list-img">
                                <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
                            </div>
                            <div class="Desc">
                                <h3 class="Title line-clamp-3">{{ n.title }}</h3>
                            </div>
                        </router-link>
                    </div>
                </div>
                <div class="lg:col-span-6 order-1 lg:order-2">
                    <div v-if="lead" class="enMent-lead">
                        <router-link :to="newsLink(lead)">
                            <div class="enMent-lead-img">
                                <NewsImage :src="lead.image" :alt="lead.title" class="w-full aspect-[16/9] object-cover" />
                            </div>
                            <div class="Desc">
                                <h3 class="Title line-clamp-3">{{ lead.title }}</h3>
                                <div v-if="lead.excerpt" class="Brief">
                                    <p>{{ lead.excerpt }}</p>
                                </div>
                            </div>
                        </router-link>
                    </div>
                </div>
                <div class="lg:col-span-3 grid grid-cols-2 lg:grid-cols-1 gap-4 content-start order-3">
                    <div v-for="n in pick(3, 5)" :key="n.id" class="enMent-list">
                        <router-link :to="newsLink(n)">
                            <div class="enMent-list-img">
                                <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
                            </div>
                            <div class="Desc">
                                <h3 class="Title line-clamp-3">{{ n.title }}</h3>
                            </div>
                        </router-link>
                    </div>
                </div>
            </div>
            <div v-if="pick(5, 9).length" class="grid grid-cols-2 lg:grid-cols-4 gap-5 mt-5">
                <div v-for="n in pick(5, 9)" :key="n.id" class="enMent-list">
                    <router-link :to="newsLink(n)">
                        <div class="enMent-list-img">
                            <NewsImage :src="n.image" :alt="n.title" class="w-full aspect-[16/9] object-cover" />
                        </div>
                        <div class="Desc">
                            <h3 class="Title line-clamp-3">{{ n.title }}</h3>
                        </div>
                    </router-link>
                </div>
            </div>
        </template>
    </section>
</template>

<script setup>
import { ref, computed } from 'vue';
import SectionTitle from './SectionTitle.vue';
import NewsImage from './NewsImage.vue';
import { newsLink, categoryLink } from '../../Helpers/Links';
import { bn } from '../../Helpers/Format';

const props = defineProps({
    section: { type: Object, required: true },
    layout: { type: String, default: 'lifestyle' },
    latest: { type: Array, default: () => [] },
    popular: { type: Array, default: () => [] },
});

const tabs = [{ key: 'latest', label: 'সর্বশেষ' }, { key: 'popular', label: 'সর্বাধিক' }];
const tab = ref('latest');

const filledItems = computed(() => {
    const base = [...(props.section.items || [])];
    const seen = new Set(base.map((n) => n.id));
    for (const n of props.latest || []) {
        if (base.length >= 9) break;
        if (n && !seen.has(n.id)) {
            seen.add(n.id);
            base.push(n);
        }
    }
    return base;
});

const lead = computed(() => filledItems.value[0]);
const pick = (a, b) => filledItems.value.slice(a, b);
const tabList = computed(() => (tab.value === 'latest' ? props.latest : props.popular).slice(0, 10));
</script>
