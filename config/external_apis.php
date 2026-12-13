<?php

return [

    'rede_parcerias' => [
        'base_url' => env('REDEPARCERIAS_BASE_URL', 'https://api.staging.clubeparcerias.com.br/api-client/v1'),
        'client_id' => env('REDEPARCERIAS_CLIENT_ID', ''),
        'client_secret' => env('REDEPARCERIAS_CLIENT_SECRET', ''),
    ],

    // TD Saúde — https://tdsaude.skeps.com.br/api/v1/external
    // (homologação: https://tdsaude-teste.skeps.com.br/api/v1/external, com a chave desse ambiente)
    'telemedicina' => [
        'base_url' => env('TELEMEDICINA_BASE_URL', ''),
        'api_key' => env('TELEMEDICINA_API_KEY', ''),
        'timeout' => (int) env('TELEMEDICINA_TIMEOUT', 20),

        // Padrões da adesão (o sistema não tem esses dados por paciente).
        'dia_vencimento' => (int) env('TELEMEDICINA_DIA_VENCIMENTO', 10), // 10 ou 20
        'consultas_contratadas' => env('TELEMEDICINA_CONSULTAS_CONTRATADAS'), // vazio = não envia
        'criar_titular_automaticamente' => (bool) env('TELEMEDICINA_CRIAR_TITULAR', true),

        // Código do plano no sistema (config('siprov.planos')) → plano_codigo na TD,
        // informado pela equipe TD Saúde. Plano sem código não é enviado à TD.
        'planos' => [
            '331384' => env('TELEMEDICINA_PLANO_CLINICA_INDIVIDUAL'),
            '331385' => env('TELEMEDICINA_PLANO_CLINICA_FAMILIAR'),
            '331386' => env('TELEMEDICINA_PLANO_SAUDE_MENTAL'),
        ],

        // Sobrescreve o parentesco_nome enviado, por tipo do familiar (CONJUGE, PAI...)
        // ou por tipo+sexo (PAI:F). Confira os nomes em GET /parentescos.
        'parentescos' => [],
    ],

];
