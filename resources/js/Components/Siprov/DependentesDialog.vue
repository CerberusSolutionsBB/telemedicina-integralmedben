<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';
import { Loader2, UserCheck, UserX } from 'lucide-vue-next';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import SituacaoBadge from './SituacaoBadge.vue';
import { formatCpf } from '@/Composables/Siprov/formatos';
import { showToast } from '@/Utils/toast';

const props = defineProps({
    // Titular do plano familiar; null fecha o diálogo.
    item: { type: Object, default: null },
    podeAlterar: { type: Boolean, default: false },
});

const emit = defineEmits(['fechar']);

const aberto = ref(false);
const carregando = ref(false);
const erro = ref(null);
const dependentes = ref([]);
const confirmando = ref(null);
const processando = ref(null);

const carregar = async (item) => {
    carregando.value = true;
    erro.value = null;
    dependentes.value = [];
    confirmando.value = null;

    try {
        const { data } = await axios.get(route('siprov.dependentes', item.codBeneficio));
        dependentes.value = data.dependentes || [];
    } catch (e) {
        erro.value = e.response?.data?.message || 'Não foi possível carregar os dependentes. Tente novamente.';
    } finally {
        carregando.value = false;
    }
};

watch(() => props.item, (item) => {
    aberto.value = !!item;
    if (item) carregar(item);
});

const aoMudarAberto = (valor) => {
    if (!valor && processando.value) return; // não fecha no meio da gravação
    aberto.value = valor;
    if (!valor) emit('fechar');
};

const alterarSituacao = async (dep) => {
    const ativar = !dep.ativo;
    processando.value = dep.codDependente;

    try {
        const { data } = await axios.put(route('siprov.situacao-dependente', {
            codBeneficio: props.item.codBeneficio,
            codDependente: dep.codDependente,
        }), { ativo: ativar });
        dep.ativo = ativar;
        showToast(data.message || 'Situação do dependente alterada.', 'success');
    } catch (e) {
        showToast(e.response?.data?.message || 'Não foi possível alterar a situação do dependente.', 'error');
    } finally {
        processando.value = null;
        confirmando.value = null;
    }
};

const foco = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900';
</script>

<template>
    <Dialog :open="aberto" @update:open="aoMudarAberto">
        <DialogContent class="max-h-[90vh] w-[calc(100%-2rem)] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    Dependentes
                    <span v-if="!carregando && dependentes.length" class="text-sm font-normal text-gray-600">({{ dependentes.length }})</span>
                </DialogTitle>
                <DialogDescription>Titular: {{ item?.nomePessoa }}</DialogDescription>
            </DialogHeader>

            <div aria-live="polite">
                <p v-if="carregando" class="flex items-center justify-center gap-2 py-8 text-sm text-gray-600">
                    <Loader2 class="h-5 w-5 animate-spin text-cyan-600 motion-reduce:animate-none" aria-hidden="true" />
                    Carregando dependentes…
                </p>

                <p v-else-if="erro" role="alert" class="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ erro }}</p>

                <p v-else-if="!dependentes.length" class="py-6 text-center text-sm text-gray-600">
                    Nenhum dependente vinculado a este benefício.
                </p>

                <ul v-else class="divide-y divide-gray-200">
                    <li v-for="dep in dependentes" :key="dep.codDependente" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900">{{ dep.nome }}</p>
                            <p class="text-sm text-gray-600 tabular-nums">{{ dep.parentesco || '—' }} · {{ formatCpf(dep.cpf) }}</p>
                            <p v-if="dep.dataNascimento || dep.numeroCartaoDesconto" class="text-xs text-gray-500 tabular-nums">
                                <template v-if="dep.dataNascimento">
                                    Nascimento {{ dep.dataNascimento }}<template v-if="dep.idade != null"> ({{ dep.idade }} anos)</template>
                                </template>
                                <template v-if="dep.dataNascimento && dep.numeroCartaoDesconto"> · </template>
                                <template v-if="dep.numeroCartaoDesconto">Cartão {{ dep.numeroCartaoDesconto }}</template>
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <SituacaoBadge :situacao="dep.ativo ? 'ativo' : 'inativo'" />

                            <template v-if="podeAlterar">
                                <template v-if="confirmando === dep.codDependente">
                                    <button type="button" :disabled="processando === dep.codDependente" @click="confirmando = null"
                                        :class="['min-h-9 rounded-md border border-gray-300 px-3 text-sm font-medium text-gray-700 hover:bg-gray-50', foco]">
                                        Cancelar
                                    </button>
                                    <button type="button" :disabled="processando === dep.codDependente" @click="alterarSituacao(dep)" :class="[
                                        'inline-flex min-h-9 items-center gap-1 rounded-md px-3 text-sm font-medium text-white disabled:opacity-60',
                                        foco,
                                        dep.ativo ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700',
                                    ]">
                                        <Loader2 v-if="processando === dep.codDependente" class="h-4 w-4 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                                        {{ dep.ativo ? 'Confirmar inativação' : 'Confirmar ativação' }}
                                    </button>
                                </template>
                                <button v-else type="button" :disabled="!!processando" @click="confirmando = dep.codDependente"
                                    :aria-label="`${dep.ativo ? 'Inativar' : 'Ativar'} ${dep.nome}`" :class="[
                                        'inline-flex min-h-9 items-center gap-1.5 rounded-md border px-3 text-sm font-medium',
                                        foco,
                                        dep.ativo ? 'border-red-200 text-red-700 hover:bg-red-50' : 'border-green-200 text-green-700 hover:bg-green-50',
                                    ]">
                                    <component :is="dep.ativo ? UserX : UserCheck" class="h-4 w-4" aria-hidden="true" />
                                    {{ dep.ativo ? 'Inativar' : 'Ativar' }}
                                </button>
                            </template>
                        </div>
                    </li>
                </ul>
            </div>
        </DialogContent>
    </Dialog>
</template>
