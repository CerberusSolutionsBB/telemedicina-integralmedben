<script setup>
/**
 * Página do parceiro › Cartão Dinâmico: status, estilo, imagens, QR Code e textos do verso.
 */
import PaginaParceiroLayout from '@/Components/Pagina/PaginaParceiroLayout.vue'
import ImageUpload from '@/Components/ImageUpload.vue'
import SearchInput from '@/Components/SearchInput.vue'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { useCartaoDinamico } from '@/Composables/Pagina/useCartaoDinamico'
import { AlertCircle, ImagesIcon, Info, Palette, QrCode, Settings, Sparkles } from 'lucide-vue-next'

const props = defineProps({
    tenant: { type: Object, required: true },
    cartaoDinamicoEnabled: { type: Boolean, default: false },
    cartaoDinamico: { type: Object, default: () => ({}) },
})

const {
    fontesCartaoDinamico,
    isTogglingCartaoDinamico,
    toggleCartaoDinamico,
    isSavingCoresCartaoDinamico,
    corPrimariaCartaoDinamico,
    corSecundariaCartaoDinamico,
    corTextoCartaoDinamico,
    fonteCartaoDinamico,
    salvarCoresCartaoDinamico,
    isSavingQrcodeCartaoDinamico,
    qrcodeHabilitadoCartaoDinamico,
    qrcodeDadosCartaoDinamico,
    versoTextoInfoCartaoDinamico,
    versoRodapeCartaoDinamico,
    salvarQrcodeCartaoDinamico,
    cartaoDinamicoAssets,
    handleCartaoImagemChange,
    cartaoDinamicoSearch,
    cartaoDinamicoActiveCategory,
    cartaoDinamicoConfigurations,
    cartaoDinamicoAllCategories,
    cartaoDinamicoConfigsByCategory,
    isCartaoDinamicoExpanded,
    toggleCartaoDinamicoExpand,
    clearCartaoDinamicoFiltros,
    cartaoDinamicoTypeIconClasses,
    cartaoDinamicoHighlight,
    cartaoDinamicoHasUnsavedChanges,
} = useCartaoDinamico(props)

// Ícone por tipo de configuração/categoria: reconhecer cada card sem precisar ler o texto.
const cartaoDinamicoTypeIcon = (config) => {
    if (config.type === 'image') return ImagesIcon
    if (config.type === 'toggle') return Sparkles
    if (config.type === 'qrcode') return QrCode
    return Palette
}

const cartaoDinamicoCategoryIconMap = {
    all: Settings,
    'Aparência': Palette,
    'Imagens': ImagesIcon,
    'Status': Sparkles,
    'QR Code': QrCode,
}

const cartaoDinamicoCategoryIcon = (category) => cartaoDinamicoCategoryIconMap[category] || Settings
</script>

