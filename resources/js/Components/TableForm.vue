<script setup>
import { ref, computed } from "vue";
import {
    Pencil, Trash2, Eye, Globe, Lock, FileText, Play,
    ExternalLink, Pause, Square, EyeOff
} from "lucide-vue-next";
import { router, usePage } from "@inertiajs/vue3";
import Table from "./ui/table/Table.vue";
import TableHeader from "./ui/table/TableHeader.vue";
import TableRow from "./ui/table/TableRow.vue";
import TableHead from "./ui/table/TableHead.vue";
import TableBody from "./ui/table/TableBody.vue";
import TableCell from "./ui/table/TableCell.vue";
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal.vue';
import ConfirmActionModal from '@/Components/ConfirmActionModal.vue';
import MenuAcoes from '@/Components/MenuAcoes.vue';
import { showToast } from '@/Utils/toast';

const props = defineProps({
    forms: {
        type: Object,
        required: true,
        default: () => ({ data: [] }),
    },
    can: {
        type: Object,
        default: () => ({ edit: false, delete: false, toggleVisibility: false }),
    },
    activatingId: {
        type: [Number, String],
        default: null,
    },
    deletingId: {
        type: [Number, String],
        default: null,
    },
    togglingVisibilityId: {
        type: [Number, String],
        default: null,
    },
});

const emit = defineEmits([
    "edit-form",
    "view-form",
    "view-form-public",
    "change-status",
    "delete-form",
    "toggle-visibility"
]);

// ==========================================
// ESTADOS DOS MODAIS
// ==========================================
const deleteModal = ref({
    show: false,
    form: null,
    isProcessing: false
});

const visibilityModal = ref({
    show: false,
    form: null,
    isProcessing: false,
});

// ==========================================
// CONFIGURAÇÕES DE STATUS
// ==========================================
const STATUS_CONFIG = {
    rascunho: {
        label: "Rascunho",
        class: "bg-gray-100 text-gray-800 border-gray-200",
        icon: FileText
    },
    ativo: {
        label: "Ativo",
        class: "bg-green-100 text-green-800 border-green-200",
        icon: Play
    },
    pausado: {
        label: "Pausado",
        class: "bg-yellow-100 text-yellow-800 border-yellow-200",
        icon: Pause
    },
    encerrado: {
        label: "Encerrado",
        class: "bg-red-100 text-red-800 border-red-200",
        icon: Square
    },
};

// Workflow de transições permitidas
const STATUS_WORKFLOW = {
    rascunho: ['ativo'],
    ativo: ['pausado', 'encerrado'],
    pausado: ['ativo', 'encerrado'],
    encerrado: []
};

// Configuração das ações de status
const STATUS_ACTIONS = {
    ativo: {
        label: 'Ativar',
        icon: Play,
        color: 'green',
        confirm: false
    },
    pausado: {
        label: 'Pausar',
        icon: Pause,
        color: 'yellow',
        confirm: false
    },
    encerrado: {
        label: 'Encerrar',
        icon: Square,
        color: 'orange',
        confirm: true,
        confirmMessage: (form) => `⚠️ Tem certeza que deseja ENCERRAR o formulário "${form.title}"?\n\nEsta ação não pode ser desfeita!`
    }
};

// ==========================================
// COMPUTED
// ==========================================
const visibilityModalConfig = computed(() => {
    const form = visibilityModal.value.form;
    if (!form) return {};

    const isPublic = form.is_public;
    return {
        title: isPublic ? 'Tornar Privado' : 'Tornar Público',
        description: isPublic
            ? `Deseja tornar o formulário "${form.title}" privado?\n\nEle não será mais acessível publicamente.`
            : `Deseja tornar o formulário "${form.title}" público?\n\nEle poderá ser acessido por qualquer pessoa com o link.`,
        confirmText: isPublic ? 'Sim, Tornar Privado' : 'Sim, Tornar Público',
        confirmVariant: isPublic ? 'warning' : 'success',
        icon: isPublic ? 'lock' : 'globe',
        processingText: 'Alterando...',
    };
});

