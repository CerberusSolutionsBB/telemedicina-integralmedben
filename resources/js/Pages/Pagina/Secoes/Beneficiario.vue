<script setup>
/**
 * Página do parceiro › Beneficiário: o que o beneficiário pode fazer e o teto de desconto dos cupons.
 */
import EbaBeneficiario from '@/Components/Ebas/EbaBeneficiario.vue'
import EbaCupomTeto from '@/Components/Ebas/EbaCupomTeto.vue'
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'

defineProps({
    tenant: { type: Object, required: true },
    // Ações do CRUD de beneficiários habilitadas: { create, edit, delete, status }
    beneficiarioPermissoes: { type: Object, default: () => ({ create: true, edit: false, delete: false, status: false }) },
    // Teto (%) dos cupons do parceiro; null = parceiro sem cupons.
    cupomTeto: { type: Number, default: null },
})
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant" secao="beneficiario">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="space-y-8">
                <EbaBeneficiario :tenant-id="tenant.id" :permissoes="beneficiarioPermissoes" />
                <EbaCupomTeto :tenant-id="tenant.id" :teto="cupomTeto" />
            </div>
        </div>
    </PaginaParceiroLayout>
</template>
