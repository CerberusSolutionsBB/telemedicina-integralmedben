<?php

namespace App\Services\Tenant;

use App\Http\Services\ExternalApi\TelemedicinaService;
use App\Models\Patient;
use App\Models\TelemedicinaTenant;
use App\Models\Tenant;
use Illuminate\Support\Collection;

/**
 * Envio em lote à TD Saúde dos vínculos de telemedicina criados antes da
 * integração (comando telemedicina:enviar-pacientes).
 *
 * Usa o mesmo caminho do cadastro no painel (PacienteTelemedicinaService), no
 * banco do parceiro, para levar também os familiares do plano familiar.
 */
class TelemedicinaEnvioService
{
    public const ENVIADO = 'enviado';

    public const SIMULADO = 'simulado';

    public const IGNORADO = 'ignorado';

    public const ERRO = 'erro';

    public function __construct(
        private readonly TelemedicinaService $td,
        private readonly PacienteTelemedicinaService $sincronizacao,
    ) {}

    /**
     * Vínculos a enviar: um por parceiro + CPF (o mais recente, que é o que o
     * cadastro usa), só de planos com código TD e, sem $reenviar, só os que
     * ainda não têm adesão na TD.
     *
     * @return Collection<int, TelemedicinaTenant>
     */
    public function pendentes(?string $tenantId = null, bool $reenviar = false): Collection
    {
        return TelemedicinaTenant::query()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->orderBy('id')
            ->get()
            ->filter(fn (TelemedicinaTenant $v) => $this->cpf($v) !== '')
            ->groupBy(fn (TelemedicinaTenant $v) => $v->tenant_id.'|'.$this->cpf($v))
            ->map(fn (Collection $vinculos) => $vinculos->sortBy('id')->last())
            ->filter(fn (TelemedicinaTenant $v) => $this->td->planoCodigo((string) ($v->data['cod_plano'] ?? '')) !== null)
            ->when(! $reenviar, fn (Collection $c) => $c->filter(fn (TelemedicinaTenant $v) => empty($v->data['telemedicina']['adesao_id'])))
            ->sortBy('id')
            ->values();
    }

    /**
     * Envia um vínculo. Beneficiário inativo no parceiro não é enviado.
     * Sem cadastro no parceiro, vai só com nome e CPF do vínculo (sem familiares).
     *
     * @return array{resultado: string, detalhe: string}
     */
    public function enviar(TelemedicinaTenant $vinculo, bool $simular = false): array
    {
        $resultado = $this->noParceiro($vinculo->tenant_id, function () use ($vinculo, $simular) {
            $patient = $this->paciente($vinculo);

            if ($patient && $patient->status === false) {
                return $this->linha(self::IGNORADO, 'beneficiário inativo no parceiro');
            }

            if ($simular) {
                return $this->linha(self::SIMULADO, $patient ? 'cadastro do parceiro' : 'sem cadastro no parceiro: só nome e CPF do vínculo');
            }

            $erro = $patient
                ? $this->sincronizacao->sincronizarPaciente($vinculo->tenant_id, $patient)
                : $this->sincronizacao->registrarVinculo($vinculo, [
                    'nome' => (string) ($vinculo->data['title'] ?? ''),
                    'cpf' => $this->cpf($vinculo),
                ]);

            if ($erro) {
                return $this->linha(self::ERRO, $erro);
            }

            $adesao = $vinculo->refresh()->data['telemedicina']['adesao_id'] ?? null;

            return $adesao
                ? $this->linha(self::ENVIADO, "adesão {$adesao}")
                : $this->linha(self::IGNORADO, 'nada enviado');
        });

        return $resultado ?? $this->linha(self::IGNORADO, 'parceiro não encontrado');
    }

    /**
     * Executa no banco do parceiro (pacientes e familiares ficam lá).
     */
    public function noParceiro(string $tenantId, callable $acao): mixed
    {
        $tenant = Tenant::find($tenantId);

        return $tenant ? $tenant->run($acao) : null;
    }

    private function paciente(TelemedicinaTenant $vinculo): ?Patient
    {
        $cpf = $this->cpf($vinculo);
        $formatos = [$cpf, preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf)];

        $porId = ! empty($vinculo->data['patient_id']) ? Patient::find($vinculo->data['patient_id']) : null;

        if ($porId && preg_replace('/\D/', '', (string) $porId->cpf) === $cpf) {
            return $porId;
        }

        return Patient::whereIn('cpf', $formatos)->latest('id')->first();
    }

    private function cpf(TelemedicinaTenant $vinculo): string
    {
        return preg_replace('/\D/', '', (string) ($vinculo->data['cpf_cnpj'] ?? ''));
    }

    /**
     * @return array{resultado: string, detalhe: string}
     */
    private function linha(string $resultado, string $detalhe): array
    {
        return ['resultado' => $resultado, 'detalhe' => $detalhe];
    }
}
