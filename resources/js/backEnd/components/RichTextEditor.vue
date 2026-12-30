<template>
    <div class="border border-gray-200 rounded-xl overflow-hidden bg-white focus-within:border-primary focus-within:ring-4 focus-within:ring-primary/10 transition-all">
        <!-- Top bar: Add Media + Visual / Text tabs -->
        <div class="bg-gray-50 border-b border-gray-200 px-3 py-2 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <button type="button" @mousedown.prevent="openMedia"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-gray-300 hover:border-primary hover:text-primary text-xs font-bold text-gray-700 shadow-2xs transition cursor-pointer">
                    <i class="fa-regular fa-images text-primary"></i>
                    Add Media
                </button>
            </div>

            <div class="inline-flex rounded-lg border border-gray-200 bg-gray-100 p-0.5 text-xs font-bold">
                <button type="button" @click="setMode('visual')"
                    :class="mode === 'visual' ? 'bg-white text-gray-900 shadow-2xs' : 'text-gray-500 hover:text-gray-800'"
                    class="px-3 py-1 rounded-md transition cursor-pointer">
                    Visual
                </button>
                <button type="button" @click="setMode('text')"
                    :class="mode === 'text' ? 'bg-white text-gray-900 shadow-2xs' : 'text-gray-500 hover:text-gray-800'"
                    class="px-3 py-1 rounded-md transition cursor-pointer">
                    Text
                </button>
            </div>
        </div>

        <!-- Formatting toolbar (Visual mode) -->
        <div v-show="mode === 'visual'" class="bg-gray-50/70 border-b border-gray-200 px-2.5 py-1.5 flex flex-wrap items-center gap-1 text-xs">
            <!-- Inline style -->
            <button v-for="btn in inlineBtns" :key="btn.cmd" type="button" :title="btn.title"
                @mousedown.prevent="exec(btn.cmd)"
                :class="btnClass(active[btn.cmd])"
                class="w-7 h-7 flex items-center justify-center rounded border transition cursor-pointer font-bold">
                <span v-if="btn.text" :class="btn.textClass">{{ btn.text }}</span>
                <i v-else :class="`fa-solid fa-${btn.icon}`"></i>
            </button>

            <span class="w-px h-5 bg-gray-300 mx-1"></span>

            <!-- Block format: H2, H3, P -->
            <button v-for="b in blockBtns" :key="b.tag" type="button" :title="b.title"
                @mousedown.prevent="formatBlock(b.tag)"
                :class="btnClass(activeBlock === b.tag)"
                class="px-2 h-7 flex items-center justify-center rounded border transition cursor-pointer font-bold">
                {{ b.label }}
            </button>

            <span class="w-px h-5 bg-gray-300 mx-1"></span>

            <!-- Lists & Quote -->
            <button v-for="btn in listBtns" :key="btn.cmd" type="button" :title="btn.title"
                @mousedown.prevent="btn.action ? btn.action() : exec(btn.cmd)"
                :class="btnClass(active[btn.cmd])"
                class="w-7 h-7 flex items-center justify-center rounded border transition cursor-pointer">
                <i :class="`fa-solid fa-${btn.icon}`"></i>
            </button>

            <span class="w-px h-5 bg-gray-300 mx-1"></span>

            <!-- Alignment -->
            <button v-for="a in alignBtns" :key="a.cmd" type="button" :title="a.title"
                @mousedown.prevent="exec(a.cmd)"
                :class="btnClass(active[a.cmd])"
                class="px-2 h-7 flex items-center justify-center rounded border transition cursor-pointer font-medium">
                {{ a.label }}
            </button>

            <span class="w-px h-5 bg-gray-300 mx-1"></span>

            <!-- Font size A- / A+ & Text Color -->
            <button type="button" title="লেখা ছোট করুন (A-)" @mousedown.prevent="stepFontSize(-2)"
                :class="btnClass(false)" class="px-2 h-7 flex items-center justify-center rounded border transition cursor-pointer font-bold">
                A-
            </button>
            <button type="button" title="লেখা বড় করুন (A+)" @mousedown.prevent="stepFontSize(2)"
                :class="btnClass(false)" class="px-2 h-7 flex items-center justify-center rounded border transition cursor-pointer font-bold">
                A+
            </button>

            <label title="লেখার রঙ (Text Color)" @mousedown="saveSelection"
                class="relative w-7 h-7 flex flex-col items-center justify-center rounded border border-transparent hover:bg-white hover:shadow-2xs hover:border-gray-300 transition cursor-pointer">
                <span class="font-extrabold text-xs leading-none text-gray-800">A</span>
                <span class="w-4 h-1 rounded-full mt-0.5" :style="{ backgroundColor: textColor }"></span>
                <input type="color" v-model="textColor" @input="applyTextColor"
                    class="absolute inset-0 opacity-0 w-full h-full cursor-pointer">
            </label>

            <span class="w-px h-5 bg-gray-300 mx-1"></span>

            <!-- Link, Unlink, Special chars, Clear -->
            <button type="button" title="লিংক যোগ করুন" @mousedown.prevent="addLink"
                :class="btnClass(false)" class="w-7 h-7 flex items-center justify-center rounded border transition cursor-pointer">
                <i class="fa-solid fa-link"></i>
            </button>
            <button type="button" title="লিংক সরান" @mousedown.prevent="exec('unlink')"
                :class="btnClass(false)" class="px-2 h-7 flex items-center justify-center rounded border transition cursor-pointer font-medium">
                Unlink
            </button>

            <div class="relative">
                <button type="button" title="বিশেষ চিহ্ন (|, :, ;, —)" @mousedown.prevent="charOpen = !charOpen"
                    :class="btnClass(charOpen)" class="px-2 h-7 flex items-center justify-center rounded border transition cursor-pointer font-bold">
                    Ω
                </button>
                <div v-if="charOpen"
                    class="absolute left-0 top-full mt-1 z-30 bg-white border border-gray-200 rounded-xl shadow-lg p-1.5 grid grid-cols-6 gap-1 w-48">
                    <button v-for="ch in specialChars" :key="ch" type="button"
                        @mousedown.prevent="insertChar(ch)"
                        class="h-7 rounded hover:bg-primary hover:text-white text-gray-700 font-bold text-sm flex items-center justify-center cursor-pointer transition">
                        {{ ch }}
                    </button>
                </div>
            </div>

            <button type="button" title="ফরম্যাটিং পরিষ্কার করুন" @mousedown.prevent="clearFormat"
                :class="btnClass(false)" class="px-2 h-7 flex items-center justify-center rounded border transition cursor-pointer font-medium">
                Clear
            </button>
        </div>

        <!-- Selected Image Controls Bar -->
        <div v-if="mode === 'visual' && selectedImg"
            class="bg-primary/5 border-b border-primary/20 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-bold text-primary mr-1 flex items-center gap-1">
                    <i class="fa-regular fa-image"></i> ছবি:
                </span>
                <button v-for="sz in ['25%', '50%', '75%', '100%']" :key="sz" type="button"
                    @mousedown.prevent="resizeImg(sz)"
                    :class="imgWidth === sz ? 'bg-primary text-white border-primary' : 'bg-white text-gray-700 border-gray-300 hover:border-primary'"
                    class="px-2 py-1 rounded border font-semibold transition cursor-pointer">
                    {{ sz }}
                </button>
                <span class="w-px h-4 bg-gray-300 mx-1"></span>
                <button type="button" @mousedown.prevent="alignImg('left')"
                    class="px-2 py-1 rounded border bg-white text-gray-700 border-gray-300 hover:border-primary cursor-pointer">বামে</button>
                <button type="button" @mousedown.prevent="alignImg('center')"
                    class="px-2 py-1 rounded border bg-white text-gray-700 border-gray-300 hover:border-primary cursor-pointer">মাঝে</button>
                <button type="button" @mousedown.prevent="alignImg('right')"
                    class="px-2 py-1 rounded border bg-white text-gray-700 border-gray-300 hover:border-primary cursor-pointer">ডানে</button>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" @mousedown.prevent="setCaption"
                    class="px-2.5 py-1 rounded bg-white border border-gray-300 text-gray-700 hover:border-primary hover:text-primary font-bold inline-flex items-center gap-1 transition cursor-pointer">
                    <i class="fa-regular fa-comment-dots"></i> ক্যাপশন
                </button>
                <button type="button" @mousedown.prevent="writeBelowSelected"
                    class="px-2.5 py-1 rounded bg-emerald-50 border border-emerald-300 text-emerald-700 hover:bg-emerald-600 hover:text-white font-bold inline-flex items-center gap-1 transition cursor-pointer">
                    <i class="fa-solid fa-turn-down"></i> নিচে লিখুন
                </button>
                <button type="button" @mousedown.prevent="openCropModal"
                    class="px-2.5 py-1 rounded bg-white border border-primary text-primary hover:bg-primary hover:text-white font-bold inline-flex items-center gap-1 transition cursor-pointer">
                    <i class="fa-solid fa-crop-simple"></i> ক্রপ
                </button>
                <button type="button" @mousedown.prevent="removeSelectedImg"
                    class="px-2.5 py-1 rounded bg-rose-50 border border-rose-200 text-rose-600 hover:bg-rose-600 hover:text-white font-bold inline-flex items-center gap-1 transition cursor-pointer">
                    <i class="fa-solid fa-trash-can"></i> মুছুন
                </button>
            </div>
        </div>

        <!-- Visual editor -->
        <div v-show="mode === 'visual'" ref="editorRef" contenteditable="true"
            :data-placeholder="placeholder"
            @input="onVisualInput"
            @click="onEditorClick"
            @keydown="onEditorKeydown"
            @keyup="updateActive"
            @mouseup="updateActive"
            @focus="updateActive"
            class="editor-body w-full min-h-[340px] max-h-[600px] overflow-y-auto p-4 pb-12 outline-none text-base leading-relaxed text-gray-800">
        </div>

        <!-- Text (HTML source) editor -->
        <textarea v-show="mode === 'text'" v-model="rawHtml" @input="onTextInput" rows="15"
            placeholder="HTML কোড বা লেখা এখানে লিখুন..."
            class="w-full min-h-[340px] p-4 outline-none resize-y font-mono text-sm leading-relaxed text-gray-800 bg-slate-50/40"></textarea>

        <!-- Media Modal -->
        <div v-if="mediaOpen" @click.self="mediaOpen = false"
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="font-bold text-gray-800 flex items-center gap-2">
                        <i class="fa-regular fa-images text-primary"></i> ছবি যুক্ত করুন
                    </h3>
                    <button type="button" @click="mediaOpen = false" class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                <div class="p-5 space-y-4">
                    <label class="block border-2 border-dashed border-gray-300 hover:border-primary rounded-xl p-5 text-center cursor-pointer transition bg-gray-50">
                        <input ref="fileInputRef" type="file" accept="image/*" class="hidden" @change="onFilePick">
                        <i class="fa-solid fa-cloud-arrow-up text-2xl text-primary mb-1.5 block"></i>
                        <p class="text-sm font-bold text-gray-700">কম্পিউটার থেকে ছবি আপলোড করুন</p>
                        <p class="text-xs text-gray-400 mt-0.5">JPG, PNG, WEBP, GIF</p>
                    </label>

                    <div class="flex items-center gap-3 text-xs text-gray-400">
                        <span class="flex-1 h-px bg-gray-200"></span> অথবা <span class="flex-1 h-px bg-gray-200"></span>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-bold text-gray-600 block">ছবির লিংক (URL)</label>
                        <input v-model="mediaUrl" type="url" placeholder="https://example.com/image.jpg"
                            class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm outline-none focus:bg-white focus:border-primary">
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-bold text-gray-600 block">ছবির ক্যাপশন (ঐচ্ছিক)</label>
                        <input v-model="mediaCaption" type="text" placeholder="ছবির নিচে দেখানোর জন্য ক্যাপশন লিখুন..."
                            class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm outline-none focus:bg-white focus:border-primary">
                    </div>
                </div>
                <div class="px-5 py-3 border-t border-gray-200 flex justify-end gap-2 bg-gray-50">
                    <button type="button" @click="mediaOpen = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-white cursor-pointer">
                        বাতিল
                    </button>
                    <button type="button" @click="insertMediaFromUrl" :disabled="!mediaUrl.trim()"
                        class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-bold disabled:opacity-50 cursor-pointer">
                        যুক্ত করুন
                    </button>
                </div>
            </div>
        </div>

        <!-- Link Modal -->
        <div v-if="linkOpen" @click.self="linkOpen = false"
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="font-bold text-gray-800 flex items-center gap-2">
                        <i class="fa-solid fa-link text-primary"></i> লিংক যোগ করুন
                    </h3>
                    <button type="button" @click="linkOpen = false" class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                <div class="p-5">
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">URL লিখুন</label>
                    <input v-model="linkUrl" type="url" placeholder="https://..." @keyup.enter="confirmLink"
                        class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm outline-none focus:bg-white focus:border-primary">
                </div>
                <div class="px-5 py-3 border-t border-gray-200 flex justify-end gap-2 bg-gray-50">
                    <button type="button" @click="linkOpen = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-white cursor-pointer">
                        বাতিল
                    </button>
                    <button type="button" @click="confirmLink" :disabled="!linkUrl.trim()"
                        class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-bold disabled:opacity-50 cursor-pointer">
                        লিংক যোগ করুন
                    </button>
                </div>
            </div>
        </div>

        <!-- Crop Modal -->
        <div v-if="cropOpen" @click.self="cropOpen = false"
            class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full overflow-hidden flex flex-col">
                <div class="px-5 py-3.5 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="font-bold text-gray-800 flex items-center gap-2">
                        <i class="fa-solid fa-crop-simple text-primary"></i> ছবি ক্রপ করুন
                    </h3>
                    <button type="button" @click="cropOpen = false" class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <div class="p-4 bg-slate-900 flex flex-col items-center gap-3">
                    <div class="flex flex-wrap gap-2 text-xs">
                        <button v-for="r in cropRatios" :key="r.label" type="button" @click="applyRatio(r.val)"
                            :class="cropRatio === r.val ? 'bg-primary text-white border-primary' : 'bg-white/10 text-white border-white/20 hover:bg-white/20'"
                            class="px-3 py-1 rounded-full border font-semibold cursor-pointer transition">
                            {{ r.label }}
                        </button>
                    </div>

                    <div ref="cropStageRef"
                        @mousedown="startDrag"
                        class="relative select-none inline-block max-h-[55vh] overflow-hidden cursor-crosshair">
                        <img ref="cropImgRef" :src="cropSrc" crossorigin="anonymous" @load="initCropBox"
                            class="block max-h-[55vh] w-auto pointer-events-none">
                        <div v-if="cropBox.w > 0"
                            :style="{ left: cropBox.x + 'px', top: cropBox.y + 'px', width: cropBox.w + 'px', height: cropBox.h + 'px' }"
                            class="absolute border-2 border-white shadow-[0_0_0_9999px_rgba(0,0,0,0.55)] pointer-events-none">
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-300">ছবির ওপর মাউস ড্র্যাগ করে যতটুকু অংশ রাখতে চান সিলেক্ট করুন</p>
                </div>

                <div class="px-5 py-3.5 border-t border-gray-200 flex justify-end gap-2 bg-white">
                    <button type="button" @click="cropOpen = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50 cursor-pointer">
                        বাতিল
                    </button>
                    <button type="button" @click="saveCrop"
                        class="px-5 py-2 rounded-lg bg-primary text-white text-sm font-bold hover:opacity-90 cursor-pointer">
                        ক্রপ সেভ করুন
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, watch, onMounted, nextTick } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'এখান থেকে খবর লেখা শুরু করুন...' },
});

