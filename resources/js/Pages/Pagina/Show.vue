<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'
import PomponeteLink from '@/Components/PomponeteLink.vue'
import UserBadge from '@/Components/UserBadge.vue'
import { formatDateTime } from '@/Composables/Pagina/helpers'
import { SECOES, rotaSecao } from '@/Composables/Pagina/secoes'
import { usePaginaTenant } from '@/Composables/Pagina/usePaginaTenant'
import { Calendar, ChevronDown, ChevronRight, Copy, ExternalLink, Globe } from 'lucide-vue-next'

/**
 * Painel do parceiro: um cartão por seção (cada uma abre a sua página) e os dados do parceiro.
 */
const props = defineProps({
    tenant: { type: Object, required: true },
    // Contagens/estados de cada seção: { formularios, sms, telemedicina, planos, pacientes, logo, cartaoDinamico }
    indicadores: { type: Object, default: () => ({}) },
    // Módulos opcionais do painel do parceiro: [{ key, label, descricao, habilitado }]
    modulosParceiro: { type: Array, default: () => [] },
})

const { detail, user, domains, tenantName, tenantSlug, copyToClipboard } = usePaginaTenant(props)

// Aberto/fechado fica guardado no navegador e vale para todos os parceiros.
const CHAVE_DADOS = 'pagina:dados-parceiro-abertos'

const lerDadosAbertos = () => {
    try {
        return localStorage.getItem(CHAVE_DADOS) === '1'
    } catch {
        return false
    }
}

const dadosAbertos = ref(lerDadosAbertos())

const lembrarDados = (aberto) => {
    dadosAbertos.value = aberto
    try {
        localStorage.setItem(CHAVE_DADOS, aberto ? '1' : '0')
    } catch {
        // Sem storage (aba privada): vale só até sair da página.
    }
}

// Linha do resumo, visível com o bloco fechado.
const resumoDados = computed(() => [
    detail.value?.code && `Código ${detail.value.code}`,
    detail.value?.sigla && `Sigla ${detail.value.sigla}`,
    props.tenant.tenant_domain,
    user.value?.name && `Responsável: ${user.value.name}`,
].filter(Boolean).join(' · ') || 'Domínio, banco, código e responsável')

const qtd = (n, um, varios, vazio) => (n ? `${n} ${n === 1 ? um : varios}` : vazio)

// Indicador de cada seção; sem nada configurado o cartão fica tracejado.
const resumo = computed(() => {
    const i = props.indicadores
    const ligados = props.modulosParceiro.filter((m) => m.habilitado).length

    return {
        formularios: [qtd(i.formularios, 'formulário vinculado', 'formulários vinculados', 'Nenhum formulário'), i.formularios > 0],
        sms: [qtd(i.sms, 'template', 'templates', 'Nenhum template'), i.sms > 0],
        telemedicina: [qtd(i.telemedicina, 'associado vinculado', 'associados vinculados', 'Nenhum associado'), i.telemedicina > 0],
        planos: [qtd(i.planos, 'plano contratado', 'planos contratados', 'Nenhum plano'), i.planos > 0],
        pacientes: [qtd(i.pacientes, 'paciente', 'pacientes', 'Nenhum paciente'), i.pacientes > 0],
        beneficiario: ['Permissões e teto de desconto', true],
        logos: [i.logo ? 'Logo enviada' : 'Sem logo', !!i.logo],
        'cartao-dinamico': [i.cartaoDinamico ? 'Ligado' : 'Desligado', !!i.cartaoDinamico],
        configuracao: [props.modulosParceiro.length ? `${ligados} de ${props.modulosParceiro.length} módulos ligados` : 'Módulos e opções', true],
    }
})

