<?php

namespace Tests\Feature;

use App\Http\Services\ExternalApi\TelemedicinaService;
use App\Models\Audit;
use App\Models\ExternalApiLog;
use App\Models\Patient;
use App\Models\TelemedicinaTenant;
use App\Models\Tenant;
use App\Services\Tenant\PacienteTelemedicinaService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PacienteTelemedicinaServiceTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://td.test/api/v1/external';

    private Tenant $tenant;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        // Tabelas do banco do tenant, criadas no banco de teste (sem tenancy).
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('cpf')->nullable();
            $table->string('email')->nullable();
            $table->string('numero')->nullable();
            $table->string('sexo')->nullable();
            $table->date('data_nascimento')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('paciente_vinculo_familiares', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('paciente_id');
            $table->string('plano_id');
            $table->string('nome');
            $table->string('cpf', 14)->nullable();
            $table->date('data_nascimento')->nullable();
            $table->string('sexo', 10)->nullable();
            $table->string('tipo', 30);
            $table->unsignedInteger('siprov_cod_dependente')->nullable();
            $table->timestamps();
        });

        $this->configurarTd();

        $this->tenant = Tenant::withoutEvents(fn () => Tenant::create(['id' => 'tenant-td']));
        $this->patient = Patient::withoutAuditing(fn () => Patient::create([
            'nome' => 'João da Silva',
            'cpf' => '123.456.789-09',
            'email' => 'joao@example.com',
            'numero' => '11999998888',
            'sexo' => 'masculino',
            'data_nascimento' => '1990-05-15',
        ]));
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('paciente_vinculo_familiares');
        Schema::dropIfExists('patients');

        parent::tearDown();
    }

    private function configurarTd(string $baseUrl = self::BASE): void
    {
        $this->app->instance(TelemedicinaService::class, new TelemedicinaService($baseUrl, 'chave', [
            'planos' => ['331385' => 'TD-FAMILIAR', '331384' => 'TD-INDIVIDUAL'],
        ]));
    }

    private function service(): PacienteTelemedicinaService
    {
        return app(PacienteTelemedicinaService::class);
    }

    private function vinculo(string $codPlano = '331385', array $extra = []): TelemedicinaTenant
    {
        return TelemedicinaTenant::withoutAuditing(fn () => TelemedicinaTenant::create([
            'tenant_id' => $this->tenant->id,
            'data' => $extra + ['cpf_cnpj' => '12345678909', 'cod_plano' => $codPlano, 'codBeneficio' => 777, 'patient_id' => $this->patient->id],
        ]));
    }

    private function fakeTd(): void
    {
        Http::fake([
            self::BASE.'/clientes?*' => Http::response(['data' => []]),
            self::BASE.'/adesoes/completa' => Http::response(['data' => ['id' => 'ad-1']], 201),
            self::BASE.'/adesoes/ad-1/reativar' => Http::response(['data' => ['id' => 'ad-1']]),
            self::BASE.'/adesoes/ad-1' => Http::response(['data' => [
                'id' => 'ad-1',
                'cliente_id' => 'cl-1',
                'beneficiarios_adesao' => [['id' => 'v-1', 'beneficiario' => ['id' => 'b-tit', 'cpf' => '12345678909']]],
            ]]),
            self::BASE.'/beneficiarios' => Http::sequence()
                ->push(['data' => ['id' => 'b-fam-1']], 201)
                ->push(['data' => ['id' => 'b-fam-2']], 201),
            self::BASE.'/beneficiarios/*' => Http::response(['data' => []]),
            self::BASE.'/clientes/*' => Http::response(['data' => []]),
        ]);
    }

    /**
     * @return array<int, Request>
     */
    private function enviadas(): array
    {
        return Http::recorded()->map(fn ($par) => $par[0])->values()->all();
    }

    private function estado(TelemedicinaTenant $vinculo): array
    {
        return $vinculo->refresh()->data['telemedicina'] ?? [];
    }

    public function test_sem_configuracao_nao_faz_nada(): void
    {
        Http::fake();
        $this->configurarTd('');
        $this->vinculo();

        $this->assertNull($this->service()->sincronizarPaciente($this->tenant->id, $this->patient));
        Http::assertNothingSent();
        $this->assertSame(0, ExternalApiLog::count());
    }

    public function test_sem_vinculo_ou_plano_sem_codigo_td_nao_chama_a_api(): void
    {
        Http::fake();

        $this->assertNull($this->service()->sincronizarPaciente($this->tenant->id, $this->patient));

        $this->vinculo('331386');
        $this->assertNull($this->service()->sincronizarPaciente($this->tenant->id, $this->patient));

        Http::assertNothingSent();
    }

    public function test_plano_familiar_cria_adesao_familiares_e_so_reenvia_o_que_mudou(): void
    {
        $this->fakeTd();
        $vinculo = $this->vinculo();
        $maria = $this->patient->familiares()->create([
            'plano_id' => '331385', 'nome' => 'Maria', 'cpf' => '52998224725', 'data_nascimento' => '1992-08-25', 'sexo' => 'Feminino', 'tipo' => 'CONJUGE',
        ]);
        $pedro = $this->patient->familiares()->create([
            'plano_id' => '331385', 'nome' => 'Pedro', 'sexo' => 'Masculino', 'tipo' => 'FILHO',
        ]);

        // 1º envio: adesão do titular (completa) + cada familiar na adesão.
        $this->assertNull($this->service()->sincronizarPaciente($this->tenant->id, $this->patient));

        $estado = $this->estado($vinculo);
        $this->assertSame('cl-1', $estado['cliente_id']);
        $this->assertSame('ad-1', $estado['adesao_id']);
        $this->assertSame('b-tit', $estado['beneficiario_id']);
        $this->assertSame('ativa', $estado['situacao']);
        $this->assertSame('b-fam-1', $estado['familiares'][$maria->id]['beneficiario_id']);
        $this->assertSame('b-fam-2', $estado['familiares'][$pedro->id]['beneficiario_id']);

        $completa = collect($this->enviadas())->first(fn (Request $r) => str_ends_with($r->url(), '/adesoes/completa'));
        $this->assertSame('TD-FAMILIAR', $completa['plano_codigo']);
        $this->assertSame([], $completa['beneficiarios']);

        $familiares = collect($this->enviadas())->filter(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/beneficiarios'))->values();
        $this->assertSame(['ad-1', 'ad-1'], $familiares->map(fn (Request $r) => $r['adesao_id'])->all());
        $this->assertSame(['Conjuge', 'Filho'], $familiares->map(fn (Request $r) => $r['parentesco_nome'])->all());

        // 2º envio sem mudança: nenhuma chamada.
        $antes = count($this->enviadas());
        $this->assertNull($this->service()->sincronizarPaciente($this->tenant->id, $this->patient));
        $this->assertCount($antes, $this->enviadas());

        // Maria muda de nome, Pedro sai da lista, titular troca o e-mail.
        $maria->update(['nome' => 'Maria Santos']);
        $pedro->delete();
        Patient::withoutAuditing(fn () => $this->patient->update(['email' => 'novo@example.com']));

        $this->assertNull($this->service()->sincronizarPaciente($this->tenant->id, $this->patient->refresh()));

        $novas = array_slice($this->enviadas(), $antes);
        $this->assertSame([
            'PUT '.self::BASE.'/clientes/cl-1',
            'PUT '.self::BASE.'/beneficiarios/b-fam-1',
            'DELETE '.self::BASE.'/beneficiarios/b-fam-2',
        ], array_map(fn (Request $r) => $r->method().' '.$r->url(), $novas));
        $this->assertSame('novo@example.com', $novas[0]['email']);
        $this->assertSame('Maria Santos', $novas[1]['nome_completo']);

        $this->assertSame([(string) $maria->id], array_map('strval', array_keys($this->estado($vinculo)['familiares'])));
    }

    public function test_plano_individual_nao_envia_familiares(): void
    {
        $this->fakeTd();
        $this->vinculo('331384');
        $this->patient->familiares()->create(['plano_id' => '331385', 'nome' => 'Maria', 'sexo' => 'Feminino', 'tipo' => 'CONJUGE']);

        $this->assertNull($this->service()->sincronizarPaciente($this->tenant->id, $this->patient));

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/beneficiarios'));
    }

    public function test_formulario_publico_registra_o_titular(): void
    {
        $this->fakeTd();
        $vinculo = $this->vinculo('331384');

        $this->assertNull($this->service()->registrarVinculo($vinculo, [
            'nome' => 'João da Silva', 'cpf' => '12345678909', 'sexo' => 'M', 'data_nascimento' => '1990-05-15',
        ]));

        $this->assertSame('ad-1', $this->estado($vinculo)['adesao_id']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/adesoes/completa') && $r['plano_codigo'] === 'TD-INDIVIDUAL');
    }

    public function test_inativar_cancela_e_ativar_reativa_sem_repetir(): void
    {
        $this->fakeTd();
        $vinculo = $this->vinculo('331384', ['telemedicina' => ['cliente_id' => 'cl-1', 'adesao_id' => 'ad-1', 'situacao' => 'ativa']]);

        $this->assertNull($this->service()->alterarSituacao('123.456.789-09', false));
        $this->assertSame('cancelada', $this->estado($vinculo)['situacao']);

        // Já cancelada: não chama de novo.
        $this->assertNull($this->service()->alterarSituacao('12345678909', false));

        $this->assertNull($this->service()->alterarSituacao('12345678909', true));
        $this->assertSame('ativa', $this->estado($vinculo)['situacao']);

        $this->assertSame([
            'DELETE '.self::BASE.'/adesoes/ad-1',
            'PATCH '.self::BASE.'/adesoes/ad-1/reativar',
        ], array_map(fn (Request $r) => $r->method().' '.$r->url(), $this->enviadas()));
    }

    public function test_cancelar_beneficio_cancela_a_adesao(): void
    {
        $this->fakeTd();
        $vinculo = $this->vinculo('331384', ['telemedicina' => ['cliente_id' => 'cl-1', 'adesao_id' => 'ad-1', 'situacao' => 'ativa']]);

        $this->assertNull($this->service()->cancelarBeneficio(777));

        $this->assertSame('cancelada', $this->estado($vinculo)['situacao']);
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/adesoes/ad-1'));
    }

    public function test_falha_da_td_vira_mensagem_e_log_sem_gravar_adesao(): void
    {
        Http::fake([
            self::BASE.'/clientes?*' => Http::response(['data' => []]),
            self::BASE.'/adesoes/completa' => Http::response(['message' => 'Plano inválido'], 400),
        ]);
        $vinculo = $this->vinculo('331384');

        $erro = $this->service()->sincronizarPaciente($this->tenant->id, $this->patient);

        $this->assertStringContainsString('Plano inválido', $erro);
        $this->assertArrayNotHasKey('telemedicina', $vinculo->refresh()->data);

        $log = ExternalApiLog::where('api', 'telemedicina')->sole();
        $this->assertSame('failed', $log->status);
        $this->assertSame('criar_adesao', $log->payload['acao']);
    }

    public function test_gravar_ids_da_td_nao_gera_auditoria(): void
    {
        $this->fakeTd();
        $vinculo = $this->vinculo('331384');

        $this->service()->sincronizarPaciente($this->tenant->id, $this->patient);

        $this->assertSame(0, Audit::where('auditable_type', TelemedicinaTenant::class)->where('auditable_id', $vinculo->id)->count());
    }
}
