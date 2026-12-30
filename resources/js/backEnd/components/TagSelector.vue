<template>
    <div ref="rootRef" class="relative flex flex-col gap-2">
        <label class="text-xs font-bold text-gray-500">ট্যাগ (লিখে খুঁজুন বা নতুন যোগ করুন)</label>

        <!-- Selected chips + input box -->
        <div @click="focusInput"
            class="w-full min-h-[46px] p-2 bg-gray-50 border border-gray-200 rounded-xl flex flex-wrap items-center gap-1.5 focus-within:bg-white focus-within:border-primary focus-within:ring-4 focus-within:ring-primary/10 transition-all cursor-text">
            <span v-for="(tag, idx) in selectedList" :key="tag"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-primary text-white text-xs font-semibold">
                <span>{{ tag }}</span>
                <button type="button" @click.stop="removeAt(idx)" class="hover:text-rose-200 cursor-pointer leading-none">
                    <i class="fa-solid fa-xmark text-[11px]"></i>
                </button>
            </span>

            <input ref="inputRef" v-model="query" type="text"
                @focus="open = true"
                @keydown.enter.prevent="onEnter"
                @keydown.188.prevent="onEnter"
                @keydown.backspace="onBackspace"
                :placeholder="selectedList.length ? 'আরও ট্যাগ লিখুন...' : 'উদা: রেলওয়ে, টিকেট...'"
                class="flex-1 min-w-[130px] bg-transparent outline-none text-sm py-1 px-1 text-gray-800">
        </div>

        <!-- Autocomplete dropdown (only when typing) -->
        <div v-if="open && trimmedQuery"
            class="absolute left-0 right-0 top-full mt-1 z-30 bg-white border border-gray-200 rounded-xl shadow-lg max-h-48 overflow-y-auto divide-y divide-gray-100">
            <button v-for="tag in suggestions" :key="tag.id" type="button"
                @mousedown.prevent="selectTag(tag.name)"
                class="w-full text-left px-3.5 py-2 text-sm text-gray-700 hover:bg-primary/5 hover:text-primary flex items-center justify-between transition cursor-pointer">
                <span>{{ tag.name }}</span>
                <span class="text-[11px] text-gray-400">যোগ করুন</span>
            </button>

            <button v-if="!exactMatch" type="button"
                @mousedown.prevent="createAndSelect(trimmedQuery)"
                class="w-full text-left px-3.5 py-2.5 text-sm font-bold text-primary hover:bg-primary/10 flex items-center gap-2 transition cursor-pointer">
                <i class="fa-solid fa-circle-plus"></i>
                <span>"{{ trimmedQuery }}" নতুন ট্যাগ হিসেবে যোগ করুন</span>
            </button>

            <div v-if="!suggestions.length && exactMatch" class="px-3.5 py-2.5 text-xs text-gray-400">
                এই ট্যাগটি ইতিমধ্যেই যুক্ত আছে।
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const rootRef = ref(null);
const inputRef = ref(null);
const allTags = ref([]);
const query = ref('');
const open = ref(false);

const trimmedQuery = computed(() => query.value.replace(/,/g, '').replace(/^#+/, '').trim());

const selectedList = computed(() =>
    String(props.modelValue || '')
        .split(',')
        .map((t) => t.trim())
        .filter(Boolean)
);

const isSelected = (name) =>
    selectedList.value.some((t) => t.toLowerCase() === name.toLowerCase());

const suggestions = computed(() => {
    const q = trimmedQuery.value.toLowerCase();
    if (!q) return [];
    return allTags.value
        .filter((t) => !isSelected(t.name) && t.name.toLowerCase().includes(q))
        .slice(0, 10);
});

const exactMatch = computed(() => {
    const q = trimmedQuery.value.toLowerCase();
    if (!q) return false;
    return allTags.value.some((t) => t.name.toLowerCase() === q) || isSelected(trimmedQuery.value);
});

function focusInput() {
    inputRef.value?.focus();
    open.value = true;
}

function updateModel(list) {
    emit('update:modelValue', list.join(', '));
}

function selectTag(name) {
    if (!name || isSelected(name)) {
        query.value = '';
        return;
    }
    updateModel([...selectedList.value, name]);
    query.value = '';
}

function removeAt(idx) {
    const list = [...selectedList.value];
    list.splice(idx, 1);
    updateModel(list);
}

async function createAndSelect(name) {
    const clean = name.trim();
    if (!clean) return;
    selectTag(clean);

    // Also save to tags table if not already present
    const exists = allTags.value.some((t) => t.name.toLowerCase() === clean.toLowerCase());
    if (!exists) {
        try {
            const res = await window.axios.post('/api/tags/store', { name: clean });
            const created = res.data?.data;
            if (created) allTags.value.unshift(created);
        } catch {
            // Backend news save also handles tag creation if needed
        }
    }
}

function onEnter() {
    const clean = trimmedQuery.value;
    if (!clean) return;
    const match = allTags.value.find((t) => t.name.toLowerCase() === clean.toLowerCase());
    if (match) {
        selectTag(match.name);
    } else {
        createAndSelect(clean);
    }
}

function onBackspace() {
    if (!query.value && selectedList.value.length) {
        removeAt(selectedList.value.length - 1);
    }
}

function handleOutside(e) {
    if (rootRef.value && !rootRef.value.contains(e.target)) {
        open.value = false;
    }
}

onMounted(async () => {
    document.addEventListener('click', handleOutside);
    try {
        const res = await window.axios.get('/api/tags?all=1');
        allTags.value = res.data.data || res.data || [];
    } catch {
        // ignore if tags fail to load
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleOutside);
});
</script>
