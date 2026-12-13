<script setup>
import { computed } from 'vue';
import { situacaoInfo } from '@/Composables/Siprov/formatos';

const props = defineProps({
    situacao: { type: String, default: '' },
});

const info = computed(() => situacaoInfo(props.situacao));
</script>

<template>
    <span :class="['inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-medium', info.classe]">
        <span :class="['h-2 w-2 shrink-0 rounded-full', info.ponto]" aria-hidden="true" />
        {{ info.label }}
    </span>
</template>
