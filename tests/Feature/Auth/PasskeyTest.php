<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\LaravelPasskeys\Actions\FindPasskeyToAuthenticateAction;
use Spatie\LaravelPasskeys\Actions\StorePasskeyAction;
use Spatie\LaravelPasskeys\Models\Concerns\HasPasskeys;
use Spatie\LaravelPasskeys\Models\Passkey;
use Stancl\Tenancy\Database\Models\Domain;
use Tests\TestCase;

class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    private const OPCOES_LOGIN = 'passkey-authentication-options';

    private const OPCOES_CADASTRO = 'passkey-registration-options';

    protected function tearDown(): void
    {
        BuscaPasskeyFalsa::$passkey = null;

        parent::tearDown();
    }

    // Login

    public function test_opcoes_de_login_geram_desafio_e_guardam_na_sessao(): void
    {
        $resposta = $this->getJson(route('passkey.login.opcoes'))
            ->assertOk()
            ->assertJsonStructure(['challenge', 'rpId']);

        $resposta->assertSessionHas(self::OPCOES_LOGIN);
    }

    public function test_login_sem_desafio_na_sessao_falha(): void
    {
        $this->post(route('passkey.login'), ['credencial' => '{"id":"x"}'])
            ->assertSessionHasErrors('passkey');

        $this->assertGuest();
    }

    public function test_login_com_credencial_invalida_falha_e_consome_o_desafio(): void
    {
        $this->withSession([self::OPCOES_LOGIN => '{"challenge":"abc","rpId":"localhost","allowCredentials":[]}'])
            ->post(route('passkey.login'), ['credencial' => '{"id":"x"}'])
            ->assertSessionHasErrors('passkey')
            ->assertSessionMissing(self::OPCOES_LOGIN);

        $this->assertGuest();
    }

    public function test_login_exige_a_credencial(): void
    {
        $this->post(route('passkey.login'), [])->assertSessionHasErrors('credencial');
    }

    public function test_login_e_limitado_apos_varias_tentativas(): void
    {
        foreach (range(1, 5) as $tentativa) {
            $this->post(route('passkey.login'), ['credencial' => '{}']);
        }

        $this->post(route('passkey.login'), ['credencial' => '{}'])
            ->assertSessionHasErrors(['passkey' => 'Muitas tentativas. Aguarde 60 segundos e tente de novo.']);
    }

    public function test_passkey_valida_autentica_e_vai_para_o_dashboard(): void
    {
        $passkey = Passkey::factory()->create();
        BuscaPasskeyFalsa::$passkey = $passkey;
        config(['passkeys.actions.find_passkey' => BuscaPasskeyFalsa::class]);

        $this->withSession([self::OPCOES_LOGIN => '{"challenge":"abc"}'])
            ->post(route('passkey.login'), ['credencial' => '{"id":"x"}'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($passkey->authenticatable);
    }

    public function test_login_com_passkey_nao_existe_no_dominio_do_parceiro(): void
    {
        $dominio = $this->dominioDeParceiro();

        $this->get("http://{$dominio}/login/passkey/opcoes")->assertNotFound();
    }

    // Perfil

    public function test_cadastro_exige_a_senha_atual(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('perfil.passkeys.opcoes'), ['password' => 'errada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Senha incorreta. Confira e tente de novo.']);
    }

    public function test_opcoes_de_cadastro_trazem_o_usuario_e_ficam_na_sessao(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('perfil.passkeys.opcoes'), ['password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.name', $user->email)
            ->assertJsonPath('user.displayName', $user->name)
            ->assertSessionHas(self::OPCOES_CADASTRO);
    }

    public function test_salvar_sem_ter_gerado_as_opcoes_pede_para_comecar_de_novo(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('perfil.passkeys.store'), ['nome' => 'Celular', 'credencial' => '{}'])
            ->assertSessionHasErrors(['passkey' => 'O cadastro expirou. Comece de novo.']);
    }

    public function test_salvar_com_resposta_invalida_nao_cria_passkey(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession([self::OPCOES_CADASTRO => '{"challenge":"abc"}'])
            ->post(route('perfil.passkeys.store'), ['nome' => 'Celular', 'credencial' => '{"id":"x"}'])
            ->assertSessionHasErrors('passkey');

        $this->assertSame(0, $user->passkeys()->count());
    }

    public function test_salvar_valida_o_nome(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('perfil.passkeys.store'), ['nome' => '', 'credencial' => '{}'])
            ->assertSessionHasErrors('nome');
    }

    public function test_passkey_valida_e_salva_com_o_nome(): void
    {
        $user = User::factory()->create();
        config(['passkeys.actions.store_passkey' => SalvaPasskeyFalsa::class]);

        $this->actingAs($user)
            ->withSession([self::OPCOES_CADASTRO => '{"challenge":"abc"}'])
            ->post(route('perfil.passkeys.store'), ['nome' => '  Notebook  ', 'credencial' => '{"id":"x"}'])
            ->assertRedirect(route('perfil.edit'))
            ->assertSessionMissing(self::OPCOES_CADASTRO);

        $this->assertSame(['Notebook'], $user->passkeys()->pluck('name')->all());
    }

    public function test_remove_a_propria_passkey(): void
    {
        $passkey = Passkey::factory()->create();

        $this->actingAs($passkey->authenticatable)
            ->delete(route('perfil.passkeys.destroy', $passkey->id))
            ->assertRedirect(route('perfil.edit'));

        $this->assertModelMissing($passkey);
    }

    public function test_nao_remove_passkey_de_outro_usuario(): void
    {
        $passkey = Passkey::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('perfil.passkeys.destroy', $passkey->id))
            ->assertNotFound();

        $this->assertModelExists($passkey);
    }

    public function test_perfil_lista_so_as_passkeys_do_usuario(): void
    {
        $minha = Passkey::factory()->create(['name' => 'Minha']);
        Passkey::factory()->create(['name' => 'De outro']);

        $this->actingAs($minha->authenticatable)
            ->get(route('perfil.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Profile')
                ->has('passkeys', 1)
                ->where('passkeys.0.nome', 'Minha')
                ->where('passkeys.0.usada_em', null)
                ->missing('passkeys.0.data'));
    }

    public function test_gerenciar_passkeys_nao_existe_no_dominio_do_parceiro(): void
    {
        $dominio = $this->dominioDeParceiro();

        $this->actingAs(User::factory()->create())
            ->postJson("http://{$dominio}/perfil/passkeys/opcoes", ['password' => 'password'])
            ->assertNotFound();
    }

    public function test_visitante_nao_gerencia_passkeys(): void
    {
        $this->postJson(route('perfil.passkeys.opcoes'), ['password' => 'password'])->assertUnauthorized();
    }

    private function dominioDeParceiro(): string
    {
        // Sem eventos para não provisionar o banco do tenant.
        $tenant = Tenant::withoutEvents(fn () => Tenant::create(['id' => 'tenant-passkey']));
        Domain::withoutEvents(fn () => $tenant->domains()->create(['domain' => 'parceiro.localhost']));

        return 'parceiro.localhost';
    }
}

/** Substitui a validação criptográfica, que exige um autenticador de verdade. */
class BuscaPasskeyFalsa extends FindPasskeyToAuthenticateAction
{
    public static ?Passkey $passkey = null;

    public function execute(string $publicKeyCredentialJson, string $passkeyOptionsJson): ?Passkey
    {
        return self::$passkey;
    }
}

class SalvaPasskeyFalsa extends StorePasskeyAction
{
    public function execute(
        HasPasskeys $authenticatable,
        string $passkeyJson,
        string $passkeyOptionsJson,
        string $hostName,
        array $additionalProperties = [],
    ): Passkey {
        return Passkey::factory()->create([...$additionalProperties, 'authenticatable_id' => $authenticatable->id]);
    }
}
