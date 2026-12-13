<script setup>
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import OpcaoConfig from "@/Components/Configuracao/OpcaoConfig.vue";
import SecaoConfig from "@/Components/Configuracao/SecaoConfig.vue";
import { AlertTriangle, Briefcase, Handshake, LayoutGrid, TicketPercent } from "lucide-vue-next";

/**
 * Módulos opcionais do painel do parceiro (aba Configuração da página do parceiro).
 * Cada chave salva na hora; desligado, o módulo some do menu do parceiro.
 */
const props = defineProps({
    tenantId: { type: [String, Number], required: true },
    // [{ key, label, descricao, habilitado }]
    modulos: { type: Array, default: () => [] },
});

const ICONES = { servicos: Briefcase, convenios: Handshake, cupons_beneficio: TicketPercent };

const salvando = ref(null);

const alternar = (modulo, habilitado) => {
    salvando.value = modulo.key;
    router.put(route("pagina.configuracao.modulos", [props.tenantId, modulo.key]), { habilitado }, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => (salvando.value = null),
    });
};

const estado = (key) => props.modulos.find((m) => m.key === key)?.habilitado ?? false;

// Cupom de benefício precisa de um convênio ou serviço para apontar.
const cuponsSemBase = computed(() => estado("cupons_beneficio") && !estado("convenios") && !estado("servicos"));
</script>

<template>
    <SecaoConfig :icone="LayoutGrid" titulo="Módulos do parceiro"
        descricao="Escolha o que aparece no painel deste parceiro. Desligado, o módulo some do menu dele.">
        <OpcaoConfig v-for="modulo in modulos" :key="modulo.key" :icone="ICONES[modulo.key] ?? LayoutGrid"
            :titulo="modulo.label" :descricao="modulo.descricao" :ativo="modulo.habilitado"
            :salvando="salvando === modulo.key" @alternar="(valor) => alternar(modulo, valor)" />

        <template #rodape>
            <p v-if="cuponsSemBase" role="status"
                class="mt-4 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                Cupons de benefício está ligado, mas Convênios e Serviços estão desligados. O parceiro não vai conseguir criar cupons novos.
            </p>
        </template>
    </SecaoConfig>
</template>
