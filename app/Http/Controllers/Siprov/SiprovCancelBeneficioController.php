<?php

namespace App\Http\Controllers\Siprov;

use App\Exceptions\SiprovException;
use App\Http\Controllers\Controller;
use App\Services\Siprov\SiprovAssociadoService;
use App\Services\Tenant\PacienteTelemedicinaService;
use Illuminate\Http\JsonResponse;

class SiprovCancelBeneficioController extends Controller
{
    public function __construct(
        private readonly SiprovAssociadoService $siprovService,
        private readonly PacienteTelemedicinaService $telemedicinaService,
    ) {}

    public function __invoke(int $codBeneficio): JsonResponse
    {
        try {
            $this->siprovService->cancelarBeneficio($codBeneficio);

            $mensagem = 'Benefício cancelado com sucesso.';

            if ($erroTd = $this->telemedicinaService->cancelarBeneficio($codBeneficio)) {
                $mensagem .= ' Atenção: a adesão na telemedicina (TD Saúde) não foi cancelada. Detalhe: '.$erroTd;
            }

            return response()->json([
                'message' => $mensagem,
            ]);
        } catch (SiprovException $e) {
            return response()->json([
                'message' => 'Erro ao cancelar benefício: '.$e->getMessage(),
            ], 422);
        }
    }
}