// ==========================================
// MÉTODOS
// ==========================================

const editForm = (form) => {
    emit("edit-form", form);
};

const viewForm = (form) => {
    emit("view-form", form);
};

const viewFormPublic = (form) => {
    if (form.status !== 'ativo') {
        emit('view-form-public', form);
        return;
    }
    const url = route('forms.public.show', form.slug);
    window.open(url, '_blank', 'noopener,noreferrer');
};

/**
 * Executa mudança de status com confirmação se necessário
 */
const executeStatusChange = (form, nextStatus) => {
    const action = STATUS_ACTIONS[nextStatus];

    // Confirmação para ações críticas
    if (action.confirm) {
        const message = typeof action.confirmMessage === 'function'
            ? action.confirmMessage(form)
            : action.confirmMessage;

        if (!confirm(message)) {
            return;
        }
    }

    // Emite evento padronizado para o pai
    emit('change-status', {
        form: form,
        action: nextStatus,
        fromStatus: form.status,
        toStatus: nextStatus,
        actionLabel: action.label,
        requiresConfirmation: action.confirm
    });
};

const openVisibilityModal = (form) => {
    visibilityModal.value = {
        show: true,
        form: form,
        isProcessing: false,
    };
};

const closeVisibilityModal = () => {
    visibilityModal.value.show = false;
    setTimeout(() => {
        visibilityModal.value.form = null;
        visibilityModal.value.isProcessing = false;
    }, 200);
};

const confirmToggleVisibility = () => {
    const form = visibilityModal.value.form;
    if (!form) return;

    visibilityModal.value.isProcessing = true;

    router.post(
        route('forms.toggle-visibility'),
        {
            form_id: form.id,
            is_public: !form.is_public
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                const message = form.is_public
                    ? 'Formulário agora está privado.'
                    : 'Formulário agora está público.';
                showToast(message, 'success');
                form.is_public = !form.is_public;
                closeVisibilityModal();
            },
            onError: (errors) => {
                console.error('Erro ao alternar visibilidade:', errors);
                const errorMsg = Object.values(errors).join('\n');
                showToast('Erro: ' + errorMsg, 'error');
                visibilityModal.value.isProcessing = false;
            },
        }
    );
};

const openDeleteModal = (form) => {
    deleteModal.value = {
        show: true,
        form: form,
        isProcessing: false
    };
};

const closeDeleteModal = () => {
    deleteModal.value.show = false;
    setTimeout(() => {
        deleteModal.value.form = null;
        deleteModal.value.isProcessing = false;
    }, 200);
};

const confirmDelete = () => {
    const form = deleteModal.value.form;
    if (!form) return;

    deleteModal.value.isProcessing = true;

    router.delete(route('forms.destroy', form.id), {
        preserveScroll: true,
        onSuccess: () => {
            // O backend pode bloquear a exclusão (ex.: formulário com respostas)
            // retornando back()->with('error', ...), que o Inertia trata como
            // navegação bem-sucedida. A mensagem (flash) é exibida pelo layout.
            const flash = usePage().props.flash;
            if (flash?.error) {
                deleteModal.value.isProcessing = false;
                return;
            }
            if (!flash?.success) showToast('Formulário excluído com sucesso!', 'success');
            closeDeleteModal();
        },
        onError: (errors) => {
            console.error('Erro ao excluir formulário:', errors);
            const errorMsg = Object.values(errors).join('\n');
            showToast('Erro: ' + errorMsg, 'error');
            deleteModal.value.isProcessing = false;
        },
    });
};

// ==========================================
// HELPERS
// ==========================================

/**
 * Verifica se formulário está em processamento
 */
const isProcessing = (formId) => {
    return props.activatingId === formId ||
        props.deletingId === formId ||
        props.togglingVisibilityId === formId;
};

/**
 * Retorna ações disponíveis para o status atual
 */