const emit = defineEmits(['update:modelValue']);

const mode = ref('visual');
const editorRef = ref(null);
const fileInputRef = ref(null);
const rawHtml = ref(props.modelValue || '');
const active = reactive({});
const activeBlock = ref('');

// Selected image state
const selectedImg = ref(null);
const imgWidth = ref('100%');

// Media & Link modal state
const mediaOpen = ref(false);
const mediaUrl = ref('');
const mediaCaption = ref('');
const linkOpen = ref(false);
const linkUrl = ref('https://');
const charOpen = ref(false);
const textColor = ref('#d7262d');
let savedRange = null;

const specialChars = ['|', ':', ';', '—', '–', '•', '‘', '’', '“', '”', '৳', '©', '→', '★', '✓', '…', '°', '™'];

// Crop modal state
const cropOpen = ref(false);
const cropSrc = ref('');
const cropStageRef = ref(null);
const cropImgRef = ref(null);
const cropRatio = ref(null);
const cropBox = reactive({ x: 0, y: 0, w: 0, h: 0 });
let dragStart = null;

const cropRatios = [
    { label: 'ফ্রি', val: null },
    { label: '16:9', val: 16 / 9 },
    { label: '4:3', val: 4 / 3 },
    { label: '1:1', val: 1 },
];

