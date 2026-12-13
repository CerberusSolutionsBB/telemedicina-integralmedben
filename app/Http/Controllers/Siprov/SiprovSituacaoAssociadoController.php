<?php

namespace App\Http\Controllers\Siprov;

use App\Exceptions\SiprovException;
use App\Http\Controllers\Controller;
use App\Services\Siprov\SiprovBeneficioService;
use App\Services\Siprov\SiprovStatusPacienteService;
use App\Services\Tenant\PacienteTelemedicinaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiprovSituacaoAssociadoController extends Controller
{
    public function __construct(
        private readonly SiprovBeneficioService $beneficioService,
        private readonly SiprovStatusPacienteService $statusPacienteService,
        private readonly PacienteTelemedicinaService $telemedicinaService,
    ) {}

    public function __invoke(Request $request, int $codBeneficio): JsonResponse
    {
        $validated = $request->validate([
            'cpf' => ['required', 'string'],
            'codPlano' => ['required', 'integer'],
            'ativo' => ['required', 'boolean'],
        ]);

        $ativo = (bool) $validated['ativo'];
        $acao = $ativo ? 'ativar' : 'inativar';

        try {
            $this->beneficioService->alterarSituacao($codBeneficio, $validated['codPlano'], $validated['cpf'], $ativo);

            // Mesmo status no beneficiário dos parceiros onde o associado existe.
            $pacientes = $this->statusPacienteService->sincronizar($validated['cpf'], $ativo);

            $mensagem = $ativo ? 'Associado ativado com sucesso.' : 'Associado inativado com sucesso.';

            if ($pacientes) {
                $mensagem .= ' '.($ativo ? 'Ativado' : 'Inativado')." também o beneficiário em {$pacientes} parceiro(s).";
            }

            // Adesão na TD Saúde acompanha: inativar cancela, ativar reativa.
            if ($erroTd = $this->telemedicinaService->alterarSituacao($validated['cpf'], $ativo)) {
                $mensagem .= ' Atenção: a telemedicina (TD Saúde) não foi atualizada. Detalhe: '.$erroTd;
            }

            return response()->json(['message' => $mensagem]);
        } catch (SiprovException $e) {
            return response()->json([
                'message' => "Erro ao {$acao} associado: ".$e->getMessage(),
            ], 422);
        }
    }
}
