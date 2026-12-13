<script setup>
/**
 * Página do parceiro › Logos: envio e remoção da logo da página pública e do painel.
 */
import { ref, watch } from 'vue'
import EbaLogo from '@/Components/Ebas/EbaLogo.vue'
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'

const props = defineProps({
    tenant: { type: Object, required: true },
    arquivos: { type: Array, default: () => [] },
})

// Cópia local: o EbaLogo atualiza a lista na hora, sem esperar o recarregamento.
const arquivosLocal = ref([...props.arquivos])

watch(() => props.arquivos, (novos) => {
    arquivosLocal.value = [...novos]
})
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant" secao="logos">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <EbaLogo :tenant-id="tenant.id" :upload-url="route('pagina.configuracao.logo.store', tenant.id)" :delete-url="route('pagina.configuracao.logo.destroy', tenant.id)" v-model:list="arquivosLocal" />
        </div>
    </PaginaParceiroLayout>
</template>
