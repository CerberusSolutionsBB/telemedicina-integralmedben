<?php

namespace App\Services\Tenant;

use App\Http\Services\ExternalApi\TelemedicinaService;
use App\Models\ExternalApiLog;
use App\Models\PacienteVinculoFamiliar;
use App\Models\Patient;
use App\Models\TelemedicinaTenant;
use App\Support\Planos;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Leva o vínculo de telemedicina do beneficiário para a TD Saúde: cria a adesão
 * (titular), mantém o cliente atualizado, envia os familiares do plano familiar
 * e acompanha cancelamento/reativação.
 *
 * O estado na TD fica em TelemedicinaTenant.data['telemedicina']:
 *   cliente_id, adesao_id, beneficiario_id (titular), situacao (ativa|cancelada),
 *   cliente_hash (último envio do cliente) e
 *   familiares: { id do familiar: { beneficiario_id, hash } }.
 *
 * Falha na TD não desfaz nada do sistema: é registrada em external_api_logs
 * e devolvida como mensagem para quem chamou exibir.
 */
class PacienteTelemedicinaService
{
    public const API = 'telemedicina';

    public function __construct(
        private readonly TelemedicinaService $td,
    ) {}

    /**
     * Cadastro/edição do beneficiário no painel: adesão do titular (se ainda não
     * houver), dados do cliente e, no plano familiar, os familiares.
     *
     * @return string|null erros ou null quando tudo foi enviado (ou não havia o que enviar)
     */
    public function sincronizarPaciente(string $tenantId, Patient $patient): ?string
    {
        if (! $this->td->configurada()) {
            return null;
        }

        return $this->seguro(fn () => $this->sincronizarDoPaciente($tenantId, $patient));
    }

    private function sincronizarDoPaciente(string $tenantId, Patient $patient): ?string
    {
        $vinculo = $this->vinculo($tenantId, $patient->cpf);

        if (! $vinculo) {
            return null;
        }

        $familiares = Planos::familiar($vinculo->data['cod_plano'] ?? null)
            ? $patient->familiares()->orderBy('id')->get()->map(fn (PacienteVinculoFamiliar $f) => [
                'id' => $f->id,
                'nome' => $f->nome,
                'cpf' => $f->cpf,
                'data_nascimento' => $f->data_nascimento?->format('Y-m-d'),
                'sexo' => $f->sexo,
                'tipo' => $f->tipo,
            ])->all()
            : null;

        return $this->sincronizar($vinculo, [
            'nome' => $patient->nome,
            'cpf' => $patient->cpf,
            'email' => $patient->email,
            'celular' => $patient->numero,
            'sexo' => $patient->sexo?->value,
            'data_nascimento' => $patient->data_nascimento?->format('Y-m-d'),
        ], $familiares);
    }

    /**
     * Vínculo criado fora do painel (formulário público), com os dados da pessoa
     * em mãos: só a adesão do titular, sem familiares.
     *
     * @param  array{nome: string, cpf: string, email?: ?string, celular?: ?string, sexo?: ?string, data_nascimento?: ?string}  $pessoa
     */
    public function registrarVinculo(TelemedicinaTenant $vinculo, array $pessoa): ?string
    {
        return $this->td->configurada() ? $this->seguro(fn () => $this->sincronizar($vinculo, $pessoa, null)) : null;
    }

    /**
     * Associado ativado/inativado na SIPROV: reativa/cancela as adesões do CPF na TD.
     */
    public function alterarSituacao(string $cpf, bool $ativo): ?string
    {
        if (! $this->td->configurada()) {
            return null;
        }

        return $this->seguro(function () use ($cpf, $ativo) {
            $cpfLimpo = preg_replace('/\D/', '', $cpf);

            $vinculos = TelemedicinaTenant::whereIn('data->cpf_cnpj', array_unique([$cpfLimpo, $cpf]))
                ->whereNotNull('data->telemedicina->adesao_id')
                ->get();

            return $this->juntarErros($vinculos->map(fn (TelemedicinaTenant $v) => $ativo ? $this->reativar($v) : $this->cancelar($v)));
        });
    }

    /**
     * Benefício cancelado na SIPROV: cancela a adesão correspondente na TD.
     */
    public function cancelarBeneficio(int $codBeneficio): ?string
    {
        if (! $this->td->configurada()) {
            return null;
        }

        return $this->seguro(function () use ($codBeneficio) {
            $vinculos = TelemedicinaTenant::where('data->codBeneficio', $codBeneficio)
                ->whereNotNull('data->telemedicina->adesao_id')
                ->get();

            return $this->juntarErros($vinculos->map(fn (TelemedicinaTenant $v) => $this->cancelar($v)));
        });
    }

