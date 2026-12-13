import { FileText, HeartPulse, ImagesIcon, Layers, MessageSquare, Settings, Sparkles, UserCog, Users } from 'lucide-vue-next'

/**
 * Seções da página do parceiro. Cada uma é uma página própria em /pagina/{tenant}/{slug}
 * (Pages/Pagina/Secoes); no painel do parceiro viram cartões com um indicador.
 */
export const SECOES = [
    { slug: 'formularios', label: 'Formulários', icon: FileText, descricao: 'Formulários vinculados e prazos.' },
    { slug: 'sms', label: 'Templates SMS', icon: MessageSquare, descricao: 'Mensagens enviadas aos pacientes.' },
    { slug: 'telemedicina', label: 'Telemedicina', icon: HeartPulse, descricao: 'Associados SIPROV vinculados.' },
    { slug: 'planos', label: 'Planos', icon: Layers, descricao: 'Planos contratados, cotas e histórico.' },
    { slug: 'pacientes', label: 'Pacientes', icon: Users, descricao: 'Pacientes cadastrados no parceiro.' },
    { slug: 'beneficiario', label: 'Beneficiário', icon: UserCog, descricao: 'Permissões do beneficiário e teto de cupom.' },
    { slug: 'logos', label: 'Logos', icon: ImagesIcon, descricao: 'Logo da página pública e do painel.' },
    { slug: 'cartao-dinamico', label: 'Cartão Dinâmico', icon: Sparkles, descricao: 'Cores, imagens e QR Code do cartão.' },
    { slug: 'configuracao', label: 'Configuração', icon: Settings, descricao: 'Módulos, cartões e mensagens.' },
]

export const secaoPorSlug = (slug) => SECOES.find((secao) => secao.slug === slug) ?? null

export const rotaSecao = (tenantId, slug) => route('pagina.secao', [tenantId, slug])
