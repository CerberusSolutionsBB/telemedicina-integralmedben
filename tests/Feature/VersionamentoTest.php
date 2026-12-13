<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Versionamento\VersionamentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class VersionamentoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.version' => '1.0.0', 'services.github.repo' => 'org/repo', 'services.github.branch' => 'main']);
        Cache::flush();
    }

    private function service(): VersionamentoService
    {
        return app(VersionamentoService::class);
    }

    public function test_interpreta_titulo_conventional_commits(): void
    {
        $this->assertSame(
            ['tipo' => 'feat', 'tipo_label' => 'Novidade', 'escopo' => 'cupons', 'descricao' => 'Mostrar dados no PDF'],
            $this->service()->interpretarTitulo('feat(cupons): mostrar dados no PDF'),
        );
        $this->assertSame('Correção', $this->service()->interpretarTitulo('fix: ajuste')['tipo_label']);
        $this->assertSame(
            ['tipo' => null, 'tipo_label' => 'Alteração', 'escopo' => null, 'descricao' => 'Merge branch main'],
            $this->service()->interpretarTitulo('Merge branch main'),
        );
    }

    public function test_com_token_lista_prs_mergeados_do_github(): void
    {
        config(['services.github.token' => 'ghp_teste']);
        Http::fake(['api.github.com/search/issues*' => Http::response([
            'total_count' => 25,
            'items' => [
                ['number' => 121, 'title' => 'fix(pdf): logo', 'html_url' => 'https://github.com/org/repo/pull/121', 'user' => ['login' => 'ana'], 'closed_at' => '2026-12-01T10:00:00Z', 'pull_request' => ['merged_at' => '2026-12-01T10:00:00Z']],
                ['number' => 122, 'title' => 'feat(cupons): voucher', 'html_url' => 'https://github.com/org/repo/pull/122', 'user' => ['login' => 'bia'], 'closed_at' => '2026-12-02T10:00:00Z', 'pull_request' => ['merged_at' => '2026-12-02T10:00:00Z']],
            ],
        ])]);

        $resultado = $this->service()->alteracoes(1, 'voucher');

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer ghp_teste')
            && $r['q'] === 'repo:org/repo is:pr is:merged base:main voucher'
            && (int) $r['per_page'] === VersionamentoService::POR_PAGINA);

        $this->assertSame('github', $resultado['fonte']);
        $this->assertNull($resultado['aviso']);
        $this->assertSame(25, $resultado['total']);
        $this->assertTrue($resultado['tem_mais']);
        $this->assertSame(['#122', '#121'], array_column($resultado['itens'], 'referencia'));
        $this->assertSame('cupons', $resultado['itens'][0]['escopo']);
        $this->assertSame('bia', $resultado['itens'][0]['autor']);

        // Em cache: a segunda consulta não chama o GitHub.
        $this->service()->alteracoes(1, 'voucher');
        Http::assertSentCount(1);
    }

    public function test_sem_token_usa_o_git_local_com_aviso(): void
    {
        config(['services.github.token' => null]);
        Http::fake();
        Process::fake(fn () => Process::result(implode("\n", [
            "abc1234def\x1fAna\x1f2026-12-02T10:00:00-03:00\x1ffeat(relatorio): nova aba",
            "fff9999aaa\x1fBia\x1f2026-12-01T10:00:00-03:00\x1fajuste geral",
        ])));

        $resultado = $this->service()->alteracoes();

        Http::assertNothingSent();
        $this->assertSame('git', $resultado['fonte']);
        $this->assertStringContainsString('GITHUB_TOKEN', $resultado['aviso']);
        $this->assertFalse($resultado['tem_mais']);
        $this->assertSame('abc1234', $resultado['itens'][0]['referencia']);
        $this->assertSame('https://github.com/org/repo/commit/abc1234def', $resultado['itens'][0]['url']);
        $this->assertSame('Novidade', $resultado['itens'][0]['tipo_label']);
        $this->assertSame('Alteração', $resultado['itens'][1]['tipo_label']);
    }

    public function test_github_fora_do_ar_cai_no_git_local(): void
    {
        config(['services.github.token' => 'ghp_teste']);
        Http::fake(['api.github.com/*' => Http::response(['message' => 'Bad credentials'], 401)]);
        Process::fake(fn () => Process::result(''));

        $resultado = $this->service()->alteracoes();

        $this->assertSame('git', $resultado['fonte']);
        $this->assertStringContainsString('Não foi possível consultar o GitHub', $resultado['aviso']);
    }

    public function test_tela_mostra_versao_e_alteracoes(): void
    {
        config(['services.github.token' => null]);
        Process::fake(fn () => Process::result("abc1234def\x1fAna\x1f2026-12-02T10:00:00-03:00\x1ffeat: tela de versionamento"));

        $this->actingAs($this->usuarioComPermissao())
            ->get(route('configuracoes.versionamento.index', ['search' => 'tela']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Config/Versionamento/Index')
                ->where('versao', '1.0.0')
                ->where('appVersion', '1.0.0')
                ->where('filters.search', 'tela')
                ->where('alteracoes.fonte', 'git')
                ->where('alteracoes.itens.0.descricao', 'Tela de versionamento'));

        Process::assertRan(fn ($process) => in_array('--grep', $process->command, true) && in_array('tela', $process->command, true));
    }

    public function test_visitante_e_redirecionado_para_o_login(): void
    {
        $this->get(route('configuracoes.versionamento.index'))->assertRedirect();
    }

    public function test_sem_permissao_integracoes_manage_recebe_403(): void
    {
        Process::fake();

        $this->actingAs(User::factory()->create())
            ->get(route('configuracoes.versionamento.index'))
            ->assertForbidden();

        Process::assertNothingRan();
    }

    private function usuarioComPermissao(): User
    {
        Permission::firstOrCreate(['name' => 'integracoes.manage', 'guard_name' => 'web']);

        return tap(User::factory()->create())->givePermissionTo('integracoes.manage');
    }
}