const inlineBtns = [
    { cmd: 'bold', text: 'B', title: 'বোল্ড (Bold)', textClass: 'font-extrabold' },
    { cmd: 'italic', text: 'I', title: 'ইটালিক (Italic)', textClass: 'italic font-serif' },
    { cmd: 'underline', text: 'U', title: 'আন্ডারলাইন (Underline)', textClass: 'underline' },
    { cmd: 'strikeThrough', text: 'S', title: 'স্ট্রাইকথ্রু (Strikethrough)', textClass: 'line-through' },
];

const blockBtns = [
    { tag: 'h2', label: 'H2', title: 'হেডিং ২ (H2)' },
    { tag: 'h3', label: 'H3', title: 'হেডিং ৩ (H3)' },
    { tag: 'p', label: 'P', title: 'প্যারাগ্রাফ (P)' },
];

const listBtns = [
    { cmd: 'insertUnorderedList', icon: 'list-ul', title: 'বুলেট লিস্ট' },
    { cmd: 'insertOrderedList', icon: 'list-ol', title: 'নাম্বার লিস্ট' },
    { cmd: 'blockquote', icon: 'quote-left', title: 'উক্তি (Blockquote)', action: () => formatBlock('blockquote') },
];

const alignBtns = [
    { cmd: 'justifyLeft', label: 'Left', title: 'বামে সারিবদ্ধ' },
    { cmd: 'justifyCenter', label: 'Center', title: 'মাঝে সারিবদ্ধ' },
    { cmd: 'justifyRight', label: 'Right', title: 'ডানে সারিবদ্ধ' },
];

