<script setup>
/**
 * Página do parceiro › Formulários: vincular formulários, prazo de expiração e remover vínculo.
 */
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal.vue'
import FormLinkedCard from '@/Components/Cards/FormLinkedCard.vue'
import FormSelectorDialog from '@/Components/FormSelectorDialog.vue'
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'
import { Button } from '@/Components/ui/button'
import { usePaginaForms } from '@/Composables/Pagina/usePaginaForms'
import { usePaginaTenant } from '@/Composables/Pagina/usePaginaTenant'
import { FileText } from 'lucide-vue-next'

const props = defineProps({
    tenant: { type: Object, required: true },
    forms: { type: Array, default: () => [] },
    fomrs_tenants: { type: Array, default: () => [] },
})

// Sem configuração gerada (detail) o parceiro ainda não pode receber formulários.
const { detail } = usePaginaTenant(props)

const {
    availableForms,
    dialogOpen,
    selectedFormIds,
    isSavingForms,
    confirmDialogOpen,
    isRemoving,
    syncForms,
    handleUpdateExpiresAt,
    openRemoveLinkDialog,
    closeRemoveLinkDialog,
    confirmRemoveLink,
} = usePaginaForms(props)
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant" secao="formularios">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold flex items-center gap-2">
                            <FileText class="w-5 h-5 text-cyan-500" />
                            Formulários Vinculados
                        </h2>

                        <p class="text-sm text-gray-500 mt-1">
                            Gerencie os formulários associados a este tenant.
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="badge badge-info badge-outline">
                            {{ fomrs_tenants.length }} formulário(s)
                        </span>

                        <Button v-if="detail" variant="primary" :disabled="isSavingForms"
                            @click="dialogOpen = true">
                            Adicionar
                        </Button>
                    </div>
                </div>

                <div v-if="fomrs_tenants.length" class="space-y-4">
                    <FormLinkedCard v-for="item in fomrs_tenants" :key="item.id" :item="item" :tenant="tenant"
                        @update:expiresAt="handleUpdateExpiresAt" @remove:link="openRemoveLinkDialog" />
                </div>

                <div v-else class="text-center py-10 text-gray-500">
                    Nenhum formulário vinculado.
                </div>
            </div>
        </div>

        <template #modais>
            <FormSelectorDialog v-model:open="dialogOpen" v-model="selectedFormIds" :forms="availableForms"
                @confirm="syncForms" />

            <ConfirmDeleteModal :show="confirmDialogOpen" title="Remover vínculo" message="Deseja remover esse vínculo?"
                confirm-text="Sim, remover" cancel-text="Cancelar" :isProcessing="isRemoving" @close="closeRemoveLinkDialog"
                @confirm="confirmRemoveLink" />
        </template>
    </PaginaParceiroLayout>
</template>
