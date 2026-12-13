<script setup>
/**
 * Página do parceiro › Planos: planos contratados, quantidades, valores, comissão e histórico de registros.
 */
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal.vue'
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'
import { Button } from '@/Components/ui/button'
import { useAbaAtiva } from '@/Composables/Pagina/useAbaAtiva'
import { usePaginaHistorico } from '@/Composables/Pagina/usePaginaHistorico'
import { quantidadeMinima, usePaginaPlanos } from '@/Composables/Pagina/usePaginaPlanos'
import { Check, Layers, Loader2, Minus, Plus, RotateCcw, Search } from 'lucide-vue-next'

const props = defineProps({
    tenant: { type: Object, required: true },
    planos: { type: Array, default: () => [] },
    tenantPlanos: { type: Array, default: () => [] },
    planoUso: { type: Object, default: () => ({}) },
    planoRegistros: { type: Array, default: () => [] },
    planoRegistrosFiltros: { type: Object, default: () => ({}) },
    planoRegistrosTotais: { type: Object, default: () => ({ total: 0, planos: [] }) },
    planoRegistrosLimite: { type: Number, default: 100 },
})

const {
    planoRows,
    isSavingPlanos,
    planosSelecionados,
    totalQuantidadePlanos,
    totalEmUsoPlanos,
    planosHasUnsavedChanges,
    isQuantidadeInvalida,
    hasQuantidadeInvalida,
    isValorInvalido,
    hasValorInvalido,
    isComissaoInvalida,
    zerarModal,
    abrirZerarContagem,
    fecharZerarContagem,
    confirmarZerarContagem,
    descartarPlanos,
    salvarPlanos,
} = usePaginaPlanos(props)

// Sub-abas: Dados do plano | Histórico (persistidas em ?planos=).
const { activeTab: planosAba } = useAbaAtiva(`pagina:${props.tenant.id}:planos`, ['dados', 'historico'], 'dados', 'planos')

