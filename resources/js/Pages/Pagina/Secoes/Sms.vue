<script setup>
/**
 * Página do parceiro › Templates SMS: mensagens enviadas aos pacientes do parceiro.
 */
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal.vue'
import MenuAcoes from '@/Components/MenuAcoes.vue'
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'
import SmsTemplateModal from '@/Components/SmsTemplateModal.vue'
import { Button } from '@/Components/ui/button'
import { usePaginaSms } from '@/Composables/Pagina/usePaginaSms'
import { MessageSquare, Pencil, Plus, Trash2 } from 'lucide-vue-next'

const props = defineProps({
    tenant: { type: Object, required: true },
    smsTemplates: { type: Array, default: () => [] },
    allTenants: { type: Array, default: () => [] },
})

const {
    smsModalOpen,
    smsModalTemplate,
    smsDeleteModal,
    smsDeleteItem,
    isDeletingSms,
    openSmsModal,
    closeSmsModal,
    deleteSmsTemplate,
    closeSmsDeleteModal,
    confirmDeleteSmsTemplate,
} = usePaginaSms()
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant" secao="sms">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold flex items-center gap-2">
                            <MessageSquare class="w-5 h-5 text-cyan-500" />
                            Templates SMS
                        </h2>
                        <p class="text-sm text-gray-500 mt-1">Gerencie as mensagens enviadas por SMS aos
                            pacientes.</p>
                    </div>
                    <Button variant="primary" @click="openSmsModal()">
                        <Plus class="w-4 h-4 mr-1" />
                        Novo Template
                    </Button>
                </div>

                <div v-if="props.smsTemplates.length === 0"
                    class="bg-white p-12 rounded-xl border border-gray-200 text-center">
                    <div
                        class="w-16 h-16 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <MessageSquare class="w-8 h-8 text-gray-400" />
                    </div>
                    <p class="text-lg font-medium text-gray-900">Nenhum template SMS</p>
                    <p class="text-sm text-gray-500 mt-1">Crie um template para enviar mensagens automáticas aos
                        pacientes.
                    </p>
                </div>

                <div v-else class="space-y-4">
                    <div v-for="template in props.smsTemplates" :key="template.id"
                        class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-2">
                                    <h4 class="text-sm font-semibold text-gray-900">{{ template.name }}</h4>
                                    <span :class="['px-2 py-0.5 rounded-full text-xs font-medium',
                                        template.is_active
                                            ? 'bg-green-100 text-green-700 border border-green-200'
                                            : 'bg-gray-100 text-gray-500 border border-gray-200']">
                                        {{ template.is_active ? 'Ativo' : 'Inativo' }}
                                    </span>
                                </div>
                                <p class="text-sm text-gray-600 whitespace-pre-line">{{ template.message }}</p>
                                <div class="flex items-center gap-3 mt-3 text-xs text-gray-400">
                                    <span>Atualizado: {{ new
                                        Date(template.updated_at).toLocaleDateString('pt-BR') }}</span>
                                </div>
                            </div>
                            <MenuAcoes class="-mr-2 -mt-2" :nome="template.name" :itens="[
                                { rotulo: 'Editar template', icone: Pencil, acao: () => openSmsModal(template) },
                                { rotulo: 'Remover template', icone: Trash2, variante: 'perigo', separador: true, acao: () => deleteSmsTemplate(template) },
                            ]" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <template #modais>
            <ConfirmDeleteModal :show="smsDeleteModal" title="Remover template SMS"
                :message="smsDeleteItem ? `Deseja remover o template '${smsDeleteItem.name}'?` : 'Deseja remover este template?'"
                confirm-text="Sim, remover" cancel-text="Cancelar" :isProcessing="isDeletingSms"
                @close="closeSmsDeleteModal" @confirm="confirmDeleteSmsTemplate" />

            <SmsTemplateModal :show="smsModalOpen" :template="smsModalTemplate" event="patient.created"
                :tenants="(allTenants || []).filter((t) => t.id === tenant.id)" :fixed-tenant-id="tenant.id"
                @close="closeSmsModal" />
        </template>
    </PaginaParceiroLayout>
</template>
