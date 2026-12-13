<script setup>
/**
 * Bloco da aba Configuração: cabeçalho (ícone, título, descrição) e a lista de opções.
 * Os itens vão no slot padrão (normalmente <OpcaoConfig>); avisos no slot "rodape".
 */
defineProps({
    icone: { type: [Object, Function], required: true },
    titulo: { type: String, required: true },
    descricao: { type: String, default: '' },
});
</script>

<template>
    <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
        <div class="flex items-start gap-3">
            <div class="rounded-lg bg-cyan-50 p-3">
                <component :is="icone" class="h-6 w-6 text-cyan-700" aria-hidden="true" />
            </div>
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-gray-900">{{ titulo }}</h3>
                <p v-if="descricao" class="mt-0.5 text-sm text-gray-600">{{ descricao }}</p>
            </div>
        </div>

        <ul class="mt-5 divide-y divide-gray-100 rounded-lg border border-gray-200">
            <slot />
        </ul>

        <slot name="rodape" />
    </section>
</template>