const btnClass = (isActive) => isActive
    ? 'bg-primary text-white border-primary shadow-2xs'
    : 'text-gray-700 border-transparent hover:bg-white hover:shadow-2xs hover:border-gray-300';

function normalizeNestedFigures() {
    const el = editorRef.value;
    if (!el) return;
    // Unwrap <figure> accidentally nested inside <p> so clicking below always works
    el.querySelectorAll('p figure').forEach((fig) => {
        const parentP = fig.closest('p');
        if (!parentP || !parentP.parentNode) return;
        parentP.parentNode.insertBefore(fig, parentP.nextSibling);
        if (!parentP.textContent.trim() && !parentP.querySelector('img, iframe')) {
            parentP.remove();
        }
    });
}

function ensureTrailingParagraph() {
    const el = editorRef.value;
    if (!el) return null;
    normalizeNestedFigures();
    const last = el.lastElementChild;
    const endsWithMedia =
        last &&
        (last.tagName === 'FIGURE' ||
            last.tagName === 'IMG' ||
            (last.tagName === 'P' &&
                !last.textContent.trim() &&
                last.querySelector('img, figure')));
    if (endsWithMedia) {
        const p = document.createElement('p');
        p.innerHTML = '<br>';
        el.appendChild(p);
        return p;
    }
    return null;
}

