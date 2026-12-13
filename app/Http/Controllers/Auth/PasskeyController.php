<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelPasskeys\Actions\GeneratePasskeyRegisterOptionsAction;
use Spatie\LaravelPasskeys\Actions\StorePasskeyAction;
use Spatie\LaravelPasskeys\Exceptions\InvalidPasskey;
use Spatie\LaravelPasskeys\Exceptions\InvalidPasskeyOptions;
use Spatie\LaravelPasskeys\Support\Config;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Passkeys do usuário logado no painel central (aba Segurança do perfil).
 */
class PasskeyController extends Controller
{
    private const SESSAO_OPCOES = 'passkey-registration-options';

    /**
     * Confirma a senha atual e gera as opções de cadastro da nova passkey.
     */
    public function opcoes(Request $request): Response
    {
        $request->validate(
            ['password' => ['required', 'string', 'current_password']],
            [
                'password.required' => 'Informe sua senha atual.',
                'password.current_password' => 'Senha incorreta. Confira e tente de novo.',
            ],
        );

        $opcoes = Config::getAction('generate_passkey_register_options', GeneratePasskeyRegisterOptionsAction::class)
            ->execute($request->user());

        $request->session()->put(self::SESSAO_OPCOES, $opcoes);

        return response($opcoes, 200, ['Content-Type' => 'application/json']);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate(
            [
                'nome' => ['required', 'string', 'max:60'],
                'credencial' => ['required', 'string', 'json'],
            ],
            [
                'nome.required' => 'Dê um nome para reconhecer este dispositivo.',
                'nome.max' => 'Use no máximo 60 caracteres no nome.',
                'credencial.*' => 'Não recebemos a resposta do dispositivo. Tente de novo.',
            ],
        );

        $opcoes = $request->session()->pull(self::SESSAO_OPCOES);

        if (! is_string($opcoes)) {
            throw ValidationException::withMessages([
                'passkey' => 'O cadastro expirou. Comece de novo.',
            ]);
        }

        try {
            Config::getAction('store_passkey', StorePasskeyAction::class)->execute(
                $request->user(),
                $dados['credencial'],
                $opcoes,
                $request->getHost(),
                ['name' => trim($dados['nome'])],
            );
        } catch (Throwable $erro) {
            // Resposta inválida do navegador é esperada; o resto vai para o log.
            if (! $erro instanceof InvalidPasskey && ! $erro instanceof InvalidPasskeyOptions) {
                report($erro);
            }

            throw ValidationException::withMessages([
                'passkey' => 'Não foi possível salvar a passkey. Tente de novo.',
            ]);
        }

        return redirect()->route('perfil.edit')
            ->with('status', 'Passkey adicionada. Você já pode usá-la para entrar.')
            ->with('type', 'success');
    }

    public function destroy(Request $request, int $passkey): RedirectResponse
    {
        // Busca pela relação: ninguém remove a passkey de outro usuário.
        $request->user()->passkeys()->findOrFail($passkey)->delete();

        return redirect()->route('perfil.edit')
            ->with('status', 'Passkey removida.')
            ->with('type', 'success');
    }
}