const {
    filtros: historicoFiltros,
    carregando: historicoCarregando,
    temFiltro: historicoTemFiltro,
    alternarPlano: alternarHistoricoPlano,
    limparFiltros: limparHistoricoFiltros,
} = usePaginaHistorico(props)
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant" secao="planos">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold flex items-center gap-2">
                            <Layers class="w-5 h-5 text-cyan-500" />
                            Planos
                        </h2>
                        <p class="text-sm text-gray-500 mt-1">
                            Escolha quais planos este tenant oferece, o valor de cada um e quantos beneficiários cada um comporta.
                        </p>
                    </div>

                    <div v-if="planosAba === 'dados'" class="flex items-center gap-2">
                        <span v-if="planosHasUnsavedChanges" class="text-xs font-medium text-amber-600">
                            Alterações não salvas
                        </span>

                        <Button v-if="planosHasUnsavedChanges" variant="outline" :disabled="isSavingPlanos"
                            @click="descartarPlanos">
                            Descartar
                        </Button>

                        <Button variant="primary"
                            :disabled="isSavingPlanos || !planosHasUnsavedChanges || hasQuantidadeInvalida || hasValorInvalido"
                            @click="salvarPlanos">
                            <Loader2 v-if="isSavingPlanos" class="w-4 h-4 mr-1 animate-spin" />
                            <Check v-else class="w-4 h-4 mr-1" />
                            Salvar
                        </Button>
                    </div>
                </div>

                <!-- Sub-abas: Dados do plano | Histórico -->
                <nav class="flex gap-1 border-b border-gray-200" aria-label="Seções de planos">
                    <button v-for="sub in [{ key: 'dados', label: 'Dados do plano' }, { key: 'historico', label: 'Histórico' }]"
                        :key="sub.key" type="button" :aria-current="planosAba === sub.key ? 'page' : undefined"
                        class="-mb-px inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition-colors"
                        :class="planosAba === sub.key
                            ? 'border-cyan-600 text-cyan-700'
                            : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        @click="planosAba = sub.key">
                        {{ sub.label }}
                        <span v-if="sub.key === 'dados' && planosHasUnsavedChanges" class="h-2 w-2 rounded-full bg-amber-500"
                            title="Alterações não salvas" />
                        <span v-if="sub.key === 'historico' && planoRegistros.length"
                            class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{{ planoRegistros.length }}</span>
                    </button>
                </nav>

                <template v-if="planosAba === 'dados'">
                <div v-if="!planoRows.length" class="text-center py-10 text-gray-500">
                    Nenhum plano configurado no sistema.
                </div>

                <div v-else class="space-y-3">
                    <div v-for="row in planoRows" :key="row.cod_plano"
                        class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl border transition-colors"
                        :class="row.selecionado ? 'border-cyan-200 bg-cyan-50/40' : 'border-gray-200 bg-gray-50'">
                        <label class="flex items-center gap-3 flex-1 min-w-0 cursor-pointer">
                            <input v-model="row.selecionado" type="checkbox"
                                :disabled="row.selecionado && row.emUso > 0"
                                :title="row.selecionado && row.emUso > 0 ? 'Plano com associados vinculados não pode ser removido' : ''"
                                class="w-5 h-5 rounded border-gray-300 text-cyan-600 focus:ring-cyan-500 cursor-pointer" />
                            <div class="min-w-0">
                                <p class="font-medium text-gray-900">{{ row.label }}</p>
                                <p class="text-xs text-gray-500">
                                    {{ row.siprov ? `Código SIPROV: ${row.cod_plano}` : 'Plano próprio do sistema (sem SIPROV)' }}
                                </p>
                                <p v-if="row.emUso > 0 || row.selecionado" class="text-xs mt-1"
                                    :class="row.selecionado && row.emUso >= Number(row.quantidade) ? 'text-amber-600 font-medium' : 'text-gray-600'">
                                    {{ row.emUso }} de {{ row.selecionado ? row.quantidade : 0 }} vaga(s) em uso
                                    <template v-if="row.selecionado && row.emUso >= Number(row.quantidade)"> · cota esgotada</template>
                                </p>
                            </div>
                        </label>

                        <Button v-if="row.selecionado && row.emUso > 0" type="button" variant="outline" size="sm"
                            :disabled="planosHasUnsavedChanges || isSavingPlanos"
                            :title="planosHasUnsavedChanges ? 'Salve ou descarte as alterações antes de zerar' : 'Volta o saldo ao total contratado'"
                            @click="abrirZerarContagem(row)">
                            <RotateCcw class="w-4 h-4 mr-1" />
                            Zerar contagem
                        </Button>

                        <div class="flex items-center gap-2" :class="{ 'opacity-40': !row.selecionado }">
                            <span class="text-sm text-gray-600">Valor</span>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-sm text-gray-500">R$</span>
                                <input v-model="row.valor" type="number" min="0" step="0.01" placeholder="0,00"
                                    :disabled="!row.selecionado" :aria-label="`Valor do plano ${row.label}`"
                                    class="w-32 pl-9 pr-2 py-1.5 text-right rounded-lg border bg-white text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500"
                                    :class="isValorInvalido(row) ? 'border-red-300 bg-red-50' : 'border-gray-300'" />
                            </div>
                        </div>

                        <div class="flex items-center gap-2" :class="{ 'opacity-40': !row.selecionado }">
                            <span class="text-sm text-gray-600">Comissão</span>
                            <select v-model="row.comissao_tipo" :disabled="!row.selecionado"
                                :aria-label="`Tipo de comissão do plano ${row.label}`"
                                class="rounded-lg border bg-white px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500 border-gray-300">
                                <option value="">Sem comissão</option>
                                <option value="percentual">% do plano</option>
                                <option value="fixo">R$ fixo</option>
                            </select>
                            <div v-if="row.comissao_tipo" class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-sm text-gray-500">
                                    {{ row.comissao_tipo === 'percentual' ? '%' : 'R$' }}
                                </span>
                                <input v-model="row.comissao_valor" type="number" min="0" step="0.01" placeholder="0,00"
                                    :disabled="!row.selecionado" :aria-label="`Comissão do plano ${row.label}`"
                                    class="w-28 pl-9 pr-2 py-1.5 text-right rounded-lg border bg-white text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500"
                                    :class="isComissaoInvalida(row) ? 'border-red-300 bg-red-50' : 'border-gray-300'" />
                            </div>
                        </div>

                        <div class="flex items-center gap-2" :class="{ 'opacity-40': !row.selecionado }">
                            <span class="text-sm text-gray-600">Quantidade</span>
                            <div class="flex items-center">
                                <button type="button" class="btn btn-sm btn-ghost px-2" title="Diminuir"
                                    :disabled="!row.selecionado || Number(row.quantidade) <= quantidadeMinima(row)"
                                    @click="row.quantidade = Math.max(quantidadeMinima(row), Number(row.quantidade) - 1)">
                                    <Minus class="w-4 h-4" />
                                </button>
                                <input v-model.number="row.quantidade" type="number" :min="quantidadeMinima(row)" step="1"
                                    :disabled="!row.selecionado" :aria-label="`Quantidade do plano ${row.label}`"
                                    class="w-24 px-2 py-1.5 text-center rounded-lg border bg-white text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500"
                                    :class="isQuantidadeInvalida(row) ? 'border-red-300 bg-red-50' : 'border-gray-300'" />
                                <button type="button" class="btn btn-sm btn-ghost px-2" title="Aumentar"
                                    :disabled="!row.selecionado"
                                    @click="row.quantidade = (Number(row.quantidade) || 0) + 1">
                                    <Plus class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between px-1 pt-1 text-sm text-gray-600">
                        <span>{{ planosSelecionados.length }} de {{ planoRows.length }} plano(s) selecionado(s)</span>
                        <span>Em uso: <strong class="text-gray-900">{{ totalEmUsoPlanos }}</strong> de <strong class="text-gray-900">{{ totalQuantidadePlanos }}</strong></span>
                    </div>
                </div>

                </template>

                <!-- Histórico de registros (auditoria) -->
                <div v-else class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-500">
                            Pacientes registrados nos planos: quem registrou, de onde e como ficou o saldo.
                        </p>
                    </div>

                    <!-- Totalizadores por plano (respeitam busca e período) -->
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        <button type="button" :aria-pressed="!historicoFiltros.plano"
                            class="rounded-xl border p-4 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500"
                            :class="!historicoFiltros.plano ? 'border-cyan-300 bg-cyan-50' : 'border-gray-200 bg-white hover:bg-gray-50'"
                            @click="historicoFiltros.plano = ''">
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total de registros</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ planoRegistrosTotais.total }}</p>
                            <p class="text-xs text-gray-500">todos os planos</p>
                        </button>

                        <button v-for="card in planoRegistrosTotais.planos" :key="card.cod_plano" type="button"
                            :aria-pressed="historicoFiltros.plano === card.cod_plano"
                            :title="historicoFiltros.plano === card.cod_plano ? 'Remover filtro deste plano' : 'Filtrar por este plano'"
                            class="rounded-xl border p-4 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500"
                            :class="historicoFiltros.plano === card.cod_plano ? 'border-cyan-300 bg-cyan-50' : 'border-gray-200 bg-white hover:bg-gray-50'"
                            @click="alternarHistoricoPlano(card.cod_plano)">
                            <p class="truncate text-xs font-medium uppercase tracking-wide text-gray-500">{{ card.plano }}</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ card.total }}</p>
                            <p class="text-xs text-gray-500">
                                {{ planoRegistrosTotais.total ? Math.round((card.total / planoRegistrosTotais.total) * 100) : 0 }}% do total
                            </p>
                        </button>
                    </div>

                    <!-- Filtros -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                        <div class="lg:col-span-4">
                            <label for="hist_busca" class="mb-1 block text-xs font-medium text-gray-600">Quem registrou ou paciente</label>
                            <div class="relative">
                                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                <input id="hist_busca" v-model="historicoFiltros.busca" type="search" placeholder="Buscar por nome..."
                                    class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-9 pr-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500" />
                            </div>
                        </div>
                        <div class="lg:col-span-2">
                            <label for="hist_plano" class="mb-1 block text-xs font-medium text-gray-600">Plano</label>
                            <select id="hist_plano" v-model="historicoFiltros.plano"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500">
                                <option value="">Todos</option>
                                <option v-for="plano in planos" :key="plano.value" :value="plano.value">{{ plano.label }}</option>
                            </select>
                        </div>
                        <div class="lg:col-span-2">
                            <label for="hist_de" class="mb-1 block text-xs font-medium text-gray-600">De</label>
                            <input id="hist_de" v-model="historicoFiltros.de" type="datetime-local"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500" />
                        </div>
                        <div class="lg:col-span-2">
                            <label for="hist_ate" class="mb-1 block text-xs font-medium text-gray-600">Até</label>
                            <input id="hist_ate" v-model="historicoFiltros.ate" type="datetime-local" :min="historicoFiltros.de || undefined"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500" />
                        </div>
                        <div class="flex items-center gap-2 lg:col-span-2">
                            <Button v-if="historicoTemFiltro" type="button" variant="outline" class="h-10" @click="limparHistoricoFiltros">
                                <X class="mr-1 h-4 w-4" />
                                Limpar
                            </Button>
                            <Loader2 v-if="historicoCarregando" class="h-4 w-4 animate-spin text-gray-400" />
                        </div>
                    </div>

                    <p v-if="!planoRegistros.length" class="py-6 text-center text-sm text-gray-500">
                        {{ historicoTemFiltro ? 'Nenhum registro encontrado com esses filtros.' : 'Nenhum registro ainda.' }}
                    </p>

                    <div v-else class="overflow-x-auto rounded-xl border border-gray-200 transition-opacity"
                        :class="{ 'opacity-60': historicoCarregando }">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <tr>
                                    <th class="px-4 py-3">Data</th>
                                    <th class="px-4 py-3">Paciente</th>
                                    <th class="px-4 py-3">Plano</th>
                                    <th class="px-4 py-3">Origem</th>
                                    <th class="px-4 py-3">Usuário</th>
                                    <th class="px-4 py-3">IP</th>
                                    <th class="px-4 py-3">Dispositivo</th>
                                    <th class="px-4 py-3 text-right">Valor</th>
                                    <th class="px-4 py-3 text-right">Saldo após</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="registro in planoRegistros" :key="registro.id">
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ registro.data }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ registro.paciente }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ registro.plano }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ registro.origem }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ registro.usuario || '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-gray-600">{{ registro.ip || '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600" :title="registro.user_agent">
                                        <template v-if="registro.dispositivo">
                                            {{ registro.dispositivo.tipo }} · {{ registro.dispositivo.sistema }} · {{ registro.dispositivo.navegador }}
                                        </template>
                                        <template v-else>—</template>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-gray-900">{{ registro.valor || '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <span v-if="registro.saldo !== null" :class="registro.saldo < 1 ? 'font-semibold text-amber-700' : 'text-gray-900'">
                                            {{ registro.saldo }} de {{ registro.quantidade }}
                                        </span>
                                        <span v-else>—</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p v-if="planoRegistros.length >= planoRegistrosLimite" class="text-xs text-gray-500">
                        Mostrando os {{ planoRegistrosLimite }} registros mais recentes. Use os filtros para encontrar registros mais antigos.
                    </p>
                </div>
            </div>
        </div>

        <template #modais>
            <ConfirmDeleteModal :show="zerarModal.show" title="Zerar contagem de registrados"
                :message="zerarModal.row ? `Zerar a contagem do plano ${zerarModal.row.label}? ${zerarModal.row.emUso} vaga(s) em uso voltam a ficar disponíveis.` : 'Zerar a contagem deste plano?'"
                warning-message="Os associados já vinculados e o histórico de registros são mantidos. A ação fica registrada na auditoria."
                confirm-text="Sim, zerar" cancel-text="Cancelar" :isProcessing="zerarModal.isProcessing"
                @close="fecharZerarContagem" @confirm="confirmarZerarContagem" />
        </template>
    </PaginaParceiroLayout>
</template>