function writeBelowSelected() {
    const img = selectedImg.value;
    if (!img) return;
    const block = img.closest('figure') || img.closest('p') || img;
    const p = ensureParagraphAfter(block);
    selectedImg.value = null;
    if (p) {
        placeCaretInside(p);
        p.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        onVisualInput();
    }
}

function ensureParagraphAfter(node) {
    if (!node || !node.parentNode) return null;
    let next = node.nextElementSibling;
    if (!next || next.tagName === 'FIGURE' || next.tagName === 'IMG') {
        const p = document.createElement('p');
        p.innerHTML = '<br>';
        node.parentNode.insertBefore(p, next);
        return p;
    }
    return next;
}

function placeCaretInside(el) {
    if (!el) return;
    const range = document.createRange();
    range.setStart(el, 0);
    range.collapse(true);
    const sel = window.getSelection();
    sel.removeAllRanges();
    sel.addRange(range);
}

function syncFromProp(val) {
    const html = val || '';
    rawHtml.value = html;
    if (editorRef.value && editorRef.value.innerHTML !== html) {
        editorRef.value.innerHTML = html;
        ensureTrailingParagraph();
    }
}

onMounted(() => syncFromProp(props.modelValue));
watch(() => props.modelValue, (val) => syncFromProp(val));

async function setMode(next) {
    if (mode.value === next) return;
    selectedImg.value = null;
    if (next === 'text') {
        rawHtml.value = editorRef.value?.innerHTML || props.modelValue || '';
        mode.value = 'text';
    } else {
        mode.value = 'visual';
        await nextTick();
        if (editorRef.value) {
            editorRef.value.innerHTML = rawHtml.value;
        }
    }
}

function onVisualInput() {
    if (!editorRef.value) return;
    if (selectedImg.value && !editorRef.value.contains(selectedImg.value)) {
        selectedImg.value = null;
    }
    const html = editorRef.value.innerHTML;
    const clean = html === '<br>' ? '' : html;
    rawHtml.value = clean;
    emit('update:modelValue', clean);
    updateActive();
}

