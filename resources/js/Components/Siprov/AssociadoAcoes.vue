<script setup>
import { computed } from 'vue';
import { CreditCard, UserCheck, UserX, Users } from 'lucide-vue-next';
import MenuAcoes from '@/Components/MenuAcoes.vue';
import { isAtivo } from '@/Composables/Siprov/formatos';

const props = defineProps({
    item: { type: Object, required: true },
    familiar: { type: Boolean, default: false },
    podeAlterarSituacao: { type: Boolean, default: false },
});

const emit = defineEmits(['cartao', 'dependentes', 'situacao']);

const itens = computed(() => {
    const ativo = isAtivo(props.item);
    return [
        { rotulo: 'Gerar cartão', icone: CreditCard, acao: () => emit('cartao', props.item) },
        props.familiar && { rotulo: 'Ver dependentes', icone: Users, acao: () => emit('dependentes', props.item) },
        props.podeAlterarSituacao && {
            rotulo: ativo ? 'Inativar associado' : 'Ativar associado',
            icone: ativo ? UserX : UserCheck,
            variante: ativo ? 'perigo' : 'sucesso',
            separador: true,
            acao: () => emit('situacao', props.item),
        },
    ];
});
</script>

<template>
    <MenuAcoes :itens="itens" :nome="item.nomePessoa || 'associado'" />
</template>
