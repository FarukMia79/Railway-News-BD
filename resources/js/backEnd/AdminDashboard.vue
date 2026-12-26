<template>
    <div class="max-w-[1600px] mx-auto font-sans space-y-6">

        <!-- header -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">
                    স্বাগতম, {{ admin.user?.name }} <span class="inline-block animate-pulse">👋</span>
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    <template v-if="isReporter">আপনার লেখা খবরের সারসংক্ষেপ এখানে দেখুন।</template>
                    <template v-else>রেলওয়ে নিউজ বিডি পোর্টালের সর্বশেষ আপডেট ও পরিসংখ্যান এক নজরে।</template>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="bg-white border border-slate-200 rounded-xl p-1 flex flex-wrap items-center gap-0.5 shadow-sm">
                    <button v-for="d in [{ v: 7, l: '৭ দিন' }, { v: 14, l: '১৪ দিন' }, { v: 30, l: '৩০ দিন' }, { v: 365, l: '১২ মাস' }]" :key="d.v"
                        @click="selectDays(d.v)"
                        :class="!month && days === d.v ? 'bg-slate-900 text-white shadow' : 'text-slate-500 hover:bg-slate-100'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                        {{ d.l }}
                    </button>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl px-2.5 py-1 flex items-center gap-2 shadow-sm"
                    :class="month ? 'ring-2 ring-slate-900/15 border-slate-400' : ''">
                    <i class="fa-regular fa-calendar text-slate-400 text-xs"></i>
                    <input type="month" v-model="month" @change="load()"
                        class="text-xs font-bold text-slate-700 bg-transparent focus:outline-none cursor-pointer"
                        title="মাস অনুযায়ী দেখুন">
                </div>
                <button @click="load(true)" :disabled="loading"
                    class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 shadow-sm cursor-pointer" title="রিফ্রেশ">
                    <i class="fa-solid fa-rotate" :class="{ 'animate-spin': loading }"></i>
                </button>
                <router-link to="/admin/news/create"
                    class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-indigo-600 text-white font-bold shadow-lg shadow-indigo-500/20 hover:opacity-95 transition flex items-center gap-2">
                    <i class="fa-solid fa-pen-nib"></i> নতুন খবর লিখুন
                </router-link>
            </div>
        </div>

        <!-- error -->
        <div v-if="error" class="bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl p-4 flex items-center justify-between">
            <span><i class="fa-solid fa-triangle-exclamation mr-2"></i>{{ error }}</span>
            <button @click="load(true)" class="font-bold underline cursor-pointer">আবার চেষ্টা করুন</button>
        </div>

        <!-- loading skeleton -->
        <div v-if="!data && !error" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <div v-for="i in 4" :key="i" class="h-32 rounded-3xl bg-white border border-slate-100 animate-pulse"></div>
        </div>

        <template v-if="data">
            <!-- stat cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
                <div v-for="c in cards" :key="c.label"
                    class="group relative overflow-hidden bg-white rounded-3xl border border-slate-100 p-5 shadow-sm hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 cursor-pointer"
                    :class="c.hover">
                    <div class="absolute -right-6 -top-6 w-28 h-28 rounded-full opacity-10 group-hover:opacity-20 group-hover:scale-110 transition-all duration-300" :class="c.bg"></div>
                    <div class="flex items-start justify-between relative">
                        <div>
                            <p class="text-xs font-bold text-slate-400 group-hover:text-slate-600 transition-colors uppercase tracking-wider">{{ c.label }}</p>
                            <p class="text-3xl font-black text-slate-800 mt-2">{{ c.value }}</p>
                            <p class="text-xs mt-2 font-medium" :class="c.subClass || 'text-slate-400'">{{ c.sub }}</p>
                        </div>
                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white text-lg shadow-lg group-hover:scale-110 transition-transform duration-300" :class="c.bg">
                            <i :class="c.icon"></i>
                        </div>
                    </div>
                    <router-link v-if="c.to" :to="c.to" class="absolute inset-0" :aria-label="c.label"></router-link>
                </div>
            </div>

            <!-- charts -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <!-- visitors & visits per day -->
                <div class="xl:col-span-2 bg-white rounded-3xl border border-slate-100 shadow-sm p-6 flex flex-col">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h3 class="font-black text-slate-800 flex items-center gap-2">
                                <i class="fa-solid fa-chart-column text-sky-500"></i> {{ chartHeading }}
                            </h3>
                            <p class="text-xs text-slate-400 mt-1">{{ chartSubheading }}</p>
                        </div>
                        <div class="flex items-center gap-4 text-xs font-bold text-slate-500">
                            <span class="flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></i> ভিজিটর</span>
                            <span class="flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-sm bg-sky-500"></i> মোট ভিজিট</span>
                        </div>
                    </div>

                    <div class="relative flex-1 min-h-60 flex items-end gap-1 sm:gap-1.5 border-b border-slate-100 pl-6">
                        <!-- grid lines -->
                        <div class="absolute inset-0 left-6 flex flex-col justify-between pointer-events-none">
                            <div v-for="t in 4" :key="t" class="border-t border-dashed border-slate-100 relative">
                                <span class="absolute -left-6 -top-2 text-[10px] text-slate-300">{{ bn(Math.round(chartMax - (chartMax / 3) * (t - 1))) }}</span>
                            </div>
                        </div>
                        <div v-for="(c, i) in data.chart" :key="c.date" class="relative flex-1 h-full flex items-end gap-0.5 group">
                            <div class="flex-1 bg-emerald-500 group-hover:bg-emerald-400 rounded-t-sm transition-all duration-500"
                                :style="{ height: (c.visitors / chartMax) * 100 + '%' }"></div>
                            <div class="flex-1 bg-sky-500 group-hover:bg-sky-400 rounded-t-sm transition-all duration-500"
                                :style="{ height: (c.visits / chartMax) * 100 + '%' }"></div>
                            <div class="absolute bottom-full mb-2 left-1/2 -translate-x-1/2 z-10 hidden group-hover:block whitespace-nowrap bg-slate-900 text-white text-[11px] rounded-lg px-3 py-2 shadow-xl">
                                <p class="font-bold">{{ data.mode === 'monthly' ? formatMonth(c.date) : formatDate(c.date) }}</p>
                                <p>ভিজিটর: {{ bn(c.visitors) }}জন • ভিজিট: {{ bn(c.visits) }}বার</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex gap-1 sm:gap-1.5 pl-6 mt-2">
                        <div v-for="(c, i) in data.chart" :key="'l' + c.date" class="flex-1 text-center text-[10px] text-slate-400 truncate">
                            {{ data.mode === 'monthly' ? formatMonthShort(c.date) : (i % labelStep === 0 ? formatDateShort(c.date) : '') }}
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 mt-5 pt-4 border-t border-slate-100">
                        <div class="bg-emerald-50/70 rounded-2xl px-4 py-3">
                            <p class="text-[11px] font-bold text-slate-500">মোট ভিজিটর</p>
                            <p class="text-lg font-black text-emerald-600 mt-0.5">{{ bn(chartVisitors) }}জন</p>
                        </div>
                        <div class="bg-sky-50/70 rounded-2xl px-4 py-3">
                            <p class="text-[11px] font-bold text-slate-500">মোট ভিজিট</p>
                            <p class="text-lg font-black text-sky-600 mt-0.5">{{ bn(chartVisits) }}বার</p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl px-4 py-3">
                            <p class="text-[11px] font-bold text-slate-500">একদিনে সর্বোচ্চ</p>
                            <p class="text-lg font-black text-slate-800 mt-0.5">{{ bn(chartPeak) }}বার</p>
                        </div>
                    </div>
                </div>

                <!-- by category -->
                <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                    <h3 class="font-black text-slate-800 flex items-center gap-2 mb-1">
                        <i class="fa-solid fa-chart-pie text-violet-500"></i> ক্যাটাগরি অনুযায়ী খবর
                    </h3>
                    <p class="text-xs text-slate-400 mb-4">সবচেয়ে বেশি খবর যেসব ক্যাটাগরিতে</p>

                    <div v-if="!data.categories.length" class="py-16 text-center text-sm text-slate-400">কোনো তথ্য নেই</div>
                    <template v-else>
                        <div class="relative w-44 h-44 mx-auto">
                            <svg viewBox="0 0 42 42" class="w-full h-full -rotate-90">
                                <circle cx="21" cy="21" r="15.915" fill="none" stroke="#f1f5f9" stroke-width="6"></circle>
                                <circle v-for="(s, i) in donut" :key="i" cx="21" cy="21" r="15.915" fill="none"
                                    :stroke="PALETTE[i % PALETTE.length]" stroke-width="6"
                                    :stroke-dasharray="`${s.len} ${100 - s.len}`" :stroke-dashoffset="-s.offset"></circle>
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <p class="text-2xl font-black text-slate-800">{{ bn(categoryTotal) }}</p>
                                <p class="text-[11px] text-slate-400">মোট খবর</p>
                            </div>
                        </div>
                        <ul class="mt-5 space-y-2.5">
                            <li v-for="(c, i) in data.categories" :key="c.id" class="flex items-center gap-3 text-sm">
                                <span class="w-3 h-3 rounded-full shrink-0" :style="{ background: PALETTE[i % PALETTE.length] }"></span>
                                <span class="flex-1 font-medium text-slate-600 truncate">{{ c.name }}</span>
                                <span class="font-black text-slate-800">{{ bn(c.total) }}</span>
                                <span class="text-[11px] text-slate-400 w-16 text-right">{{ compact(c.views) }} ভিউ</span>
                            </li>
                        </ul>
                    </template>
                </div>
            </div>

            <!-- quick numbers -->
            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
                <div v-for="q in quick" :key="q.label"
                    class="group bg-white rounded-2xl border border-slate-100 px-4 py-3 flex items-center gap-3 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-pointer"
                    :class="q.hover">
                    <span class="w-10 h-10 rounded-xl flex items-center justify-center transition-transform duration-200 group-hover:scale-110" :class="q.cls"><i :class="q.icon"></i></span>
                    <div>
                        <p class="text-lg font-black text-slate-800 leading-none">{{ q.value }}</p>
                        <p class="text-[11px] text-slate-400 group-hover:text-slate-600 transition-colors mt-1">{{ q.label }}</p>
                    </div>
                </div>
            </div>

            <!-- recent news + top news -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="xl:col-span-2 bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center">
                        <h3 class="font-black text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-clock-rotate-left text-sky-500"></i> সাম্প্রতিক খবর
                        </h3>
                        <router-link to="/admin/news" class="text-xs font-bold text-sky-600 hover:underline">সব দেখুন →</router-link>
                    </div>
                    <div v-if="!data.recent_news.length" class="py-16 text-center text-sm text-slate-400">
                        এখনো কোনো খবর নেই। <router-link to="/admin/news/create" class="text-sky-600 font-bold">প্রথম খবরটি লিখুন</router-link>
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 text-[11px] font-bold text-slate-400 uppercase tracking-widest">
                                <tr>
                                    <th class="px-6 py-3">শিরোনাম</th>
                                    <th class="px-4 py-3">ক্যাটাগরি</th>
                                    <th class="px-4 py-3">ভিউ</th>
                                    <th class="px-4 py-3">অবস্থা</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr v-for="n in data.recent_news" :key="n.id" class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-6 py-3">
                                        <router-link :to="`/admin/news/${n.id}/show`" class="flex items-center gap-3 group">
                                            <img v-if="n.image" :src="n.image" class="w-14 h-9 rounded-md object-cover shrink-0" alt="">
                                            <span v-else class="w-14 h-9 rounded-md bg-slate-100 flex items-center justify-center text-slate-300 shrink-0"><i class="fa-regular fa-image"></i></span>
                                            <span class="min-w-0">
                                                <span class="block text-sm font-bold text-slate-700 group-hover:text-sky-600 line-clamp-1 max-w-xs">
                                                    <i v-if="n.is_breaking" class="fa-solid fa-bolt text-rose-500 mr-1" title="ব্রেকিং"></i>{{ n.title }}
                                                </span>
                                                <span class="block text-[11px] text-slate-400">
                                                    <template v-if="n.reporter_name">{{ n.reporter_name }} • </template>{{ timeAgo(n.created_at) }}
                                                </span>
                                            </span>
                                        </router-link>
                                    </td>
                                    <td class="px-4 py-3"><span class="px-2.5 py-1 bg-sky-50 text-sky-700 text-[11px] font-black rounded-md whitespace-nowrap">{{ n.category }}</span></td>
                                    <td class="px-4 py-3 text-sm font-bold text-slate-600 whitespace-nowrap">{{ compact(n.views) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span v-if="n.status === 'published'" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-600"><i class="w-2 h-2 rounded-full bg-emerald-500"></i> পাবলিশড</span>
                                        <span v-else class="inline-flex items-center gap-1.5 text-[11px] font-bold text-amber-600"><i class="w-2 h-2 rounded-full bg-amber-400"></i> ড্রাফট</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                    <h3 class="font-black text-slate-800 flex items-center gap-2 mb-5">
                        <i class="fa-solid fa-fire text-orange-500"></i> সবচেয়ে বেশি পঠিত
                    </h3>
                    <div v-if="!data.top_news.length" class="py-10 text-center text-sm text-slate-400">কোনো তথ্য নেই</div>
                    <ol class="space-y-4">
                        <li v-for="(n, i) in data.top_news" :key="n.id">
                            <router-link :to="`/admin/news/${n.id}/show`" class="flex items-center gap-3 group">
                                <span class="w-8 h-8 rounded-xl flex items-center justify-center text-sm font-black shrink-0"
                                    :class="i === 0 ? 'bg-amber-100 text-amber-600' : i === 1 ? 'bg-slate-200 text-slate-600' : i === 2 ? 'bg-orange-100 text-orange-600' : 'bg-slate-100 text-slate-400'">
                                    {{ bn(i + 1) }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-bold text-slate-700 group-hover:text-sky-600 line-clamp-2 leading-snug">{{ n.title }}</span>
                                    <span class="block text-[11px] text-slate-400 mt-0.5">{{ n.category }} • <i class="fa-regular fa-eye"></i> {{ compact(n.views) }}</span>
                                </span>
                            </router-link>
                            <div class="h-1.5 bg-slate-100 rounded-full mt-2 overflow-hidden ml-11">
                                <div class="h-full rounded-full bg-gradient-to-r from-orange-400 to-rose-500" :style="{ width: (n.views / topViews) * 100 + '%' }"></div>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>

            <!-- activity / comments / reporters -->
            <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
                <!-- activity -->
                <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                    <h3 class="font-black text-slate-800 flex items-center gap-2 mb-5 pb-3 border-b border-slate-100">
                        <i class="fa-solid fa-bolt text-yellow-500"></i> সাম্প্রতিক কার্যক্রম
                    </h3>
                    <div v-if="!data.activities.length" class="py-10 text-center text-sm text-slate-400">কোনো কার্যক্রম নেই</div>
                    <div class="space-y-5">
                        <div v-for="(a, i) in data.activities" :key="a.id" class="flex gap-3 relative">
                            <div v-if="i !== data.activities.length - 1" class="absolute left-[19px] top-10 bottom-[-20px] w-px bg-slate-100"></div>
                            <img :src="a.user_image" class="w-10 h-10 rounded-full object-cover z-10 border-2 border-white shadow-sm" alt="">
                            <div class="min-w-0">
                                <p class="text-sm text-slate-600 leading-snug">
                                    <span class="font-black text-slate-800">{{ a.user_name }}</span>
                                    {{ act(a.action).text }}
                                </p>
                                <p v-if="a.subject_title" class="text-xs text-slate-400 truncate">"{{ a.subject_title }}"</p>
                                <span class="text-[11px] text-slate-400 font-bold inline-flex items-center gap-1 mt-0.5">
                                    <i class="fa-solid text-[9px]" :class="act(a.action).icon"></i> {{ timeAgo(a.created_at) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- comments -->
                <div v-if="!isReporter" class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                    <div class="flex items-center justify-between mb-5 pb-3 border-b border-slate-100">
                        <h3 class="font-black text-slate-800 flex items-center gap-2"><i class="fa-solid fa-comments text-blue-500"></i> সর্বশেষ মন্তব্য</h3>
                        <router-link to="/admin/comments" class="text-xs font-bold text-sky-600 hover:underline">সব দেখুন →</router-link>
                    </div>
                    <div v-if="!data.recent_comments.length" class="py-10 text-center text-sm text-slate-400">কোনো মন্তব্য নেই</div>
                    <ul class="space-y-4">
                        <li v-for="c in data.recent_comments" :key="c.id" class="flex gap-3">
                            <span class="w-9 h-9 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-black text-sm shrink-0">{{ c.name.charAt(0) }}</span>
                            <div class="min-w-0">
                                <p class="text-sm text-slate-700 line-clamp-2 leading-snug">{{ c.body }}</p>
                                <p class="text-[11px] text-slate-400 mt-1 truncate">
                                    <b class="text-slate-600">{{ c.name }}</b> • {{ c.news_title }}
                                </p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-black"
                                    :class="{ 'bg-emerald-100 text-emerald-700': c.status === 'approved', 'bg-amber-100 text-amber-700': c.status === 'pending', 'bg-rose-100 text-rose-700': c.status === 'spam' }">
                                    {{ { approved: 'অনুমোদিত', pending: 'পেন্ডিং', spam: 'স্প্যাম' }[c.status] }}
                                </span>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- reporters + messages -->
                <div v-if="!isReporter" class="space-y-6">
                    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                        <h3 class="font-black text-slate-800 flex items-center gap-2 mb-5 pb-3 border-b border-slate-100">
                            <i class="fa-solid fa-trophy text-amber-500"></i> সেরা রিপোর্টার
                        </h3>
                        <ul class="space-y-4">
                            <li v-for="(u, i) in data.top_reporters" :key="u.id" class="flex items-center gap-3">
                                <span class="text-xs font-black text-slate-300 w-4">{{ bn(i + 1) }}</span>
                                <img :src="u.image" class="w-10 h-10 rounded-full object-cover" alt="">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-bold text-slate-700 truncate">{{ u.name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ ROLE_LABEL[u.role] }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-black text-slate-800">{{ bn(u.news_count) }}টি</p>
                                    <p class="text-[10px] text-slate-400">{{ compact(u.views) }} ভিউ</p>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                            <h3 class="font-black text-slate-800 flex items-center gap-2"><i class="fa-solid fa-envelope text-fuchsia-500"></i> সর্বশেষ বার্তা</h3>
                            <router-link to="/admin/messages" class="text-xs font-bold text-sky-600 hover:underline">ইনবক্স →</router-link>
                        </div>
                        <div v-if="!data.recent_messages.length" class="py-6 text-center text-sm text-slate-400">কোনো বার্তা নেই</div>
                        <ul class="space-y-3">
                            <li v-for="m in data.recent_messages" :key="m.id">
                                <router-link :to="`/admin/messages/${m.id}/show`" class="flex items-center gap-3 group">
                                    <span class="w-2 h-2 rounded-full shrink-0" :class="m.is_read ? 'bg-slate-200' : 'bg-fuchsia-500'"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm truncate group-hover:text-sky-600" :class="m.is_read ? 'text-slate-500' : 'font-black text-slate-800'">{{ m.subject }}</span>
                                        <span class="block text-[11px] text-slate-400">{{ m.name }} • {{ timeAgo(m.created_at) }}</span>
                                    </span>
                                </router-link>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { admin, can } from '../Helpers/AdminStore';
import { bn, compact, num, timeAgo, formatDate, formatDateShort, ROLE_LABEL } from '../Helpers/Format';

const PALETTE = ['#0ea5e9', '#8b5cf6', '#f59e0b', '#10b981', '#ef4444', '#ec4899', '#14b8a6', '#64748b'];

const ACTIONS = {
    'news.created':      { text: 'একটি নতুন খবর যুক্ত করেছেন', icon: 'fa-pen-nib' },
    'news.updated':      { text: 'একটি খবর আপডেট করেছেন', icon: 'fa-pen-to-square' },
    'news.deleted':      { text: 'একটি খবর মুছে ফেলেছেন', icon: 'fa-trash-can' },
    'comment.approved':  { text: 'একটি মন্তব্য অনুমোদন করেছেন', icon: 'fa-check' },
    'comment.pending':   { text: 'একটি মন্তব্য পেন্ডিংয়ে রেখেছেন', icon: 'fa-clock' },
    'comment.spam':      { text: 'একটি মন্তব্য স্প্যাম করেছেন', icon: 'fa-triangle-exclamation' },
    'comment.deleted':   { text: 'একটি মন্তব্য মুছে ফেলেছেন', icon: 'fa-trash-can' },
    'message.replied':   { text: 'একটি বার্তার উত্তর দিয়েছেন', icon: 'fa-reply' },
    'auth.login':        { text: 'সিস্টেমে লগইন করেছেন', icon: 'fa-right-to-bracket' },
    'settings.updated':  { text: 'সাইট সেটিংস পরিবর্তন করেছেন', icon: 'fa-gears' },
    'theme.reset':       { text: 'থিম কালার রিসেট করেছেন', icon: 'fa-palette' },
    'profile.updated':   { text: 'প্রোফাইল আপডেট করেছেন', icon: 'fa-user' },
};
const act = (a) => ACTIONS[a] || { text: 'একটি কাজ সম্পন্ন করেছেন', icon: 'fa-circle' };

const days = ref(7);
const month = ref('');
const data = ref(null);
const loading = ref(false);
const error = ref('');

const BN_MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
const BN_MONTHS_SHORT = ['জানু', 'ফেব্রু', 'মার্চ', 'এপ্রি', 'মে', 'জুন', 'জুলাই', 'আগ', 'সেপ্টে', 'অক্টো', 'নভে', 'ডিসে'];

function formatMonth(d) {
    const [y, m] = String(d).split('-').map(Number);
    return `${BN_MONTHS[(m || 1) - 1]} ${bn(y)}`;
}
function formatMonthShort(d) {
    const m = Number(String(d).split('-')[1] || 1);
    return BN_MONTHS_SHORT[m - 1];
}

function selectDays(d) {
    month.value = '';
    days.value = d;
    load();
}

const isReporter = computed(() => !can('admin', 'editor'));
const chartVisitors = computed(() => (data.value?.chart || []).reduce((s, c) => s + (c.visitors || 0), 0));
const chartVisits = computed(() => (data.value?.chart || []).reduce((s, c) => s + (c.visits || 0), 0));
const chartPeak = computed(() => Math.max(0, ...(data.value?.chart || []).map((c) => c.visits || 0)));

const chartHeading = computed(() => {
    if (data.value?.mode === 'monthly') return 'মাসিক ভিজিটর ও ভিজিট';
    if (data.value?.month) return `${formatMonth(data.value.month + '-01')}-এর ভিজিটর ও ভিজিট`;
    return 'দৈনিক ভিজিটর ও ভিজিট';
});

const chartSubheading = computed(() => {
    if (data.value?.mode === 'monthly') return `গত ১২ মাসে মোট ${bn(chartVisits.value)}টি ভিজিট`;
    if (data.value?.month) return `${formatMonth(data.value.month + '-01')} মাসে মোট ${bn(chartVisits.value)}টি ভিজিট`;
    return `গত ${bn(data.value?.days || days.value)} দিনে মোট ${bn(chartVisits.value)}টি ভিজিট`;
});

async function load(force = false) {
    loading.value = true;
    error.value = '';
    try {
        const params = month.value ? { month: month.value } : { days: days.value };
        const res = await window.axios.get('/api/dashboard', { params });
        data.value = res.data;
    } catch (e) {
        if (!data.value || force) error.value = 'ড্যাশবোর্ডের তথ্য লোড করা যায়নি। সার্ভার ও ডাটাবেস মাইগ্রেশন ঠিক আছে কিনা দেখুন।';
    } finally {
        loading.value = false;
    }
}

onMounted(() => load());

// ----- computed view helpers -----
const s = computed(() => data.value?.stats || {});

const cards = computed(() => {
    if (!data.value) return [];
    const st = s.value;
    const growth = st.month_growth;
    const list = [
        {
            label: isReporter.value ? 'আমার মোট খবর' : 'মোট খবর', value: num(st.total_news), icon: 'fa-solid fa-newspaper', bg: 'bg-gradient-to-br from-sky-500 to-blue-600',
            hover: 'hover:bg-sky-50/70 hover:border-sky-200',
            sub: `এই মাসে ${bn(st.month_news)}টি ${growth > 0 ? '▲ ' + bn(growth) + '%' : growth < 0 ? '▼ ' + bn(Math.abs(growth)) + '%' : ''}`,
            subClass: growth > 0 ? 'text-emerald-600' : growth < 0 ? 'text-rose-500' : 'text-slate-400', to: '/admin/news',
        },
        { label: 'প্রকাশিত / ড্রাফট', value: `${bn(st.published_news)} / ${bn(st.draft_news)}`, icon: 'fa-solid fa-circle-check', bg: 'bg-gradient-to-br from-emerald-500 to-teal-600', hover: 'hover:bg-emerald-50/70 hover:border-emerald-200', sub: `আজ যুক্ত হয়েছে ${bn(st.today_news)}টি` },
        { label: 'মোট ভিউ', value: compact(st.total_views), icon: 'fa-solid fa-eye', bg: 'bg-gradient-to-br from-violet-500 to-purple-600', hover: 'hover:bg-violet-50/70 hover:border-violet-200', sub: `ব্রেকিং নিউজ ${bn(st.breaking_news)}টি` },
    ];

    if (!isReporter.value) {
        list.push({ label: 'পেন্ডিং মন্তব্য', value: num(st.pending_comments), icon: 'fa-solid fa-comments', bg: 'bg-gradient-to-br from-amber-500 to-orange-600', hover: 'hover:bg-amber-50/70 hover:border-amber-200', sub: `মোট ${bn(st.total_comments)}টি মন্তব্য`, to: '/admin/comments' });
        list.push({ label: 'অপঠিত বার্তা', value: num(st.unread_messages), icon: 'fa-solid fa-envelope', bg: 'bg-gradient-to-br from-fuchsia-500 to-pink-600', hover: 'hover:bg-fuchsia-50/70 hover:border-fuchsia-200', sub: `মোট ${bn(st.total_messages)}টি বার্তা`, to: '/admin/messages' });
    }
    if (can('admin')) {
        list.push({ label: 'মোট ইউজার', value: num(st.total_users), icon: 'fa-solid fa-users', bg: 'bg-gradient-to-br from-rose-500 to-red-600', hover: 'hover:bg-rose-50/70 hover:border-rose-200', sub: `সক্রিয় ${bn(st.active_users)}জন`, to: '/admin/users' });
    }
    return list;
});

const quick = computed(() => {
    const st = s.value;
    return [
        { label: 'ক্যাটাগরি', value: bn(st.categories), icon: 'fa-solid fa-layer-group', cls: 'bg-emerald-50 text-emerald-600', hover: 'hover:bg-emerald-50/70 hover:border-emerald-200' },
        { label: 'ট্যাগ', value: bn(st.tags), icon: 'fa-solid fa-tags', cls: 'bg-pink-50 text-pink-600', hover: 'hover:bg-pink-50/70 hover:border-pink-200' },
        { label: 'ছবি', value: bn(st.photos), icon: 'fa-solid fa-images', cls: 'bg-cyan-50 text-cyan-600', hover: 'hover:bg-cyan-50/70 hover:border-cyan-200' },
        { label: 'ভিডিও', value: bn(st.videos), icon: 'fa-solid fa-circle-play', cls: 'bg-red-50 text-red-600', hover: 'hover:bg-red-50/70 hover:border-red-200' },
        { label: 'সক্রিয় বিজ্ঞাপন', value: bn(st.active_ads), icon: 'fa-solid fa-rectangle-ad', cls: 'bg-orange-50 text-orange-600', hover: 'hover:bg-orange-50/70 hover:border-orange-200' },
        { label: 'সক্রিয় জরিপ', value: bn(st.active_polls), icon: 'fa-solid fa-square-poll-vertical', cls: 'bg-lime-50 text-lime-600', hover: 'hover:bg-lime-50/70 hover:border-lime-200' },
    ];
});

const chartMax = computed(() => {
    const m = Math.max(0, ...(data.value?.chart || []).map((c) => Math.max(c.visits || 0, c.visitors || 0)));
    return Math.max(3, m);
});
const labelStep = computed(() => {
    const len = (data.value?.chart || []).length;
    if (len <= 12) return 1;
    if (len <= 16) return 2;
    if (len <= 32) return 3;
    return 10;
});

const categoryTotal = computed(() => (data.value?.categories || []).reduce((t, c) => t + c.total, 0));
const donut = computed(() => {
    const total = categoryTotal.value || 1;
    let offset = 0;
    return (data.value?.categories || []).map((c) => {
        const len = (c.total / total) * 100;
        const seg = { len, offset };
        offset += len;
        return seg;
    });
});

const topViews = computed(() => Math.max(1, ...(data.value?.top_news || []).map((n) => n.views)));
</script>