function onTextInput() {
    emit('update:modelValue', rawHtml.value);
}

function onEditorClick(e) {
    if (e.target && e.target.tagName === 'IMG') {
        selectedImg.value = e.target;
        imgWidth.value = e.target.style.width || '100%';
    } else {
        selectedImg.value = null;

        // If user clicks empty space below a figure/image, place caret in a paragraph after it
        const el = editorRef.value;
        if (el && e.target === el) {
            const figures = el.querySelectorAll('figure');
            const lastBlock = el.lastElementChild;
            if (lastBlock && (lastBlock.tagName === 'FIGURE' || lastBlock.tagName === 'IMG')) {
                const rect = lastBlock.getBoundingClientRect();
                if (e.clientY > rect.bottom - 2) {
                    const p = ensureTrailingParagraph();
                    if (p) {
                        placeCaretInside(p);
                        onVisualInput();
                    }
                }
            } else if (figures.length && lastBlock?.tagName === 'P') {
                const rect = lastBlock.getBoundingClientRect();
                if (e.clientY > rect.top - 4) {
                    placeCaretInside(lastBlock);
                }
            }
        }
    }
    updateActive();
}

function onEditorKeydown(e) {
    if (e.key !== 'Enter' || e.shiftKey) return;
    const sel = window.getSelection();
    const anchor = sel?.anchorNode;
    if (!anchor) return;
    const caption = (anchor.nodeType === 1 ? anchor : anchor.parentElement)?.closest?.('figcaption');
    if (!caption) return;
    const figure = caption.closest('figure');
    if (!figure) return;

    // Pressing Enter inside figcaption exits to a normal paragraph below the figure
    e.preventDefault();
    const p = ensureParagraphAfter(figure);
    if (p) {
        placeCaretInside(p);
        onVisualInput();
    }
}

function resizeImg(width) {
    if (!selectedImg.value) return;
    selectedImg.value.style.width = width;
    selectedImg.value.style.height = 'auto';
    imgWidth.value = width;
    onVisualInput();
}

function alignImg(pos) {
    if (!selectedImg.value) return;
    if (pos === 'center') {
        selectedImg.value.style.display = 'block';
        selectedImg.value.style.marginLeft = 'auto';
        selectedImg.value.style.marginRight = 'auto';
    } else if (pos === 'left') {
        selectedImg.value.style.display = 'block';
        selectedImg.value.style.marginLeft = '0';
        selectedImg.value.style.marginRight = 'auto';
    } else {
        selectedImg.value.style.display = 'block';
        selectedImg.value.style.marginLeft = 'auto';
        selectedImg.value.style.marginRight = '0';
    }
    onVisualInput();
}

function removeSelectedImg() {
    if (!selectedImg.value) return;
    const figure = selectedImg.value.closest('figure');
    if (figure) {
        figure.remove();
    } else {
        selectedImg.value.remove();
    }
    selectedImg.value = null;
    onVisualInput();
}

function setCaption() {
    if (!selectedImg.value) return;
    const img = selectedImg.value;
    let figure = img.closest('figure');
    if (!figure) {
        figure = document.createElement('figure');
        figure.className = 'news-figure';
        const parentP = img.closest('p');
        if (parentP && parentP.parentNode && !parentP.textContent.trim()) {
            parentP.parentNode.insertBefore(figure, parentP);
            figure.appendChild(img);
            parentP.remove();
        } else {
            img.parentNode.insertBefore(figure, img);
            figure.appendChild(img);
        }
    }
    let cap = figure.querySelector('figcaption');
    if (!cap) {
        cap = document.createElement('figcaption');
        cap.textContent = 'ছবির ক্যাপশন লিখুন...';
        figure.appendChild(cap);
    }

    // Ensure there is always an editable paragraph right after the figure
    ensureParagraphAfter(figure);

    // Focus directly inside figcaption so the user can type inline right under the image
    const range = document.createRange();
    range.selectNodeContents(cap);
    const sel = window.getSelection();
    sel.removeAllRanges();
    sel.addRange(range);
    onVisualInput();
}

function openCropModal() {
    if (!selectedImg.value) return;
    cropSrc.value = selectedImg.value.src;
    cropRatio.value = null;
    cropOpen.value = true;
}

function initCropBox() {
    const img = cropImgRef.value;
    if (!img) return;
    cropBox.x = Math.round(img.clientWidth * 0.1);
    cropBox.y = Math.round(img.clientHeight * 0.1);
    cropBox.w = Math.round(img.clientWidth * 0.8);
    cropBox.h = Math.round(img.clientHeight * 0.8);
}

