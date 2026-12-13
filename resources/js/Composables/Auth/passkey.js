import axios from 'axios';
import { browserSupportsWebAuthn, startAuthentication, startRegistration } from '@simplewebauthn/browser';

/** O navegador consegue usar passkeys? (só faz sentido no cliente) */
export const suportaPasskey = () => typeof window !== 'undefined' && browserSupportsWebAuthn();

/**
 * Traduz os erros do WebAuthn para uma frase que diz o que fazer.
 * Retorna null quando a pessoa só cancelou: nesse caso não há o que mostrar.
 */
export function mensagemErroPasskey(erro) {
    const nome = erro?.name;

    if (nome === 'NotAllowedError' || nome === 'AbortError') {
        return null;
    }

    if (nome === 'InvalidStateError') {
        return 'Este dispositivo já tem uma passkey cadastrada nesta conta.';
    }

    if (nome === 'SecurityError') {
        return 'Passkey só funciona no endereço oficial do painel, com HTTPS.';
    }

    // Erros de validação do Laravel nas chamadas por axios (422).
    const erros = erro?.response?.data?.errors;
    if (erros) {
        return Object.values(erros).flat()[0];
    }

    if (erro?.response?.status === 429) {
        return 'Muitas tentativas. Aguarde um minuto e tente de novo.';
    }

    return 'Não foi possível usar a passkey. Tente de novo.';
}

/** Pede o desafio ao servidor e abre o diálogo do navegador. Retorna a credencial em JSON. */
export async function assinarLoginComPasskey() {
    const { data } = await axios.get(route('passkey.login.opcoes'));
    const resposta = await startAuthentication({ optionsJSON: data });

    return JSON.stringify(resposta);
}

/** Confirma a senha, gera as opções e cria a passkey no dispositivo. Retorna a credencial em JSON. */
export async function criarPasskey(senha) {
    const { data } = await axios.post(route('perfil.passkeys.opcoes'), { password: senha });
    const resposta = await startRegistration({ optionsJSON: data });

    return JSON.stringify(resposta);
}
