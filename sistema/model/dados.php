<?php
/**
 * Dados de exemplo para validação dos módulos.
 * Em produção, cada página deve consultar o model/controle correspondente.
 */

if (!function_exists('e')) {
    function e($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('brl')) {
    function brl($valor): string
    {
        return 'R$ ' . number_format((float) $valor, 2, ',', '.');
    }
}

if (!function_exists('iniciais')) {
    function iniciais(string $nome): string
    {
        $partes = preg_split('/\s+/', trim($nome)) ?: [];
        $primeira = $partes[0] ?? '';
        $ultima = count($partes) > 1 ? $partes[count($partes) - 1] : '';

        return strtoupper(substr($primeira, 0, 1) . substr($ultima, 0, 1));
    }
}

if (!function_exists('badgeClasse')) {
    function badgeClasse(string $status): string
    {
        switch ($status) {
            case 'Ativo':
            case 'Pago':
            case 'Recebido':
                return 'badge--success';
            case 'Pendente':
                return 'badge--warning';
            case 'Cancelado':
                return 'badge--danger';
            default:
                return 'badge--neutral';
        }
    }
}

if (!function_exists('dadosUsuarios')) {
    function dadosUsuarios(): array
    {
        return [
            [
                'nome' => 'Ana Souza',
                'email' => 'ana.souza@empresa.com.br',
                'perfil' => 'Administrador',
                'status' => 'Ativo',
                'acesso' => 'Hoje, 09:42',
            ],
            [
                'nome' => 'Bruno Lima',
                'email' => 'bruno.lima@empresa.com.br',
                'perfil' => 'Financeiro',
                'status' => 'Ativo',
                'acesso' => 'Hoje, 08:15',
            ],
            [
                'nome' => 'Carla Mendes',
                'email' => 'carla.mendes@empresa.com.br',
                'perfil' => 'Comercial',
                'status' => 'Ativo',
                'acesso' => 'Ontem, 17:30',
            ],
            [
                'nome' => 'Diego Rocha',
                'email' => 'diego.rocha@empresa.com.br',
                'perfil' => 'Comercial',
                'status' => 'Pendente',
                'acesso' => 'Ontem, 11:02',
            ],
            [
                'nome' => 'Elisa Prado',
                'email' => 'elisa.prado@empresa.com.br',
                'perfil' => 'Suporte',
                'status' => 'Ativo',
                'acesso' => '08/12/2026, 14:20',
            ],
            [
                'nome' => 'Felipe Nunes',
                'email' => 'felipe.nunes@empresa.com.br',
                'perfil' => 'Financeiro',
                'status' => 'Inativo',
                'acesso' => '02/12/2026, 10:10',
            ],
        ];
    }
}

if (!function_exists('dadosClientes')) {
    function dadosClientes(): array
    {
        return [
            [
                'nome' => 'Studio Aurora',
                'documento' => '12.345.678/0001-90',
                'tipo' => 'PJ',
                'cidade' => 'São Paulo/SP',
                'status' => 'Ativo',
                'valor' => 18400.00,
            ],
            [
                'nome' => 'Mercado Bom Preço',
                'documento' => '98.765.432/0001-10',
                'tipo' => 'PJ',
                'cidade' => 'Curitiba/PR',
                'status' => 'Ativo',
                'valor' => 9750.00,
            ],
            [
                'nome' => 'Marina Alves',
                'documento' => '123.456.789-00',
                'tipo' => 'PF',
                'cidade' => 'Belo Horizonte/MG',
                'status' => 'Ativo',
                'valor' => 3200.00,
            ],
            [
                'nome' => 'Oficina Norte',
                'documento' => '45.678.912/0001-33',
                'tipo' => 'PJ',
                'cidade' => 'Recife/PE',
                'status' => 'Pendente',
                'valor' => 6100.00,
            ],
            [
                'nome' => 'Rafael Costa',
                'documento' => '987.654.321-00',
                'tipo' => 'PF',
                'cidade' => 'Porto Alegre/RS',
                'status' => 'Inativo',
                'valor' => 1450.00,
            ],
        ];
    }
}

if (!function_exists('dadosCategorias')) {
    function dadosCategorias(): array
    {
        return [
            ['nome' => 'Eletrônicos', 'descricao' => 'Equipamentos e acessórios', 'itens' => 42, 'status' => 'Ativo', 'cor' => '#173a60'],
            ['nome' => 'Vestuário', 'descricao' => 'Roupas e calçados', 'itens' => 128, 'status' => 'Ativo', 'cor' => '#8a6a00'],
            ['nome' => 'Alimentos', 'descricao' => 'Produtos alimentícios', 'itens' => 76, 'status' => 'Ativo', 'cor' => '#1f6b50'],
            ['nome' => 'Serviços', 'descricao' => 'Prestação de serviços', 'itens' => 19, 'status' => 'Ativo', 'cor' => '#8c3129'],
            ['nome' => 'Importados', 'descricao' => 'Produtos de importação', 'itens' => 8, 'status' => 'Pendente', 'cor' => '#5c6d83'],
        ];
    }
}

if (!function_exists('dadosVendas')) {
    function dadosVendas(): array
    {
        return [
            ['codigo' => '#1042', 'data' => '10/12/2026', 'cliente' => 'Studio Aurora', 'valor' => 4280.00, 'status' => 'Pago'],
            ['codigo' => '#1041', 'data' => '09/12/2026', 'cliente' => 'Mercado Bom Preço', 'valor' => 2950.00, 'status' => 'Pago'],
            ['codigo' => '#1040', 'data' => '08/12/2026', 'cliente' => 'Marina Alves', 'valor' => 1780.00, 'status' => 'Pendente'],
            ['codigo' => '#1039', 'data' => '07/12/2026', 'cliente' => 'Oficina Norte', 'valor' => 6100.00, 'status' => 'Pago'],
            ['codigo' => '#1038', 'data' => '06/12/2026', 'cliente' => 'Rafael Costa', 'valor' => 1450.00, 'status' => 'Cancelado'],
            ['codigo' => '#1037', 'data' => '05/12/2026', 'cliente' => 'Studio Aurora', 'valor' => 3200.00, 'status' => 'Pago'],
        ];
    }
}

if (!function_exists('dadosFinanceiro')) {
    function dadosFinanceiro(): array
    {
        return [
            ['descricao' => 'Venda #1042', 'categoria' => 'Receita', 'data' => '10/12/2026', 'valor' => 4280.00, 'status' => 'Recebido'],
            ['descricao' => 'Fornecedor Alfa', 'categoria' => 'Despesa', 'data' => '09/12/2026', 'valor' => -1250.00, 'status' => 'Pago'],
            ['descricao' => 'Venda #1041', 'categoria' => 'Receita', 'data' => '09/12/2026', 'valor' => 2950.00, 'status' => 'Recebido'],
            ['descricao' => 'Aluguel do escritório', 'categoria' => 'Despesa', 'data' => '05/12/2026', 'valor' => -3800.00, 'status' => 'Pago'],
            ['descricao' => 'Venda #1040', 'categoria' => 'Receita', 'data' => '05/12/2026', 'valor' => 1780.00, 'status' => 'Pendente'],
            ['descricao' => 'Energia elétrica', 'categoria' => 'Despesa', 'data' => '04/12/2026', 'valor' => -430.00, 'status' => 'Pendente'],
        ];
    }
}

if (!function_exists('dadosAtividade')) {
    function dadosAtividade(): array
    {
        return [
            ['titulo' => 'Novo usuário cadastrado', 'detalhe' => 'Ana Souza · Administrador', 'quando' => 'Hoje, 09:42'],
            ['titulo' => 'Venda #1042 aprovada', 'detalhe' => 'Studio Aurora · R$ 4.280,00', 'quando' => 'Hoje, 09:10'],
            ['titulo' => 'Cliente atualizado', 'detalhe' => 'Mercado Bom Preço · Curitiba/PR', 'quando' => 'Ontem, 16:35'],
            ['titulo' => 'Categoria criada', 'detalhe' => 'Importados · 8 itens', 'quando' => 'Ontem, 10:12'],
            ['titulo' => 'Pagamento recebido', 'detalhe' => 'Venda #1039 · R$ 6.100,00', 'quando' => '07/12/2026'],
        ];
    }
}
