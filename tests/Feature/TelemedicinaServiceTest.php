<?php

namespace Tests\Feature;

use App\Exceptions\TelemedicinaException;
use App\Http\Services\ExternalApi\TelemedicinaService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelemedicinaServiceTest extends TestCase
{
    private const BASE = 'https://td.test/api/v1/external';

    private function service(array $options = []): TelemedicinaService
    {
        return new TelemedicinaService(self::BASE, 'chave-teste', $options + [
            'dia_vencimento' => 10,
            'consultas_contratadas' => 12,
            'criar_titular_automaticamente' => true,
            'planos' => ['331385' => 'TD-FAMILIAR', '331384' => 'TD-INDIVIDUAL', '331386' => null],
        ]);
    }

    private function paciente(array $extra = []): array
    {
        return $extra + [
            'nome' => 'João da Silva',
            'cpf' => '111.444.777-35',
            'email' => 'joao@example.com',
            'tel' => '+55 (11) 99999-8888',
            'sexo' => 'masculino',
            'birth_date' => '15/05/1990',
            'plan' => '331385',
        ];
    }

    public function test_cliente_novo_cria_adesao_completa(): void
    {
        Http::fake([
            self::BASE.'/clientes?*' => Http::response(['data' => []]),
            self::BASE.'/adesoes/completa' => Http::response(['data' => ['id' => 'ad-1']], 201),
            self::BASE.'/adesoes/ad-1' => Http::response(['data' => [
                'id' => 'ad-1',
                'cliente_id' => 'cl-1',
                'valor_mensalidade' => '39.80',
                'beneficiarios_adesao' => [
                    ['id' => 'v-1', 'beneficiario_id' => 'b-1', 'beneficiario' => ['cpf' => '11144477735', 'nome_completo' => 'João da Silva']],
                    ['id' => 'v-2', 'beneficiario' => ['id' => 'b-2', 'cpf' => '52998224725', 'nome_completo' => 'Maria da Silva']],
                ],
            ]]),
        ]);

        $result = $this->service()->registerPatient($this->paciente([
            'beneficiarios' => [['nome' => 'Maria da Silva', 'cpf' => '529.982.247-25', 'data_nascimento' => '1992-08-25', 'sexo' => 'Feminino', 'tipo' => 'PAI']],
        ]));

        Http::assertSent(function (Request $r) {
            if ($r->method() !== 'POST' || ! str_ends_with($r->url(), '/adesoes/completa')) {
                return false;
            }

            $d = $r->data();

            return $r->header('X-API-Key') === ['chave-teste']
                && $d['plano_codigo'] === 'TD-FAMILIAR'
                && $d['dia_vencimento'] === 10
                && $d['consultas_contratadas'] === 12
                && $d['criar_titular_automaticamente'] === true
                && $d['data_adesao'] === now()->toDateString()
                && $d['cliente'] === [
                    'nome_completo' => 'João da Silva',
                    'cpf' => '11144477735',
                    'data_nascimento' => '1990-05-15',
                    'sexo' => 'M',
                    'celular' => '11999998888',
                    'email' => 'joao@example.com',
                ]
                && $d['beneficiarios'][0] === [
                    'parentesco_nome' => 'Mae',
                    'nome_completo' => 'Maria da Silva',
                    'cpf' => '52998224725',
                    'data_nascimento' => '1992-08-25',
                    'sexo' => 'F',
                ]
                && ! isset($d['valor_mensalidade']);
        });

        $this->assertSame('cl-1', $result['cliente_id']);
        $this->assertSame('ad-1', $result['adesao_id']);
        $this->assertFalse($result['adesao_existente']);
        $this->assertSame('39.80', $result['valor_mensalidade']);
        $this->assertSame(['b-1', 'b-2'], array_column($result['beneficiarios'], 'beneficiario_id'));
    }

    public function test_cliente_existente_usa_adesao_separada_sem_duplicar_beneficiario(): void
    {
        Http::fake([
            self::BASE.'/clientes?*' => Http::response(['data' => [
                ['id' => 'outro', 'cpf' => '11144477700'],
                ['id' => 'cl-1', 'cpf' => '111.444.777-35'],
            ]]),
            self::BASE.'/adesoes' => Http::response(['data' => ['id' => 'ad-2', 'cliente_id' => 'cl-1']], 201),
            self::BASE.'/adesoes/ad-2' => Http::response(['data' => [
                'id' => 'ad-2',
                'cliente_id' => 'cl-1',
                'beneficiarios_adesao' => [['id' => 'v-9', 'beneficiario' => ['id' => 'b-2', 'cpf' => '52998224725']]],
            ]]),
            self::BASE.'/beneficiarios' => Http::response(['data' => ['id' => 'b-3']], 201),
        ]);

        $this->service()->registerPatient($this->paciente([
            'beneficiarios' => [
                ['nome' => 'Maria da Silva', 'cpf' => '52998224725', 'sexo' => 'F', 'tipo' => 'CONJUGE'],
                ['nome' => 'Pedro da Silva', 'cpf' => '39053344705', 'sexo' => 'M', 'tipo' => 'FILHO'],
            ],
        ]));

        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/adesoes/completa'));
        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && str_ends_with($r->url(), '/adesoes')
            && $r['cliente_id'] === 'cl-1'
            && ! isset($r['cliente']));

        // Maria já veio vinculada pela TD; só Pedro é criado.
        $criados = Http::recorded(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/beneficiarios'))->values();
        $this->assertCount(1, $criados);
        $this->assertSame('39053344705', $criados[0][0]['cpf']);
        $this->assertSame('Filho', $criados[0][0]['parentesco_nome']);
        $this->assertSame('ad-2', $criados[0][0]['adesao_id']);
    }

    public function test_adesao_ativa_existente_devolve_a_existente(): void
    {
        Http::fake([
            self::BASE.'/clientes?*' => Http::response(['data' => ['data' => [['id' => 'cl-1', 'cpf' => '11144477735']]]]),
            self::BASE.'/adesoes?*' => Http::response(['data' => [
                ['id' => 'ad-velha', 'cliente_id' => 'cl-1', 'ativo' => false],
                ['id' => 'ad-ativa', 'cliente_id' => 'cl-1', 'ativo' => true],
            ]]),
            self::BASE.'/adesoes' => Http::response(['code' => 'ADESAO_ATIVA_EXISTENTE', 'message' => 'Já existe adesão ativa.'], 409),
            self::BASE.'/adesoes/ad-ativa' => Http::response(['data' => ['id' => 'ad-ativa', 'cliente_id' => 'cl-1', 'beneficiarios_adesao' => []]]),
        ]);

        $result = $this->service()->registerPatient($this->paciente());

        $this->assertTrue($result['adesao_existente']);
        $this->assertSame('ad-ativa', $result['adesao_id']);
        $this->assertSame('cl-1', $result['cliente_id']);
    }

    public function test_plano_sem_codigo_td_nao_chama_a_api(): void
    {
        Http::fake();

        $result = $this->service()->registerPatient($this->paciente(['plan' => '331386']));

        $this->assertTrue($result['skipped']);
        Http::assertNothingSent();
    }

    public function test_plano_pela_chave_do_config(): void
    {
        $this->assertSame('TD-INDIVIDUAL', $this->service()->planoCodigo('clinica_individual'));
        $this->assertSame('TD-FAMILIAR', $this->service()->planoCodigo('Clínica Familiar'));
        $this->assertNull($this->service()->planoCodigo('beneficios'));
    }

    public function test_sem_configuracao_falha_com_mensagem_clara(): void
    {
        $service = new TelemedicinaService('', '', ['planos' => ['331385' => 'TD-FAMILIAR']]);

        $this->expectException(TelemedicinaException::class);
        $this->expectExceptionMessage('não configurados');

        $service->registerPatient($this->paciente());
    }

    public function test_erro_da_api_traz_status_e_codigo(): void
    {
        Http::fake([self::BASE.'/clientes/cl-1' => Http::response(['error' => ['code' => 'VALIDACAO', 'message' => 'CPF inválido']], 400)]);

        try {
            $this->service()->atualizarCliente('cl-1', ['cpf' => '1']);
            $this->fail('Deveria lançar TelemedicinaException.');
        } catch (TelemedicinaException $e) {
            $this->assertSame(400, $e->status);
            $this->assertSame('VALIDACAO', $e->codigo);
            $this->assertStringContainsString('CPF inválido', $e->getMessage());
        }
    }

    public function test_reativar_envia_objeto_json(): void
    {
        Http::fake([self::BASE.'/adesoes/*/reativar' => Http::response(['data' => ['id' => 'ad-1']])]);

        $this->service()->reativarAdesao('ad-1');
        $this->service()->reativarAdesao('ad-1', 'PLANO_DOC24');

        $corpos = array_map(fn ($par) => $par[0]->body(), Http::recorded()->all());
        $this->assertSame(['{}', '{"plano_externo":"PLANO_DOC24"}'], $corpos);
    }

    public function test_parentesco_aceita_sobrescrita_por_config(): void
    {
        $service = $this->service(['parentescos' => ['CONJUGE' => 'Cônjuge', 'PAI:F' => 'Mãe']]);

        $this->assertSame('Cônjuge', $service->parentescoNome('CONJUGE', 'M'));
        $this->assertSame('Mãe', $service->parentescoNome('PAI', 'feminino'));
        $this->assertSame('Pai', $service->parentescoNome('PAI', 'masculino'));
        $this->assertSame('Enteado', $service->parentescoNome('ENTEADO'));
    }
}
