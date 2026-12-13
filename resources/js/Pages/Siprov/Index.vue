<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Home, Plus, RefreshCw, Search, Users } from 'lucide-vue-next';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal.vue';
import CentralAdminLayout from '@/Layouts/CentralAdminLayout.vue';
import AssociadoCard from '@/Components/Siprov/AssociadoCard.vue';
import AssociadosFiltros from '@/Components/Siprov/AssociadosFiltros.vue';
import AssociadosPaginacao from '@/Components/Siprov/AssociadosPaginacao.vue';
import AssociadosTabela from '@/Components/Siprov/AssociadosTabela.vue';
import DependentesDialog from '@/Components/Siprov/DependentesDialog.vue';
import { isAtivo, isInativo } from '@/Composables/Siprov/formatos';
import { useAcoesAssociado } from '@/Composables/Siprov/useAcoesAssociado';
import { useAssociados } from '@/Composables/Siprov/useAssociados';

const props = defineProps({
    planos: { type: Array, default: () => [] },
    associados: { type: [Array, Object, null], default: null },
    siprovError: { type: String, default: null },
    // Código SIPROV do plano Clínica Familiar: só ele tem dependentes.
    codPlanoFamiliar: { type: String, default: '' },
});

const page = usePage();
const can = computed(() => page.props?.authUser?.can?.siprov || {});

const lista = useAssociados(props);
const {
    associados, carregando, situacao, busca, plano, parceiro, pagina,
    opcoesPlano, opcoesParceiro, filtrados, totalPaginas, paginaAtual, intervalo,
    filtrosExtras, temFiltros, chips,
} = lista;

const acoes = useAcoesAssociado(lista.aplicarSituacao);
const titularDependentes = ref(null);

const ehFamiliar = (item) => !!props.codPlanoFamiliar
    && (item?.planos || []).some((p) => String(p.codPlano) === props.codPlanoFamiliar);
const podeAlterarSituacao = (item) => !!can.value.delete && (isAtivo(item) || isInativo(item));

// Ao trocar de página, volta ao topo da lista (quem pagina pelo rodapé não fica perdido).
const topoLista = ref(null);
const irPara = (numero) => {
    lista.irPara(numero);
    topoLista.value?.scrollIntoView({ block: 'start' });
};

const breadcrumb = [
    { label: 'Início', href: route('dashboard'), icon: Home },
    { label: 'Telemedicina', href: null },
];

const plural = (n) => (n === 1 ? 'associado' : 'associados');
</script>

