<?php

namespace App\Http\Services\ExternalApi;

use App\Exceptions\TelemedicinaException;
use App\Interfaces\ExternalApiInterface;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Integração com a API externa da TD Saúde (telemedicina).
 *
 * Modelo da TD: Cliente (dono do contrato) → Adesão (contrato: plano, vencimento,
 * mensalidade) → Beneficiários (pessoas cobertas, ligadas à adesão por um vínculo).
 * A chave (X-API-Key) identifica a empresa; não se envia empresa_id.
 * A mensalidade é calculada pela TD: não se envia valor_mensalidade.
 *
 * Documentação: .docs/TD-Saude-API-cURL (1).md
 */
class TelemedicinaService implements ExternalApiInterface
{
    /**
     * Tipo do familiar (tipos_vinculo_familiar) → parentesco_nome na TD, [masculino, feminino].
     * Sobrescreva em config('external_apis.telemedicina.parentescos') se a TD usar outros nomes.
     */
    private const PARENTESCOS = [
        'CONJUGE' => ['Conjuge', 'Conjuge'],
        'PAI' => ['Pai', 'Mae'],
        'FILHO' => ['Filho', 'Filha'],
        'IRMAO' => ['Irmao', 'Irma'],
        'AVO' => ['Avo', 'Avo'],
        'TIO' => ['Tio', 'Tia'],
        'SOBRINHO' => ['Sobrinho', 'Sobrinha'],
        'PRIMO' => ['Primo', 'Prima'],
        'NETO' => ['Neto', 'Neta'],
        'SOGRO' => ['Sogro', 'Sogra'],
        'OUTRO' => ['Outro', 'Outro'],
    ];

    /**
     * @param  array  $options  config('external_apis.telemedicina')
     */
    public function __construct(
        private string $baseUrl,
        private string $apiKey,
        private array $options = [],
    ) {}

    /**
     * URL e chave preenchidas. Sem elas a integração fica desligada (sem chamadas nem logs).
     */
    public function configurada(): bool
    {
        return filled($this->baseUrl) && filled($this->apiKey);
    }

    // -------------------------------------------------------------------------
    // ExternalApiInterface
    // -------------------------------------------------------------------------

