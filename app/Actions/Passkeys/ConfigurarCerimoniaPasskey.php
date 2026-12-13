<?php

namespace App\Actions\Passkeys;

use Spatie\LaravelPasskeys\Actions\ConfigureCeremonyStepManagerFactoryAction;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;

/**
 * Aceita passkeys só da origem do painel central (APP_URL).
 *
 * Sem isso a biblioteca exige HTTPS sempre e recusa http://localhost,
 * que os navegadores tratam como contexto seguro no desenvolvimento.
 */
class ConfigurarCerimoniaPasskey extends ConfigureCeremonyStepManagerFactoryAction
{
    public function execute(): CeremonyStepManagerFactory
    {
        $factory = parent::execute();

        $url = parse_url((string) config('app.url'));
        $host = $url['host'] ?? 'localhost';
        $origem = ($url['scheme'] ?? 'https').'://'.$host.(isset($url['port']) ? ':'.$url['port'] : '');

        $factory->setAllowedOrigins([$origem]);

        if ($host === 'localhost') {
            $factory->setSecuredRelyingPartyId(['localhost']);
        }

        return $factory;
    }
}
