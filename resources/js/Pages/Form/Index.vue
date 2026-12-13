<script setup>
import { ref, watch, computed } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { AlertTriangle, FileText, Home, Info, Plus, Search, X } from "lucide-vue-next";
import Breadcrumb from "@/Components/Breadcrumb.vue";
import CentralAdminLayout from "@/Layouts/CentralAdminLayout.vue";
import TableForm from "@/Components/TableForm.vue";
import { showToast } from '@/Utils/toast';

const props = defineProps({
    forms: {
        type: Object,
        required: true,
        default: () => ({ data: [] })
    },
    filters: {
        type: Object,
        default: () => ({ status: '', search: '' })
    },
    statusOptions: {
        type: Array,
        default: () => []
    },
    can: {
        type: Object,
        default: () => ({
            create: false,
            edit: false,
            delete: false,
            manage: false,
            toggleVisibility: false
        })
    },
});

// ==========================================
// ESTADO DOS FILTROS
// ==========================================
const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
let searchTimeout = null;

// ==========================================
// ESTADO DE PROCESSAMENTO (loading states)
// ==========================================
const processingStatusId = ref(null);  // ✅ Renomeado de activatingId para semântica
const deletingId = ref(null);
const togglingVisibilityId = ref(null);

// ==========================================
// CONFIGURAÇÃO DE STATUS (reutilizável)
// ==========================================
const STATUS_CONFIG = {
    ativo: {
        label: 'ativo',
        color: 'green',
        bgColor: 'bg-green-100',
        textColor: 'text-green-700',
        canRespond: true
    },
    rascunho: {
        label: 'em edição (rascunho)',
        color: 'gray',
        bgColor: 'bg-gray-100',
        textColor: 'text-gray-600',
        canRespond: false
    },
    pausado: {
        label: 'pausado',
        color: 'yellow',
        bgColor: 'bg-yellow-100',
        textColor: 'text-yellow-600',
        canRespond: false
    },
    encerrado: {
        label: 'encerrado',
        color: 'red',
        bgColor: 'bg-red-100',
        textColor: 'text-red-600',
        canRespond: false
    }
};

const getStatusConfig = (status) => STATUS_CONFIG[status] || {
    label: status,
    color: 'gray',
    canRespond: false
};

// ==========================================
// COMPUTED - Estatísticas
// ==========================================
const inactiveCount = computed(() => {
    return props.forms.data?.filter(f => !getStatusConfig(f.status).canRespond).length || 0;
});

const inactiveByStatus = computed(() => {
    const counts = {};
    props.forms.data?.forEach(f => {
        if (!getStatusConfig(f.status).canRespond) {
            counts[f.status] = (counts[f.status] || 0) + 1;
        }
    });
    return counts;
});

// ==========================================
// MÉTODOS DE NAVEGAÇÃO
// ==========================================

const openEditFormDialog = (form) => {
    router.visit(route("forms.edit", form.id));
};

const viewForm = (form) => {
    router.visit(route("forms.show", form.id));
};

const viewFormPublic = (form) => {
    // Se não estiver ativo, mostra preview interno
    if (form.status !== 'ativo') {
        viewForm(form);
        return;
    }
    router.visit(route("forms.public.show", form.slug));
};

// ==========================================
// MÉTODOS DE AÇÕES
// ==========================================

/**
 * ✅ NOVO: Handler unificado para mudança de status
 * Recebe evento do TableForm
 */
const handleStatusChange = ({ form, toStatus, actionLabel }) => {
    processingStatusId.value = form.id;

    router.patch(
        route('forms.update-status', form.id),
        { status: toStatus },
        {
            preserveScroll: true,
            onFinish: () => {
                processingStatusId.value = null;
            },
            onSuccess: () => {
                showToast(`Formulário ${actionLabel} com sucesso!`, 'success');
            },
            onError: (errors) => {
                console.error('Erro ao alterar status:', errors);
                const errorMsg = Object.values(errors).flat().join('\n');
                showToast(`Erro ao ${actionLabel}: ${errorMsg}`, 'error');
            }
        }
    );
};

/**
 * Handler para deletar formulário
 */
const handleDelete = (form) => {
    deletingId.value = form.id;
    // O TableForm agora gerencia o modal e a requisição internamente
    // mas podemos reagir ao evento se necessário
};

/**
 * Handler para toggle de visibilidade
 */
const handleToggleVisibility = (form) => {
    togglingVisibilityId.value = form.id;
    // O TableForm gerencia internamente via modal
};

// ==========================================
// FILTROS
// ==========================================

const applyFilters = () => {
    router.get(
        route('forms.index'),
        {
            search: search.value,
            status: status.value
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true
        }
    );
};

watch([search, status], ([newSearch, newStatus], [oldSearch, oldStatus]) => {
    clearTimeout(searchTimeout);

    // Debounce apenas para busca por texto
    if (newSearch !== oldSearch) {
        searchTimeout = setTimeout(applyFilters, 300);
    } else {
        applyFilters();
    }
});

const temFiltros = computed(() => !!(search.value || status.value));

// Os dois campos mudam juntos: o watch dispara uma única busca.
const clearFilters = () => {
    search.value = '';
    status.value = '';
};

const total = computed(() => props.forms.total ?? props.forms.data?.length ?? 0);

const breadcrumb = [
    { label: 'Início', href: route('dashboard'), icon: Home },
    { label: 'Formulários', href: null },
];

const foco = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900';
const campo = 'min-h-11 w-full rounded-lg border border-gray-300 bg-white text-base text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 sm:text-sm';
</script>

