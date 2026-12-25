<template>
    <div class="section-heading">
        <component :is="to ? 'router-link' : 'div'" :to="to">
            <h2>
                <i class="fa-solid fa-train-subway"></i>
                {{ title }}
            </h2>
        </component>
    </div>
</template>

<script setup>
defineProps({
    title: { type: String, required: true },
    to: { type: [Object, String], default: null },
    dark: { type: Boolean, default: false },
});
</script>
