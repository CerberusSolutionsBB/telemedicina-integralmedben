<script setup>
import { onMounted, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Fingerprint, KeyRound, Loader2, Plus, Trash2 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Label } from '@/Components/ui/label';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import InputError from '@/Components/InputError.vue';
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal.vue';
import { showToast } from '@/Utils/toast';
import { criarPasskey, mensagemErroPasskey, suportaPasskey } from '@/Composables/Auth/passkey';

defineProps({
    passkeys: { type: Array, default: () => [] },
});

const suportado = ref(true);
onMounted(() => {
    suportado.value = suportaPasskey();
});

const dataHora = (iso) => (iso
    ? new Date(iso).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' })
    : null);

// Sugere um nome que ajuda a reconhecer o aparelho depois ("Chrome no Android").
const nomeSugerido = () => {
    const ua = navigator.userAgent;
    const navegador = /Edg\//.test(ua) ? 'Edge' : /Firefox\//.test(ua) ? 'Firefox'
        : /Chrome\//.test(ua) ? 'Chrome' : /Safari\//.test(ua) ? 'Safari' : 'Navegador';
    const sistema = /Android/.test(ua) ? 'Android' : /iPhone|iPad/.test(ua) ? 'iPhone'
        : /Mac OS X/.test(ua) ? 'Mac' : /Windows/.test(ua) ? 'Windows' : /Linux/.test(ua) ? 'Linux' : '';

    return sistema ? `${navegador} no ${sistema}` : navegador;
};

// Adicionar
const dialogAberto = ref(false);
const salvando = ref(false);
const form = reactive({ nome: '', senha: '' });
const erros = reactive({ nome: '', senha: '', geral: '' });

const limparErros = () => Object.assign(erros, { nome: '', senha: '', geral: '' });

const abrirDialog = () => {
    limparErros();
    Object.assign(form, { nome: nomeSugerido(), senha: '' });
    dialogAberto.value = true;
};

const alterarDialog = (aberto) => {
    // Enquanto o navegador pede a digital/PIN, o diálogo não fecha.
    if (!salvando.value) dialogAberto.value = aberto;
};

const adicionar = async () => {
    limparErros();
    if (!form.nome.trim()) {
        erros.nome = 'Dê um nome para reconhecer este dispositivo.';
        return;
    }
    if (!form.senha) {
        erros.senha = 'Informe sua senha atual.';
        return;
    }

    salvando.value = true;

    let credencial;
    try {
        credencial = await criarPasskey(form.senha);
    } catch (erro) {
        const senha = erro?.response?.data?.errors?.password;
        if (senha) {
            erros.senha = senha[0];
        } else {
            erros.geral = mensagemErroPasskey(erro) ?? '';
        }
        salvando.value = false;
        return;
    }

    router.post(route('perfil.passkeys.store'), { nome: form.nome.trim(), credencial }, {
        preserveScroll: true,
        onSuccess: () => {
            salvando.value = false;
            dialogAberto.value = false;
            showToast('Passkey adicionada. Você já pode usá-la para entrar.', 'success');
        },
        onError: (e) => {
            erros.nome = e.nome || '';
            erros.geral = e.passkey || e.credencial || '';
        },
        onFinish: () => {
            salvando.value = false;
        },
    });
};

// Remover
const remocao = reactive({ show: false, passkey: null, processando: false });

const pedirRemocao = (passkey) => Object.assign(remocao, { show: true, passkey, processando: false });
const fecharRemocao = () => {
    if (!remocao.processando) remocao.show = false;
};

const remover = () => {
    remocao.processando = true;
    router.delete(route('perfil.passkeys.destroy', remocao.passkey.id), {
        preserveScroll: true,
        onSuccess: () => {
            remocao.show = false;
            showToast('Passkey removida.', 'success');
        },
        onError: () => showToast('Não foi possível remover a passkey. Tente de novo.', 'error'),
        onFinish: () => {
            remocao.processando = false;
        },
    });
};
</script>

