<script setup>
/**
 * Página do parceiro › Telemedicina: associados SIPROV vinculados e o modal de busca na SIPROV.
 */
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal.vue'
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'
import { Button } from '@/Components/ui/button'
import { rotaSecao } from '@/Composables/Pagina/secoes'
import { usePaginaPlanos } from '@/Composables/Pagina/usePaginaPlanos'
import { useTelemedicina } from '@/Composables/Pagina/useTelemedicina'
import { AlertCircle, CheckCircle, FileText, HeartPulse, Info, Layers, Loader2, Plus, Search, Trash2, Users } from 'lucide-vue-next'

const props = defineProps({
    tenant: { type: Object, required: true },
    telemedicinaVinculados: { type: Array, default: () => [] },
    planos: { type: Array, default: () => [] },
    tenantPlanos: { type: Array, default: () => [] },
    planoUso: { type: Object, default: () => ({}) },
})

const {
    telemedicinaSearch,
    telemedicinaUnlinkModal,
    telemedicinaUnlinkItem,
    isUnlinkingTelemedicina,
    siprovModalOpen,
    siprovSearch,
    siprovResults,
    siprovSelected,
    siprovError,
    siprovPage,
    siprovHasNext,
    siprovTotal,
    isSearchingSiprov,
    isSavingSiprov,
    filteredTelemedicinaVinculados,
    unlinkTelemedicina,
    closeUnlinkTelemedicina,
    confirmUnlinkTelemedicina,
    searchSiprov,
    goToSiprovPage,
    openSiprovModal,
    getSiprovKey,
    toggleSiprovItem,
    toggleSelectAllSiprov,
    vincularSiprov,
} = useTelemedicina(props)

// Vagas dos planos contratados: o modal avisa antes de passar da cota.
const { planoVagas, errosCotaSiprov } = usePaginaPlanos(props)

