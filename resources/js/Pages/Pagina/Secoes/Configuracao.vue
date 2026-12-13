<script setup>
/**
 * Página do parceiro › Configuração: módulos do painel, opções de paciente/cartão e templates de SMS.
 */
import { router } from '@inertiajs/vue3'
import OpcaoConfig from '@/Components/Configuracao/OpcaoConfig.vue'
import SecaoConfig from '@/Components/Configuracao/SecaoConfig.vue'
import EbaModulos from '@/Components/Ebas/EbaModulos.vue'
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'
import { rotaSecao } from '@/Composables/Pagina/secoes'
import { usePaginaConfig, useTenantToggle } from '@/Composables/Pagina/usePaginaConfig'
import { ArrowRight, CreditCard, MessageSquare, RefreshCw, Settings, Sparkles, UserRound } from 'lucide-vue-next'

const props = defineProps({
    tenant: { type: Object, required: true },
    // Módulos opcionais do painel do parceiro: [{ key, label, descricao, habilitado }]
    modulosParceiro: { type: Array, default: () => [] },
    statusFormularioDinamico: { type: Boolean, default: false },
    cartaoPacienteEnabled: { type: Boolean, default: false },
    cartaoDinamicoEnabled: { type: Boolean, default: false },
    smsTemplates: { type: Array, default: () => [] },
})

const {
    isTogglingStatus,
    toggleStatusFormularioDinamico,
    isTogglingCartaoPaciente,
    toggleCartaoPaciente,
} = usePaginaConfig(props)

const { isToggling: isTogglingCartaoDinamico, toggle: toggleCartaoDinamico } =
    useTenantToggle(props, 'pagina.configuracao.cartao-dinamico.toggle', 'cartaoDinamicoEnabled')

const irParaSecao = (slug) => router.visit(rotaSecao(props.tenant.id, slug))
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant" secao="configuracao">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="space-y-5">
                <div>
                    <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                        <Settings class="h-5 w-5 text-cyan-700" aria-hidden="true" />
                        Configuração
                    </h2>
                    <p class="mt-1 text-sm text-gray-600">Ligue ou desligue o que este parceiro usa. Cada chave salva na hora.</p>
                </div>

                <EbaModulos :tenant-id="tenant.id" :modulos="modulosParceiro" />

                <SecaoConfig :icone="UserRound" titulo="Pacientes e cartões"
                    descricao="Como o cadastro do paciente se atualiza e quais cartões ficam disponíveis na lista de pacientes.">
                    <OpcaoConfig :icone="RefreshCw" titulo="Formulário dinâmico"
                        descricao="O cadastro do paciente é atualizado automaticamente conforme as respostas do formulário vinculado."
                        :ativo="!!statusFormularioDinamico" :salvando="isTogglingStatus"
                        texto-ativo="Ligado: o cadastro acompanha as novas respostas"
                        texto-inativo="Desligado: novas respostas não alteram o cadastro"
                        @alternar="toggleStatusFormularioDinamico" />

                    <OpcaoConfig :icone="CreditCard" titulo="Cartão do paciente"
                        descricao="Mostra o botão “Gerar cartão” na lista de pacientes, para pacientes atuais e novos cadastros."
                        :ativo="!!cartaoPacienteEnabled" :salvando="isTogglingCartaoPaciente"
                        texto-ativo="Ligado: o botão aparece na lista de pacientes"
                        texto-inativo="Desligado: o botão não aparece"
                        @alternar="toggleCartaoPaciente" />

                    <OpcaoConfig :icone="Sparkles" titulo="Cartão dinâmico"
                        descricao="Mostra o botão “Cartão dinâmico”, com a identidade visual do parceiro, ao lado do “Gerar cartão”."
                        :ativo="!!cartaoDinamicoEnabled" :salvando="isTogglingCartaoDinamico"
                        texto-ativo="Ligado: o botão aparece na lista de pacientes"
                        texto-inativo="Desligado: o botão não aparece"
                        @alternar="toggleCartaoDinamico">
                        <button type="button" @click="irParaSecao('cartao-dinamico')"
                            class="mt-1 inline-flex min-h-11 items-center gap-1 rounded text-sm font-medium text-cyan-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 sm:min-h-0">
                            Configurar cores, logo e imagens
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </OpcaoConfig>
                </SecaoConfig>

                <SecaoConfig :icone="MessageSquare" titulo="Mensagens SMS"
                    descricao="Templates vinculados a este parceiro. Só os ativos são enviados ao paciente.">
                    <OpcaoConfig v-for="template in props.smsTemplates" :key="template.id" :icone="MessageSquare"
                        :titulo="template.name" :descricao="template.message" :ativo="!!template.is_active" :alternavel="false"
                        texto-ativo="Ativo: enviado ao paciente" texto-inativo="Inativo: não é enviado" />

                    <li v-if="!props.smsTemplates.length" class="p-6 text-center">
                        <MessageSquare class="mx-auto h-8 w-8 text-gray-500" aria-hidden="true" />
                        <p class="mt-2 text-sm font-medium text-gray-900">Nenhum template vinculado</p>
                        <p class="mt-1 text-sm text-gray-600">Crie ou vincule um template para enviar SMS aos pacientes.</p>
                    </li>

                    <template #rodape>
                        <button type="button" @click="irParaSecao('sms')"
                            class="mt-4 inline-flex min-h-11 items-center gap-1 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900">
                            Gerenciar templates SMS
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </template>
                </SecaoConfig>
            </div>
        </div>
    </PaginaParceiroLayout>
</template>
