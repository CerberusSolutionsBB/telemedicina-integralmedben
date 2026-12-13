<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PaginaSecoesTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Sem eventos para não provisionar o banco do tenant.
        $this->tenant = Tenant::withoutEvents(fn () => Tenant::create(['id' => 'tenant-secoes']));

        Permission::firstOrCreate(['name' => 'paginas.show', 'guard_name' => 'web']);
        $this->user = tap(User::factory()->create())->givePermissionTo('paginas.show');
    }

    public function test_link_antigo_com_aba_vai_para_a_tela_da_secao(): void
    {
        $this->actingAs($this->user)
            ->get(route('pagina.show', [$this->tenant->id, 'aba' => 'patients']))
            ->assertRedirect(route('pagina.secao', [$this->tenant->id, 'pacientes']));
    }

    public function test_link_antigo_preserva_os_outros_parametros(): void
    {
        $this->actingAs($this->user)
            ->get(route('pagina.show', [$this->tenant->id, 'aba' => 'planos', 'planos' => 'historico']))
            ->assertRedirect(route('pagina.secao', [$this->tenant->id, 'planos', 'planos' => 'historico']));
    }

    public function test_secao_desconhecida_nao_existe(): void
    {
        $this->actingAs($this->user)
            ->get("/pagina/{$this->tenant->id}/qualquer-coisa")
            ->assertNotFound();
    }

    public function test_secao_exige_permissao(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('pagina.secao', [$this->tenant->id, 'sms']))
            ->assertForbidden();
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get(route('pagina.secao', [$this->tenant->id, 'sms']))->assertRedirect(route('login'));
    }

    /**
     * Cada seção abre a sua página Vue com só os dados que usa.
     * (Painel e Pacientes contam pacientes no banco do parceiro, que não existe neste teste.)
     */
    public function test_cada_secao_renderiza_a_sua_pagina_com_os_seus_dados(): void
    {
        $esperado = [
            'formularios' => ['Pagina/Secoes/Formularios', ['forms', 'fomrs_tenants']],
            'sms' => ['Pagina/Secoes/Sms', ['smsTemplates', 'allTenants']],
            'telemedicina' => ['Pagina/Secoes/Telemedicina', ['telemedicinaVinculados', 'planos', 'tenantPlanos', 'planoUso']],
            'planos' => ['Pagina/Secoes/Planos', ['planos', 'tenantPlanos', 'planoUso', 'planoRegistros', 'planoRegistrosTotais', 'planoRegistrosFiltros']],
            'beneficiario' => ['Pagina/Secoes/Beneficiario', ['beneficiarioPermissoes']],
            'logos' => ['Pagina/Secoes/Logos', ['arquivos']],
            'cartao-dinamico' => ['Pagina/Secoes/CartaoDinamico', ['cartaoDinamico', 'cartaoDinamicoEnabled']],
            'configuracao' => ['Pagina/Secoes/Configuracao', ['modulosParceiro', 'statusFormularioDinamico', 'cartaoPacienteEnabled', 'cartaoDinamicoEnabled', 'smsTemplates']],
        ];

        foreach ($esperado as $secao => [$componente, $props]) {
            $this->actingAs($this->user)
                ->get(route('pagina.secao', [$this->tenant->id, $secao]))
                ->assertOk()
                ->assertInertia(function (Assert $page) use ($componente, $props) {
                    $page->component($componente)->where('tenant.id', $this->tenant->id);

                    foreach ($props as $prop) {
                        $page->has($prop);
                    }

                    // Os dados das outras telas não vêm junto.
                    $page->missing('patients')->missing('indicadores');
                });
        }
    }

    public function test_sms_oferece_so_o_proprio_parceiro_no_modal(): void
    {
        $this->actingAs($this->user)
            ->get(route('pagina.secao', [$this->tenant->id, 'sms']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('allTenants', 1)
                ->where('allTenants.0.id', $this->tenant->id));
    }
}