    // -------------------------------------------------------------------------

    /**
     * @param  array<int, array>|null  $familiares  null = não mexe nos familiares
     */
    private function sincronizar(TelemedicinaTenant $vinculo, array $pessoa, ?array $familiares): ?string
    {
        $codPlano = (string) ($vinculo->data['cod_plano'] ?? '');

        // Plano sem código TD não usa telemedicina.
        if ($this->td->planoCodigo($codPlano) === null) {
            return null;
        }

        $estado = $vinculo->data['telemedicina'] ?? [];
        $doCliente = $this->td->dadosCliente($pessoa);
        $hashCliente = $this->hash($doCliente);
        $naAdesao = [];

        try {
            if (empty($estado['adesao_id'])) {
                $payload = $pessoa + [
                    'plan' => $codPlano,
                    'tenant_id' => $vinculo->tenant_id,
                    'patient_id' => $vinculo->data['patient_id'] ?? null,
                ];

                $resultado = $this->td->registerPatient($payload);
                $this->log($vinculo, 'criar_adesao', $payload, 'success', $resultado);

                if (empty($resultado['adesao_id'])) {
                    return 'Telemedicina (TD Saúde): adesão não retornada pela API.';
                }

                $cpfTitular = $doCliente['cpf'] ?? null;
                $naAdesao = collect($resultado['beneficiarios'] ?? [])
                    ->filter(fn ($b) => filled($b['cpf'] ?? null) && filled($b['beneficiario_id'] ?? null))
                    ->pluck('beneficiario_id', 'cpf')
                    ->all();

                $estado = [
                    ...$estado,
                    'cliente_id' => $resultado['cliente_id'] ?? null,
                    'adesao_id' => $resultado['adesao_id'],
                    'beneficiario_id' => $naAdesao[$cpfTitular] ?? null,
                    'situacao' => 'ativa',
                    'cliente_hash' => $hashCliente,
                ];
                unset($naAdesao[$cpfTitular]);
            } elseif (filled($estado['cliente_id'] ?? null) && ($estado['cliente_hash'] ?? null) !== $hashCliente) {
                $this->td->atualizarCliente($estado['cliente_id'], $doCliente);
                $this->log($vinculo, 'atualizar_cliente', $doCliente, 'success');
                $estado['cliente_hash'] = $hashCliente;
            }
        } catch (Throwable $e) {
            $this->log($vinculo, empty($estado['adesao_id']) ? 'criar_adesao' : 'atualizar_cliente', $pessoa, 'failed', erro: $e->getMessage());
            $this->salvar($vinculo, $estado);

            return $e->getMessage();
        }

        $erros = $familiares === null ? [] : $this->sincronizarFamiliares($vinculo, $estado, $familiares, $naAdesao);

        $this->salvar($vinculo, $estado);

        return $erros ? implode(' | ', $erros) : null;
    }

    /**
     * Cria os novos, atualiza os alterados e exclui na TD os que saíram da lista.
     * Exclusão na TD é definitiva para a pessoa (não volta em nova adesão).
     *
     * @param  array<string, string>  $naAdesao  cpf → beneficiario_id já vinculados pela TD (reaproveitados)
     * @return array<int, string>
     */
    private function sincronizarFamiliares(TelemedicinaTenant $vinculo, array &$estado, array $familiares, array $naAdesao): array
    {
        $erros = [];
        $mapa = $estado['familiares'] ?? [];
        $atuais = [];

        foreach ($familiares as $familiar) {
            $id = (string) $familiar['id'];
            $atuais[] = $id;
            $dados = $this->td->dadosBeneficiario($familiar);
            $hash = $this->hash($dados);
            $cpf = $dados['cpf'] ?? null;

            try {
                if (isset($mapa[$id])) {
                    if (($mapa[$id]['hash'] ?? null) !== $hash) {
                        $this->td->atualizarBeneficiario($mapa[$id]['beneficiario_id'], $dados);
                        $this->log($vinculo, 'atualizar_familiar', $dados, 'success');
                        $mapa[$id]['hash'] = $hash;
                    }
                } elseif ($cpf && isset($naAdesao[$cpf])) {
                    // A TD já vinculou essa pessoa (cadastro anterior do mesmo cliente).
                    $mapa[$id] = ['beneficiario_id' => $naAdesao[$cpf], 'hash' => null];
                } else {
                    $criado = $this->td->adicionarFamiliar($estado['cliente_id'], $estado['adesao_id'], $familiar);
                    $this->log($vinculo, 'adicionar_familiar', $dados, 'success', $criado);
                    $mapa[$id] = ['beneficiario_id' => $criado['id'] ?? null, 'hash' => $hash];
                }
            } catch (Throwable $e) {
                $this->log($vinculo, 'familiar', $dados, 'failed', erro: $e->getMessage());
                $erros[] = "{$familiar['nome']}: {$e->getMessage()}";
            }
        }

        foreach (array_diff(array_keys($mapa), $atuais) as $id) {
            $beneficiarioId = $mapa[$id]['beneficiario_id'] ?? null;

            try {
                if ($beneficiarioId) {
                    $this->td->excluirBeneficiario($beneficiarioId);
                    $this->log($vinculo, 'excluir_familiar', ['beneficiario_id' => $beneficiarioId], 'success');
                }
                unset($mapa[$id]);
            } catch (Throwable $e) {
                $this->log($vinculo, 'excluir_familiar', ['beneficiario_id' => $beneficiarioId], 'failed', erro: $e->getMessage());
                $erros[] = "familiar removido #{$id}: {$e->getMessage()}";
            }
        }

        $estado['familiares'] = $mapa;

        return $erros;
    }