    /**
     * Cria a adesão do paciente (titular) na TD, sem duplicar:
     *  - cliente novo → POST /adesoes/completa (cliente + adesão + beneficiários, uma transação);
     *  - cliente já existente (mesmo CPF) → POST /adesoes com cliente_id;
     *  - já há adesão ativa (409 ADESAO_ATIVA_EXISTENTE) → devolve a existente.
     * Assim, repetir a chamada após timeout é seguro.
     *
     * Payload (normalizado pelo listener via QuestionRoleEnum): nome, cpf, email, tel,
     * sexo, birth_date, plan; opcional beneficiarios[] (nome, cpf, data_nascimento, sexo, tipo).
     * Campos ausentes são completados pelo cadastro do paciente (patient_id), se houver.
     *
     * Plano sem código TD configurado não usa telemedicina: retorna skipped, sem chamar a API.
     *
     * @return array{cliente_id: ?string, adesao_id: ?string, adesao_existente: bool, valor_mensalidade: mixed, beneficiarios: array}|array{skipped: true, motivo: string}
     */
    public function registerPatient(array $data): array
    {
        $data = $this->completarComPaciente($data);

        $plano = $data['plan'] ?? null;
        if (blank($plano)) {
            throw new \InvalidArgumentException('Telemedicina: plano não informado.');
        }

        $planoCodigo = $this->planoCodigo((string) $plano);
        if ($planoCodigo === null) {
            return ['skipped' => true, 'motivo' => "Plano {$plano} sem código TD Saúde configurado."];
        }

        $nome = $data['nome'] ?? $data['nome_completo'] ?? $data['name'] ?? null;
        $cpf = $this->digitos($data['cpf'] ?? null);

        if (blank($nome) || $cpf === '') {
            throw new \InvalidArgumentException('Telemedicina: campos obrigatórios ausentes (nome, cpf).');
        }

        $cliente = $this->dadosCliente([
            'nome' => $nome,
            'cpf' => $cpf,
            'data_nascimento' => $data['birth_date'] ?? $data['data_nascimento'] ?? null,
            'sexo' => $data['sexo'] ?? null,
            'celular' => $data['tel'] ?? $data['whatsapp'] ?? $data['telefone'] ?? $data['celular'] ?? null,
            'email' => $data['email'] ?? null,
        ]);

        $beneficiarios = array_map(fn (array $f) => $this->dadosBeneficiario($f), $data['beneficiarios'] ?? []);
        $adesao = $this->adesaoPayload($planoCodigo);

        $clienteId = $this->buscarClientePorCpf($cpf)['id'] ?? null;
        $existente = false;
        $criada = [];

        try {
            if ($clienteId === null) {
                try {
                    $criada = $this->criarAdesaoCompleta($adesao + ['cliente' => $cliente, 'beneficiarios' => $beneficiarios]);
                } catch (TelemedicinaException $e) {
                    // CPF cadastrado entre a busca e a criação: segue pelo fluxo separado.
                    $clienteId = $e->conflito() ? ($this->buscarClientePorCpf($cpf)['id'] ?? null) : null;

                    if ($clienteId === null) {
                        throw $e;
                    }
                }
            }

            if ($clienteId !== null) {
                $criada = $this->criarAdesao($adesao + ['cliente_id' => $clienteId]);
                $this->incluirBeneficiariosNovos($clienteId, $criada['id'] ?? null, $beneficiarios);
            }
        } catch (TelemedicinaException $e) {
            if (! $e->adesaoAtivaExistente()) {
                throw $e;
            }

            $existente = true;
            $criada = $this->buscarAdesaoAtiva($cpf, $clienteId) ?? [];
        }

        $adesaoId = $criada['id'] ?? null;
        $detalhe = $adesaoId ? $this->detalheAdesao($adesaoId) : null;

        Log::info('Telemedicina | Adesão registrada', [
            'tenant_id' => $data['tenant_id'] ?? null,
            'patient_id' => $data['patient_id'] ?? null,
            'adesao_id' => $adesaoId,
            'existente' => $existente,
        ]);

        return [
            'cliente_id' => $detalhe['cliente_id'] ?? $criada['cliente_id'] ?? $clienteId,
            'adesao_id' => $adesaoId,
            'adesao_existente' => $existente,
            'valor_mensalidade' => $detalhe['valor_mensalidade'] ?? $criada['valor_mensalidade'] ?? null,
            'beneficiarios' => $this->vinculos($detalhe ?? $criada),
        ];
    }

    // -------------------------------------------------------------------------
    // Clientes
    // -------------------------------------------------------------------------

    public function criarCliente(array $payload): array
    {
        return $this->send('POST', '/clientes', $payload);
    }

    public function buscarCliente(string $clienteId): array
    {
        return $this->send('GET', "/clientes/{$clienteId}");
    }

    public function atualizarCliente(string $clienteId, array $payload): array
    {
        return $this->send('PUT', "/clientes/{$clienteId}", $payload);
    }

    /**
     * A busca da TD é textual: confere o CPF exato no retorno.
     */
    public function buscarClientePorCpf(string $cpf): ?array
    {
        $cpf = $this->digitos($cpf);

        return collect($this->buscar('/clientes', $cpf))
            ->first(fn ($c) => is_array($c) && $this->digitos($c['cpf'] ?? null) === $cpf);
    }

    // -------------------------------------------------------------------------
    // Adesões
    // -------------------------------------------------------------------------

    /**
     * Adesão para cliente existente (cliente_id ou cliente_cpf; plano_codigo ou plano_id).
     */
    public function criarAdesao(array $payload): array
    {
        return $this->send('POST', '/adesoes', $payload);
    }

    /**
     * Cliente + adesão + beneficiários numa transação. Só para CPF ainda não cadastrado.
     */
    public function criarAdesaoCompleta(array $payload): array
    {
        return $this->send('POST', '/adesoes/completa', $payload);
    }

    /**
     * Contrato com cliente_id, beneficiarios_adesao (com planos) e valor_mensalidade.
     */
    public function buscarAdesao(string $adesaoId): array
    {
        return $this->send('GET', "/adesoes/{$adesaoId}");
    }

    public function atualizarAdesao(string $adesaoId, array $payload): array
    {
        return $this->send('PUT', "/adesoes/{$adesaoId}", $payload);
    }