const getAvailableStatusActions = (form) => {
    if (!can.edit) return [];
    return STATUS_WORKFLOW[form.status] || [];
};

/**
 * Verifica permissões específicas
 */
const canActivate = (form) => STATUS_WORKFLOW[form.status]?.includes('ativo');
const canPause = (form) => STATUS_WORKFLOW[form.status]?.includes('pausado');
const canClose = (form) => STATUS_WORKFLOW[form.status]?.includes('encerrado');

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("pt-BR", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
    });
};

const truncate = (text, length = 50) => {
    if (!text) return "-";
    return text.length > length ? text.substring(0, length) + "..." : text;
};

const th = 'whitespace-nowrap text-xs font-semibold uppercase tracking-wide text-gray-600';
const badge = 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold';

const iniciais = (nome) => (nome || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0].toUpperCase()).join('');

// Ações da linha, na ordem: consultar, editar, publicar/status, excluir.
const acoesForm = (form) => [
    { rotulo: 'Visualizar', icone: Eye, acao: () => viewForm(form) },
    form.public_url && { rotulo: 'Abrir página pública', icone: ExternalLink, href: form.public_url, externo: true },
    props.can.edit && { rotulo: 'Editar formulário', icone: Pencil, acao: () => editForm(form) },
    props.can.toggleVisibility && {
        rotulo: form.is_public ? 'Tornar privado' : 'Tornar público',
        icone: form.is_public ? EyeOff : Globe,
        separador: true,
        acao: () => openVisibilityModal(form),
    },
    props.can.edit && canActivate(form) && { rotulo: 'Ativar formulário', icone: Play, variante: 'sucesso', acao: () => executeStatusChange(form, 'ativo') },
    props.can.edit && canPause(form) && { rotulo: 'Pausar formulário', icone: Pause, acao: () => executeStatusChange(form, 'pausado') },
    props.can.edit && canClose(form) && { rotulo: 'Encerrar formulário', icone: Square, acao: () => executeStatusChange(form, 'encerrado') },
    props.can.delete && { rotulo: 'Excluir formulário', icone: Trash2, variante: 'perigo', separador: true, acao: () => openDeleteModal(form) },
];
</script>