<template>
    <Head title="Telemedicina — Associados" />

    <CentralAdminLayout>
        <Breadcrumb :items="breadcrumb" />

        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900 sm:text-2xl">Telemedicina</h1>
                <p class="mt-1 text-sm text-gray-600">Associados com benefício na SIPROV.</p>
            </div>
            <Link v-if="can.create" :href="route('siprov.create')"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-cyan-600 px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-cyan-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 motion-reduce:transition-none">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Adicionar associado
            </Link>
        </div>

        <div class="w-full space-y-4">
            <AssociadosFiltros v-model:busca="busca" v-model:plano="plano" v-model:parceiro="parceiro"
                :situacao="situacao" :carregando="carregando" :opcoes-plano="opcoesPlano" :opcoes-parceiro="opcoesParceiro"
                :filtros-extras="filtrosExtras" :tem-filtros="temFiltros" :chips="chips"
                @situacao="lista.definirSituacao" @remover-filtro="lista.removerFiltro" @limpar="lista.limparFiltros" />

            <!-- SIPROV fora do ar -->
            <div v-if="siprovError" role="alert"
                class="flex flex-col items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" aria-hidden="true" />
                    <div>
                        <p class="font-semibold text-amber-800">Não foi possível consultar a SIPROV</p>
                        <p class="text-sm text-amber-700">A lista de associados não carregou. Verifique a conexão e tente de novo.</p>
                    </div>
                </div>
                <button type="button" :disabled="carregando" @click="lista.recarregar"
                    class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg border border-amber-200 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 disabled:opacity-60">
                    <RefreshCw :class="['h-4 w-4', carregando && 'animate-spin motion-reduce:animate-none']" aria-hidden="true" />
                    Tentar novamente
                </button>
            </div>

            <template v-else>
                <!-- Resumo (lido pelo leitor de tela quando muda) -->
                <p ref="topoLista" class="scroll-mt-24 text-sm text-gray-600" aria-live="polite">
                    <span v-if="carregando">Carregando associados…</span>
                    <template v-else-if="filtrados.length === associados.length">
                        <strong class="font-semibold text-gray-900">{{ associados.length }}</strong> {{ plural(associados.length) }}
                    </template>
                    <template v-else>
                        <strong class="font-semibold text-gray-900">{{ filtrados.length }}</strong> de {{ associados.length }} {{ plural(associados.length) }}
                    </template>
                    <span v-if="!carregando && totalPaginas > 1"> · página {{ pagina }} de {{ totalPaginas }}</span>
                </p>

                <!-- Estado vazio -->
                <div v-if="!carregando && !filtrados.length" class="rounded-lg border border-gray-200 bg-white px-4 py-12 text-center">
                    <component :is="temFiltros ? Search : Users" class="mx-auto h-10 w-10 text-gray-500" aria-hidden="true" />
                    <template v-if="temFiltros">
                        <p class="mt-3 font-semibold text-gray-900">Nenhum associado encontrado</p>
                        <p class="mt-1 text-sm text-gray-600">Confira a busca ou limpe os filtros para ver todos.</p>
                        <button type="button" @click="lista.limparFiltros"
                            class="mt-4 inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                            Limpar filtros
                        </button>
                    </template>
                    <template v-else>
                        <p class="mt-3 font-semibold text-gray-900">Nenhum associado</p>
                        <p class="mt-1 text-sm text-gray-600">A SIPROV não retornou associados com benefício.</p>
                    </template>
                </div>

                <template v-else>
                    <!-- Celular e tablet: cards -->
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:hidden" :aria-busy="carregando">
                        <template v-if="carregando">
                            <div v-for="n in 4" :key="'sk-' + n" class="h-56 animate-pulse rounded-lg border border-gray-200 bg-white motion-reduce:animate-none" />
                        </template>
                        <AssociadoCard v-for="(item, i) in paginaAtual" v-else :key="`${item.codBeneficio}-${i}`" :item="item"
                            :familiar="ehFamiliar(item)" :pode-alterar-situacao="podeAlterarSituacao(item)"
                            @cartao="acoes.abrirCartao" @dependentes="titularDependentes = $event" @situacao="acoes.abrirSituacao" />
                    </div>

                    <!-- Desktop: tabela -->
                    <AssociadosTabela class="hidden lg:block" :itens="paginaAtual" :carregando="carregando"
                        :eh-familiar="ehFamiliar" :pode-alterar-situacao="podeAlterarSituacao"
                        @cartao="acoes.abrirCartao" @dependentes="titularDependentes = $event" @situacao="acoes.abrirSituacao" />

                    <div v-if="!carregando" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-gray-600 tabular-nums">
                            Mostrando {{ intervalo.inicio }}–{{ intervalo.fim }} de {{ filtrados.length }}
                        </p>
                        <AssociadosPaginacao :pagina="pagina" :total="totalPaginas" @ir="irPara" />
                    </div>
                </template>
            </template>
        </div>
    </CentralAdminLayout>

    <ConfirmDeleteModal :show="acoes.cartao.value.show" title="Gerar cartão de benefício"
        :message="`Gerar o cartão de benefício de ${acoes.cartao.value.item?.nomePessoa || 'este associado'}?`"
        warning-message="O cartão será baixado como arquivo PDF." confirm-text="Gerar cartão" cancel-text="Cancelar"
        :is-processing="acoes.cartao.value.isProcessing" variant="info"
        @close="acoes.fecharCartao" @confirm="acoes.gerarCartao" />

    <ConfirmDeleteModal :show="acoes.situacao.value.show"
        :title="acoes.situacao.value.ativar ? 'Ativar associado' : 'Inativar associado'"
        :message="`${acoes.situacao.value.ativar ? 'Ativar' : 'Inativar'} ${acoes.situacao.value.item?.nomePessoa || 'este associado'}?`"
        :warning-message="acoes.situacao.value.ativar
            ? 'O benefício volta a ficar ATIVO na SIPROV, e o beneficiário é reativado nos parceiros onde está cadastrado.'
            : 'O benefício fica INATIVO na SIPROV, e o beneficiário também é inativado nos parceiros onde está cadastrado.'"
        :confirm-text="acoes.situacao.value.ativar ? 'Ativar associado' : 'Inativar associado'" cancel-text="Cancelar"
        :is-processing="acoes.situacao.value.isProcessing" :variant="acoes.situacao.value.ativar ? 'info' : 'danger'"
        @close="acoes.fecharSituacao" @confirm="acoes.confirmarSituacao" />

    <DependentesDialog :item="titularDependentes" :pode-alterar="!!can.delete" @fechar="titularDependentes = null" />
</template>