const siprovCotaErros = computed(() =>
    errosCotaSiprov(siprovResults.value.filter((item) => siprovSelected.value.includes(getSiprovKey(item)))),
)
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant" secao="telemedicina">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div
                class="rounded-2xl border border-gray-100 bg-white p-5 space-y-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold flex items-center gap-2 text-gray-800">
                            <HeartPulse class="w-5 h-5 text-red-500" />
                            Telemedicina
                        </h2>
                        <p class="text-sm text-gray-600 mt-0.5">Gerencie os vínculos de telemedicina deste
                            parceiro. Ao
                            vincular um associado SIPROV, o registro também será vinculado à página e um
                            paciente será
                            criado automaticamente caso ainda não exista.</p>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-semibold"
                        :class="telemedicinaVinculados.length ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-gray-50 text-gray-500 border border-gray-200'">
                        <CheckCircle v-if="telemedicinaVinculados.length" class="w-4 h-4" />
                        <Users v-else class="w-4 h-4" />
                        {{ telemedicinaVinculados.length }} associado{{ telemedicinaVinculados.length !== 1 ?
                            's' : '' }}
                    </span>
                </div>

                <!-- Buscar / Filtrar -->
                <div class="space-y-3">
                    <div class="relative">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                        <input v-model="telemedicinaSearch" type="text"
                            placeholder="Filtrar vinculados por nome, CPF ou plano..."
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-sm text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all" />
                        <button v-if="telemedicinaSearch" type="button" @click="telemedicinaSearch = ''"
                            class="absolute inset-y-0 right-2 flex items-center text-gray-400 hover:text-gray-600 transition-colors">
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <div v-if="telemedicinaSearch && telemedicinaVinculados.length" class="text-xs text-gray-500">
                        {{ filteredTelemedicinaVinculados.length }} de {{ telemedicinaVinculados.length }}
                        resultado(s)
                    </div>
                </div>

                <!-- Itens vinculados -->
                <div v-if="filteredTelemedicinaVinculados.length" class="space-y-2">
                    <div v-for="item in filteredTelemedicinaVinculados" :key="item.id"
                        class="flex items-center gap-4 p-4 rounded-xl border border-gray-100 bg-gray-50/50 hover:bg-gray-50 hover:border-green-200 transition-colors group">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-900">{{ item.data?.title || '-' }}</p>
                            <p class="text-xs text-gray-500 mt-0.5 flex items-center gap-2 flex-wrap">
                                <template v-if="item.data?.cpf_cnpj">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-1 h-1 rounded-full bg-gray-400" />
                                        CPF: {{ item.data.cpf_cnpj }}
                                    </span>
                                </template>
                                <template v-if="item.data?.plano_label">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-1 h-1 rounded-full bg-gray-400" />
                                        {{ item.data.plano_label }}
                                    </span>
                                </template>
                                <template v-if="item.data?.options?.length">
                                    <span v-for="option in item.data.options" :key="option.value"
                                        class="inline-flex items-center gap-1">
                                        <span class="w-1 h-1 rounded-full bg-gray-400" />
                                        {{ option.label }}
                                    </span>
                                </template>
                            </p>
                        </div>
                        <button @click="unlinkTelemedicina(item)"
                            class="shrink-0 flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-red-600 hover:text-red-700 hover:bg-red-50 rounded-lg transition-all opacity-0 group-hover:opacity-100 focus:opacity-100"
                            title="Desvincular">
                            <Trash2 class="w-3.5 h-3.5" />
                            Desvincular
                        </button>
                    </div>
                </div>

                <div v-else class="text-center py-10">
                    <div class="w-14 h-14 mx-auto rounded-full flex items-center justify-center"
                        :class="telemedicinaVinculados.length ? 'bg-amber-50' : 'bg-gray-50'">
                        <Search v-if="telemedicinaVinculados.length" class="w-6 h-6 text-amber-400" />
                        <HeartPulse v-else class="w-6 h-6 text-gray-300" />
                    </div>
                    <p class="text-sm font-medium text-gray-700 mt-3" v-if="telemedicinaVinculados.length">
                        Nenhum resultado
                        para "{{ telemedicinaSearch }}"</p>
                    <p class="text-sm font-medium text-gray-700 mt-3" v-else>Nenhum associado vinculado</p>
                    <p class="text-xs text-gray-400 mt-1" v-if="telemedicinaVinculados.length">Tente outro termo
                        de busca.
                    </p>
                    <p class="text-xs text-gray-400 mt-1" v-else>Adicione associados da SIPROV para habilitar a
                        telemedicina.</p>
                </div>

                <!-- Ação principal: Adicionar -->
                <div class="pt-1">
                    <Button variant="primary" class="w-full" @click="openSiprovModal">
                        <Plus class="w-4 h-4 mr-2" />
                        Adicionar associado SIPROV
                    </Button>
                </div>
            </div>
        </div>

        <template #modais>
            <ConfirmDeleteModal :show="telemedicinaUnlinkModal" title="Desvincular associado"
                :message="telemedicinaUnlinkItem ? 'Deseja desvincular ' + telemedicinaUnlinkItem.data?.title + '?' : 'Deseja desvincular este item?'"
                warning-message="O paciente vinculado por este associado também será removido. Esta ação não pode ser desfeita."
                confirm-text="Sim, desvincular" cancel-text="Cancelar" :isProcessing="isUnlinkingTelemedicina"
                @close="closeUnlinkTelemedicina" @confirm="confirmUnlinkTelemedicina" />

            <!-- SIPROV Modal -->
            <div v-if="siprovModalOpen"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/40 backdrop-blur-sm">
                <div
                    class="mx-4 w-full max-w-6xl max-h-[80vh] rounded-2xl bg-white shadow-2xl border border-gray-100 flex flex-col">
                    <div class="flex items-center justify-between p-6 border-b border-gray-100">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">Vincular SIPROV</h3>
                            <p class="text-sm text-gray-500 mt-0.5">Busque e selecione registros do SIPROV para vincular a
                                este
                                parceiro.</p>
                            <div
                                class="mt-3 p-3 bg-cyan-50 border border-cyan-200 rounded-lg text-xs text-cyan-800 space-y-1.5">
                                <div class="flex items-start gap-2">
                                    <Info class="w-4 h-4 shrink-0 mt-0.5" />
                                    <span>Ao criar o vínculo, um <strong>paciente</strong> será gerado automaticamente com o
                                        CPF do
                                        associado e o status de registro <strong>Vínculo</strong>, caso ainda não
                                        exista.</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <Users class="w-4 h-4 shrink-0 mt-0.5" />
                                    <span>O paciente ficará disponível na seção <strong>Pacientes</strong> vinculado a este
                                        parceiro.</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <Layers class="w-4 h-4 shrink-0 mt-0.5" />
                                    <span v-if="planoVagas.length">
                                        Vagas por plano:
                                        <template v-for="(vaga, i) in planoVagas" :key="vaga.cod_plano">
                                            <strong>{{ vaga.label }}</strong> {{ vaga.disponivel }} de {{ vaga.quantidade }}<template v-if="i < planoVagas.length - 1"> · </template>
                                        </template>
                                    </span>
                                    <span v-else>
                                        Nenhum plano habilitado. Configure os planos na seção <Link :href="rotaSecao(tenant.id, 'planos')" class="font-semibold underline hover:no-underline">Planos</Link> antes de
                                        vincular associados.
                                    </span>
                                </div>
                            </div>
                        </div>
                        <button @click="siprovModalOpen = false"
                            class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition-colors">
                            <X class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="p-6 border-b border-gray-100">
                        <div class="relative">
                            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                            <input v-model="siprovSearch" type="text"
                                placeholder="Buscar por nome, CPF, e-mail ou código de integração..."
                                class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all"
                                @keyup.enter="searchSiprov(1)" />
                            <Button variant="primary" size="sm" class="absolute right-1.5 top-1/2 -translate-y-1/2"
                                :disabled="isSearchingSiprov" @click="searchSiprov(1)">
                                <Loader2 v-if="isSearchingSiprov" class="w-4 h-4 animate-spin" />
                                <Search v-else class="w-4 h-4" />
                            </Button>
                        </div>
                    </div>

                    <div v-if="siprovError"
                        class="mx-6 mt-3 p-4 rounded-lg text-sm font-medium bg-amber-100 text-amber-800 border border-amber-200">
                        {{ siprovError }}
                    </div>

                    <!-- Step indicator -->
                    <div class="flex items-center gap-2 px-6 pt-2">
                        <span class="flex items-center gap-1.5 text-xs font-medium"
                            :class="siprovSelected.length > 0 ? 'text-green-600' : 'text-cyan-600'">
                            <span class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold"
                                :class="siprovSelected.length > 0 ? 'bg-green-100 text-green-700' : 'bg-cyan-100 text-cyan-700'">1</span>
                            Buscar
                        </span>
                        <span class="text-gray-300">→</span>
                        <span class="flex items-center gap-1.5 text-xs font-medium"
                            :class="siprovSelected.length > 0 ? 'text-cyan-600' : 'text-gray-400'">
                            <span class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold"
                                :class="siprovSelected.length > 0 ? 'bg-cyan-100 text-cyan-700' : 'bg-gray-100 text-gray-500'">2</span>
                            Selecionar
                        </span>
                        <span class="text-gray-300">→</span>
                        <span class="flex items-center gap-1.5 text-xs font-medium text-gray-400">
                            <span
                                class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold bg-gray-100 text-gray-500">3</span>
                            Confirmar
                        </span>
                    </div>

                    <div class="flex-1 overflow-y-auto">
                        <div v-if="isSearchingSiprov" class="flex items-center justify-center py-16">
                            <Loader2 class="w-6 h-6 animate-spin text-cyan-500" />
                            <span class="ml-2 text-sm text-gray-500">Buscando associados...</span>
                        </div>

                        <template v-else-if="siprovResults.length">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0 z-10">
                                    <tr>
                                        <th class="w-10 px-4 py-3 text-left">
                                            <input type="checkbox" :checked="siprovSelected.length === siprovResults.length"
                                                @change="toggleSelectAllSiprov"
                                                class="w-4 h-4 text-cyan-600 bg-gray-100 border-gray-300 rounded focus:ring-cyan-500" />
                                        </th>
                                        <th
                                            class="px-3 py-3 text-left text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            #</th>
                                        <th
                                            class="px-3 py-3 text-left text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Associado</th>
                                        <th
                                            class="px-3 py-3 text-left text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            CPF/CNPJ</th>
                                        <th
                                            class="px-3 py-3 text-left text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Plano</th>
                                        <th
                                            class="px-3 py-3 text-left text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Benefício</th>
                                        <th
                                            class="px-3 py-3 text-left text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Cadastro</th>
                                        <th
                                            class="px-3 py-3 text-left text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Situação</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr v-for="item in siprovResults" :key="getSiprovKey(item)"
                                        class="hover:bg-gray-50 transition-colors cursor-pointer"
                                        :class="{ 'bg-cyan-50 hover:bg-cyan-100': siprovSelected.includes(getSiprovKey(item)) }"
                                        @click="toggleSiprovItem(item)">
                                        <td class="px-4 py-3" @click.stop>
                                            <input type="checkbox" :checked="siprovSelected.includes(getSiprovKey(item))"
                                                @change="toggleSiprovItem(item)"
                                                class="w-4 h-4 text-cyan-600 bg-gray-100 border-gray-300 rounded focus:ring-cyan-500" />
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-900 font-mono">
                                            #{{ item.codPessoa }}
                                        </td>
                                        <td class="px-3 py-3 text-sm">
                                            <div
                                                class="font-medium text-gray-900 group-hover:text-cyan-600 transition-colors">
                                                {{ item.nomePessoa }}
                                            </div>
                                            <div class="text-xs text-gray-500 truncate max-w-xs mt-0.5">
                                                {{ item.email || 'Sem e-mail' }}
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-700">
                                            {{ item.cpfCnpj || '-' }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-sm">
                                            <span v-for="(plano, pIdx) in item.planos" :key="pIdx"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100 mr-1 mb-1">
                                                <FileText class="w-3 h-3" />
                                                {{ plano.nome }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-600">
                                            #{{ item.codBeneficio }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-500">
                                            <div>{{ item.dataCadastro || '-' }}</div>
                                            <div v-if="item.dataAdesao" class="text-xs text-gray-400">Adesão: {{
                                                item.dataAdesao }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-sm">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700 border border-green-200">
                                                <CheckCircle class="w-3.5 h-3.5" />
                                                {{ item.situacao }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <div v-if="siprovResults.length && (siprovPage > 1 || siprovHasNext)"
                                class="flex items-center justify-between px-6 py-3 border-t border-gray-100 bg-white">
                                <div class="text-sm text-gray-500">
                                    Página {{ siprovPage }} · {{ siprovTotal }} resultado(s)
                                </div>
                                <div class="flex items-center gap-2">
                                    <Button variant="outline" size="sm" :disabled="siprovPage <= 1 || isSearchingSiprov"
                                        @click="goToSiprovPage(siprovPage - 1)">
                                        Anterior
                                    </Button>
                                    <Button variant="outline" size="sm" :disabled="!siprovHasNext || isSearchingSiprov"
                                        @click="goToSiprovPage(siprovPage + 1)">
                                        Próxima
                                    </Button>
                                </div>
                            </div>
                        </template>

                        <div v-else class="text-center py-16 text-gray-500">
                            <Search class="w-10 h-10 mx-auto text-gray-300 mb-3" />
                            <p class="text-sm" v-if="siprovSearch">Nenhum resultado encontrado.</p>
                            <p class="text-sm" v-else>Digite algo para buscar registros SIPROV.</p>
                        </div>
                    </div>

                    <div v-if="siprovCotaErros.length"
                        class="px-4 py-3 border-t border-red-200 bg-red-50 text-xs text-red-700 space-y-1">
                        <div v-for="erro in siprovCotaErros" :key="erro" class="flex items-start gap-2">
                            <AlertCircle class="w-4 h-4 shrink-0" />
                            <span>{{ erro }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between p-4 border-t border-gray-100 bg-gray-50/50"
                        :class="{ 'bg-cyan-50/70 border-cyan-200': siprovSelected.length > 0 }">
                        <span class="text-sm font-medium"
                            :class="siprovSelected.length > 0 ? 'text-cyan-800' : 'text-gray-500'">
                            <template v-if="siprovSelected.length > 0">
                                <CheckCircle class="w-4 h-4 inline-block mr-1.5" />
                                {{ siprovSelected.length }} associado{{ siprovSelected.length !== 1 ? 's' : '' }}
                                selecionado{{ siprovSelected.length !== 1 ? 's' : '' }}
                            </template>
                            <template v-else>
                                {{ siprovResults.length }} resultado(s)
                            </template>
                        </span>
                        <div class="flex items-center gap-2">
                            <Button variant="secondary" @click="siprovModalOpen = false">
                                Cancelar
                            </Button>
                            <Button variant="primary" :disabled="!siprovSelected.length || isSavingSiprov || siprovCotaErros.length > 0"
                                @click="vincularSiprov">
                                <Loader2 v-if="isSavingSiprov" class="w-4 h-4 mr-2 animate-spin" />
                                <Plus v-else class="w-4 h-4 mr-2" />
                                Vincular {{ siprovSelected.length || '' }}
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </PaginaParceiroLayout>
</template>
