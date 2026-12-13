<script setup>
/**
 * Página do parceiro › Pacientes: busca, filtro por situação do registro e paginação.
 */
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'
import { Button } from '@/Components/ui/button'
import {
    usePaginaPatients,
    formatCpf,
    formatDateShort,
    patientSexoIcon,
    patientSexoColor,
    registroLabel,
    registroColor,
    registroIcon,
} from '@/Composables/Pagina/usePaginaPatients'
import { ChevronLeft, ChevronRight, Search, Users } from 'lucide-vue-next'

const props = defineProps({
    tenant: { type: Object, required: true },
    patients: { type: Array, default: () => [] },
})

const {
    patientSearch,
    patientPage,
    registroFiltro,
    totaisPorRegistro,
    alternarRegistro,
    filteredPatients,
    paginatedPatients,
    totalPatientPages,
    showingFrom,
    showingTo,
    patientPageLinks,
    goToPatientPage,
} = usePaginaPatients(props)
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant" secao="pacientes">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold flex items-center gap-2 text-gray-800">
                            <Users class="w-5 h-5 text-cyan-500" />
                            Pacientes
                        </h2>
                        <p class="text-sm text-gray-500 mt-0.5">
                            Beneficiário cadastrados neste parceiro.
                        </p>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-semibold"
                        :class="patients.length ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' : 'bg-gray-50 text-gray-500 border border-gray-200'">
                        <Users class="w-4 h-4" />
                        {{ patients.length }} paciente{{ patients.length !== 1 ? 's' : '' }}
                    </span>
                </div>

                <!-- Totalizadores por origem do registro -->
                <div v-if="patients.length" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <button type="button" :aria-pressed="!registroFiltro"
                        class="rounded-xl border p-4 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500"
                        :class="!registroFiltro ? 'border-cyan-300 bg-cyan-50' : 'border-gray-200 bg-white hover:bg-gray-50'"
                        @click="registroFiltro = ''; patientPage = 1">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total de pacientes</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ patients.length }}</p>
                        <p class="text-xs text-gray-500">todas as origens</p>
                    </button>

                    <button v-for="card in totaisPorRegistro" :key="card.key" type="button"
                        :aria-pressed="registroFiltro === card.key"
                        :title="registroFiltro === card.key ? 'Remover filtro' : 'Filtrar por esta origem'"
                        class="rounded-xl border p-4 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500"
                        :class="registroFiltro === card.key ? 'border-cyan-300 bg-cyan-50' : 'border-gray-200 bg-white hover:bg-gray-50'"
                        @click="alternarRegistro(card.key)">
                        <p class="flex items-center gap-1.5 truncate text-xs font-medium uppercase tracking-wide text-gray-500">
                            <span aria-hidden="true">{{ registroIcon(card.key) }}</span>
                            {{ card.label }}
                        </p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ card.total }}</p>
                        <p class="text-xs text-gray-500">
                            {{ patients.length ? Math.round((card.total / patients.length) * 100) : 0 }}% do total
                        </p>
                    </button>
                </div>

                <div v-if="patients.length">
                    <div class="relative w-full">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                        <input v-model="patientSearch" type="text" placeholder="Buscar paciente..."
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-gray-200 bg-white text-sm text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all"
                            @input="patientPage = 1" />
                        <button v-if="patientSearch" type="button" @click="patientSearch = ''"
                            class="absolute inset-y-0 right-2 flex items-center text-gray-400 hover:text-gray-600 transition-colors">
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <div v-if="patientSearch || registroFiltro" class="text-xs text-gray-500 mt-2">
                        {{ filteredPatients.length }} de {{ patients.length }} resultado(s)
                    </div>

                    <div class="border rounded-xl border-gray-200 bg-white shadow-sm overflow-hidden mt-3">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-3 py-3 text-center text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Código</th>
                                        <th
                                            class="px-3 py-3 text-left text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Nome</th>
                                        <th
                                            class="px-3 py-3 text-center text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            CPF</th>
                                        <th
                                            class="px-3 py-3 text-center text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Email</th>
                                        <th
                                            class="px-3 py-3 text-center text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Sexo</th>
                                        <th
                                            class="px-3 py-3 text-center text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Nascimento</th>
                                        <th
                                            class="px-3 py-3 text-center text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Status</th>
                                        <th
                                            class="px-3 py-3 text-center text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Registro</th>
                                        <th
                                            class="px-3 py-3 text-center text-xs font-semibold uppercase text-gray-500 tracking-wider">
                                            Cadastro</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr v-for="patient in paginatedPatients" :key="patient.id"
                                        class="even:bg-gray-50/50 hover:bg-cyan-50/30 transition-colors">
                                        <td class="px-3 py-3 text-center">
                                            <span
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-gray-100 text-xs font-bold text-gray-600">
                                                {{ patient.id }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-sm">
                                            <span class="font-semibold text-gray-900">{{ patient.nome || '—'
                                                }}</span>
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            <span class="font-mono text-xs bg-gray-50 px-2 py-1 rounded">{{
                                                formatCpf(patient.cpf) }}</span>
                                        </td>
                                        <td class="px-3 py-3 text-center text-sm text-gray-600">
                                            {{ patient.email || '—' }}
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            <span v-if="patient.sexo"
                                                :class="['inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold', patientSexoColor(patient.sexo)]">
                                                {{ patientSexoIcon(patient.sexo) }}
                                            </span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                        <td
                                            class="px-3 py-3 text-center text-sm text-gray-600 whitespace-nowrap">
                                            {{ patient.data_nascimento || '—' }}
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            <span v-if="patient.status"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700 border border-green-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-green-500" />
                                                Ativo
                                            </span>
                                            <span v-else
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-red-500" />
                                                Inativo
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            <span v-if="patient.status_registro"
                                                :class="['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium', registroColor(patient.status_registro)]">
                                                <span class="text-[10px]">{{
                                                    registroIcon(patient.status_registro) }}</span>
                                                {{ registroLabel(patient.status_registro) }}
                                            </span>
                                            <span v-else class="text-gray-300 text-xs">—</span>
                                        </td>
                                        <td
                                            class="px-3 py-3 text-center text-sm text-gray-500 whitespace-nowrap">
                                            {{ formatDateShort(patient.created_at) || '—' }}
                                        </td>
                                    </tr>
                                    <tr v-if="!paginatedPatients.length">
                                        <td colspan="9" class="text-center py-12 text-gray-400 text-sm">
                                            Nenhum paciente encontrado para "{{ patientSearch }}"
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="flex items-center justify-between px-4 py-3 border-t border-gray-100">
                            <div class="text-sm text-gray-500">
                                Mostrando {{ showingFrom }} a {{ showingTo }} de {{ filteredPatients.length }}
                                resultados
                            </div>
                            <div v-if="totalPatientPages > 1" class="flex gap-1">
                                <Button variant="outline" size="sm" class="px-2 py-1 text-sm h-8"
                                    :disabled="patientPage <= 1" @click="goToPatientPage(patientPage - 1)">
                                    <ChevronLeft class="w-4 h-4" />
                                </Button>
                                <Button v-for="link in patientPageLinks"
                                    :key="link.page ?? 'dots-' + link.label"
                                    :variant="link.active ? 'primary' : 'outline'"
                                    :disabled="link.page === null" size="sm" class="px-3 py-1 text-sm h-8"
                                    @click="link.page && goToPatientPage(link.page)">
                                    {{ link.label }}
                                </Button>
                                <Button variant="outline" size="sm" class="px-2 py-1 text-sm h-8"
                                    :disabled="patientPage >= totalPatientPages"
                                    @click="goToPatientPage(patientPage + 1)">
                                    <ChevronRight class="w-4 h-4" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="text-center py-16 text-gray-500">
                    <div
                        class="w-16 h-16 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <Users class="w-8 h-8 text-gray-400" />
                    </div>
                    <p class="text-lg font-medium text-gray-900">Nenhum paciente</p>
                    <p class="text-sm text-gray-500 mt-1">Nenhum paciente cadastrado neste parceiro.</p>
                </div>
            </div>
        </div>
    </PaginaParceiroLayout>
</template>
