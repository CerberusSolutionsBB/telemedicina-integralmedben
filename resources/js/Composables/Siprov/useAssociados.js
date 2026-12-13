import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { nomeParceiro } from './formatos';

export const SITUACAO_PADRAO = 'Todos';
export const POR_PAGINA = 15;

export const SITUACOES = [
    { value: SITUACAO_PADRAO, label: 'Todos' },
    { value: 'Ativo', label: 'Ativos' },
    { value: 'Inativo', label: 'Inativos' },
];

// A SIPROV devolve [{ itens: [...] }], { itens: [...] } ou a lista direto.
const extrairItens = (data) => {
    if (Array.isArray(data) && data.length === 1 && data[0]?.itens) return data[0].itens;
    if (data?.itens) return data.itens;
    return Array.isArray(data) ? data : data ? [data] : [];
};

/**
 * Lista de associados da SIPROV: situação filtrada no servidor (recarrega só os
 * dados), busca/plano/parceiro e paginação no navegador (a lista vem inteira).
 */
export function useAssociados(props) {
    const page = usePage();

    const associados = ref(extrairItens(props.associados));
    const carregando = ref(false);

    const situacao = ref(new URLSearchParams(page.url?.split('?')[1] || '').get('situacaoBeneficio') || SITUACAO_PADRAO);
    const busca = ref('');
    const plano = ref('');
    const parceiro = ref('');
    const pagina = ref(1);

    watch(() => props.associados, (valor) => {
        associados.value = extrairItens(valor);
        pagina.value = 1;
    });

    const recarregar = () => {
        router.visit(route('siprov.index', { situacaoBeneficio: situacao.value }), {
            only: ['associados', 'siprovError'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                carregando.value = true;
                associados.value = [];
            },
            onFinish: () => {
                carregando.value = false;
            },
        });
    };

    const definirSituacao = (valor) => {
        if (situacao.value === valor || carregando.value) return;
        situacao.value = valor;
        recarregar();
    };

    // ── Opções dos filtros (a partir da própria lista) ──
    const opcoesPlano = computed(() => {
        const mapa = new Map();
        associados.value.forEach((item) => (item.planos || []).forEach((p) => {
            if (!mapa.has(String(p.codPlano))) mapa.set(String(p.codPlano), { value: String(p.codPlano), label: p.nome });
        }));
        return [...mapa.values()];
    });

    const opcoesParceiro = computed(() => {
        const nomes = new Set();
        associados.value.forEach((item) => (item.tenants || []).forEach((t) => {
            const nome = nomeParceiro(t);
            if (nome) nomes.add(nome);
        }));
        return [...nomes].sort((a, b) => a.localeCompare(b, 'pt-BR')).map((nome) => ({ value: nome, label: nome }));
    });

    // ── Filtragem ──
    const filtrados = computed(() => {
        const termo = busca.value.trim().toLowerCase();
        const digitos = termo.replace(/\D/g, '');

        return associados.value.filter((item) => {
            const casaBusca = !termo
                || (item.nomePessoa || '').toLowerCase().includes(termo)
                || (item.email || '').toLowerCase().includes(termo)
                || (digitos && String(item.cpfCnpj || '').replace(/\D/g, '').includes(digitos))
                || [item.dataCadastro, item.dataAdesao, item.dataAtivacao, item.dataNascimento].some((d) => (d || '').includes(termo))
                || String(item.codPessoa || '').includes(termo);

            const casaPlano = !plano.value || (item.planos || []).some((p) => String(p.codPlano) === plano.value);
            const casaParceiro = !parceiro.value || (item.tenants || []).some((t) => nomeParceiro(t) === parceiro.value);

            return casaBusca && casaPlano && casaParceiro;
        });
    });

    // ── Paginação local ──
    const totalPaginas = computed(() => Math.max(1, Math.ceil(filtrados.value.length / POR_PAGINA)));
    const paginaAtual = computed(() => filtrados.value.slice((pagina.value - 1) * POR_PAGINA, pagina.value * POR_PAGINA));
    const intervalo = computed(() => ({
        inicio: filtrados.value.length ? (pagina.value - 1) * POR_PAGINA + 1 : 0,
        fim: Math.min(pagina.value * POR_PAGINA, filtrados.value.length),
    }));

    const irPara = (numero) => {
        if (numero >= 1 && numero <= totalPaginas.value) pagina.value = numero;
    };

    watch([busca, plano, parceiro], () => { pagina.value = 1; });
    // Se a lista encolher (associado saiu ao inativar), não fica numa página vazia.
    watch(totalPaginas, (total) => { if (pagina.value > total) pagina.value = total; });

    // ── Filtros ativos ──
    const filtrosExtras = computed(() => (plano.value ? 1 : 0) + (parceiro.value ? 1 : 0));
    const temFiltros = computed(() => !!busca.value.trim() || filtrosExtras.value > 0 || situacao.value !== SITUACAO_PADRAO);

    const chips = computed(() => [
        plano.value && { tipo: 'plano', label: `Plano: ${opcoesPlano.value.find((p) => p.value === plano.value)?.label || plano.value}` },
        parceiro.value && { tipo: 'parceiro', label: `Parceiro: ${parceiro.value}` },
    ].filter(Boolean));

    const removerFiltro = (tipo) => {
        if (tipo === 'plano') plano.value = '';
        if (tipo === 'parceiro') parceiro.value = '';
    };

    const limparFiltros = () => {
        busca.value = '';
        plano.value = '';
        parceiro.value = '';
        if (situacao.value !== SITUACAO_PADRAO) {
            situacao.value = SITUACAO_PADRAO;
            recarregar();
        }
    };

    // Ativar/inativar: em "Todos" atualiza a linha; numa aba filtrada, ela sai da lista.
    const aplicarSituacao = (item, ativo) => {
        if (situacao.value === SITUACAO_PADRAO) {
            item.situacao = ativo ? 'ATIVO' : 'INATIVO';
        } else {
            associados.value = associados.value.filter((a) => a.codBeneficio !== item.codBeneficio);
        }
    };

    return {
        associados, carregando, situacao, busca, plano, parceiro, pagina,
        opcoesPlano, opcoesParceiro, filtrados, totalPaginas, paginaAtual, intervalo,
        filtrosExtras, temFiltros, chips,
        definirSituacao, recarregar, irPara, removerFiltro, limparFiltros, aplicarSituacao,
    };
}
