<?php

namespace App\Console\Commands;

use App\Http\Services\ExternalApi\TelemedicinaService;
use App\Services\Tenant\TelemedicinaEnvioService;
use Illuminate\Console\Command;

class TelemedicinaEnviarPacientesCommand extends Command
{
    protected $signature = 'telemedicina:enviar-pacientes
                            {--tenant= : Só os vínculos deste parceiro (id do tenant)}
                            {--simular : Só lista o que seria enviado, sem chamar a TD Saúde}
                            {--reenviar : Inclui os que já têm adesão (atualiza cliente e familiares)}
                            {--limite= : Envia no máximo N vínculos}
                            {--pausa=300 : Milissegundos entre um envio e outro}
                            {--forcar : Não pede confirmação (necessário sem terminal interativo)}';

    protected $description = 'Envia à TD Saúde (telemedicina) os vínculos de telemedicina criados antes da integração: adesão do titular e, no plano familiar, os familiares';

    public function handle(TelemedicinaService $td, TelemedicinaEnvioService $envio): int
    {
        $simular = (bool) $this->option('simular');

        if (! $simular && ! $td->configurada()) {
            $this->error('TD Saúde não configurada: preencha TELEMEDICINA_BASE_URL e TELEMEDICINA_API_KEY.');

            return self::FAILURE;
        }

        $pendentes = $envio->pendentes($this->option('tenant') ?: null, (bool) $this->option('reenviar'));

        if ($limite = (int) $this->option('limite')) {
            $pendentes = $pendentes->take($limite);
        }

        if ($pendentes->isEmpty()) {
            $this->info('Nenhum vínculo de telemedicina a enviar.');

            return self::SUCCESS;
        }

        $this->info($pendentes->count().' vínculo(s) de telemedicina '.($simular ? 'seriam enviados' : 'a enviar').' à TD Saúde.');

        if (! $simular && ! $this->option('forcar') && ! $this->confirm('Enviar agora? As adesões serão criadas na TD Saúde.')) {
            $this->warn('Cancelado. Nada foi enviado.');

            return self::SUCCESS;
        }

        $pausa = max(0, (int) $this->option('pausa'));
        $linhas = [];

        $this->withProgressBar($pendentes, function ($vinculo) use ($envio, $simular, $pausa, &$linhas) {
            $resultado = $envio->enviar($vinculo, $simular);

            $linhas[] = [
                $vinculo->tenant_id,
                $vinculo->data['title'] ?? '',
                $vinculo->data['cpf_cnpj'] ?? '',
                $vinculo->data['plano_label'] ?? $vinculo->data['cod_plano'] ?? '',
                $resultado['resultado'],
                $resultado['detalhe'],
            ];

            if (! $simular && $pausa) {
                usleep($pausa * 1000);
            }
        });

        $this->newLine(2);
        $this->table(['Parceiro', 'Nome', 'CPF', 'Plano', 'Resultado', 'Detalhe'], $linhas);

        $contagem = collect($linhas)->countBy(fn (array $l) => $l[4]);
        $this->info($contagem->map(fn ($n, $r) => "{$r}: {$n}")->implode(' · '));

        return $contagem->get(TelemedicinaEnvioService::ERRO) ? self::FAILURE : self::SUCCESS;
    }
}