<template>
    <PaginaParceiroLayout :tenant="tenant" secao="cartao-dinamico">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="space-y-5">
                <div>
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <Sparkles class="w-5 h-5 text-purple-500" />
                        Cartão Dinâmico
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">
                        Configure a identidade visual do cartão de paciente deste parceiro: cores, logo e
                        imagens de frente/verso. Este cartão é gerado à parte do "Gerar Cartão" tradicional.
                    </p>
                </div>

                <!-- Opções de configuração -->
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Opções de configuração</h3>
                            <p class="text-sm text-gray-500 mt-1">
                                Busque e edite as configurações disponíveis para este tenant.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 px-4 py-2 bg-purple-50 text-purple-700 rounded-lg text-sm shrink-0">
                            <span class="font-medium">
                                {{ cartaoDinamicoConfigurations.length }} configurações
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="space-y-4">
                    <!-- Busca em primeiro lugar: é o caminho mais rápido até a configuração desejada -->
                    <div class="max-w-lg">
                        <SearchInput v-model="cartaoDinamicoSearch" placeholder="Buscar configurações..."
                            focus-color="purple" size="lg" />
                    </div>

                    <div class="flex items-center gap-2 overflow-x-auto pb-1 cartao-dinamico-scrollbar-hide">
                        <button v-for="category in cartaoDinamicoAllCategories" :key="category" type="button"
                            @click="cartaoDinamicoActiveCategory = category"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors"
                            :class="cartaoDinamicoActiveCategory === category
                                ? 'bg-purple-600 text-white shadow-sm'
                                : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'">
                            <component :is="cartaoDinamicoCategoryIcon(category)" class="w-3.5 h-3.5 shrink-0" />
                            {{ category === 'all' ? 'Todas' : category }}
                        </button>
                    </div>
                </div>

                <!-- Conteúdo -->
                <div v-if="Object.keys(cartaoDinamicoConfigsByCategory).length" class="space-y-8">
                    <section v-for="(configs, category) in cartaoDinamicoConfigsByCategory" :key="category"
                        class="space-y-4">
                        <div class="flex items-center gap-2">
                            <component :is="cartaoDinamicoCategoryIcon(category)"
                                class="w-4 h-4 text-gray-400 shrink-0" />
                            <h4 class="text-sm font-semibold text-gray-700">{{ category }}</h4>
                            <div class="flex-1 h-px bg-gray-200"></div>
                            <span class="text-xs text-gray-400 font-medium">{{ configs.length }} itens</span>
                        </div>

                        <!-- No máximo 2 colunas: menos alvos visuais competindo por atenção ao mesmo tempo -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <div v-for="config in configs" :key="config.key"
                                class="bg-white rounded-xl border border-gray-200 overflow-hidden transition-shadow"
                                :class="{ 'shadow-md': isCartaoDinamicoExpanded(config.key) }">
                                <!-- Header -->
                                <div class="p-5 cursor-pointer select-none"
                                    @click="toggleCartaoDinamicoExpand(config.key)" role="button"
                                    :aria-expanded="isCartaoDinamicoExpanded(config.key)">
                                    <div class="flex items-start gap-3">
                                        <!-- Ícone fixo por tipo: reconhecimento visual sem precisar ler o texto -->
                                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                            :class="cartaoDinamicoTypeIconClasses(config)">
                                            <component :is="cartaoDinamicoTypeIcon(config)" class="w-5 h-5" />
                                        </div>

                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h5 class="font-semibold text-gray-900 text-sm"
                                                    v-html="cartaoDinamicoHighlight(config.label)"></h5>
                                                <span v-if="cartaoDinamicoHasUnsavedChanges(config)"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[11px] font-medium text-amber-700 bg-amber-50 border border-amber-200 shrink-0">
                                                    <AlertCircle class="w-3 h-3" />
                                                    não salvo
                                                </span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-1"
                                                v-html="cartaoDinamicoHighlight(config.description)"></p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <img v-if="config.type === 'image' && cartaoDinamicoAssets[config.key]"
                                                :src="cartaoDinamicoAssets[config.key]"
                                                class="w-8 h-8 rounded-lg object-cover border border-gray-200"
                                                alt="Preview" />
                                            <span v-if="config.type === 'toggle'" :class="[
                                                'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium',
                                                props.cartaoDinamicoEnabled
                                                    ? 'bg-purple-100 text-purple-700 border border-purple-200'
                                                    : 'bg-gray-100 text-gray-500 border border-gray-200',
                                            ]">
                                                {{ props.cartaoDinamicoEnabled ? 'Ativado' : 'Desativado' }}
                                            </span>
                                            <span v-if="config.type === 'qrcode'" :class="[
                                                'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium',
                                                qrcodeHabilitadoCartaoDinamico
                                                    ? 'bg-indigo-100 text-indigo-700 border border-indigo-200'
                                                    : 'bg-gray-100 text-gray-500 border border-gray-200',
                                            ]">
                                                {{ qrcodeHabilitadoCartaoDinamico ? 'Ativado' : 'Desativado' }}
                                            </span>
                                            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200"
                                                :class="{ 'rotate-180': isCartaoDinamicoExpanded(config.key) }"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    stroke-width="2" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </div>
                                    </div>
                                </div>

                                <!-- Body -->
                                <Transition name="cartao-dinamico-expand">
                                    <div v-if="isCartaoDinamicoExpanded(config.key)"
                                        class="border-t border-gray-100 p-5 space-y-4">
                                        <!-- Estilo -->
                                        <template v-if="config.type === 'style'">
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                <div class="grid gap-2">
                                                    <Label for="cartao_cor_primaria">Cor Primária</Label>
                                                    <div class="flex items-center gap-3">
                                                        <input id="cartao_cor_primaria" type="color"
                                                            v-model="corPrimariaCartaoDinamico"
                                                            class="w-12 h-10 rounded border border-input cursor-pointer" />
                                                        <input type="text" v-model="corPrimariaCartaoDinamico"
                                                            placeholder="#22d3ee"
                                                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm flex-1" />
                                                    </div>
                                                </div>
                                                <div class="grid gap-2">
                                                    <Label for="cartao_cor_secundaria">Cor Secundária</Label>
                                                    <div class="flex items-center gap-3">
                                                        <input id="cartao_cor_secundaria" type="color"
                                                            v-model="corSecundariaCartaoDinamico"
                                                            class="w-12 h-10 rounded border border-input cursor-pointer" />
                                                        <input type="text" v-model="corSecundariaCartaoDinamico"
                                                            placeholder="#0e7490"
                                                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm flex-1" />
                                                    </div>
                                                </div>
                                                <div class="grid gap-2">
                                                    <Label for="cartao_cor_texto">Cor do Texto</Label>
                                                    <div class="flex items-center gap-3">
                                                        <input id="cartao_cor_texto" type="color"
                                                            v-model="corTextoCartaoDinamico"
                                                            class="w-12 h-10 rounded border border-input cursor-pointer" />
                                                        <input type="text" v-model="corTextoCartaoDinamico"
                                                            placeholder="#ffffff"
                                                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm flex-1" />
                                                    </div>
                                                </div>
                                                <div class="grid gap-2">
                                                    <Label for="cartao_fonte">Fonte</Label>
                                                    <select id="cartao_fonte" v-model="fonteCartaoDinamico"
                                                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                                                        <option v-for="fonte in fontesCartaoDinamico"
                                                            :key="fonte.value" :value="fonte.value">
                                                            {{ fonte.label }}
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="flex justify-end pt-2 border-t border-gray-100">
                                                <Button type="button" :disabled="isSavingCoresCartaoDinamico"
                                                    @click="salvarCoresCartaoDinamico">
                                                    {{ isSavingCoresCartaoDinamico ? 'Salvando...' : 'Salvar Estilo' }}
                                                </Button>
                                            </div>
                                        </template>

                                        <!-- Imagens -->
                                        <template v-else-if="config.type === 'image'">
                                            <ImageUpload :label="config.label" :description="config.description"
                                                :model-value="cartaoDinamicoAssets[config.key]"
                                                :preview-url="cartaoDinamicoAssets[config.key]"
                                                :show-posicao-selector="false"
                                                @update:model-value="(val) => handleCartaoImagemChange(config.key, val)" />
                                        </template>

                                        <!-- Status -->
                                        <template v-else-if="config.type === 'toggle'">
                                            <div
                                                class="flex items-start gap-3 p-4 rounded-xl border border-purple-200 bg-purple-50 text-purple-800">
                                                <Info class="w-5 h-5 shrink-0 mt-0.5" />
                                                <div class="text-sm">
                                                    <p class="font-medium">
                                                        {{ config.label }}
                                                    </p>
                                                    <p class="text-xs text-purple-700 mt-1">
                                                        {{ config.description }}
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="flex items-center justify-between gap-4 mt-4">
                                                <p class="text-sm text-gray-600 flex-1">
                                                    Status atual do cartão dinâmico.
                                                </p>
                                                <button @click="toggleCartaoDinamico"
                                                    :disabled="isTogglingCartaoDinamico" :class="[
                                                        'relative inline-flex h-7 w-12 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2',
                                                        props.cartaoDinamicoEnabled ? 'bg-purple-600' : 'bg-gray-200',
                                                        isTogglingCartaoDinamico ? 'opacity-50 cursor-not-allowed' : '',
                                                    ]">
                                                    <span :class="[
                                                        'pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow-lg ring-0 transition duration-200 ease-in-out',
                                                        props.cartaoDinamicoEnabled ? 'translate-x-5' : 'translate-x-0',
                                                    ]" />
                                                </button>
                                            </div>
                                        </template>

                                        <!-- QR Code e Textos do Verso -->
                                        <template v-else-if="config.type === 'qrcode'">
                                            <div
                                                class="flex items-start gap-3 p-4 rounded-xl border border-cyan-200 bg-cyan-50 text-cyan-800">
                                                <Info class="w-5 h-5 shrink-0 mt-0.5" />
                                                <div class="text-sm">
                                                    <p class="font-medium">
                                                        QR Code e textos do verso do cartão
                                                    </p>
                                                    <p class="text-xs text-cyan-700 mt-1">
                                                        O QR Code é exibido no centro do verso do cartão
                                                        dinâmico. Os textos abaixo substituem os textos fixos
                                                        ao lado do QR Code e no rodapé do verso.
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="flex items-center justify-between gap-4 p-4 rounded-xl border border-gray-200 bg-gray-50">
                                                <div class="text-sm">
                                                    <p class="font-medium text-gray-800">QR Code habilitado</p>
                                                    <p class="text-xs text-gray-500 mt-0.5">
                                                        Quando desativado, o verso do cartão exibe "QR Code desativado" no lugar da imagem.
                                                    </p>
                                                </div>
                                                <button type="button"
                                                    @click="qrcodeHabilitadoCartaoDinamico = !qrcodeHabilitadoCartaoDinamico"
                                                    :class="[
                                                        'relative inline-flex h-7 w-12 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out',
                                                        qrcodeHabilitadoCartaoDinamico ? 'bg-indigo-600' : 'bg-gray-200',
                                                    ]">
                                                    <span :class="[
                                                        'pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow-lg ring-0 transition duration-200 ease-in-out',
                                                        qrcodeHabilitadoCartaoDinamico ? 'translate-x-5' : 'translate-x-0',
                                                    ]" />
                                                </button>
                                            </div>

                                            <div class="grid gap-2">
                                                <Label for="cartao_qrcode_dados">O que colocar no QR Code</Label>
                                                <textarea id="cartao_qrcode_dados" v-model="qrcodeDadosCartaoDinamico"
                                                    rows="2" placeholder="URL, texto ou dado que será codificado no QR Code"
                                                    class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm"></textarea>
                                                <p class="text-xs text-gray-400">
                                                    Se deixado em branco, é usado o link padrão configurado no sistema.
                                                </p>
                                            </div>

                                            <div class="grid gap-2">
                                                <Label for="cartao_verso_texto_info">Texto ao lado do QR Code</Label>
                                                <input id="cartao_verso_texto_info" type="text"
                                                    v-model="versoTextoInfoCartaoDinamico" placeholder="Solicite atendimento 24h"
                                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
                                            </div>

                                            <div class="grid gap-2">
                                                <Label for="cartao_verso_rodape">Texto de rodapé do verso</Label>
                                                <textarea id="cartao_verso_rodape" v-model="versoRodapeCartaoDinamico"
                                                    rows="4" placeholder="Uma linha por frase"
                                                    class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm"></textarea>
                                                <p class="text-xs text-gray-400">
                                                    Cada linha vira uma linha separada no cartão.
                                                </p>
                                            </div>

                                            <div class="flex justify-end pt-2 border-t border-gray-100">
                                                <Button type="button" :disabled="isSavingQrcodeCartaoDinamico"
                                                    @click="salvarQrcodeCartaoDinamico">
                                                    {{ isSavingQrcodeCartaoDinamico ? 'Salvando...' : 'Salvar' }}
                                                </Button>
                                            </div>
                                        </template>
                                    </div>
                                </Transition>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Empty -->
                <div v-else class="text-center py-16 bg-white rounded-xl border border-gray-200">
                    <h3 class="text-sm font-semibold text-gray-900 mb-1">Nenhuma configuração encontrada</h3>
                    <p class="text-sm text-gray-500">Tente ajustar os filtros ou termos de busca.</p>
                    <button v-if="cartaoDinamicoSearch || cartaoDinamicoActiveCategory !== 'all'" type="button"
                        @click="clearCartaoDinamicoFiltros"
                        class="mt-4 px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition-colors">
                        Limpar filtros
                    </button>
                </div>
            </div>
        </div>
    </PaginaParceiroLayout>
</template>
