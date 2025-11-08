<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 150 40"
        width="150"
        height="40"
        role="img"
        aria-label="TutorsArk Logo"
    >
        <text
            x="50%"
            y="50%"
            dominant-baseline="middle"
            text-anchor="middle"
            font-family="Segoe UI, Arial, sans-serif"
            font-size="24"
            font-weight="700"
        >
            <tspan fill="#000000">Tutors</tspan>
            <tspan fill="#3CB371">Ark</tspan>
        </text>
    </svg>
</template>