<template>
    <Head title="Formulários" />

    <CentralAdminLayout>
        <Breadcrumb :items="breadcrumb" />

        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900 sm:text-2xl">Formulários</h1>
                <p class="mt-1 text-sm text-gray-600">
                    Crie e acompanhe os formulários de cadastro.
                    <span v-if="can.manage" class="whitespace-nowrap">Você vê os formulários de todos os autores.</span>
                </p>
            </div>
            <Link v-if="can.create" :href="route('forms.create')"
                :class="['inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-cyan-600 px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-cyan-700 motion-reduce:transition-none', foco]">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Novo formulário
            </Link>
        </div>

        <div class="w-full space-y-4">
            <!-- Regra de status: curta, sempre visível -->
            <p class="flex items-start gap-2 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800" role="note">
                <Info class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                <span>Só formulários <strong class="font-semibold">ativos</strong> recebem respostas. Em rascunho, pausados ou encerrados ficam fora do ar para o público.</span>
            </p>

            <!-- Formulários fora do ar (nesta página) -->
            <div v-if="inactiveCount > 0" role="status"
                class="flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-start gap-2 text-sm text-amber-800">
                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>
                        <strong class="font-semibold">{{ inactiveCount }} {{ inactiveCount === 1 ? 'formulário não recebe' : 'formulários não recebem' }} respostas.</strong>
                        Ative {{ inactiveCount === 1 ? 'o formulário' : 'os formulários' }} pelo menu ⋮ para liberar o preenchimento.
                    </span>
                </p>
                <div class="flex flex-wrap gap-1.5">
                    <span v-for="(count, statusKey) in inactiveByStatus" :key="statusKey"
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="[getStatusConfig(statusKey).bgColor, getStatusConfig(statusKey).textColor]">
                        {{ getStatusConfig(statusKey).label }}: {{ count }}
                    </span>
                </div>
            </div>

            <!-- Filtros -->
            <div class="grid grid-cols-1 gap-3 rounded-lg border border-gray-200 bg-white p-4 sm:grid-cols-[1fr_12rem_auto] sm:items-end">
                <div>
                    <label for="busca-form" class="mb-1 block text-sm font-medium text-gray-700">Buscar</label>
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" aria-hidden="true" />
                        <input id="busca-form" v-model="search" type="search" placeholder="Título ou descrição" :class="[campo, 'pl-9 pr-3']" />
                    </div>
                </div>
                <div>
                    <label for="status-form" class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                    <select id="status-form" v-model="status" :class="[campo, 'px-3']">
                        <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                            {{ option.value ? option.label : 'Todos os status' }}
                        </option>
                    </select>
                </div>
                <button v-if="temFiltros" type="button" @click="clearFilters"
                    :class="['inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50', foco]">
                    <X class="h-4 w-4" aria-hidden="true" />
                    Limpar filtros
                </button>
            </div>

            <p class="text-sm text-gray-600" aria-live="polite">
                <strong class="font-semibold text-gray-900">{{ total }}</strong> {{ total === 1 ? 'formulário' : 'formulários' }}
                <template v-if="temFiltros"> com os filtros aplicados</template>
            </p>

            <!-- Estado vazio -->
            <div v-if="!forms.data?.length" class="rounded-lg border border-gray-200 bg-white px-4 py-12 text-center">
                <component :is="temFiltros ? Search : FileText" class="mx-auto h-10 w-10 text-gray-500" aria-hidden="true" />
                <template v-if="temFiltros">
                    <p class="mt-3 font-semibold text-gray-900">Nenhum formulário encontrado</p>
                    <p class="mt-1 text-sm text-gray-600">Confira a busca ou limpe os filtros para ver todos.</p>
                    <button type="button" @click="clearFilters"
                        :class="['mt-4 inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50', foco]">
                        Limpar filtros
                    </button>
                </template>
                <template v-else>
                    <p class="mt-3 font-semibold text-gray-900">Nenhum formulário ainda</p>
                    <p class="mt-1 text-sm text-gray-600">Crie o primeiro para começar a receber cadastros.</p>
                    <Link v-if="can.create" :href="route('forms.create')"
                        :class="['mt-4 inline-flex min-h-11 items-center gap-2 rounded-lg bg-cyan-600 px-4 text-sm font-semibold text-white hover:bg-cyan-700', foco]">
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        Novo formulário
                    </Link>
                </template>
            </div>

            <div v-else class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                <TableForm :forms="forms" :can="can" :activating-id="processingStatusId" :deleting-id="deletingId"
                    :toggling-visibility-id="togglingVisibilityId" @edit-form="openEditFormDialog" @view-form="viewForm"
                    @view-form-public="viewFormPublic" @change-status="handleStatusChange"
                    @toggle-visibility="handleToggleVisibility" />
            </div>

            <!-- Paginação -->
            <nav v-if="forms.links && forms.links.length > 3" aria-label="Paginação"
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-gray-600 tabular-nums">Mostrando {{ forms.from }}–{{ forms.to }} de {{ forms.total }}</p>
                <div class="flex flex-wrap gap-1">
                    <button v-for="(link, index) in forms.links" :key="index" type="button" :disabled="!link.url"
                        :aria-current="link.active ? 'page' : undefined"
                        @click="link.url && router.get(link.url, {}, { preserveState: true, preserveScroll: true })"
                        :class="['inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border px-3 text-sm disabled:cursor-not-allowed disabled:opacity-50', foco,
                            link.active ? 'border-cyan-600 bg-cyan-600 font-semibold text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50']"
                        v-html="link.label" />
                </div>
            </nav>
        </div>
    </CentralAdminLayout>
</template>