const secoes = computed(() => SECOES.map((secao) => {
    const [texto, ativo] = resumo.value[secao.slug]
    return { ...secao, resumo: texto, ativo, href: rotaSecao(props.tenant.id, secao.slug) }
}))
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant">
        <section aria-labelledby="titulo-secoes" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <h2 id="titulo-secoes" class="text-lg font-semibold text-gray-900">Seções</h2>
            <p class="mt-1 text-sm text-gray-600">Abra uma seção para ver e editar.</p>

            <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <li v-for="item in secoes" :key="item.slug">
                    <Link :href="item.href"
                        class="group flex h-full items-start gap-3 rounded-xl border bg-white p-4 transition-colors duration-150 hover:border-cyan-300 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 motion-reduce:transition-none"
                        :class="item.ativo ? 'border-gray-200' : 'border-dashed border-gray-300'">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-lg"
                            :class="item.ativo ? 'bg-cyan-50 text-cyan-700' : 'bg-gray-100 text-gray-500'">
                            <component :is="item.icon" class="h-5 w-5" aria-hidden="true" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-gray-900">{{ item.label }}</span>
                            <span class="block text-sm text-gray-600">{{ item.descricao }}</span>
                            <span class="mt-1.5 block text-sm font-medium" :class="item.ativo ? 'text-gray-900' : 'text-gray-500'">{{ item.resumo }}</span>
                        </span>
                        <ChevronRight class="mt-0.5 h-5 w-5 shrink-0 text-gray-400 transition-transform duration-150 group-hover:translate-x-0.5 group-hover:text-cyan-700 motion-reduce:transition-none" aria-hidden="true" />
                    </Link>
                </li>
            </ul>
        </section>

        <!-- Dados do parceiro: recolhidos por padrão (consulta rara); <details> abre pelo teclado. -->
        <details class="group rounded-2xl border border-gray-200 bg-white shadow-sm" :open="dadosAbertos"
            @toggle="lembrarDados($event.target.open)">
            <summary
                class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 rounded-2xl p-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 sm:p-6 [&::-webkit-details-marker]:hidden">
                <span class="min-w-0">
                    <h2 class="text-lg font-semibold text-gray-900">Dados do parceiro</h2>
                    <span class="mt-0.5 block truncate text-sm text-gray-600">{{ resumoDados }}</span>
                </span>
                <span class="inline-flex shrink-0 items-center gap-1 text-sm font-medium text-cyan-700">
                    <span class="group-open:hidden">Mostrar</span>
                    <span class="hidden group-open:inline">Ocultar</span>
                    <ChevronDown class="h-5 w-5 transition-transform duration-150 group-open:rotate-180 motion-reduce:transition-none" aria-hidden="true" />
                </span>
            </summary>

            <div class="border-t border-gray-100 p-4 sm:p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="text-xs uppercase tracking-wide text-gray-500">
                            Nome/Descrição
                        </label>

                        <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50">
                            {{ tenantName }}
                        </div>
                    </div>

                    <div>
                        <label class="text-xs uppercase tracking-wide text-gray-500">
                            Slug
                        </label>

                        <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50">
                            {{ tenantSlug }}
                        </div>
                    </div>

                    <div>
                        <label class="text-xs uppercase tracking-wide text-gray-500">
                            Banco do Tenant
                        </label>

                        <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50 break-words">
                            {{ tenant.tenancy_db_name || '-' }}
                        </div>
                    </div>

                    <div>
                        <label class="text-xs uppercase tracking-wide text-gray-500">
                            Domínio Principal
                        </label>

                        <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50 break-words">
                            {{ tenant.tenant_domain || '-' }}
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label class="text-xs uppercase tracking-wide text-gray-500">
                            URL
                        </label>

                        <div
                            class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <PomponeteLink v-if="tenant.url" :url="tenant.url" :label="tenant.url" />

                            <span v-else>-</span>

                            <div v-if="tenant.url" class="flex gap-2">
                                <button class="btn btn-sm btn-ghost" title="Copiar link"
                                    @click="copyToClipboard(tenant.url)">
                                    <Copy class="w-4 h-4" />
                                </button>

                                <a :href="tenant.url" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-sm btn-ghost" title="Acessar tenant">
                                    <ExternalLink class="w-4 h-4" />
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label class="text-xs uppercase tracking-wide text-gray-500">
                            Domínios ({{ domains.length }})
                        </label>

                        <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50">
                            <ul v-if="domains.length" class="space-y-2">
                                <li v-for="domain in domains" :key="domain.id || domain.domain"
                                    class="flex items-center gap-2 break-all">
                                    <Globe class="w-4 h-4 text-cyan-500 shrink-0" />
                                    {{ domain.domain }}
                                </li>
                            </ul>

                            <span v-else class="text-gray-500">Nenhum domínio cadastrado.</span>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs uppercase tracking-wide text-gray-500">
                            Criado em
                        </label>

                        <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50 flex items-center gap-2">
                            <Calendar class="w-4 h-4 text-cyan-500" />
                            {{ formatDateTime(tenant.created_at) }}
                        </div>
                    </div>

                    <div>
                        <label class="text-xs uppercase tracking-wide text-gray-500">
                            Atualizado em
                        </label>

                        <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50 flex items-center gap-2">
                            <Calendar class="w-4 h-4 text-cyan-500" />
                            {{ formatDateTime(tenant.updated_at) }}
                        </div>
                    </div>

                    <template v-if="detail">
                        <div>
                            <label class="text-xs uppercase tracking-wide text-gray-500">
                                Código
                            </label>

                            <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50">
                                {{ detail.code || '-' }}
                            </div>
                        </div>

                        <div>
                            <label class="text-xs uppercase tracking-wide text-gray-500">
                                Sigla
                            </label>

                            <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50">
                                {{ detail.sigla || '-' }}
                            </div>
                        </div>

                        <div>
                            <label class="text-xs uppercase tracking-wide text-gray-500">
                                Path Arquivos
                            </label>

                            <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50 break-words">
                                {{ detail.path_arquivos || '-' }}
                            </div>
                        </div>

                        <div>
                            <label class="text-xs uppercase tracking-wide text-gray-500">
                                Cores
                            </label>

                            <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50">
                                Primária: {{ detail.cor_primaria || '-' }} /
                                Secundária: {{ detail.cor_secundaria || '-' }}
                            </div>
                        </div>
                    </template>

                    <div v-if="user" class="md:col-span-2">
                        <label class="text-xs uppercase tracking-wide text-gray-500">
                            Responsável
                        </label>

                        <div class="mt-1 p-3 rounded-xl border border-gray-200 bg-gray-50">
                            <UserBadge :user="user" show-email />
                        </div>
                    </div>
                </div>
            </div>
        </details>
    </PaginaParceiroLayout>
</template>
