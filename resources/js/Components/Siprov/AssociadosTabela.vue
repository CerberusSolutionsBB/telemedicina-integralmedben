<script setup>
import AssociadoAcoes from './AssociadoAcoes.vue';
import AssociadoParceiros from './AssociadoParceiros.vue';
import SituacaoBadge from './SituacaoBadge.vue';
import { formatCpf, formatData, nomePlano } from '@/Composables/Siprov/formatos';

defineProps({
    itens: { type: Array, default: () => [] },
    carregando: { type: Boolean, default: false },
    ehFamiliar: { type: Function, required: true },
    podeAlterarSituacao: { type: Function, required: true },
});

const emit = defineEmits(['cartao', 'dependentes', 'situacao']);

const th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600 whitespace-nowrap';
</script>

<template>
    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200" :aria-busy="carregando">
            <caption class="sr-only">Associados com benefício na SIPROV</caption>
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" :class="th">Associado</th>
                    <th scope="col" :class="th">CPF</th>
                    <th scope="col" :class="th">Nascimento</th>
                    <th scope="col" :class="th">Plano</th>
                    <th scope="col" :class="th">Adesão</th>
                    <th scope="col" :class="th">Situação</th>
                    <th scope="col" :class="th">Página de parceiro</th>
                    <th scope="col" :class="[th, 'text-right']">Ações</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200">
                <template v-if="carregando">
                    <tr v-for="n in 8" :key="'sk-' + n" class="animate-pulse motion-reduce:animate-none">
                        <td class="px-4 py-4"><div class="h-4 w-40 rounded bg-gray-200" /><div class="mt-2 h-3 w-28 rounded bg-gray-100" /></td>
                        <td class="px-4 py-4"><div class="h-4 w-28 rounded bg-gray-200" /></td>
                        <td class="px-4 py-4"><div class="h-4 w-20 rounded bg-gray-200" /></td>
                        <td class="px-4 py-4"><div class="h-4 w-36 rounded bg-gray-200" /></td>
                        <td class="px-4 py-4"><div class="h-4 w-20 rounded bg-gray-200" /></td>
                        <td class="px-4 py-4"><div class="h-6 w-16 rounded-full bg-gray-200" /></td>
                        <td class="px-4 py-4"><div class="h-6 w-24 rounded-full bg-gray-200" /></td>
                        <td class="px-4 py-4"><div class="ml-auto h-8 w-8 rounded bg-gray-200" /></td>
                    </tr>
                </template>

                <tr v-for="(item, i) in itens" v-else :key="`${item.codBeneficio}-${i}`" class="align-top transition-colors duration-150 hover:bg-gray-50 motion-reduce:transition-none">
                    <td class="px-4 py-3 text-sm">
                        <p class="font-semibold text-gray-900">{{ item.nomePessoa }}</p>
                        <p v-if="item.email" class="mt-0.5 max-w-[16rem] truncate text-gray-600" :title="item.email">{{ item.email }}</p>
                        <p class="mt-0.5 text-xs text-gray-500 tabular-nums">Cód. {{ item.codPessoa }}</p>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700 tabular-nums">{{ formatCpf(item.cpfCnpj) }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700 tabular-nums">{{ formatData(item.dataNascimento) }}</td>
                    <td class="px-4 py-3 text-sm text-gray-700">
                        <p v-for="(plano, p) in item.planos || []" :key="p" :title="plano.nome" class="min-w-[9rem]">{{ nomePlano(plano.nome) }}</p>
                        <span v-if="!(item.planos || []).length">—</span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700 tabular-nums">{{ formatData(item.dataAdesao) }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm"><SituacaoBadge :situacao="item.situacao" /></td>
                    <td class="px-4 py-3 text-sm"><AssociadoParceiros :tenants="item.tenants || []" /></td>
                    <td class="whitespace-nowrap px-2 py-1.5 text-right">
                        <AssociadoAcoes :item="item" :familiar="ehFamiliar(item)" :pode-alterar-situacao="podeAlterarSituacao(item)"
                            @cartao="emit('cartao', $event)" @dependentes="emit('dependentes', $event)" @situacao="emit('situacao', $event)" />
                    </td>
                </tr>
            </tbody>
        </table>

        <slot name="vazio" />
    </div>
</template>