function applyRatio(ratio) {
    cropRatio.value = ratio;
    const img = cropImgRef.value;
    if (!img || !ratio) return;
    const maxW = img.clientWidth * 0.85;
    const maxH = img.clientHeight * 0.85;
    let w = maxW;
    let h = w / ratio;
    if (h > maxH) {
        h = maxH;
        w = h * ratio;
    }
    cropBox.w = Math.round(w);
    cropBox.h = Math.round(h);
    cropBox.x = Math.round((img.clientWidth - w) / 2);
    cropBox.y = Math.round((img.clientHeight - h) / 2);
}

function startDrag(e) {
    const stage = cropStageRef.value;
    if (!stage) return;
    const rect = stage.getBoundingClientRect();
    dragStart = { x: e.clientX - rect.left, y: e.clientY - rect.top };

    const onMove = (ev) => {
        if (!dragStart) return;
        const curX = Math.max(0, Math.min(rect.width, ev.clientX - rect.left));
        const curY = Math.max(0, Math.min(rect.height, ev.clientY - rect.top));
        let w = Math.abs(curX - dragStart.x);
        let h = cropRatio.value ? w / cropRatio.value : Math.abs(curY - dragStart.y);
        let x = curX >= dragStart.x ? dragStart.x : dragStart.x - w;
        let y = curY >= dragStart.y ? dragStart.y : dragStart.y - h;
        if (x < 0) x = 0;
        if (y < 0) y = 0;
        if (x + w > rect.width) w = rect.width - x;
        if (y + h > rect.height) h = rect.height - y;
        cropBox.x = x;
        cropBox.y = y;
        cropBox.w = w;
        cropBox.h = h;
    };

    const onUp = () => {
        dragStart = null;
        window.removeEventListener('mousemove', onMove);
        window.removeEventListener('mouseup', onUp);
    };

    window.addEventListener('mousemove', onMove);
    window.addEventListener('mouseup', onUp);
}

function saveCrop() {
    const img = cropImgRef.value;
    if (!img || !selectedImg.value || cropBox.w < 10 || cropBox.h < 10) return;

    const scaleX = img.naturalWidth / img.clientWidth;
    const scaleY = img.naturalHeight / img.clientHeight;
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(cropBox.w * scaleX);
    canvas.height = Math.round(cropBox.h * scaleY);
    const ctx = canvas.getContext('2d');
    ctx.drawImage(
        img,
        cropBox.x * scaleX,
        cropBox.y * scaleY,
        canvas.width,
        canvas.height,
        0,
        0,
        canvas.width,
        canvas.height
    );
    try {
        selectedImg.value.src = canvas.toDataURL('image/png');
        cropOpen.value = false;
        onVisualInput();
    } catch {
        window.Notification?.error('বাহ্যিক (external) লিংকের ছবি ক্রপ করা যায়নি, অনুগ্রহ করে ফাইল আপলোড করুন।');
        cropOpen.value = false;
    }
}

function updateActive() {
    const cmds = ['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList', 'justifyLeft', 'justifyCenter', 'justifyRight'];
    for (const cmd of cmds) {
        try {
            active[cmd] = document.queryCommandState(cmd);
        } catch {
            active[cmd] = false;
        }
    }
    try {
        activeBlock.value = (document.queryCommandValue('formatBlock') || '').toLowerCase();
    } catch {
        activeBlock.value = '';
    }
}

function exec(cmd, val = null) {
    editorRef.value?.focus();
    document.execCommand(cmd, false, val);
    onVisualInput();
}

function formatBlock(tag) {
    editorRef.value?.focus();
    document.execCommand('formatBlock', false, `<${tag}>`);
    onVisualInput();
}

function saveSelection() {
    const sel = window.getSelection();
    if (sel && sel.rangeCount > 0) {
        savedRange = sel.getRangeAt(0).cloneRange();
    }
}

function restoreSelection() {
    if (!savedRange) return;
    const sel = window.getSelection();
    sel.removeAllRanges();
    sel.addRange(savedRange);
}

function addLink() {
    saveSelection();
    linkUrl.value = 'https://';
    linkOpen.value = true;
}

function confirmLink() {
    const url = linkUrl.value.trim();
    linkOpen.value = false;
    if (!url || url === 'https://') return;
    editorRef.value?.focus();
    restoreSelection();
    document.execCommand('createLink', false, url);
    onVisualInput();
}

