// Formatação dos dados de associados da SIPROV para exibição.

export const formatCpf = (cpf) => {
    if (!cpf) return '—';
    const nums = String(cpf).replace(/\D/g, '');
    return nums.length === 11 ? nums.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4') : cpf;
};

export const formatData = (data) => data || '—';

const ACENTOS = { clinica: 'Clínica', saude: 'Saúde', odontologica: 'Odontológica' };
const MINUSCULAS = new Set(['de', 'da', 'do', 'das', 'dos', 'e']);

/**
 * "MEDBEM - CLINICA ONLINE FAMILIAR" → "Clínica Online Familiar":
 * sem o prefixo da marca e sem caixa alta, para ler sem esforço.
 */
export const nomePlano = (nome) => {
    if (!nome) return '—';
    return String(nome)
        .replace(/^\s*medbem\s*-\s*/i, '')
        .toLowerCase()
        .split(/\s+/)
        .map((palavra, i) => {
            if (ACENTOS[palavra]) return ACENTOS[palavra];
            if (i > 0 && MINUSCULAS.has(palavra)) return palavra;
            return palavra.charAt(0).toUpperCase() + palavra.slice(1);
        })
        .join(' ');
};

export const nomeParceiro = (tenant) => tenant?.details?.[0]?.descricao || tenant?.tenant_domain || tenant?.id || '';

// Situação do benefício: cor + ponto + texto (nunca só cor).
const SITUACOES = {
    ativo: { label: 'Ativo', classe: 'bg-green-50 text-green-700 border-green-200', ponto: 'bg-green-500' },
    suspenso: { label: 'Suspenso', classe: 'bg-amber-50 text-amber-700 border-amber-200', ponto: 'bg-amber-500' },
    inativo: { label: 'Inativo', classe: 'bg-red-50 text-red-700 border-red-200', ponto: 'bg-red-500' },
};

export const situacaoInfo = (situacao) => {
    const chave = String(situacao || '').toLowerCase();
    return SITUACOES[chave] || {
        label: situacao ? String(situacao).charAt(0).toUpperCase() + String(situacao).slice(1).toLowerCase() : '—',
        classe: 'bg-gray-50 text-gray-700 border-gray-200',
        ponto: 'bg-gray-400',
    };
};

export const isAtivo = (item) => String(item?.situacao || '').toLowerCase() === 'ativo';
export const isInativo = (item) => String(item?.situacao || '').toLowerCase() === 'inativo';
