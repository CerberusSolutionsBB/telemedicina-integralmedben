<?php

namespace App\Http\Controllers\Pagina;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Models\Patient;
use App\Models\SmsTemplate;
use App\Models\TelemedicinaTenant;
use App\Models\Tenant;
use App\Models\TenantForm;
use App\Models\TenantPlano;
use App\Models\TenantsDetail;
use App\Services\Cupom\CupomService;
use App\Services\Tenant\PlanoHistoricoService;
use App\Services\Tenant\TenantPlanoCotaService;
use App\Support\BeneficiarioPermissoes;
use App\Support\ModulosParceiro;
use App\Support\Planos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página do parceiro: o painel (/pagina/{tenant}) com os indicadores de cada seção
 * e uma página Inertia por seção (/pagina/{tenant}/{secao}), cada uma com só os dados que usa.
 */
class PaginaShowController extends Controller
{
    /** Seção na URL => página Vue (resources/js/Pages/Pagina/Secoes). */
    public const PAGINAS = [
        'formularios' => 'Formularios',
        'sms' => 'Sms',
        'telemedicina' => 'Telemedicina',
        'planos' => 'Planos',
        'pacientes' => 'Pacientes',
        'beneficiario' => 'Beneficiario',
        'logos' => 'Logos',
        'cartao-dinamico' => 'CartaoDinamico',
        'configuracao' => 'Configuracao',
    ];

    /** Links antigos (?aba=) apontam para a seção correspondente. */
    private const ABAS_ANTIGAS = [
        'forms' => 'formularios', 'sms' => 'sms', 'telemedicina' => 'telemedicina', 'planos' => 'planos',
        'patients' => 'pacientes', 'beneficiario' => 'beneficiario', 'logo' => 'logos',
        'cartao-dinamico' => 'cartao-dinamico', 'config' => 'configuracao',
    ];

    public function __invoke(Request $request, Tenant $tenant, ?string $secao = null): Response|RedirectResponse
    {
        if (! $secao && ($destino = self::ABAS_ANTIGAS[$request->query('aba')] ?? null)) {
            return redirect()->route('pagina.secao', ['tenant' => $tenant->id, 'secao' => $destino, ...$request->except('aba')]);
        }

        $tenant = Tenant::with(['details', 'details.user'])->whereKey($tenant->id)->firstOrFail();
        $detail = TenantsDetail::where('tenant_id', $tenant->id)->first();

        if (! $secao) {
            return Inertia::render('Pagina/Show', ['tenant' => $tenant] + $this->painel($tenant, $detail));
        }

        $dados = match ($secao) {
            'formularios' => $this->formularios($tenant),
            'sms' => $this->sms($tenant),
            'telemedicina' => $this->telemedicina($tenant),
            'planos' => $this->planos($tenant, $request),
            'pacientes' => $this->pacientes($tenant),
            'beneficiario' => $this->beneficiario($tenant),
            'logos' => $this->logos($tenant, $detail),
            'cartao-dinamico' => $this->cartaoDinamico($tenant, $detail),
            'configuracao' => $this->configuracao($tenant, $detail),
        };

        return Inertia::render('Pagina/Secoes/'.self::PAGINAS[$secao], ['tenant' => $tenant] + $dados);
    }

    /** Painel: contagens e estados para os cartões de cada seção. */
    private function painel(Tenant $tenant, ?TenantsDetail $detail): array
    {
        return [
            'indicadores' => [
                'formularios' => TenantForm::where('tenant_id', $tenant->id)->count(),
                'sms' => $this->smsQuery($tenant)->count(),
                'telemedicina' => TelemedicinaTenant::where('tenant_id', $tenant->id)->count(),
                'planos' => TenantPlano::where('tenant_id', $tenant->id)->count(),
                'pacientes' => $tenant->run(fn () => Patient::count()),
                'logo' => (bool) $detail?->logo,
                'cartaoDinamico' => (bool) $this->configuracaoDe($detail, 'cartao_dinamico_enabled'),
            ],
            'modulosParceiro' => ModulosParceiro::paraTela($tenant->id),
        ];
    }