<template>
    <div>
        <!-- Modal de Visibilidade -->
        <ConfirmActionModal :show="visibilityModal.show" :title="visibilityModalConfig.title"
            :description="visibilityModalConfig.description" :confirm-text="visibilityModalConfig.confirmText"
            cancel-text="Cancelar" :confirm-variant="visibilityModalConfig.confirmVariant"
            :icon="visibilityModalConfig.icon" :is-processing="visibilityModal.isProcessing"
            :processing-text="visibilityModalConfig.processingText" @close="closeVisibilityModal"
            @confirm="confirmToggleVisibility" />

        <!-- Modal de Delete -->
        <ConfirmDeleteModal :show="deleteModal.show" :item-name="deleteModal.form?.title" title="Excluir Formulário"
            message="Tem certeza que deseja excluir este formulário?"
            warning-message="Esta ação não pode ser desfeita e todas as respostas associadas serão perdidas."
            confirm-text="Sim, Excluir" cancel-text="Cancelar" :is-processing="deleteModal.isProcessing"
            processing-text="Excluindo..." variant="danger" @close="closeDeleteModal" @confirm="confirmDelete" />

        <!-- Celular: um cartão por formulário -->
        <ul class="divide-y divide-gray-200 md:hidden">
            <li v-for="form in forms.data" :key="form.id" class="space-y-3 p-4"
                :class="{ 'pointer-events-none opacity-60': isProcessing(form.id) }" :aria-busy="isProcessing(form.id)">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-900">{{ form.title }}</p>
                        <p v-if="form.description" class="mt-0.5 line-clamp-2 text-sm text-gray-600">{{ form.description }}</p>
                    </div>
                    <MenuAcoes class="-mr-2 -mt-2" :nome="form.title" :desabilitado="isProcessing(form.id)" :itens="acoesForm(form)" />
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span :class="[badge, STATUS_CONFIG[form.status]?.class]">
                        <component :is="STATUS_CONFIG[form.status]?.icon" class="h-3 w-3" aria-hidden="true" />
                        {{ STATUS_CONFIG[form.status]?.label ?? form.status }}
                    </span>
                    <span :class="[badge, form.is_public ? 'border-green-200 bg-green-50 text-green-700' : 'border-gray-200 bg-gray-50 text-gray-700']">
                        <component :is="form.is_public ? Globe : Lock" class="h-3 w-3" aria-hidden="true" />
                        {{ form.is_public ? 'Público' : 'Privado' }}
                    </span>
                </div>
                <dl class="text-sm">
                    <div class="min-w-0">
                        <dt class="text-xs text-gray-500">Autor</dt>
                        <dd class="truncate text-gray-900">{{ form.created_by || '—' }}</dd>
                    </div>
                </dl>
            </li>
        </ul>

        <!-- Computador: tabela -->
        <div class="hidden overflow-x-auto md:block">
            <Table>
                <caption class="sr-only">Formulários</caption>
                <TableHeader>
                    <TableRow class="bg-gray-50">
                        <TableHead :class="th">Formulário</TableHead>
                        <TableHead :class="th">Status</TableHead>
                        <TableHead :class="th">Visibilidade</TableHead>
                        <TableHead :class="th">Autor</TableHead>
                        <TableHead :class="[th, 'text-right']"><span class="sr-only">Ações</span></TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="form in forms.data" :key="form.id"
                        class="transition-colors duration-150 hover:bg-gray-50 motion-reduce:transition-none"
                        :class="{ 'pointer-events-none opacity-60': isProcessing(form.id) }" :aria-busy="isProcessing(form.id)">
                        <TableCell class="min-w-[18rem] py-3">
                            <p class="font-semibold text-gray-900">{{ form.title }}</p>
                            <p v-if="form.description" class="mt-0.5 line-clamp-1 max-w-xl text-sm text-gray-600" :title="form.description">
                                {{ form.description }}
                            </p>
                            <p class="mt-1 font-mono text-xs text-gray-500" :title="form.code">
                                Cód. {{ form.code ? form.code.substring(0, 10) : form.id }}
                            </p>
                        </TableCell>

                        <TableCell class="whitespace-nowrap py-3">
                            <span :class="[badge, STATUS_CONFIG[form.status]?.class]">
                                <component :is="STATUS_CONFIG[form.status]?.icon" class="h-3 w-3" aria-hidden="true" />
                                {{ STATUS_CONFIG[form.status]?.label ?? form.status }}
                            </span>
                        </TableCell>

                        <TableCell class="whitespace-nowrap py-3">
                            <span class="inline-flex items-center gap-1.5 text-sm" :class="form.is_public ? 'text-green-700' : 'text-gray-700'">
                                <component :is="form.is_public ? Globe : Lock" class="h-4 w-4" aria-hidden="true" />
                                {{ form.is_public ? 'Público' : 'Privado' }}
                            </span>
                        </TableCell>

                        <TableCell class="py-3">
                            <div class="flex items-center gap-2">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-cyan-50 text-xs font-semibold text-cyan-700" aria-hidden="true">
                                    {{ iniciais(form.created_by) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="max-w-[12rem] truncate text-sm text-gray-900" :title="form.created_by">{{ form.created_by || '—' }}</p>
                                    <p v-if="form.updated_at" class="whitespace-nowrap text-xs text-gray-500">Atualizado {{ form.updated_at.split(' ')[0] }}</p>
                                </div>
                            </div>
                        </TableCell>

                        <TableCell class="py-1.5 text-right">
                            <MenuAcoes :nome="form.title" :desabilitado="isProcessing(form.id)" :itens="acoesForm(form)" />
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </div>
</template>