    /**
     * Cancela o contrato, preservando histórico e cadastros. Para o cliente voltar,
     * crie nova adesão (reutiliza os beneficiários) ou reative esta.
     */
    public function cancelarAdesao(string $adesaoId): array
    {
        return $this->send('DELETE', "/adesoes/{$adesaoId}");
    }

    /**
     * Reativa o mesmo contrato. Planos Doc24 exigem o nome do plano externo.
     */
    public function reativarAdesao(string $adesaoId, ?string $planoExterno = null): array
    {
        return $this->send('PATCH', "/adesoes/{$adesaoId}/reativar", $planoExterno ? ['plano_externo' => $planoExterno] : []);
    }

    /**
     * Adesão ativa do CPF (a TD permite uma por cliente/empresa).
     */
    public function buscarAdesaoAtiva(string $cpf, ?string $clienteId = null): ?array
    {
        return collect($this->buscar('/adesoes', $this->digitos($cpf)))
            ->filter(fn ($a) => is_array($a) && ($clienteId === null || ($a['cliente_id'] ?? null) === $clienteId))
            ->first(fn (array $a) => filter_var($a['ativo'] ?? false, FILTER_VALIDATE_BOOL));
    }

    // -------------------------------------------------------------------------
    // Beneficiários
    // -------------------------------------------------------------------------

    /**
     * Com adesao_id cria a pessoa já vinculada (e recalcula a mensalidade);
     * sem ela, só cadastra a pessoa no cliente.
     */
    public function criarBeneficiario(array $payload): array
    {
        return $this->send('POST', '/beneficiarios', $payload);
    }

    /**
     * Familiar do sistema (nome, cpf, data_nascimento, sexo, tipo) como beneficiário da adesão.
     */
    public function adicionarFamiliar(string $clienteId, string $adesaoId, array $familiar): array
    {
        return $this->criarBeneficiario($this->dadosBeneficiario($familiar) + [
            'cliente_id' => $clienteId,
            'adesao_id' => $adesaoId,
        ]);
    }

    /**
     * Vincula beneficiário já cadastrado; data.id do retorno é o do vínculo, não da pessoa.
     */
    public function vincularBeneficiario(string $adesaoId, string $beneficiarioId): array
    {
        return $this->send('POST', "/adesoes/{$adesaoId}/beneficiarios", ['beneficiario_id' => $beneficiarioId]);
    }

    public function buscarBeneficiario(string $beneficiarioId): array
    {
        return $this->send('GET', "/beneficiarios/{$beneficiarioId}");
    }

    public function atualizarBeneficiario(string $beneficiarioId, array $payload): array
    {
        return $this->send('PUT', "/beneficiarios/{$beneficiarioId}", $payload);
    }

    /**
     * Exclusão lógica DEFINITIVA: nova adesão não recupera a pessoa.
     * Para pausa temporária da família, cancele a adesão.
     */
    public function excluirBeneficiario(string $beneficiarioId): array
    {
        return $this->send('DELETE', "/beneficiarios/{$beneficiarioId}");
    }

    public function parentescos(): array
    {
        return $this->send('GET', '/parentescos');
    }

    // -------------------------------------------------------------------------
    // Mapeamentos
    // -------------------------------------------------------------------------

    /**
     * plano_codigo da TD para o plano do sistema (código, chave do config ou nome).
     */
    public function planoCodigo(string $plano): ?string
    {
        $mapa = array_filter($this->options['planos'] ?? [], 'filled');
        $siprov = array_map('strval', config('siprov.planos', []));

        $codigo = match (true) {
            isset($mapa[$plano]) => $plano,
            isset($siprov[$plano]) => $siprov[$plano],
            default => collect($siprov)->first(
                fn ($cod, $key) => $this->normalizar(str_replace('_', ' ', $key)) === $this->normalizar($plano)
            ) ?? $this->digitos($plano),
        };

        return isset($mapa[$codigo]) ? (string) $mapa[$codigo] : null;
    }

    public function parentescoNome(string $tipo, ?string $sexo = null): string
    {
        $tipo = mb_strtoupper(trim($tipo));
        $sexo = $this->sexo($sexo);
        $overrides = $this->options['parentescos'] ?? [];

        if ($sexo && isset($overrides["{$tipo}:{$sexo}"])) {
            return $overrides["{$tipo}:{$sexo}"];
        }

        if (isset($overrides[$tipo])) {
            return $overrides[$tipo];
        }

        if (isset(self::PARENTESCOS[$tipo])) {
            return self::PARENTESCOS[$tipo][$sexo === 'F' ? 1 : 0];
        }

        return ucfirst(mb_strtolower($tipo));
    }

