<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuPortal,
    DropdownMenuRoot, DropdownMenuSeparator, DropdownMenuTrigger,
} from 'reka-ui';
import { MoreVertical } from 'lucide-vue-next';

/**
 * Menu de ações de uma linha (botão ⋮). Cada item:
 *   { rotulo, icone?, acao?: () => void, href?: string, externo?: boolean,
 *     variante?: 'perigo' | 'sucesso', separador?: boolean, desabilitado?: boolean, dica?: string }
 * `href` navega com o Inertia; com `externo` abre em nova aba (ex.: PDF).
 * Itens falsos (`cond && {...}`) são ignorados, para montar a lista com permissões.
 */
// Classes passadas ao componente vão para o botão ⋮ (o Root não renderiza elemento).
defineOptions({ inheritAttrs: false });

const props = defineProps({
    itens: { type: Array, default: () => [] },
    // Nome do registro: vira o cabeçalho do menu e o rótulo "Ações de …".
    nome: { type: String, default: '' },
    desabilitado: { type: Boolean, default: false },
});

const visiveis = computed(() => props.itens.filter(Boolean));
const rotulo = computed(() => (props.nome ? `Ações de ${props.nome}` : 'Ações'));

const variantes = {
    padrao: { texto: 'text-gray-900', icone: 'text-gray-600' },
    perigo: { texto: 'text-red-700', icone: 'text-red-700' },
    sucesso: { texto: 'text-green-700', icone: 'text-green-700' },
};
const cor = (item) => variantes[item.variante] || variantes.padrao;

const itemClasse = 'flex min-h-11 w-full cursor-pointer select-none items-center gap-3 rounded-md px-3 py-1.5 text-left text-sm outline-none transition-colors duration-150 motion-reduce:transition-none data-[highlighted]:bg-gray-100 data-[disabled]:cursor-not-allowed data-[disabled]:opacity-50 dark:data-[highlighted]:bg-gray-800';

const selecionar = (item) => {
    if (!item.href) item.acao?.();
};
</script>

<template>
    <DropdownMenuRoot v-if="visiveis.length" :modal="false">
        <DropdownMenuTrigger v-bind="$attrs" :aria-label="rotulo" :title="rotulo" :disabled="desabilitado"
            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-gray-700 transition-colors duration-150 hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 data-[state=open]:bg-gray-100 dark:focus-visible:ring-offset-gray-900 dark:data-[state=open]:bg-gray-800 motion-reduce:transition-none">
            <MoreVertical class="h-5 w-5" aria-hidden="true" />
        </DropdownMenuTrigger>

        <DropdownMenuPortal>
            <DropdownMenuContent align="end" :side-offset="4" :collision-padding="8"
                class="z-50 min-w-[13rem] max-w-[18rem] rounded-lg border border-gray-200 bg-white p-1 shadow-lg">
                <DropdownMenuLabel v-if="nome" class="truncate px-3 py-2 text-xs font-medium text-gray-500">{{ nome }}</DropdownMenuLabel>

                <template v-for="(item, i) in visiveis" :key="item.rotulo">
                    <DropdownMenuSeparator v-if="item.separador && i > 0" class="my-1 h-px bg-gray-200" />

                    <DropdownMenuItem :as-child="!!item.href && !item.desabilitado" :disabled="item.desabilitado"
                        :class="[itemClasse, cor(item).texto]" @select="selecionar(item)">
                        <a v-if="item.href && item.externo && !item.desabilitado" :href="item.href" target="_blank" rel="noopener"
                            :class="[itemClasse, cor(item).texto]">
                            <component :is="item.icone" v-if="item.icone" :class="['h-4 w-4 shrink-0', cor(item).icone]" aria-hidden="true" />
                            {{ item.rotulo }}
                            <span class="sr-only">(abre em nova aba)</span>
                        </a>
                        <Link v-else-if="item.href && !item.desabilitado" :href="item.href" :class="[itemClasse, cor(item).texto]">
                            <component :is="item.icone" v-if="item.icone" :class="['h-4 w-4 shrink-0', cor(item).icone]" aria-hidden="true" />
                            {{ item.rotulo }}
                        </Link>
                        <template v-else>
                            <component :is="item.icone" v-if="item.icone" :class="['h-4 w-4 shrink-0', cor(item).icone]" aria-hidden="true" />
                            <span class="min-w-0">
                                <span class="block">{{ item.rotulo }}</span>
                                <span v-if="item.dica" class="block text-xs font-normal text-gray-600">{{ item.dica }}</span>
                            </span>
                        </template>
                    </DropdownMenuItem>
                </template>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
