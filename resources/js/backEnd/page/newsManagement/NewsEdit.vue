<template>
    <div class="p-2 md:p-6 max-w-[1600px] mx-auto">
        <form @submit.prevent="updateNews" enctype="multipart/form-data">
            <!-- title and breadcrumb -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
                <div>
                    <h1 class="text-2xl font-black text-gray-800 tracking-tight">খবর সংশোধন করুন</h1>
                    <nav class="flex items-center gap-2 text-sm text-gray-500 mt-1">
                        <span>অ্যাডমিন</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        <span>নিউজ</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        <span class="text-blue-600 font-medium">খবর সংশোধন</span>
                    </nav>
                </div>
                <div class="flex gap-3 w-full md:w-auto">
                    <button type="button" :disabled="isSubmitting" @click="saveAs('draft')"
                        class="flex-1 md:flex-none px-6 py-2.5 bg-white border border-gray-200 rounded-xl font-bold text-gray-600 hover:bg-gray-50 disabled:opacity-60 disabled:cursor-not-allowed transition cursor-pointer">ড্রাফট
                        রাখুন</button>
                    <button type="submit" :disabled="isSubmitting"
                        class="flex-1 md:flex-none px-8 py-2.5 bg-[#003557] hover:bg-[#004a7c] disabled:opacity-60 disabled:cursor-not-allowed text-white rounded-xl font-bold shadow-lg shadow-blue-900/20 transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <i :class="isSubmitting ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-paper-plane'"></i>
                        {{ isSubmitting ? 'আপডেট হচ্ছে...' : 'আপডেট করুন' }}
                    </button>
                </div>
            </div>

            <div class="flex flex-col lg:flex-row gap-8">
                <div class="w-full lg:w-2/3 space-y-6">
                    <!-- title card -->
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 space-y-4">
                        <div class="flex flex-col gap-2">
                            <label class="text-sm font-bold text-gray-700">খবরের শিরোনাম <span
                                    class="text-red-500">*</span></label>
                            <input v-model="form.title" type="text" placeholder="আকর্ষণীয় শিরোনাম লিখুন..."
                                class="w-full text-xl font-bold p-4 bg-gray-50 border border-gray-200 rounded-xl outline-none focus:bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 transition-all">
                            <small v-if="errors.title" class="text-red-500">{{ errors.title[0] }}</small>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label class="text-xs font-bold text-gray-400 uppercase tracking-widest">স্লাগ / URL
                                Slug</label>
                            <div
                                class="flex items-center bg-gray-100 px-4 py-2 rounded-lg text-sm text-gray-500 border border-dashed border-gray-300">
                                <span>ajkernews.com/news/</span>
                                <span class="font-medium text-blue-600 ml-1 italic">{{ form.slug }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- main news content -->
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                        <label class="text-sm font-bold text-gray-700 mb-4 block">বিস্তারিত সংবাদ <span
                                class="text-red-500">*</span></label>
                        <RichTextEditor v-model="form.content" />
                        <small v-if="errors.content" class="text-red-500 mt-1 block">{{ errors.content[0] }}</small>
                    </div>

                    <!-- seo section -->
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                        <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">এসইও কনফিগারেশন (SEO)</h3>
                        <div class="space-y-4">
                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-bold text-gray-700">মেটা ডেসক্রিপশন</label>
                                <textarea v-model="form.meta_description" rows="3"
                                    class="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl outline-none"
                                    placeholder="সার্চ ইঞ্জিনের জন্য ছোট বর্ণনা..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w-full lg:w-1/3 space-y-6">
                    <!-- পাবলিশ ইনফো (এডিট পেজের জন্য বিশেষ কার্ড) -->
                    <div class="bg-orange-50 p-6 rounded-2xl border border-orange-200">
                        <h3 class="text-base font-bold text-orange-800 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-circle-info"></i> পাবলিশ তথ্য
                        </h3>
                        <div class="space-y-2 text-sm text-orange-700">
                            <p><strong>অবস্থা:</strong><span v-if="form.status === 'published'"> পাবলিশড</span><span
                                    v-else> ড্রাফট</span></p>
                            <p><strong>প্রথম প্রকাশ: </strong>
                                <sapn>{{ form.created_at }}</sapn>
                            </p>
                            <p><strong>সর্বশেষ আপডেট: </strong>
                                <sapn>{{ form.updated_at }}</sapn>
                            </p>
                        </div>
                    </div>
                    <!-- category card -->
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                        <h3 class="text-base font-bold text-gray-800 mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-list-check text-blue-500"></i> ক্যাটাগরি ও ট্যাগ
                        </h3>
                        <div class="space-y-4">
                            <div class="flex flex-col gap-2">
                                <label class="text-xs font-bold text-gray-500">প্রধান ক্যাটাগরি</label>
                                <select v-model="form.category_id" @change="fetchSubCategories"
                                    class="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl outline-none cursor-pointer">
                                    <option value="">ক্যাটাগরি নির্বাচন করুন</option>
                                    <option v-for="category in categories" :key="category.id" :value="category.id">
                                        {{ category.name }}
                                    </option>
                                </select>
                                <small v-if="errors.category_id" class="text-red-500 text-xs">{{ errors.category_id[0]
                                }}</small>
                            </div>

                            <!-- sub category -->
                            <div class="flex flex-col gap-2">
                                <label class="text-xs font-bold text-gray-500">সাব-ক্যাটাগরি</label>
                                <select v-model="form.sub_category_id"
                                    class="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl outline-none cursor-pointer">
                                    <option value="">সাব-ক্যাটাগরি নির্বাচন করুন</option>
                                    <option v-for="sub in subCategories" :key="sub.id" :value="sub.id">{{ sub.name }}
                                    </option>
                                </select>
                            </div>

                            <!-- division -->
                            <div class="flex flex-col gap-2">
                                <label class="text-xs font-bold text-gray-500">বিভাগ</label>
                                <select v-model="form.division_id"
                                    class="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl outline-none cursor-pointer">
                                    <option value="">বিভাগ নির্বাচন করুন</option>
                                    <option v-for="division in divisions" :key="division.id" :value="division.id">
                                        {{ division.name }}
                                    </option>
                                </select>
                            </div>

                            <!-- tags -->
                            <TagSelector v-model="form.tags" />
                        </div>
                    </div>

                    <!-- thumbnail image card -->
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                        <h3 class="text-base font-bold text-gray-800 mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-image text-green-500"></i> থাম্বনেইল ছবি
                        </h3>

                        <!-- image upload area -->
                        <div
                            class="relative border-2 border-dashed border-gray-200 rounded-2xl p-4 text-center hover:border-blue-400 transition cursor-pointer">
                            <input type="file" @change="handleImage" class="absolute inset-0 opacity-0 cursor-pointer">

                            <!-- if image exists show preview, otherwise show icon -->
                            <div v-if="imagePreview" class="w-full h-40 overflow-hidden rounded-lg">
                                <img :src="imagePreview" class="w-full h-full object-cover">
                            </div>
                            <div v-else class="py-4">
                                <i class="fa-solid fa-cloud-arrow-up text-3xl text-gray-300"></i>
                                <p class="text-sm text-gray-500 mt-2">ছবি আপলোড করতে ক্লিক করুন</p>
                            </div>
                        </div>
                        <small v-if="errors.image" class="text-red-500">{{ errors.image[0] }}</small>
                        <!-- image guidelines -->
                        <div class="mt-3 flex items-center justify-between text-[11px] text-gray-400 font-medium px-1">
                            <span class="flex items-center gap-1">
                                <i class="fa-solid fa-circle-info" title="সাইজ: ৪৮০ x ২৫০ পিক্সেল"></i> সাইজ: ৪৮০ x ২৫০
                                পিক্সেল
                            </span>
                            <span :class="errors.image ? 'text-red-500' : 'uppercase tracking-widest'">
                                JPEG, PNG, JPG, GIF, SVG • অটো কমপ্রেস
                            </span>
                        </div>
                    </div>

                    <!-- settings and options card -->
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                        <h3 class="text-base font-bold text-gray-800 mb-4">নিউজ অপশনস</h3>
                        <div class="space-y-3">
                            <label class="flex items-center gap-3 cursor-pointer group">
                                <input v-model="form.is_breaking" type="checkbox"
                                    class="w-4 h-4 rounded accent-blue-600">
                                <span class="text-sm text-gray-600 group-hover:text-black transition">ব্রেকিং নিউজ
                                    হিসেবে
                                    দেখান</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer group">
                                <input v-model="form.is_slider" type="checkbox" class="w-4 h-4 rounded accent-blue-600">
                                <span class="text-sm text-gray-600 group-hover:text-black transition">স্লাইডারে যুক্ত
                                    করুন</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer group">
                                <input v-model="form.allow_comment" type="checkbox"
                                    class="w-4 h-4 rounded accent-blue-600" checked>
                                <span class="text-sm text-gray-600 group-hover:text-black transition">কমেন্ট করার সুবিধা
                                    রাখুন</span>
                            </label>

                            <label class="text-xs font-bold text-gray-500">স্ট্যাটাস</label>
                            <select v-model="form.status"
                                class="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl outline-none cursor-pointer">
                                <option value="published">পাবলিশড</option>
                                <option value="draft">ড্রাফট</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</template>

<script>
import Notification from '../../../Helpers/Notification';
import { compressImage } from '../../../Helpers/ImageCompress';
import RichTextEditor from '../../components/RichTextEditor.vue';
import TagSelector from '../../components/TagSelector.vue';
export default {
    components: { RichTextEditor, TagSelector },
    data() {
        return {
            form: {
                user_id: '',
                category_id: '',
                sub_category_id: '',
                division_id: '',
                title: '',
                slug: '',
                content: '',
                meta_description: '',
                tags: [],
                image: null,
                status: 'draft',
                is_breaking: false,
                is_slider: false,
                allow_comment: true,
                created_at: '',
                updated_at: ''
            },
            categories: [],
            subCategories: [],
            divisions: [],
            imagePreview: null,
            errors: {},
            isSubmitting: false,
            id: this.$route.params.id
        }
    },
    watch: {
        'form.title'(newVal) {
            this.generateSlug();
        }
    },
    mounted() {

        this.fetchCategories();
        this.fetchDivisions();
        this.fetchNews();

    },
    methods: {
        fetchNews() {
            axios.get(`/api/news/${this.id}`)
                .then(response => {
                    const news = response.data.data;

                    this.form = {
                        title: news.title,
                        slug: news.slug,
                        content: news.content,
                        category_id: news.category_id || '',
                        sub_category_id: news.sub_category_id || '',
                        division_id: news.division_id || '',
                        meta_description: news.meta_description || '',
                        status: news.status || 'draft',
                        is_breaking: !!news.is_breaking,
                        is_slider: !!news.is_slider,
                        allow_comment: !!news.allow_comment,
                        created_at: news.created_at,
                        updated_at: news.updated_at,
                        tags: Array.isArray(news.tags) ? news.tags.map(t => t.name).join(', ') : news.tags
                    };

                    if (this.form.category_id) {
                        this.fetchSubCategories();
                    }

                    if (news.image) {
                        this.imagePreview = news.image;
                    }


                })
                .catch(error => {
                    console.log(error);
                    Notification.error('Failed to load news');
                });
        },
        async handleImage(e) {
            const rawFile = e.target.files[0];
            if (!rawFile) return;

            const allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/svg+xml', 'image/svg', 'image/webp'];
            if (!allowed.includes(rawFile.type)) {
                Notification.error('Image must be jpeg, jpg, png, webp, gif or svg');
                e.target.value = '';
                this.imagePreview = null;
                return;
            }

            let file = rawFile;
            try {
                file = await compressImage(rawFile);
            } catch {
                // keep original if browser decode fails
            }

            if (file.size > 2 * 1024 * 1024) {
                Notification.error('Image size must be less than 2MB');
                e.target.value = '';
                this.imagePreview = null;
                return;
            }

            this.form.image = file;
            this.imagePreview = URL.createObjectURL(file);
        },
        generateSlug() {
            if (!this.form.title) {
                this.form.slug = '';
                return;
            }

            this.form.slug = this.form.title
                .toString()
                .toLowerCase()
                .replace(/[^a-z0-9\u0980-\u09FF]+/g, '-')
                .replace(/-+/g, '-')
                .replace(/^-+|-+$/g, '');
        },
        fetchCategories() {
            axios.get('/api/category')
                .then(response => {
                    this.categories = response.data.data;
                })
                .catch(() => {
                    Notification.error('Something went wrong');
                });
        },
        fetchSubCategories() {
            if (this.form.category_id) {
                axios.get(`/api/sub-categories/by-category/${this.form.category_id}`)
                    .then(response => {
                        this.subCategories = response.data;
                    });
            } else {
                this.subCategories = [];
            }
        },
        fetchDivisions() {
            axios.get('/api/division')
                .then(response => {
                    this.divisions = response.data.data;
                })
                .catch(() => {
                    Notification.error('Something went wrong');
                });
        },
        saveAs(status) {
            this.form.status = status;
            this.updateNews();
        },
        updateNews() {
            if (this.isSubmitting) return;
            this.isSubmitting = true;
            this.errors = {};

            let formData = new FormData();
            formData.append('_method', 'PUT');

            formData.append('title', this.form.title);
            formData.append('slug', this.form.slug);
            formData.append('content', this.form.content);
            formData.append('category_id', this.form.category_id);
            formData.append('sub_category_id', this.form.sub_category_id || '');
            formData.append('division_id', this.form.division_id || '');
            formData.append('meta_description', this.form.meta_description || '');
            formData.append('status', this.form.status);
            formData.append('is_breaking', this.form.is_breaking ? 1 : 0);
            formData.append('is_slider', this.form.is_slider ? 1 : 0);
            formData.append('allow_comment', this.form.allow_comment ? 1 : 0);

            if (this.form.image instanceof File) {
                formData.append('image', this.form.image);
            }

            if (this.form.tags) {
                let tagsArray = typeof this.form.tags === 'string'
                    ? this.form.tags.split(',')
                    : this.form.tags;

                tagsArray.forEach((tag, index) => {
                    let cleanTag = tag.trim();
                    if (cleanTag) { // Append only if not empty
                        formData.append(`tags[${index}]`, cleanTag);
                    }
                });
            }

            axios.post(`/api/news/update/${this.id}`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            })
                .then(response => {
                    Notification.success('নিউজ সফলভাবে আপডেট হয়েছে!');
                    this.$router.push({ name: 'adminNews' });
                })
                .catch(error => {
                    if (error.response?.status === 422) {
                        this.errors = error.response.data.errors || {};
                        const firstError = Object.values(this.errors).flat()[0];
                        Notification.error(firstError || 'অনুগ্রহ করে প্রয়োজনীয় তথ্য সঠিকভাবে দিন।');
                    } else {
                        Notification.error(error.response?.data?.message || 'নিউজ আপডেট করা যায়নি। আবার চেষ্টা করুন।');
                    }
                })
                .finally(() => {
                    this.isSubmitting = false;
                });
        }
    }
}
</script>

<style scoped></style>