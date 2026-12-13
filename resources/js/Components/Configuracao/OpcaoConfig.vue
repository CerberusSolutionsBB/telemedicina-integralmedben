<script setup>
import { CheckCircle2, CircleOff, Loader2 } from 'lucide-vue-next';
import AppSwitch from '@/Components/ui/switch/Switch.vue';

/**
 * Uma opção da aba Configuração: ícone, título, descrição, linha de estado e a chave.
 * Sem `alternavel`, mostra só o estado (ex.: template de SMS, que se edita em outra aba).
 */
const props = defineProps({
    icone: { type: [Object, Function], required: true },
    titulo: { type: String, required: true },
    descricao: { type: String, default: '' },
    ativo: { type: Boolean, default: false },
    salvando: { type: Boolean, default: false },
    alternavel: { type: Boolean, default: true },
    textoAtivo: { type: String, default: 'Habilitado: aparece no painel do parceiro' },
    textoInativo: { type: String, default: 'Desabilitado: não aparece para o parceiro' },
});

const emit = defineEmits(['alternar']);
</script>

<template>
    <li class="flex items-start gap-4 p-4">
        <component :is="icone" class="mt-0.5 h-5 w-5 shrink-0 text-gray-600" aria-hidden="true" />
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-gray-900">{{ titulo }}</p>
            <p v-if="descricao" class="mt-0.5 line-clamp-3 whitespace-pre-line text-sm text-gray-600" :title="descricao">{{ descricao }}</p>
            <slot />
            <p class="mt-2 inline-flex items-center gap-1 text-xs font-semibold"
                :class="ativo ? 'text-green-700 dark:text-green-400' : 'text-gray-600'">
                <component :is="ativo ? CheckCircle2 : CircleOff" class="h-3.5 w-3.5" aria-hidden="true" />
                {{ ativo ? textoAtivo : textoInativo }}
            </p>
        </div>
        <div v-if="alternavel" class="flex shrink-0 items-center gap-2 pt-0.5">
            <Loader2 v-if="salvando" class="h-4 w-4 animate-spin text-gray-500 motion-reduce:animate-none" aria-hidden="true" />
            <AppSwitch :model-value="ativo" :disabled="salvando"
                :sr-text="`${ativo ? 'Desligar' : 'Ligar'} ${titulo}`" @update:model-value="(valor) => emit('alternar', valor)" />
        </div>
    </li>
</template>
