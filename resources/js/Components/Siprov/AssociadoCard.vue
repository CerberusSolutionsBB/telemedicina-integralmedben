<script setup>
import { ChevronDown } from 'lucide-vue-next';
import AssociadoAcoes from './AssociadoAcoes.vue';
import AssociadoParceiros from './AssociadoParceiros.vue';
import SituacaoBadge from './SituacaoBadge.vue';
import { formatCpf, formatData, nomePlano } from '@/Composables/Siprov/formatos';

defineProps({
    item: { type: Object, required: true },
    familiar: { type: Boolean, default: false },
    podeAlterarSituacao: { type: Boolean, default: false },
});

const emit = defineEmits(['cartao', 'dependentes', 'situacao']);
</script>

<template>
    <article class="space-y-3 rounded-lg border border-gray-200 bg-white p-4">
        <header class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <h3 class="font-semibold text-gray-900">{{ item.nomePessoa }}</h3>
                <p class="text-sm text-gray-600 tabular-nums">{{ formatCpf(item.cpfCnpj) }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                <SituacaoBadge :situacao="item.situacao" />
                <AssociadoAcoes :item="item" :familiar="familiar" :pode-alterar-situacao="podeAlterarSituacao"
                    @cartao="emit('cartao', $event)" @dependentes="emit('dependentes', $event)" @situacao="emit('situacao', $event)" />
            </div>
        </header>

        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <div class="col-span-2">
                <dt class="text-xs text-gray-500">Plano</dt>
                <dd class="text-gray-900">
                    <span v-for="(plano, p) in item.planos || []" :key="p" class="block" :title="plano.nome">{{ nomePlano(plano.nome) }}</span>
                    <span v-if="!(item.planos || []).length">—</span>
                </dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Adesão</dt>
                <dd class="text-gray-900 tabular-nums">{{ formatData(item.dataAdesao) }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Nascimento</dt>
                <dd class="text-gray-900 tabular-nums">{{ formatData(item.dataNascimento) }}</dd>
            </div>
            <div class="col-span-2">
                <dt class="text-xs text-gray-500">Página de parceiro</dt>
                <dd class="mt-0.5"><AssociadoParceiros :tenants="item.tenants || []" /></dd>
            </div>
        </dl>

        <!-- Detalhes raros: recolhidos (nativo, acessível por teclado). -->
        <details class="group rounded-md border border-gray-200">
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between px-3 text-sm font-medium text-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 [&::-webkit-details-marker]:hidden">
                Mais detalhes
                <ChevronDown class="h-4 w-4 transition-transform duration-150 group-open:rotate-180 motion-reduce:transition-none" aria-hidden="true" />
            </summary>
            <dl class="space-y-1.5 border-t border-gray-200 px-3 py-2 text-sm">
                <div v-if="item.email" class="flex gap-2"><dt class="text-gray-500">E-mail:</dt><dd class="break-all text-gray-900">{{ item.email }}</dd></div>
                <div v-if="item.telefoneCelular" class="flex gap-2"><dt class="text-gray-500">Telefone:</dt><dd class="text-gray-900">{{ item.telefoneCelular }}</dd></div>
                <div class="flex gap-2"><dt class="text-gray-500">Código:</dt><dd class="text-gray-900 tabular-nums">{{ item.codPessoa }}</dd></div>
                <div v-if="item.dataAtivacao" class="flex gap-2"><dt class="text-gray-500">Ativação:</dt><dd class="text-gray-900 tabular-nums">{{ item.dataAtivacao }}</dd></div>
                <div v-if="item.dataCadastro" class="flex gap-2"><dt class="text-gray-500">Cadastro:</dt><dd class="text-gray-900 tabular-nums">{{ item.dataCadastro }}</dd></div>
            </dl>
        </details>

    </article>
</template>
