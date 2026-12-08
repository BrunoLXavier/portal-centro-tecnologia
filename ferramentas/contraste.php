<?php

/**
 * Contraste do tema do painel nos dois modos (RN-194): lê as variáveis --centro-* do user.css do atum_centro e
 * confere cada par de texto sobre fundo que as telas usam. Abaixo de 4,5:1, aponta o par e sai com erro.
 *
 * Uso: php ferramentas/contraste.php [caminho do user.css]
 */

declare(strict_types=1);

const CONTRASTE_MINIMO = 4.5;

/** Pares de texto sobre fundo: [texto, fundo, onde aparece]. Cor fixa entra como #rrggbb. */
const PARES = [
    ['texto', 'fundo', 'texto sobre o fundo da página'],
    ['texto', 'superficie', 'texto nos cartões e nas tabelas'],
    ['texto', 'faixa', 'texto nas faixas de dia e na barra do editor'],
    ['sec', 'superficie', 'ajuda e texto secundário nos cartões'],
    ['sec', 'fundo', 'subtítulo sobre o fundo da página'],
    ['sec', 'faixa', 'cabeçalho das faixas de dia'],
    ['azul', 'superficie', 'links e botões vazados'],
    ['azul', 'fundo', 'links sobre o fundo da página'],
    ['azul', 'azul-claro', 'marcador "solicitada" e item atual do índice'],
    ['#ffffff', 'botao', 'texto do botão principal'],
    ['#ffffff', 'botao-hover', 'texto do botão principal sob o mouse'],
    ['laranja-texto', 'laranja-claro', 'marcador "mudou" e conflito'],
    ['aviso-texto', 'laranja-claro', 'aviso'],
    ['ok', 'ok-fundo', 'marcador "aprovada" e mensagem de sucesso'],
    ['erro', 'erro-fundo', 'marcador "recusada" e mensagem de erro'],
    ['#1a0d00', 'laranja', 'contagem do menu e opção ativa'],
    ['lado-texto', 'noite', 'itens do menu lateral'],
    ['lado-texto', 'noite-2', 'item atual do menu lateral'],
    ['lado-grupo', 'noite', 'título dos grupos do menu lateral'],
];

/** @return array{claro: array<string, string>, escuro: array<string, string>} */
function variaveisDosModos(string $css): array
{
    $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
    $claro = [];
    $escuro = [];
    preg_match_all('~([^{}]+)\{([^{}]*)\}~', $css, $blocos, PREG_SET_ORDER);
    foreach ($blocos as [, $seletor, $corpo]) {
        $seletor = trim($seletor);
        if (!str_starts_with($seletor, ':root:root')) {
            continue;
        }
        preg_match_all('~--centro-([a-z0-9-]+)\s*:\s*([^;]+)~', $corpo, $declaracoes, PREG_SET_ORDER);
        foreach ($declaracoes as [, $nome, $valor]) {
            $escuroSo = str_contains($seletor, '[data-color-scheme="dark"]') && !str_contains($seletor, ':not(');
            if (!$escuroSo) {
                $claro[$nome] = trim($valor);
            }
            if ($escuroSo || !str_contains($seletor, ':not(')) {
                $escuro[$nome] = trim($valor);
            }
        }
    }

    return ['claro' => $claro, 'escuro' => $escuro];
}

/** @param array<string, string> $variaveis */
function cor(string $nome, array $variaveis, int $voltas = 0): string
{
    if (str_starts_with($nome, '#')) {
        return $nome;
    }
    $valor = $variaveis[$nome] ?? throw new RuntimeException("A variável --centro-{$nome} não existe.");
    if (preg_match('~^var\(--centro-([a-z0-9-]+)\)$~', $valor, $outra) === 1 && $voltas < 5) {
        return cor($outra[1], $variaveis, $voltas + 1);
    }
    if (preg_match('~^#([0-9a-f]{3}|[0-9a-f]{6})$~i', $valor) !== 1) {
        throw new RuntimeException("--centro-{$nome} não é uma cor #rgb ou #rrggbb: {$valor}");
    }

    return $valor;
}

function luminancia(string $hex): float
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $canais = array_map(static function (string $par): float {
        $c = hexdec($par) / 255;

        return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }, str_split($hex, 2));

    return 0.2126 * $canais[0] + 0.7152 * $canais[1] + 0.0722 * $canais[2];
}

function contraste(string $a, string $b): float
{
    $claro = max(luminancia($a), luminancia($b));
    $escuro = min(luminancia($a), luminancia($b));

    return ($claro + 0.05) / ($escuro + 0.05);
}

$arquivo = $argv[1] ?? __DIR__ . '/../extensoes/centro/atum_centro/media/css/user.css';
$modos = variaveisDosModos((string) file_get_contents($arquivo));
$falhas = 0;
foreach ($modos as $modo => $variaveis) {
    foreach (PARES as [$texto, $fundo, $onde]) {
        $razao = contraste(cor($texto, $variaveis), cor($fundo, $variaveis));
        $marca = $razao < CONTRASTE_MINIMO ? 'FALHA' : 'ok   ';
        $falhas += $razao < CONTRASTE_MINIMO ? 1 : 0;
        printf("%s %-6s %5.2f:1  %s sobre %s (%s)\n", $marca, $modo, $razao, $texto, $fundo, $onde);
    }
}
echo $falhas === 0 ? "Contraste: todos os pares passam de 4,5:1.\n" : "Contraste: {$falhas} par(es) abaixo de 4,5:1.\n";
exit($falhas === 0 ? 0 : 1);