<template>
    <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6" aria-labelledby="titulo-passkeys">
        <div class="mb-4 flex flex-col gap-3 border-b border-gray-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-2">
                <Fingerprint class="mt-0.5 h-5 w-5 shrink-0 text-cyan-600" aria-hidden="true" />
                <div>
                    <h2 id="titulo-passkeys" class="font-semibold text-gray-900">Passkeys</h2>
                    <p class="mt-1 max-w-prose text-sm text-gray-600">
                        Entre sem digitar a senha, usando a digital, o rosto ou o PIN do dispositivo.
                        A senha continua valendo.
                    </p>
                </div>
            </div>

            <Button v-if="suportado" type="button" @click="abrirDialog"
                class="min-h-11 w-full gap-2 bg-cyan-600 text-white hover:bg-cyan-700 focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 sm:w-auto dark:focus-visible:ring-offset-gray-900">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Adicionar passkey
            </Button>
        </div>

        <p v-if="!suportado" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-700"
            role="status">
            Este navegador não suporta passkeys. Use outro navegador ou dispositivo para cadastrar.
        </p>

        <ul v-if="passkeys.length" class="divide-y divide-gray-100" aria-label="Passkeys cadastradas">
            <li v-for="passkey in passkeys" :key="passkey.id" class="flex items-center gap-3 py-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700"
                    aria-hidden="true">
                    <KeyRound class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium text-gray-900" :title="passkey.nome">{{ passkey.nome }}</p>
                    <p class="text-sm text-gray-600">
                        Criada em {{ dataHora(passkey.criada_em) }}
                        <span aria-hidden="true">·</span>
                        {{ passkey.usada_em ? `Último uso ${dataHora(passkey.usada_em)}` : 'Ainda não usada' }}
                    </p>
                </div>
                <button type="button" @click="pedirRemocao(passkey)" :aria-label="`Remover passkey ${passkey.nome}`"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-gray-600 transition-colors hover:bg-red-50 hover:text-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 motion-reduce:transition-none dark:focus-visible:ring-offset-gray-900">
                    <Trash2 class="h-4 w-4" aria-hidden="true" />
                </button>
            </li>
        </ul>

        <p v-else class="text-sm text-gray-600">
            Nenhuma passkey cadastrada.
            <template v-if="suportado">Adicione uma para entrar mais rápido neste dispositivo.</template>
        </p>
    </section>

    <Dialog :open="dialogAberto" @update:open="alterarDialog">
        <DialogContent class="w-full max-w-lg">
            <DialogHeader>
                <DialogTitle>Adicionar passkey</DialogTitle>
                <DialogDescription>
                    Confirme sua senha. Depois, o navegador vai pedir a digital, o rosto ou o PIN deste dispositivo.
                </DialogDescription>
            </DialogHeader>

            <form id="form-passkey" class="space-y-4" @submit.prevent="adicionar">
                <div class="space-y-1">
                    <Label for="passkey_nome" class="font-medium text-gray-700">Nome do dispositivo *</Label>
                    <input id="passkey_nome" v-model="form.nome" type="text" maxlength="60" autocomplete="off"
                        aria-required="true" :aria-invalid="!!erros.nome" aria-describedby="passkey_nome_ajuda"
                        class="block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 sm:text-sm"
                        :class="{ 'border-red-500': erros.nome }" />
                    <p id="passkey_nome_ajuda" class="text-sm text-gray-600">Ex.: Notebook do trabalho, Celular.</p>
                    <InputError :message="erros.nome" />
                </div>

                <div class="space-y-1">
                    <Label for="passkey_senha" class="font-medium text-gray-700">Senha atual *</Label>
                    <input id="passkey_senha" v-model="form.senha" type="password" autocomplete="current-password"
                        aria-required="true" :aria-invalid="!!erros.senha"
                        class="block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 sm:text-sm"
                        :class="{ 'border-red-500': erros.senha }" />
                    <InputError :message="erros.senha" />
                </div>

                <p v-if="erros.geral" role="alert"
                    class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-600">
                    {{ erros.geral }}
                </p>
            </form>

            <DialogFooter class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" class="min-h-11" :disabled="salvando"
                    @click="dialogAberto = false">
                    Cancelar
                </Button>
                <Button type="submit" form="form-passkey" :disabled="salvando"
                    class="min-h-11 gap-2 bg-cyan-600 text-white hover:bg-cyan-700 focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900">
                    <Loader2 v-if="salvando" class="h-4 w-4 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                    <Fingerprint v-else class="h-4 w-4" aria-hidden="true" />
                    {{ salvando ? 'Aguardando o dispositivo…' : 'Criar passkey' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <ConfirmDeleteModal :show="remocao.show" title="Remover passkey" :item-name="remocao.passkey?.nome ?? ''"
        message="Tem certeza que deseja remover esta passkey?"
        warning-message="Você não vai mais conseguir entrar com ela. A senha continua valendo."
        confirm-text="Remover passkey" :is-processing="remocao.processando" variant="danger" @close="fecharRemocao"
        @confirm="remover" />
</template>
