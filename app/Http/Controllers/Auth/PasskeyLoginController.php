<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelPasskeys\Actions\FindPasskeyToAuthenticateAction;
use Spatie\LaravelPasskeys\Actions\GeneratePasskeyAuthenticationOptionsAction;
use Spatie\LaravelPasskeys\Support\Config;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Login do painel central com passkey (alternativa ao e-mail e senha).
 */
class PasskeyLoginController extends Controller
{
    /** Chave de sessão em que a action do pacote guarda o desafio. */
    private const SESSAO_OPCOES = 'passkey-authentication-options';

    private const MAX_TENTATIVAS = 5;

    /**
     * Gera o desafio que o navegador assina com a passkey.
     */
    public function opcoes(): Response
    {
        $opcoes = Config::getAction('generate_passkey_authentication_options', GeneratePasskeyAuthenticationOptionsAction::class)
            ->execute();

        return response($opcoes, 200, ['Content-Type' => 'application/json']);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(
            ['credencial' => ['required', 'string', 'json']],
            ['credencial.*' => 'Não recebemos a resposta da passkey. Tente de novo.'],
        );

        $chave = 'passkey-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($chave, self::MAX_TENTATIVAS)) {
            $segundos = RateLimiter::availableIn($chave);

            throw ValidationException::withMessages([
                'passkey' => "Muitas tentativas. Aguarde {$segundos} segundos e tente de novo.",
            ]);
        }

        // pull: cada desafio vale para uma única tentativa.
        $opcoes = $request->session()->pull(self::SESSAO_OPCOES);
        $passkey = null;

        if (is_string($opcoes)) {
            try {
                $passkey = Config::getAction('find_passkey', FindPasskeyToAuthenticateAction::class)
                    ->execute($request->string('credencial')->toString(), $opcoes);
            } catch (Throwable) {
                $passkey = null;
            }
        }

        $usuario = $passkey?->authenticatable;

        if (! $usuario) {
            RateLimiter::hit($chave);

            throw ValidationException::withMessages([
                'passkey' => 'Não foi possível entrar com esta passkey. Tente de novo ou use e-mail e senha.',
            ]);
        }

        RateLimiter::clear($chave);

        Auth::login($usuario, $request->boolean('remember'));

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
