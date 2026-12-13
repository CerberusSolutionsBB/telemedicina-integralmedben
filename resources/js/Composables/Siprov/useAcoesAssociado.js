import { ref } from 'vue';
import axios from 'axios';
import { showToast } from '@/Utils/toast';
import { isAtivo } from './formatos';

/**
 * Ações de um associado com confirmação: gerar o cartão (PDF) e ativar/inativar
 * o benefício na SIPROV. `aplicarSituacao(item, ativo)` atualiza a lista.
 */
export function useAcoesAssociado(aplicarSituacao) {
    const cartao = ref({ show: false, item: null, isProcessing: false });
    const situacao = ref({ show: false, item: null, ativar: false, isProcessing: false });

    const abrirCartao = (item) => {
        cartao.value = { show: true, item, isProcessing: false };
    };

    const fecharCartao = () => {
        if (!cartao.value.isProcessing) cartao.value.show = false;
    };

    const gerarCartao = async () => {
        const item = cartao.value.item;
        if (!item) return;

        cartao.value.isProcessing = true;

        const params = new URLSearchParams();
        ['nomePessoa', 'cpfCnpj', 'email', 'telefoneCelular', 'codPessoa', 'codBeneficio', 'dataCadastro', 'dataAdesao', 'dataAtivacao', 'situacao']
            .forEach((campo) => params.append(campo, item[campo] || ''));
        (item.planos || []).forEach((plano, i) => {
            params.append(`planos[${i}][codPlano]`, plano.codPlano);
            params.append(`planos[${i}][nome]`, plano.nome);
        });

        try {
            const resposta = await fetch(route('siprov.cartao') + '?' + params.toString());
            if (!resposta.ok) throw new Error(`HTTP ${resposta.status}`);

            const url = window.URL.createObjectURL(await resposta.blob());
            const link = document.createElement('a');
            link.href = url;
            link.download = `cartao-${item.codPessoa || 'associado'}.pdf`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
            showToast('Cartão gerado. O download do PDF começou.', 'success');
        } catch {
            showToast('Não foi possível gerar o cartão. Tente novamente.', 'error');
        } finally {
            cartao.value.isProcessing = false;
            fecharCartao();
        }
    };

    const abrirSituacao = (item) => {
        situacao.value = { show: true, item, ativar: !isAtivo(item), isProcessing: false };
    };

    const fecharSituacao = () => {
        if (!situacao.value.isProcessing) situacao.value.show = false;
    };

    const confirmarSituacao = async () => {
        const { item, ativar } = situacao.value;
        if (!item) return;

        situacao.value.isProcessing = true;

        try {
            const { data } = await axios.put(route('siprov.situacao', item.codBeneficio), {
                cpf: item.cpfCnpj,
                codPlano: item.planos?.[0]?.codPlano,
                ativo: ativar,
            });
            showToast(data.message || 'Situação alterada com sucesso.', 'success');
            aplicarSituacao(item, ativar);
        } catch (erro) {
            showToast(erro.response?.data?.message || 'Não foi possível alterar a situação do associado.', 'error');
        } finally {
            situacao.value.isProcessing = false;
            fecharSituacao();
        }
    };

    return { cartao, situacao, abrirCartao, fecharCartao, gerarCartao, abrirSituacao, fecharSituacao, confirmarSituacao };
}
