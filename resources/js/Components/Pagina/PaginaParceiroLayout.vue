<script setup>
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import { Building2, Copy, ExternalLink, Home, Settings } from 'lucide-vue-next'
import Breadcrumb from '@/Components/Breadcrumb.vue'
import MenuAcoes from '@/Components/MenuAcoes.vue'
import CentralAdminLayout from '@/Layouts/CentralAdminLayout.vue'
import { secaoPorSlug } from '@/Composables/Pagina/secoes'
import { usePaginaTenant } from '@/Composables/Pagina/usePaginaTenant'

/**
 * Moldura das telas do parceiro: cabeçalho (breadcrumb, nome, menu ⋮) e o conteúdo no slot.
 * Modais vão no slot "modais", fora do fluxo da página.
 */
const props = defineProps({
    tenant: { type: Object, required: true },
    // Slug da seção aberta; null no painel do parceiro.
    secao: { type: String, default: null },
})

const { detail, tenantName, isGeneratingDetail, copyToClipboard, generateDetail } = usePaginaTenant(props)

const atual = computed(() => secaoPorSlug(props.secao))

const breadcrumbs = computed(() => [
    { label: 'Página de Parceiros', href: route('pagina.index'), icon: Home },
    { label: tenantName.value, href: atual.value ? route('pagina.show', props.tenant.id) : null },
    ...(atual.value ? [{ label: atual.value.label, href: null }] : []),
])

const acoes = computed(() => [
    props.tenant.url && { rotulo: 'Copiar link', icone: Copy, acao: () => copyToClipboard(props.tenant.url) },
    props.tenant.url && { rotulo: 'Acessar página', icone: ExternalLink, href: props.tenant.url, externo: true },
    !detail.value && { rotulo: 'Gerar configuração', icone: Settings, separador: true, desabilitado: isGeneratingDetail.value, acao: () => generateDetail(props.tenant.id) },
])
</script>

<template>
    <Head :title="atual ? `${atual.label} · ${tenantName}` : tenantName" />

    <CentralAdminLayout>
        <div v-if="isGeneratingDetail" role="status"
            class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/40 backdrop-blur-sm">
            <div class="mx-4 w-full max-w-sm rounded-2xl border border-gray-100 bg-white p-6 shadow-2xl">
                <div class="flex flex-col items-center gap-4 text-center">
                    <span class="loading loading-spinner loading-lg text-primary"></span>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Gerando configuração</h3>
                        <p class="mt-1 text-sm text-gray-600">Aguarde enquanto os dados do parceiro são preparados.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <header class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <Breadcrumb :items="breadcrumbs" class="mb-4" />

                <div class="flex items-start gap-4">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-cyan-100">
                        <Building2 class="h-8 w-8 text-cyan-600" aria-hidden="true" />
                    </div>

                    <div class="flex min-w-0 flex-1 items-center justify-between gap-4">
                        <div class="min-w-0">
                            <h1 class="truncate text-2xl font-bold text-gray-900 md:text-3xl">{{ tenantName }}</h1>
                            <p class="mt-1 truncate text-sm text-gray-600">{{ tenant.tenant_domain || 'Sem domínio vinculado' }}</p>
                        </div>

                        <MenuAcoes class="shrink-0" :nome="tenantName" :itens="acoes" />
                    </div>
                </div>
            </header>

            <slot />
        </div>

        <slot name="modais" />
    </CentralAdminLayout>
</template>