    private function cancelar(TelemedicinaTenant $vinculo): ?string
    {
        return $this->mudarSituacao($vinculo, 'cancelada', fn (string $adesaoId) => $this->td->cancelarAdesao($adesaoId));
    }

    private function reativar(TelemedicinaTenant $vinculo): ?string
    {
        return $this->mudarSituacao($vinculo, 'ativa', fn (string $adesaoId) => $this->td->reativarAdesao($adesaoId));
    }

    private function mudarSituacao(TelemedicinaTenant $vinculo, string $situacao, callable $chamada): ?string
    {
        $estado = $vinculo->data['telemedicina'] ?? [];

        if (($estado['situacao'] ?? 'ativa') === $situacao) {
            return null;
        }

        $acao = $situacao === 'ativa' ? 'reativar_adesao' : 'cancelar_adesao';
        $payload = ['adesao_id' => $estado['adesao_id']];

        try {
            $resposta = $chamada($estado['adesao_id']);
            $this->log($vinculo, $acao, $payload, 'success', $resposta);
            $this->salvar($vinculo, ['situacao' => $situacao] + $estado);

            return null;
        } catch (Throwable $e) {
            $this->log($vinculo, $acao, $payload, 'failed', erro: $e->getMessage());

            return $e->getMessage();
        }
    }

    private function vinculo(string $tenantId, ?string $cpf): ?TelemedicinaTenant
    {
        $cpfLimpo = preg_replace('/\D/', '', (string) $cpf);

        if (! $cpfLimpo) {
            return null;
        }

        return TelemedicinaTenant::where('tenant_id', $tenantId)
            ->whereIn('data->cpf_cnpj', array_unique([$cpfLimpo, (string) $cpf]))
            ->latest('id')
            ->first();
    }

    /**
     * Sem auditoria: o histórico do vínculo (saldo/plano) não deve mostrar os IDs da TD.
     */
    private function salvar(TelemedicinaTenant $vinculo, array $estado): void
    {
        $anterior = $vinculo->data['telemedicina'] ?? [];
        unset($anterior['sincronizado_em'], $estado['sincronizado_em']);

        if ($estado === $anterior) {
            return;
        }

        $estado['sincronizado_em'] = now()->toIso8601String();
        $vinculo->data = [...($vinculo->data ?? []), 'telemedicina' => $estado];
        $vinculo->saveQuietly();
    }

    /**
     * A TD nunca derruba o fluxo do sistema: erro inesperado vira mensagem.
     */
    private function seguro(callable $acao): ?string
    {
        try {
            return $acao();
        } catch (Throwable $e) {
            Log::error('Telemedicina | Falha inesperada na sincronização', ['error' => $e->getMessage()]);

            return 'Telemedicina (TD Saúde): '.$e->getMessage();
        }
    }

    private function hash(array $dados): string
    {
        ksort($dados);

        return md5(json_encode($dados));
    }

    private function juntarErros($erros): ?string
    {
        $erros = collect($erros)->filter()->values();

        return $erros->isEmpty() ? null : $erros->implode(' | ');
    }

    private function log(TelemedicinaTenant $vinculo, string $acao, array $payload, string $status, ?array $resposta = null, ?string $erro = null): void
    {
        try {
            ExternalApiLog::create([
                'api' => self::API,
                'tenant_id' => $vinculo->tenant_id,
                'patient_id' => $vinculo->data['patient_id'] ?? null,
                'status' => $status,
                'payload' => ['acao' => $acao] + $payload,
                'response' => $resposta,
                'error_message' => $erro,
            ]);
        } catch (Throwable $e) {
            Log::warning('Telemedicina | Falha ao gravar log', ['error' => $e->getMessage()]);
        }
    }
}