    /**
     * Pessoa do sistema (nome, cpf, data_nascimento, sexo, celular, email) no formato da TD.
     */
    public function dadosCliente(array $d): array
    {
        return array_filter([
            'nome_completo' => trim((string) $d['nome']),
            'cpf' => $this->digitos($d['cpf']),
            'data_nascimento' => $this->data($d['data_nascimento'] ?? null),
            'sexo' => $this->sexo($d['sexo'] ?? null),
            'celular' => $this->celular($d['celular'] ?? null),
            'email' => filled($d['email'] ?? null) ? trim((string) $d['email']) : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * @param  array{nome: string, cpf?: ?string, data_nascimento?: mixed, sexo?: ?string, tipo: string}  $familiar
     */
    public function dadosBeneficiario(array $familiar): array
    {
        return ['parentesco_nome' => $this->parentescoNome((string) ($familiar['tipo'] ?? 'OUTRO'), $familiar['sexo'] ?? null)]
            + $this->dadosCliente([
                'nome' => $familiar['nome'] ?? '',
                'cpf' => $familiar['cpf'] ?? null,
                'data_nascimento' => $familiar['data_nascimento'] ?? null,
                'sexo' => $familiar['sexo'] ?? null,
            ]);
    }

    private function adesaoPayload(string $planoCodigo): array
    {
        $hoje = now()->toDateString();
        $dia = (int) ($this->options['dia_vencimento'] ?? 10);
        $consultas = $this->options['consultas_contratadas'] ?? null;

        return array_filter([
            'plano_codigo' => $planoCodigo,
            'data_adesao' => $hoje,
            'data_inicio_vigencia' => $hoje,
            'dia_vencimento' => in_array($dia, [10, 20], true) ? $dia : 10,
            'consultas_contratadas' => filled($consultas) ? (int) $consultas : null,
            'criar_titular_automaticamente' => (bool) ($this->options['criar_titular_automaticamente'] ?? true),
        ], fn ($v) => $v !== null);
    }

    /**
     * IDs de vínculo e de pessoa de cada beneficiário da adesão.
     */
    private function vinculos(array $adesao): array
    {
        return collect($adesao['beneficiarios_adesao'] ?? [])
            ->filter(fn ($v) => is_array($v))
            ->map(fn (array $v) => [
                'vinculo_id' => $v['id'] ?? null,
                'beneficiario_id' => $v['beneficiario_id'] ?? data_get($v, 'beneficiario.id'),
                'cpf' => $this->digitos($v['cpf'] ?? data_get($v, 'beneficiario.cpf')) ?: null,
                'nome' => $v['nome_completo'] ?? data_get($v, 'beneficiario.nome_completo'),
            ])
            ->values()
            ->all();
    }

    /**
     * Na nova adesão a TD já vincula os beneficiários existentes do cliente:
     * cria só os que ainda não estão nela (por CPF), sem duplicar.
     */
    private function incluirBeneficiariosNovos(string $clienteId, ?string $adesaoId, array $beneficiarios): void
    {
        if ($adesaoId === null || $beneficiarios === []) {
            return;
        }

        $vinculados = array_filter(array_column($this->vinculos($this->detalheAdesao($adesaoId) ?? []), 'cpf'));

        foreach ($beneficiarios as $beneficiario) {
            if (filled($beneficiario['cpf'] ?? null) && in_array($beneficiario['cpf'], $vinculados, true)) {
                continue;
            }

            $this->criarBeneficiario($beneficiario + ['cliente_id' => $clienteId, 'adesao_id' => $adesaoId]);
        }
    }

    /**
     * A adesão já foi criada: falha ao detalhar não desfaz isso (os IDs ficam sem detalhe).
     */
    private function detalheAdesao(string $adesaoId): ?array
    {
        try {
            return $this->buscarAdesao($adesaoId);
        } catch (Throwable $e) {
            Log::warning('Telemedicina | Adesão criada, mas a consulta falhou', ['adesao_id' => $adesaoId, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Campos que o formulário não trouxe vêm do cadastro do paciente (banco do tenant).
     */
    private function completarComPaciente(array $data): array
    {
        $faltando = blank($data['nome'] ?? $data['nome_completo'] ?? null)
            || blank($data['cpf'] ?? null)
            || blank($data['birth_date'] ?? $data['data_nascimento'] ?? null)
            || blank($data['sexo'] ?? null);

        if (! $faltando || empty($data['patient_id'])) {
            return $data;
        }

        $patient = rescue(fn () => Patient::find($data['patient_id']), null, false);

        if (! $patient) {
            return $data;
        }

        return array_merge(array_filter([
            'nome' => $patient->nome,
            'cpf' => $patient->cpf,
            'email' => $patient->email,
            'tel' => $patient->numero,
            'sexo' => $patient->sexo?->value,
            'birth_date' => $patient->data_nascimento?->format('Y-m-d'),
        ], 'filled'), array_filter($data, 'filled'));
    }

    // -------------------------------------------------------------------------
    // HTTP
    // -------------------------------------------------------------------------

    /**
     * Itens de uma busca paginada (search + limit=100), em data ou data.data.
     */
    private function buscar(string $uri, string $search): array
    {
        $response = $this->send('GET', $uri, ['search' => $search, 'limit' => 100], raw: true);
        $itens = $response['data'] ?? [];

        return isset($itens['data']) && is_array($itens['data']) ? $itens['data'] : (array) $itens;
    }

    /**
     * Retorna o `data` da resposta (ou o JSON inteiro, com $raw).
     *
     * @throws TelemedicinaException
     */
    private function send(string $method, string $uri, array $payload = [], bool $raw = false): array
    {
        try {
            $response = $this->dispatch($this->http(), $method, $uri, $payload);
        } catch (ConnectionException $e) {
            throw TelemedicinaException::conexao($e->getMessage());
        }

        if ($response->failed()) {
            throw TelemedicinaException::resposta($method, $uri, $response);
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];

        return $raw ? $json : (is_array($json['data'] ?? null) ? $json['data'] : $json);
    }

    private function dispatch(PendingRequest $http, string $method, string $uri, array $payload): Response
    {
        return match ($method) {
            'GET' => $http->get($uri, $payload),
            'DELETE' => $http->delete($uri),
            // A TD espera objeto JSON ({}), não lista vazia ([]).
            'PATCH' => $payload === [] ? $http->withBody('{}', 'application/json')->patch($uri) : $http->patch($uri, $payload),
            'PUT' => $http->put($uri, $payload),
            default => $http->post($uri, $payload),
        };
    }

    private function http(): PendingRequest
    {
        if (blank($this->baseUrl) || blank($this->apiKey)) {
            throw TelemedicinaException::naoConfigurada();
        }

        return Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->withHeaders(['X-API-Key' => $this->apiKey])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout((int) ($this->options['timeout'] ?? 20));
    }

    // -------------------------------------------------------------------------
    // Normalização
    // -------------------------------------------------------------------------

    private function digitos(mixed $valor): string
    {
        return preg_replace('/\D/', '', (string) $valor);
    }

    private function sexo(?string $sexo): ?string
    {
        return match (mb_strtolower(trim((string) $sexo))) {
            'm', 'masculino', 'male' => 'M',
            'f', 'feminino', 'female' => 'F',
            default => null,
        };
    }

    /**
     * DDD + número, sem o DDI 55.
     */
    private function celular(?string $tel): ?string
    {
        $tel = $this->digitos($tel);

        if (strlen($tel) > 11 && str_starts_with($tel, '55')) {
            $tel = substr($tel, 2);
        }

        return $tel !== '' ? $tel : null;
    }

    private function data(mixed $data): ?string
    {
        if (blank($data)) {
            return null;
        }

        if ($data instanceof \DateTimeInterface) {
            return $data->format('Y-m-d');
        }

        try {
            return preg_match('#^\d{2}/\d{2}/\d{4}$#', (string) $data)
                ? Carbon::createFromFormat('d/m/Y', (string) $data)->format('Y-m-d')
                : Carbon::parse((string) $data)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizar(string $texto): string
    {
        return mb_strtolower(trim(Str::ascii($texto)));
    }
}
