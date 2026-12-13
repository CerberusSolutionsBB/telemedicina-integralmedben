<script setup>
import { computed, ref, watch } from "vue";
import { Head, router } from "@inertiajs/vue3";
import {
    AlertTriangle, ChevronLeft, ChevronRight, ExternalLink, GitPullRequest, GitCommitHorizontal,
    History, Home, Search, Tag, X,
} from "lucide-vue-next";
import Breadcrumb from "@/Components/Breadcrumb.vue";
import CentralAdminLayout from "@/Layouts/CentralAdminLayout.vue";

const props = defineProps({
    versao: { type: String, required: true },
    repositorio: { type: String, default: null },
    alteracoes: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: null }) },
});

const breadcrumbItems = [
    { label: "Início", href: route("dashboard"), icon: Home },
    { label: "Configurações", href: null },
    { label: "Versionamento", href: null },
];

const busca = ref(props.filters.search ?? "");
let timer = null;

const ir = (params) =>
    router.get(route("configuracoes.versionamento.index"), params, { preserveState: true, preserveScroll: true, replace: true });

watch(busca, (valor) => {
    clearTimeout(timer);
    timer = setTimeout(() => ir({ search: valor || undefined }), 400);
});

const pagina = (numero) => ir({ search: busca.value || undefined, page: numero > 1 ? numero : undefined });

const itens = computed(() => props.alteracoes.itens ?? []);
const doGithub = computed(() => props.alteracoes.fonte === "github");

// Tipo: cor + texto (nunca só cor).
const corTipo = {
    feat: "bg-green-50 text-green-700 border-green-200 dark:bg-green-900/30 dark:text-green-300 dark:border-green-800",
    fix: "bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-800",
    refactor: "bg-blue-50 text-blue-800 border-blue-100 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-800",
    perf: "bg-blue-50 text-blue-800 border-blue-100 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-800",
};
const classeTipo = (tipo) => corTipo[tipo] ?? "bg-gray-50 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700";

const formatarData = (iso) =>
    iso ? new Date(iso).toLocaleString("pt-BR", { day: "2-digit", month: "2-digit", year: "numeric", hour: "2-digit", minute: "2-digit" }) : "—";
</script>

<template>
    <Head title="Versionamento" />
    <CentralAdminLayout>
        <Breadcrumb :items="breadcrumbItems" />

        <div class="mb-5">
            <h1 class="text-xl font-bold text-gray-900 sm:text-2xl">Versionamento</h1>
            <p class="mt-1 text-sm text-gray-600">Versão atual do sistema e todas as alterações publicadas no GitHub.</p>
        </div>

        <div class="w-full space-y-6">
            <!-- Versão atual -->
            <section class="flex flex-col gap-4 rounded-lg border border-gray-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700 dark:bg-cyan-900/30 dark:text-cyan-300">
                        <Tag class="h-5 w-5" aria-hidden="true" />
                    </span>
                    <div>
                        <p class="text-sm text-gray-600">Versão atual</p>
                        <p class="text-2xl font-bold text-gray-900">v{{ versao }}</p>
                    </div>
                </div>
                <a v-if="repositorio" :href="`https://github.com/${repositorio}`" target="_blank" rel="noopener"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2">
                    Abrir repositório no GitHub
                    <ExternalLink class="h-4 w-4" aria-hidden="true" />
                </a>
            </section>

            <!-- Aviso de fonte -->
            <div v-if="alteracoes.aviso" role="status"
                class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-700 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                <span>{{ alteracoes.aviso }}</span>
            </div>

            <!-- Alterações -->
            <section class="rounded-lg border border-gray-200 bg-white">
                <div class="flex flex-col gap-3 border-b border-gray-200 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-semibold text-gray-900">
                            <History class="h-5 w-5 text-cyan-700" aria-hidden="true" />
                            Alterações
                        </h2>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ doGithub ? "Pull requests incorporados, do mais recente para o mais antigo." : "Commits do repositório local, do mais recente para o mais antigo." }}
                            <span v-if="alteracoes.total !== null"> {{ alteracoes.total }} no total.</span>
                        </p>
                    </div>

                    <div class="relative w-full sm:w-80">
                        <label for="busca-versionamento" class="sr-only">Buscar alterações</label>
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" aria-hidden="true" />
                        <input id="busca-versionamento" v-model="busca" type="search" placeholder="Ex.: cupons, PDF, SMS"
                            class="min-h-11 w-full rounded-md border border-gray-300 pl-9 pr-10 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 sm:text-sm" />
                        <button v-if="busca" type="button" aria-label="Limpar busca" @click="busca = ''"
                            class="absolute right-1 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded text-gray-500 hover:text-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                            <X class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>

                <ul v-if="itens.length" class="divide-y divide-gray-200">
                    <li v-for="item in itens" :key="item.id" class="flex flex-col gap-2 p-4 sm:flex-row sm:items-start sm:gap-4 sm:px-6">
                        <span :class="['inline-flex w-fit shrink-0 items-center rounded-full border px-2.5 py-0.5 text-xs font-medium sm:mt-0.5 sm:w-28 sm:justify-center', classeTipo(item.tipo)]">
                            {{ item.tipo_label }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-900">
                                <span v-if="item.escopo" class="mr-1 rounded bg-cyan-50 px-1.5 py-0.5 text-xs font-medium text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-300">{{ item.escopo }}</span>
                                {{ item.descricao }}
                            </p>
                            <p class="mt-1 text-xs text-gray-600">
                                {{ formatarData(item.data) }}<template v-if="item.autor"> · {{ item.autor }}</template>
                            </p>
                        </div>

                        <a v-if="item.url" :href="item.url" target="_blank" rel="noopener"
                            :aria-label="`Abrir ${item.referencia} no GitHub`"
                            class="inline-flex min-h-11 w-fit shrink-0 items-center gap-1.5 rounded-md px-2 text-sm font-medium text-cyan-700 hover:bg-cyan-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 sm:min-h-0 sm:py-1">
                            <component :is="doGithub ? GitPullRequest : GitCommitHorizontal" class="h-4 w-4" aria-hidden="true" />
                            {{ item.referencia }}
                            <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                        </a>
                    </li>
                </ul>

                <div v-else class="p-8 text-center text-sm text-gray-600">
                    <template v-if="busca">Nenhuma alteração encontrada para "{{ busca }}".</template>
                    <template v-else>Nenhuma alteração encontrada.</template>
                </div>

                <!-- Paginação -->
                <div v-if="alteracoes.pagina > 1 || alteracoes.tem_mais"
                    class="flex items-center justify-between gap-2 border-t border-gray-200 p-4 sm:px-6">
                    <button type="button" :disabled="alteracoes.pagina <= 1" @click="pagina(alteracoes.pagina - 1)"
                        class="inline-flex min-h-11 items-center gap-1 rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                        Mais recentes
                    </button>
                    <span class="text-sm text-gray-600">Página {{ alteracoes.pagina }}</span>
                    <button type="button" :disabled="!alteracoes.tem_mais" @click="pagina(alteracoes.pagina + 1)"
                        class="inline-flex min-h-11 items-center gap-1 rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        Mais antigas
                        <ChevronRight class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>
            </section>
        </div>
    </CentralAdminLayout>
</template>
