<script setup>
import { ref } from 'vue';
import { ChevronDown, Search, SlidersHorizontal, X } from 'lucide-vue-next';
import { SITUACOES } from '@/Composables/Siprov/useAssociados';

defineProps({
    situacao: { type: String, required: true },
    carregando: { type: Boolean, default: false },
    opcoesPlano: { type: Array, default: () => [] },
    opcoesParceiro: { type: Array, default: () => [] },
    filtrosExtras: { type: Number, default: 0 },
    temFiltros: { type: Boolean, default: false },
    chips: { type: Array, default: () => [] },
});

const busca = defineModel('busca', { type: String, default: '' });
const plano = defineModel('plano', { type: String, default: '' });
const parceiro = defineModel('parceiro', { type: String, default: '' });

const emit = defineEmits(['situacao', 'remover-filtro', 'limpar']);

const aberto = ref(false);
const campoBusca = ref(null);

const limparBusca = () => {
    busca.value = '';
    campoBusca.value?.focus();
};

const foco = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900';
const campo = 'block min-h-11 w-full rounded-lg border border-gray-300 bg-white text-base text-gray-900 focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 sm:text-sm';
</script>

<template>
    <section aria-label="Filtros de associados" class="space-y-3">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <!-- Situação (filtrada na SIPROV) -->
            <div role="group" aria-label="Situação do benefício"
                class="inline-flex w-full shrink-0 rounded-lg border border-gray-200 bg-white p-1 lg:w-auto">
                <button v-for="opcao in SITUACOES" :key="opcao.value" type="button" :aria-pressed="situacao === opcao.value"
                    :disabled="carregando" @click="emit('situacao', opcao.value)" :class="[
                        'min-h-10 flex-1 rounded-md px-4 text-sm font-medium transition-colors duration-150 disabled:cursor-wait lg:flex-none motion-reduce:transition-none',
                        foco,
                        situacao === opcao.value ? 'bg-cyan-600 text-white' : 'text-gray-700 hover:bg-gray-100',
                    ]">
                    {{ opcao.label }}
                </button>
            </div>

            <!-- Busca -->
            <div class="relative flex-1">
                <label for="busca-associado" class="sr-only">Buscar associado</label>
                <Search class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-500" aria-hidden="true" />
                <input id="busca-associado" ref="campoBusca" v-model="busca" type="search" autocomplete="off"
                    placeholder="Buscar por nome, CPF, e-mail ou código" :class="[campo, 'pl-10 pr-11']"
                    @keydown.esc="limparBusca" />
                <button v-if="busca" type="button" aria-label="Limpar busca" @click="limparBusca"
                    :class="['absolute right-1 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-700', foco]">
                    <X class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <!-- Mais filtros -->
            <button type="button" :aria-expanded="aberto" aria-controls="filtros-associados" @click="aberto = !aberto" :class="[
                'inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg border px-4 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none',
                foco,
                aberto || filtrosExtras ? 'border-cyan-200 bg-cyan-50 text-cyan-800' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50',
            ]">
                <SlidersHorizontal class="h-4 w-4" aria-hidden="true" />
                Filtros
                <span v-if="filtrosExtras" class="rounded-full bg-cyan-600 px-1.5 text-xs font-semibold text-white">
                    {{ filtrosExtras }}<span class="sr-only"> ativo(s)</span>
                </span>
                <ChevronDown :class="['h-4 w-4 transition-transform duration-150 motion-reduce:transition-none', aberto ? 'rotate-180' : '']" aria-hidden="true" />
            </button>
        </div>

        <div v-show="aberto" id="filtros-associados"
            class="grid grid-cols-1 gap-4 rounded-lg border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="space-y-1">
                <label for="filtro-plano" class="text-sm font-medium text-gray-700">Plano</label>
                <select id="filtro-plano" v-model="plano" :class="[campo, 'px-3']">
                    <option value="">Todos os planos</option>
                    <option v-for="opcao in opcoesPlano" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
                </select>
            </div>
            <div class="space-y-1">
                <label for="filtro-parceiro" class="text-sm font-medium text-gray-700">Página de parceiro</label>
                <select id="filtro-parceiro" v-model="parceiro" :class="[campo, 'px-3']">
                    <option value="">Todos os parceiros</option>
                    <option v-for="opcao in opcoesParceiro" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
                </select>
            </div>
        </div>

        <!-- Filtros ativos -->
        <div v-if="chips.length || temFiltros" class="flex flex-wrap items-center gap-2">
            <span v-for="chip in chips" :key="chip.tipo"
                class="inline-flex items-center gap-1 rounded-full border border-cyan-200 bg-cyan-50 py-0.5 pl-3 pr-1 text-sm text-cyan-800">
                {{ chip.label }}
                <button type="button" :aria-label="`Remover filtro ${chip.label}`" @click="emit('remover-filtro', chip.tipo)"
                    :class="['flex h-7 w-7 items-center justify-center rounded-full hover:bg-cyan-100', foco]">
                    <X class="h-3.5 w-3.5" aria-hidden="true" />
                </button>
            </span>
            <button v-if="temFiltros" type="button" @click="emit('limpar')"
                :class="['min-h-9 rounded-md px-2 text-sm font-medium text-cyan-700 underline-offset-2 hover:underline', foco]">
                Limpar filtros
            </button>
        </div>
    </section>
</template>
