<script setup>
defineProps({
    size: {
        type: [Number, String],
        default: 36,
    },
});
</script>

<template>
    <svg
        :width="size"
        :height="size"
        viewBox="0 0 40 40"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        class="sigap-brand-logo"
        aria-hidden="true"
    >
        <path
            d="M20 3.5L33.5 8.8V19.5C33.5 28.2 27.6 34.4 20 37.2C12.4 34.4 6.5 28.2 6.5 19.5V8.8L20 3.5Z"
            fill="#0F172A"
        />
        <path
            d="M12.5 20.5H16.2L18.7 15.2L21.7 25L24.2 20.5H27.5"
            stroke="#3B82F6"
            stroke-width="2.4"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
        <circle cx="12.5" cy="20.5" r="1.8" fill="#93C5FD" />
        <circle cx="27.5" cy="20.5" r="1.8" fill="#93C5FD" />
    </svg>
</template>

<style scoped>
.sigap-brand-logo {
    display: inline-block;
    flex-shrink: 0;
}
</style>
