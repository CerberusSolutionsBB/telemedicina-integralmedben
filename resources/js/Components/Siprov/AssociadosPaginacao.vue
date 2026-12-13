<script setup>
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
    pagina: { type: Number, required: true },
    total: { type: Number, required: true },
});

const emit = defineEmits(['ir']);

// 1 … 4 5 6 … 10
const numeros = computed(() => {
    const { total, pagina } = props;
    if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
    const lista = [1];
    const de = Math.max(2, pagina - 1);
    const ate = Math.min(total - 1, pagina + 1);
    if (de > 2) lista.push('…');
    for (let p = de; p <= ate; p++) lista.push(p);
    if (ate < total - 1) lista.push('…');
    lista.push(total);
    return lista;
});

const foco = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900';
const botao = `inline-flex min-h-11 items-center justify-center gap-1 rounded-lg border border-gray-300 bg-white px-3 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 ${foco}`;
</script>

<template>
    <nav v-if="total > 1" aria-label="Paginação dos associados" class="flex items-center justify-between gap-2 sm:justify-end">
        <button type="button" :class="botao" :disabled="pagina <= 1" @click="emit('ir', pagina - 1)">
            <ChevronLeft class="h-4 w-4" aria-hidden="true" />
            Anterior
        </button>

        <span class="text-sm text-gray-700 sm:hidden tabular-nums">Página {{ pagina }} de {{ total }}</span>

        <ul class="hidden items-center gap-1 sm:flex">
            <li v-for="(n, i) in numeros" :key="'p' + i">
                <span v-if="n === '…'" class="px-2 text-sm text-gray-500" aria-hidden="true">…</span>
                <button v-else type="button" :aria-label="`Página ${n}`" :aria-current="n === pagina ? 'page' : undefined"
                    @click="emit('ir', n)" :class="[
                        'min-h-11 min-w-11 rounded-lg px-2 text-sm font-medium tabular-nums',
                        foco,
                        n === pagina ? 'bg-cyan-600 text-white' : 'text-gray-700 hover:bg-gray-100',
                    ]">
                    {{ n }}
                </button>
            </li>
        </ul>

        <button type="button" :class="botao" :disabled="pagina >= total" @click="emit('ir', pagina + 1)">
            Próxima
            <ChevronRight class="h-4 w-4" aria-hidden="true" />
        </button>
    </nav>
</template>