function stepFontSize(delta) {
    editorRef.value?.focus();
    const sel = window.getSelection();
    if (!sel || sel.rangeCount === 0 || sel.isCollapsed) return;

    const range = sel.getRangeAt(0);
    const parentEl = range.commonAncestorContainer.nodeType === 1
        ? range.commonAncestorContainer
        : range.commonAncestorContainer.parentElement;

    const currentPx = parentEl ? parseFloat(window.getComputedStyle(parentEl).fontSize) : 16;
    const nextPx = Math.min(36, Math.max(10, Math.round((currentPx || 16) + delta)));

    const span = document.createElement('span');
    span.style.fontSize = `${nextPx}px`;
    try {
        range.surroundContents(span);
    } catch {
        span.textContent = sel.toString();
        range.deleteContents();
        range.insertNode(span);
    }

    // Keep the span selected so user can click A+ / A- multiple times
    const nextRange = document.createRange();
    nextRange.selectNodeContents(span);
    sel.removeAllRanges();
    sel.addRange(nextRange);
    onVisualInput();
}

function applyTextColor() {
    editorRef.value?.focus();
    restoreSelection();
    document.execCommand('foreColor', false, textColor.value);
    onVisualInput();
}

function insertChar(ch) {
    charOpen.value = false;
    editorRef.value?.focus();
    document.execCommand('insertText', false, ch);
    onVisualInput();
}

function clearFormat() {
    editorRef.value?.focus();
    document.execCommand('removeFormat', false, null);
    document.execCommand('formatBlock', false, '<p>');
    onVisualInput();
}

function openMedia() {
    saveSelection();
    mediaUrl.value = '';
    mediaCaption.value = '';
    mediaOpen.value = true;
}

function insertImageHtml(src, caption = '') {
    const cap = caption.trim();
    const html = cap
        ? `<figure class="news-figure"><img src="${src}" alt="${cap}" /><figcaption>${cap}</figcaption></figure><p><br></p>`
        : `<img src="${src}" alt="" /><p><br></p>`;

    if (mode.value === 'text') {
        rawHtml.value += html;
        onTextInput();
    } else {
        editorRef.value?.focus();
        restoreSelection();
        document.execCommand('insertHTML', false, html);
        onVisualInput();
    }
}

function insertMediaFromUrl() {
    const url = mediaUrl.value.trim();
    if (!url) return;
    insertImageHtml(url, mediaCaption.value);
    mediaOpen.value = false;
}

function onFilePick(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = () => {
        insertImageHtml(reader.result, mediaCaption.value);
        mediaOpen.value = false;
    };
    reader.readAsDataURL(file);
    e.target.value = '';
}
</script>

<style scoped>
.editor-body:empty::before {
    content: attr(data-placeholder);
    color: #9ca3af;
    pointer-events: none;
}
.editor-body :deep(h2) { font-size: 1.5rem; font-weight: 800; margin: 0.75rem 0 0.4rem; }
.editor-body :deep(h3) { font-size: 1.25rem; font-weight: 700; margin: 0.6rem 0 0.35rem; }
.editor-body :deep(p) { margin: 0.35rem 0; }
.editor-body :deep(blockquote) { border-left: 4px solid var(--theme-primary, #143478); padding-left: 1rem; color: #475569; font-style: italic; margin: 0.75rem 0; }
.editor-body :deep(ul) { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
.editor-body :deep(ol) { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
.editor-body :deep(a) { color: #2563eb; text-decoration: underline; }
.editor-body :deep(img) { max-width: 100%; height: auto; border-radius: 0.5rem; margin: 0.75rem 0; cursor: pointer; }
.editor-body :deep(figure) { margin: 1rem 0; }
.editor-body :deep(figure img) { margin: 0; }
.editor-body :deep(figcaption) { font-size: 0.875rem; color: #475569; padding: 0.5rem 0 0.6rem; border-bottom: 1px solid #e2e8f0; line-height: 1.5; }
.editor-body :deep(figure + p) {
    min-height: 1.75rem;
    cursor: text;
}
.editor-body :deep(figure + p:empty::before),
.editor-body :deep(figure + p:has(> br:only-child)::before) {
    content: 'এখানে ক্লিক করে পরবর্তী খবর লিখুন...';
    color: #9ca3af;
    font-size: 0.9rem;
    pointer-events: none;
}
</style>
