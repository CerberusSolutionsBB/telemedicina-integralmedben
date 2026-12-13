<?php

namespace App\Services\Versionamento;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Alterações do sistema para Configurações > Versionamento.
 *
 * Fonte principal: pull requests mergeados na branch do GitHub (com token).
 * Sem token, ou se o GitHub falhar, usa os commits do git local.
 * Títulos no padrão Conventional Commits (feat(escopo): ...) viram tipo + escopo.
 */
class VersionamentoService
{
    public const POR_PAGINA = 20;

    private const CACHE_MINUTOS = 10;

    public const TIPOS = [
        'feat' => 'Novidade',
        'fix' => 'Correção',
        'refactor' => 'Melhoria',
        'perf' => 'Desempenho',
        'style' => 'Visual',
        'docs' => 'Documentação',
        'test' => 'Testes',
        'chore' => 'Manutenção',
        'build' => 'Manutenção',
        'ci' => 'Manutenção',
        'revert' => 'Reversão',
    ];

    /**
     * @return array{itens: array<int, array>, pagina: int, por_pagina: int, total: ?int, tem_mais: bool, fonte: string, aviso: ?string}
     */
    public function alteracoes(int $pagina = 1, ?string $busca = null): array
    {
        $pagina = max(1, $pagina);
        $busca = filled($busca) ? trim($busca) : null;
        $aviso = null;

        if (filled(config('services.github.token'))) {
            try {
                return Cache::remember(
                    'versionamento:github:'.md5($pagina.'|'.$busca),
                    now()->addMinutes(self::CACHE_MINUTOS),
                    fn () => $this->doGithub($pagina, $busca),
                );
            } catch (Throwable $e) {
                Log::warning('Versionamento | Falha ao consultar o GitHub', ['error' => $e->getMessage()]);
                $aviso = 'Não foi possível consultar o GitHub agora; mostrando o histórico local.';
            }
        } else {
            $aviso = 'Mostrando o histórico do git local. Configure GITHUB_TOKEN para listar os pull requests do GitHub.';
        }

        return ['aviso' => $aviso] + $this->doGitLocal($pagina, $busca);
    }

    /**
     * Conventional Commits: "feat(cupons): mostrar ..." → tipo, escopo e descrição.
     *
     * @return array{tipo: ?string, tipo_label: string, escopo: ?string, descricao: string}
     */
    public function interpretarTitulo(string $titulo): array
    {
        if (preg_match('/^(\w+)(?:\(([^)]+)\))?!?:\s*(.+)$/u', trim($titulo), $m) && isset(self::TIPOS[strtolower($m[1])])) {
            $tipo = strtolower($m[1]);

            return [
                'tipo' => $tipo,
                'tipo_label' => self::TIPOS[$tipo],
                'escopo' => $m[2] !== '' ? $m[2] : null,
                'descricao' => $this->primeiraMaiuscula($m[3]),
            ];
        }

        return ['tipo' => null, 'tipo_label' => 'Alteração', 'escopo' => null, 'descricao' => trim($titulo)];
    }

    // -------------------------------------------------------------------------

    private function doGithub(int $pagina, ?string $busca): array
    {
        $repo = config('services.github.repo');
        $branch = config('services.github.branch', 'main');

        $response = Http::withToken(config('services.github.token'))
            ->acceptJson()
            ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28'])
            ->timeout(15)
            ->get('https://api.github.com/search/issues', [
                'q' => trim("repo:{$repo} is:pr is:merged base:{$branch} {$busca}"),
                'sort' => 'updated',
                'order' => 'desc',
                'per_page' => self::POR_PAGINA,
                'page' => $pagina,
            ])
            ->throw();

        $total = (int) $response->json('total_count', 0);

        $itens = collect($response->json('items', []))
            ->map(fn (array $pr) => [
                'id' => 'pr-'.$pr['number'],
                'referencia' => '#'.$pr['number'],
                'url' => $pr['html_url'],
                'autor' => data_get($pr, 'user.login'),
                'data' => data_get($pr, 'pull_request.merged_at') ?? $pr['closed_at'] ?? null,
                ...$this->interpretarTitulo((string) $pr['title']),
            ])
            ->sortByDesc('data')
            ->values()
            ->all();

        return [
            'itens' => $itens,
            'pagina' => $pagina,
            'por_pagina' => self::POR_PAGINA,
            'total' => $total,
            // A busca do GitHub entrega no máximo 1000 resultados.
            'tem_mais' => $pagina * self::POR_PAGINA < min($total, 1000),
            'fonte' => 'github',
            'aviso' => null,
        ];
    }

    private function doGitLocal(int $pagina, ?string $busca): array
    {
        $vazio = ['itens' => [], 'pagina' => $pagina, 'por_pagina' => self::POR_PAGINA, 'total' => null, 'tem_mais' => false, 'fonte' => 'git'];

        if (! is_dir(base_path('.git'))) {
            return $vazio;
        }

        $comando = [
            'git', 'log', '--no-merges',
            '--pretty=format:%H%x1f%an%x1f%aI%x1f%s',
            '-n', (string) (self::POR_PAGINA + 1),
            '--skip', (string) (($pagina - 1) * self::POR_PAGINA),
        ];

        if ($busca) {
            array_push($comando, '-i', '--fixed-strings', '--grep', $busca);
        }

        $resultado = Process::path(base_path())->timeout(10)->run($comando);

        if ($resultado->failed()) {
            Log::warning('Versionamento | Falha no git log', ['error' => $resultado->errorOutput()]);

            return $vazio;
        }

        $repo = config('services.github.repo');

        $linhas = collect(explode("\n", trim($resultado->output())))
            ->filter()
            ->map(function (string $linha) use ($repo) {
                [$hash, $autor, $data, $titulo] = array_pad(explode("\x1f", $linha, 4), 4, '');

                return [
                    'id' => $hash,
                    'referencia' => substr($hash, 0, 7),
                    'url' => $repo ? "https://github.com/{$repo}/commit/{$hash}" : null,
                    'autor' => $autor,
                    'data' => $data,
                    ...$this->interpretarTitulo($titulo),
                ];
            })
            ->values();

        return [
            ...$vazio,
            'itens' => $linhas->take(self::POR_PAGINA)->all(),
            'tem_mais' => $linhas->count() > self::POR_PAGINA,
        ];
    }

    private function primeiraMaiuscula(string $texto): string
    {
        $texto = trim($texto);

        return mb_strtoupper(mb_substr($texto, 0, 1)).mb_substr($texto, 1);
    }
}