    private function formularios(Tenant $tenant): array
    {
        return [
            'forms' => Form::orderBy('title')->get(),
            'fomrs_tenants' => TenantForm::with('form')->where('tenant_id', $tenant->id)->get(),
        ];
    }

    private function sms(Tenant $tenant): array
    {
        return [
            'smsTemplates' => $this->smsTemplates($tenant),
            // O modal de template só oferece o próprio parceiro.
            'allTenants' => [[
                'id' => $tenant->id,
                'name' => $tenant->details->first()?->descricao ?? ($tenant->tenant_domain ?? $tenant->id),
                'subdomain' => $tenant->tenant_domain,
                'forms' => $tenant->forms()->get(['forms.id', 'forms.title'])
                    ->map(fn ($f) => ['id' => $f->id, 'title' => $f->title])->values()->toArray(),
            ]],
        ];
    }

    private function telemedicina(Tenant $tenant): array
    {
        return [
            'telemedicinaVinculados' => TelemedicinaTenant::where('tenant_id', $tenant->id)->orderByDesc('updated_at')->get(),
            // Vagas por plano: o modal da SIPROV avisa quando a cota acaba.
            ...$this->dadosPlanos($tenant),
        ];
    }

    private function planos(Tenant $tenant, Request $request): array
    {
        $historico = app(PlanoHistoricoService::class);
        $filtros = $this->filtrosHistorico($request);

        return [
            ...$this->dadosPlanos($tenant),
            // Closure: no reload parcial dos filtros do histórico só ele é recalculado.
            'planoRegistros' => fn () => $historico->listar($tenant->id, $filtros),
            'planoRegistrosTotais' => fn () => $historico->totais($tenant->id, $filtros, Planos::options()),
            'planoRegistrosFiltros' => $filtros,
            'planoRegistrosLimite' => PlanoHistoricoService::LIMITE,
        ];
    }

