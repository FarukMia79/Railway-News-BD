<template>
    <div class="p-2 md:p-4 font-sans w-full">
        <!-- page header and breadcrumb -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-800 tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-images text-cyan-500"></i> ফটো গ্যালারি ম্যানেজমেন্ট
                </h1>
                <nav class="flex items-center gap-2 text-sm text-gray-500 mt-1">
                    <span>অ্যাডমিন</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    <span class="text-blue-600 font-medium">ফটো গ্যালারি</span>
                </nav>
            </div>
            <!-- upload button -->
            <router-link to="/admin/photo-gallery/upload" class="bg-primary hover:bg-secondary text-white px-6 py-2.5 rounded-xl font-bold shadow-lg transition-all flex items-center gap-2 transform active:scale-95">
                <i class="fa-solid fa-cloud-arrow-up"></i> নতুন ছবি আপলোড
            </router-link>
        </div>

        <!-- image upload area -->
        <label
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
            :class="dragging ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-primary'"
            class="block mb-10 bg-white p-8 rounded-3xl border-2 border-dashed text-center transition cursor-pointer group">
            <input type="file" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" @change="onPickFiles">
            <i v-if="quickUploading" class="fa-solid fa-spinner animate-spin text-4xl text-primary mb-3"></i>
            <i v-else class="fa-solid fa-file-image text-5xl text-gray-300 group-hover:text-primary transition-all mb-4"></i>
            <h3 class="text-lg font-bold text-gray-700">
                {{ quickUploading ? 'ছবি আপলোড হচ্ছে...' : 'এখানে ছবি ড্র্যাগ করে ছাড়ুন অথবা ক্লিক করুন' }}
            </h3>
            <p class="text-sm text-gray-400 mt-1 italic">JPG, PNG, WebP • ২ এমবির বড় ছবি দিলে অটোমেটিক সাইজ কমিয়ে আপলোড হবে</p>
        </label>

        <!-- search and filter -->
        <div class="flex justify-between items-center mb-6 gap-4">
            <h2 class="text-xl font-bold text-gray-700">গ্যালারি লাইব্রেরি ({{ meta.total }} টি ছবি)</h2>
            <div class="relative w-full md:w-72">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input v-model="search" type="text" placeholder="ক্যাপশন দিয়ে খুঁজুন..." 
                       class="w-full pl-11 pr-4 py-2.5 bg-white border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-blue-500/10 focus:border-blue-500 transition-all">
            </div>
        </div>

        <!-- photo grid library -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6">
            
            <!-- photo card loop -->
            <div v-for="photo in photos" :key="photo.id" class="group bg-white rounded-2xl shadow-md border border-gray-100 overflow-hidden hover:shadow-xl transition-all duration-300">
                
                <!-- image preview -->
                <div class="relative aspect-video overflow-hidden bg-gray-100">
                    <img :src="photo.image" 
                         class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                    
                    <!-- quick action on image -->
                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                        <button @click="previewPhoto = photo" class="p-2 bg-white text-gray-800 rounded-full hover:bg-blue-500 hover:text-white transition cursor-pointer" title="বড় করে দেখুন">
                            <i class="fa-solid fa-maximize text-sm"></i>
                        </button>
                        <button @click="openEdit(photo)" class="p-2 bg-white text-emerald-600 rounded-full hover:bg-emerald-600 hover:text-white transition cursor-pointer" title="এডিট / আপডেট করুন">
                            <i class="fa-solid fa-pen-to-square text-sm"></i>
                        </button>
                        <button @click="deletePhoto(photo.id)" class="p-2 bg-white text-red-600 rounded-full hover:bg-red-600 hover:text-white transition cursor-pointer" title="ডিলিট করুন">
                            <i class="fa-solid fa-trash-can text-sm"></i>
                        </button>
                    </div>
                    <span v-if="photo.status === 'inactive'" class="absolute top-2 left-2 px-2 py-0.5 bg-rose-600/90 text-white text-[10px] font-bold rounded-md">নিষ্ক্রিয়</span>
                </div>

                <!-- info section -->
                <div class="p-3">
                    <p class="text-xs font-bold text-gray-800 line-clamp-1 mb-1">{{ photo.caption || 'ক্যাপশন নেই' }}</p>
                    <div class="flex justify-between items-center text-[10px] text-gray-400 font-medium">
                        <span>{{ photo.date ? new Date(photo.date).toLocaleDateString('bn-BD', { year: 'numeric', month: 'long', day: 'numeric' }) : photo.created_at }}</span>
                        <span class="px-2 py-0.5 bg-gray-100 rounded text-gray-500 uppercase tracking-tighter italic">{{ photo.size }} MB</span>
                    </div>
                </div>

            </div>
        </div>

        <!-- pagination -->
        <div class="mt-10 flex justify-center">
            <div class="flex gap-2">
                <button @click="previousPage" :class="meta.current_page > 1 ? 'px-5 py-2 bg-white border border-gray-200 rounded-xl font-bold text-gray-700 hover:bg-gray-50' : 'px-5 py-2 bg-white border border-gray-200 rounded-xl font-bold text-gray-400 cursor-not-allowed'">Previous</button>
                <button v-for="page in meta.last_page" :key="page" :class="{'bg-[#003557] text-white': page === meta.current_page, 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50': page !== meta.current_page}" class="px-5 py-2 rounded-xl font-bold shadow-md">{{ page }}</button>
                <button @click="nextPage" :class="meta.current_page < meta.last_page ? 'px-5 py-2 bg-white border border-gray-200 rounded-xl font-bold text-gray-700 hover:bg-gray-50' : 'px-5 py-2 bg-white border border-gray-200 rounded-xl font-bold text-gray-400 cursor-not-allowed'">Next</button>
            </div>
        </div>

        <!-- preview modal -->
        <div v-if="previewPhoto" class="fixed inset-0 z-[100] bg-black/80 flex items-center justify-center p-4" @click.self="previewPhoto = null">
            <div class="relative max-w-3xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl">
                <button @click="previewPhoto = null" class="absolute top-3 right-3 w-9 h-9 rounded-full bg-black/60 text-white hover:bg-red-600 flex items-center justify-center cursor-pointer z-10">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <img :src="previewPhoto.image" class="w-full max-h-[75vh] object-contain bg-black" :alt="previewPhoto.caption || ''">
                <div class="p-4 flex items-center justify-between gap-4">
                    <p class="font-bold text-gray-800">{{ previewPhoto.caption || 'ক্যাপশন নেই' }}</p>
                    <button @click="openEdit(previewPhoto); previewPhoto = null" class="px-4 py-1.5 bg-primary text-white text-sm font-bold rounded-lg hover:bg-secondary cursor-pointer shrink-0">
                        <i class="fa-solid fa-pen-to-square mr-1"></i> এডিট করুন
                    </button>
                </div>
            </div>
        </div>

        <!-- edit photo modal -->
        <div v-if="editModal" class="fixed inset-0 z-[100] bg-black/60 flex items-center justify-center p-4" @click.self="closeEdit">
            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl overflow-hidden max-h-[92vh] flex flex-col">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-lg font-black text-gray-800 flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square text-primary"></i> ছবি আপডেট করুন
                    </h3>
                    <button @click="closeEdit" class="w-8 h-8 rounded-full text-gray-500 hover:bg-gray-200 hover:text-gray-800 flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form @submit.prevent="updatePhoto" class="p-6 space-y-5 overflow-y-auto">
                    <!-- image replace -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">ছবি (পরিবর্তন করতে চাইলে নতুন ছবি দিন)</label>
                        <label class="block relative border-2 border-dashed border-gray-200 hover:border-primary rounded-2xl overflow-hidden cursor-pointer group bg-gray-50">
                            <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" @change="onEditImagePick">
                            <img v-if="editPreview" :src="editPreview" class="w-full aspect-video object-cover">
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white font-bold text-sm gap-2">
                                <i class="fa-solid fa-camera"></i> নতুন ছবি নির্বাচন করুন
                            </div>
                        </label>
                        <p v-if="editErrors.image" class="text-xs text-rose-500 mt-1">{{ editErrors.image[0] }}</p>
                    </div>

                    <!-- caption -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1.5">ছবির ক্যাপশন</label>
                        <input v-model="editForm.caption" type="text" placeholder="ছবির ক্যাপশন লিখুন..."
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 outline-none focus:bg-white focus:border-primary transition">
                        <p v-if="editErrors.caption" class="text-xs text-rose-500 mt-1">{{ editErrors.caption[0] }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- album -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1.5">গ্যালারি অ্যালবাম</label>
                            <select v-model="editForm.album"
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 outline-none focus:bg-white focus:border-primary transition cursor-pointer">
                                <option value="">অ্যালবাম নির্বাচন করুন</option>
                                <option v-for="category in categories" :key="category.id" :value="category.name">
                                    {{ category.name }}
                                </option>
                            </select>
                            <p v-if="editErrors.album" class="text-xs text-rose-500 mt-1">{{ editErrors.album[0] }}</p>
                        </div>

                        <!-- date -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1.5">ক্যাপশনের তারিখ</label>
                            <input v-model="editForm.date" type="date"
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 outline-none focus:bg-white focus:border-primary transition">
                            <p v-if="editErrors.date" class="text-xs text-rose-500 mt-1">{{ editErrors.date[0] }}</p>
                        </div>
                    </div>

                    <!-- status -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1.5">অবস্থা</label>
                        <select v-model="editForm.status"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 outline-none focus:bg-white focus:border-primary transition cursor-pointer">
                            <option value="active">সক্রিয় (Active)</option>
                            <option value="inactive">নিষ্ক্রিয় (Inactive)</option>
                        </select>
                        <p v-if="editErrors.status" class="text-xs text-rose-500 mt-1">{{ editErrors.status[0] }}</p>
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex justify-end gap-3">
                        <button type="button" @click="closeEdit" class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold cursor-pointer">বাতিল</button>
                        <button type="submit" :disabled="updating" class="px-6 py-2.5 rounded-xl bg-primary hover:bg-secondary text-white font-bold flex items-center gap-2 cursor-pointer disabled:opacity-60">
                            <i class="fa-solid" :class="updating ? 'fa-spinner animate-spin' : 'fa-floppy-disk'"></i>
                            {{ updating ? 'আপডেট হচ্ছে...' : 'আপডেট করুন' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import AppStorage from '../../../../Helpers/AppStorage';
import Notification from '../../../../Helpers/Notification';
import { compressImage } from '../../../../Helpers/ImageCompress';

export default {
    data() {
        return {
            photos: [],
            categories: [],
            meta: {},
            search: '',
            dragging: false,
            quickUploading: false,
            previewPhoto: null,
            editModal: false,
            updating: false,
            editPreview: null,
            editErrors: {},
            editForm: {
                id: null,
                image: null,
                caption: '',
                album: '',
                date: '',
                size: '',
                status: 'active',
            },
        }
    },
    watch: {
        search() {
            this.getPhotos();
        }
    },
    mounted() {
        this.getPhotos();
        this.getCategories();
    },
    methods: {
        getCategories() {
            axios.get('/api/category')
                .then(response => {
                    this.categories = response.data.data || [];
                })
                .catch(() => {});
        },
        openEdit(photo) {
            this.editErrors = {};
            this.editForm = {
                id: photo.id,
                image: null,
                caption: photo.caption || '',
                album: photo.album || '',
                date: photo.date ? String(photo.date).slice(0, 10) : '',
                size: photo.size || '',
                status: photo.status || 'active',
            };
            this.editPreview = photo.image;
            this.editModal = true;
        },
        closeEdit() {
            this.editModal = false;
            this.editErrors = {};
            this.editForm.image = null;
            this.editPreview = null;
        },
        async onEditImagePick(e) {
            const rawFile = e.target.files?.[0];
            e.target.value = '';
            if (!rawFile) return;
            let file = rawFile;
            try {
                file = await compressImage(rawFile);
            } catch {
                // keep original if decode fails
            }
            if (file.size > 2 * 1024 * 1024) {
                Notification.error('ছবির সাইজ ২ মেগাবাইটের কম হতে হবে');
                return;
            }
            this.editForm.image = file;
            this.editForm.size = (file.size / (1024 * 1024)).toFixed(2);
            this.editPreview = URL.createObjectURL(file);
        },
        async updatePhoto() {
            this.updating = true;
            this.editErrors = {};
            const fd = new FormData();
            if (this.editForm.image) {
                fd.append('image', this.editForm.image);
                fd.append('size', this.editForm.size || '');
            }
            fd.append('caption', this.editForm.caption || '');
            fd.append('album', this.editForm.album || '');
            fd.append('date', this.editForm.date || '');
            fd.append('status', this.editForm.status || 'active');

            try {
                const { data } = await axios.post('/api/gallery/photo/' + this.editForm.id, fd);
                const updated = data.data;
                const idx = this.photos.findIndex(p => p.id === updated.id);
                if (idx !== -1) this.photos.splice(idx, 1, updated);
                Notification.success('ছবি সফলভাবে আপডেট হয়েছে');
                this.closeEdit();
            } catch (err) {
                if (err.response?.status === 422) {
                    this.editErrors = err.response.data.errors || {};
                    const firstErr = Object.values(this.editErrors)[0]?.[0];
                    Notification.error(firstErr || 'ফর্মে ভুল আছে, অনুগ্রহ করে ঠিক করুন');
                } else {
                    Notification.error(err.response?.data?.message || 'ছবি আপডেট করা যায়নি');
                }
            } finally {
                this.updating = false;
            }
        },
        onPickFiles(e) {
            const files = Array.from(e.target.files || []);
            e.target.value = '';
            this.uploadQuickFiles(files);
        },
        onDrop(e) {
            this.dragging = false;
            const files = Array.from(e.dataTransfer?.files || []);
            this.uploadQuickFiles(files);
        },
        async uploadQuickFiles(files) {
            if (!files.length) return;
            const userId = AppStorage.getUser()?.id || '';
            this.quickUploading = true;
            let successCount = 0;

            for (const rawFile of files) {
                let file = rawFile;
                try {
                    file = await compressImage(rawFile);
                } catch {
                    // keep original if browser decode fails
                }
                if (file.size > 2 * 1024 * 1024) {
                    Notification.error(`${file.name} ২ এমবির বেশি হওয়ায় আপলোড হয়নি`);
                    continue;
                }
                const fd = new FormData();
                fd.append('user_id', userId);
                fd.append('image', file);
                fd.append('size', (file.size / (1024 * 1024)).toFixed(2));
                fd.append('status', 'active');

                try {
                    await axios.post('/api/gallery/photo', fd);
                    successCount++;
                } catch (err) {
                    Notification.error(err.response?.data?.message || `${file.name} আপলোড করা যায়নি`);
                }
            }

            this.quickUploading = false;
            if (successCount > 0) {
                Notification.success(`${successCount}টি ছবি সফলভাবে আপলোড হয়েছে`);
                this.getPhotos();
            }
        },
        getPhotos(page = 1) {
            axios.get('/api/gallery/photo', {
                params: {
                    page: page,
                    search: this.search
                }
            })
                .then(response => {
                    this.photos = response.data.data;
                    this.meta = response.data.meta;
                    console.log(this.photos);
                })
                .catch(error => {
                    console.log(error);
                });
        },
        deletePhoto(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: "Deleted!",
                        text: "Your photo has been deleted.",
                        icon: "success"
                    });
                    axios.delete('/api/gallery/photo/' + id)
                        .then(response => {
                            this.photos = this.photos.filter(photo => photo.id !== id);
                        })
                        .catch(error => {
                            console.log(error);
                        });
                }
            })
        }
    }
}
</script>

<style scoped>
.rounded-2xl {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
</style>