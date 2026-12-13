<?php

namespace Tests\Feature;

use App\Http\Services\ExternalApi\TelemedicinaService;
use App\Models\Patient;
use App\Models\TelemedicinaTenant;
use App\Models\Tenant;
use App\Services\Tenant\PacienteTelemedicinaService;
use App\Services\Tenant\TelemedicinaEnvioService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class TelemedicinaEnviarPacientesCommandTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://td.test/api/v1/external';

    private Tenant $tenant;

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
            $table->boolean('status')->nullable();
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

        $this->configurarTd(self::BASE);

        $this->tenant = Tenant::withoutEvents(fn () => Tenant::create(['id' => 'tenant-envio']));
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('paciente_vinculo_familiares');
        Schema::dropIfExists('patients');

        parent::tearDown();
    }

    private function configurarTd(string $baseUrl): void
    {
        $this->app->instance(TelemedicinaService::class, $td = new TelemedicinaService($baseUrl, 'chave', [
            'planos' => ['331385' => 'TD-FAMILIAR', '331384' => 'TD-INDIVIDUAL'],
        ]));

        // Sem tenancy nos testes: o "banco do parceiro" é o próprio banco de teste.
        $envio = Mockery::mock(TelemedicinaEnvioService::class, [$td, new PacienteTelemedicinaService($td)])->makePartial();
        $envio->shouldReceive('noParceiro')->andReturnUsing(fn ($tenantId, callable $acao) => $acao());
        $this->app->instance(TelemedicinaEnvioService::class, $envio);
    }

    private function vinculo(string $cpf, string $codPlano = '331384', array $extra = []): TelemedicinaTenant
    {
        return TelemedicinaTenant::withoutAuditing(fn () => TelemedicinaTenant::create([
            'tenant_id' => $this->tenant->id,
            'data' => $extra + ['title' => "Pessoa {$cpf}", 'cpf_cnpj' => $cpf, 'cod_plano' => $codPlano],
        ]));
    }

    private function paciente(string $cpf, array $extra = []): Patient
    {
        return Patient::withoutAuditing(fn () => Patient::create($extra + [
            'nome' => "Paciente {$cpf}", 'cpf' => $cpf, 'sexo' => 'masculino', 'data_nascimento' => '1990-01-01', 'status' => true,
        ]));
    }

    private function fakeTd(): void
    {
        Http::fake([
            self::BASE.'/clientes?*' => Http::response(['data' => []]),
            self::BASE.'/adesoes/completa' => Http::sequence()
                ->push(['data' => ['id' => 'ad-1']], 201)
                ->push(['data' => ['id' => 'ad-2']], 201),
            self::BASE.'/adesoes/*' => Http::response(['data' => ['cliente_id' => 'cl-x', 'beneficiarios_adesao' => []]]),
        ]);
    }

    public function test_pendentes_pega_o_vinculo_mais_recente_por_cpf_com_plano_td_e_sem_adesao(): void
    {
        $this->vinculo('11144477735');
        $recente = $this->vinculo('111.444.777-35');
        $this->vinculo('52998224725', '331386'); // plano sem código TD
        $this->vinculo('39053344705', '331384', ['telemedicina' => ['adesao_id' => 'ja']]);
        $this->vinculo('', '331384');

        $pendentes = app(TelemedicinaEnvioService::class)->pendentes();

        $this->assertSame([$recente->id], $pendentes->pluck('id')->all());
        $this->assertCount(2, app(TelemedicinaEnvioService::class)->pendentes(reenviar: true));
    }

    public function test_simular_nao_chama_a_td(): void
    {
        Http::fake();
        $this->configurarTd(''); // simular funciona sem configuração
        $this->vinculo('11144477735');
        $this->paciente('111.444.777-35');

        $this->artisan('telemedicina:enviar-pacientes', ['--simular' => true])
            ->expectsOutputToContain('1 vínculo(s) de telemedicina seriam enviados')
            ->expectsOutputToContain('simulado: 1')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_sem_configuracao_falha_sem_enviar(): void
    {
        Http::fake();
        $this->configurarTd('');
        $this->vinculo('11144477735');

        $this->artisan('telemedicina:enviar-pacientes', ['--forcar' => true])
            ->expectsOutputToContain('TD Saúde não configurada')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_sem_confirmacao_nao_envia(): void
    {
        Http::fake();
        $this->vinculo('11144477735');

        $this->artisan('telemedicina:enviar-pacientes')
            ->expectsConfirmation('Enviar agora? As adesões serão criadas na TD Saúde.', 'no')
            ->expectsOutputToContain('Nada foi enviado')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_envia_pendentes_e_ignora_inativos(): void
    {
        $this->fakeTd();
        $comCadastro = $this->vinculo('11144477735');
        $this->paciente('111.444.777-35', ['email' => 'a@example.com']);
        $semCadastro = $this->vinculo('52998224725');
        $inativo = $this->vinculo('39053344705');
        $this->paciente('39053344705', ['status' => false]);

        $this->artisan('telemedicina:enviar-pacientes', ['--forcar' => true, '--pausa' => 0])
            ->expectsOutputToContain('enviado: 2 · ignorado: 1')
            ->assertSuccessful();

        $this->assertSame('ad-1', $comCadastro->refresh()->data['telemedicina']['adesao_id']);
        $this->assertSame('ad-2', $semCadastro->refresh()->data['telemedicina']['adesao_id']);
        $this->assertArrayNotHasKey('telemedicina', $inativo->refresh()->data);

        $completas = Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/adesoes/completa'))->values();
        $this->assertSame('a@example.com', $completas[0][0]['cliente']['email']);
        $this->assertSame(['nome_completo' => 'Pessoa 52998224725', 'cpf' => '52998224725'], $completas[1][0]['cliente']);

        // Segunda execução: só o inativo continua pendente (vai quando for reativado).
        $this->artisan('telemedicina:enviar-pacientes', ['--forcar' => true, '--pausa' => 0])
            ->expectsOutputToContain('1 vínculo(s) de telemedicina a enviar')
            ->expectsOutputToContain('ignorado: 1')
            ->assertSuccessful();

        $this->assertCount(2, Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/adesoes/completa')));
    }

    public function test_erro_da_td_faz_o_comando_falhar_e_respeita_o_limite(): void
    {
        Http::fake([
            self::BASE.'/clientes?*' => Http::response(['data' => []]),
            self::BASE.'/adesoes/completa' => Http::response(['message' => 'Plano inválido'], 400),
        ]);
        $this->vinculo('11144477735');
        $this->vinculo('52998224725');

        $this->artisan('telemedicina:enviar-pacientes', ['--forcar' => true, '--limite' => 1, '--pausa' => 0])
            ->expectsOutputToContain('erro: 1')
            ->assertFailed();

        Http::assertSentCount(2); // busca do cliente + tentativa de criação, só do primeiro
    }
}