    private function pacientes(Tenant $tenant): array
    {
        return [
            'patients' => $tenant->run(fn () => Patient::orderByDesc('created_at')
                ->get()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'nome' => $p->nome,
                    'cpf' => $p->cpf,
                    'email' => $p->email,
                    'telefone' => $p->numero,
                    'sexo' => $p->sexo?->value ?? $p->sexo,
                    'data_nascimento' => $p->data_nascimento?->format('d/m/Y'),
                    'status' => (bool) $p->status,
                    'status_registro' => $p->status_registro?->value ?? null,
                    'created_at' => $p->created_at?->format('d/m/Y H:i'),
                ])),
        ];
    }

    private function beneficiario(Tenant $tenant): array
    {
        return [
            'beneficiarioPermissoes' => BeneficiarioPermissoes::doTenant($tenant->id),
            'cupomTeto' => app(CupomService::class)->tetoDoTenant($tenant->id),
        ];
    }

    private function logos(Tenant $tenant, ?TenantsDetail $detail): array
    {
        if (! $detail?->logo) {
            return ['arquivos' => []];
        }

        $logoPath = $tenant->resolveLogoPath($detail->logo);
        $dimensions = $logoPath ? @getimagesize(Storage::disk('tenants')->path($logoPath)) : false;

        return ['arquivos' => [[
            'id' => $detail->id,
            'url' => route('pagina.configuracao.logo.show', $tenant->id).'?v='.urlencode($detail->logo),
            'nome' => $detail->logo,
            'formato' => strtoupper(pathinfo($detail->logo, PATHINFO_EXTENSION)),
            'tamanho' => $logoPath ? Storage::disk('tenants')->size($logoPath) : null,
            'largura' => $dimensions[0] ?? null,
            'altura' => $dimensions[1] ?? null,
            'ativo' => true,
            'created_at' => $detail->created_at?->format('d/m/Y H:i'),
        ]]];
    }

    private function cartaoDinamico(Tenant $tenant, ?TenantsDetail $detail): array
    {
        return [
            'cartaoDinamicoEnabled' => (bool) $this->configuracaoDe($detail, 'cartao_dinamico_enabled'),
            'cartaoDinamico' => [
                'cor_primaria' => $detail?->cartao_cor_primaria,
                'cor_secundaria' => $detail?->cartao_cor_secundaria,
                'cor_texto' => $detail?->cartao_cor_texto,
                'fonte' => $detail?->cartao_fonte,
                'logo' => $this->resolveCartaoAsset($tenant, $detail, 'cartao_logo', 'logo'),
                'frente' => $this->resolveCartaoAsset($tenant, $detail, 'cartao_imagem_frente', 'frente'),
                'verso' => $this->resolveCartaoAsset($tenant, $detail, 'cartao_imagem_verso', 'verso'),
                'qrcode_habilitado' => (bool) ($detail?->cartao_qrcode_habilitado ?? false),
                'qrcode_dados' => $detail?->cartao_qrcode_dados ?? '',
                'verso_texto_info' => $detail?->cartao_verso_texto_info ?: 'Solicite atendimento 24h',
                'verso_rodape' => $detail?->cartao_verso_rodape ?: "Apresente este cartão nos locais conveniados\no obtenha benefícios especiais\nConsute o regulamento em nosso site:\nwww.integralmedben.com.br",
            ],
        ];
    }

    private function configuracao(Tenant $tenant, ?TenantsDetail $detail): array
    {
        return [
            'modulosParceiro' => ModulosParceiro::paraTela($tenant->id),
            'statusFormularioDinamico' => (bool) $this->configuracaoDe($detail, 'status_formulario_dinamico'),
            'cartaoPacienteEnabled' => (bool) $this->configuracaoDe($detail, 'cartao_paciente_enabled'),
            'cartaoDinamicoEnabled' => (bool) $this->configuracaoDe($detail, 'cartao_dinamico_enabled'),
            'smsTemplates' => $this->smsTemplates($tenant),
        ];
    }

    /** Planos contratados e uso das cotas (tela Planos e modal da SIPROV). */
    private function dadosPlanos(Tenant $tenant): array
    {
        return [
            'planos' => Planos::options(),
            'tenantPlanos' => TenantPlano::where('tenant_id', $tenant->id)
                ->get(['cod_plano', 'quantidade', 'valor', 'comissao_tipo', 'comissao_valor']),
            'planoUso' => (object) app(TenantPlanoCotaService::class)->uso($tenant->id),
        ];
    }

    private function smsQuery(Tenant $tenant)
    {
        // Templates são exclusivos do tenant: só os vinculados a ele aparecem aqui.
        return SmsTemplate::query()
            ->whereHas('tenants', fn ($q) => $q->where('tenants.id', $tenant->id))
            ->where('event', 'patient.created');
    }

    private function smsTemplates(Tenant $tenant)
    {
        return $this->smsQuery($tenant)
            ->with('tenants')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'message' => $t->message,
                'event' => $t->event->value,
                'plan_id' => $t->plan_id,
                'form_ids' => $t->form_ids,
                'variables' => $t->variables,
                'is_active' => $t->is_active,
                'created_at' => $t->created_at,
                'updated_at' => $t->updated_at,
                'tenants' => $t->tenants->pluck('id')->toArray(),
            ]);
    }

    private function configuracaoDe(?TenantsDetail $detail, string $chave): mixed
    {
        return $detail?->configuracao[$chave] ?? false;
    }

    /**
     * Filtros do histórico de registros dos planos (query string ?hist_*).
     */
    private function filtrosHistorico(Request $request): array
    {
        return [
            'busca' => (string) $request->query('hist_busca', ''),
            'plano' => (string) $request->query('hist_plano', ''),
            'de' => (string) $request->query('hist_de', ''),
            'ate' => (string) $request->query('hist_ate', ''),
        ];
    }

    private function resolveCartaoAsset(Tenant $tenant, ?TenantsDetail $detail, string $coluna, string $tipo): ?array
    {
        if (! $detail || ! $detail->{$coluna}) {
            return null;
        }

        $path = $tenant->resolveCartaoAssetPath($detail->{$coluna});

        return [
            'nome' => $detail->{$coluna},
            'url' => $path
                ? route('pagina.configuracao.cartao-dinamico.imagem.show', [$tenant->id, $tipo]).'?v='.urlencode($detail->{$coluna})
                : null,
        ];
    }
}
