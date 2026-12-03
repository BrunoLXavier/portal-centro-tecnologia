<?php

/**
 * Gera _build/pkg_<pacote>.zip para cada pasta de extensoes/ que tem um manifesto pkg_*.xml.
 * Cada subpasta do pacote é uma extensão, zipada à parte e incluída no zip do pacote; os .php da raiz
 * do pacote (o script de instalação) entram no zip do pacote como estão.
 * A versão de extensoes/<pacote>/VERSAO substitui a tag <version> de todos os manifestos.
 *
 * Uso: php ferramentas/empacotar.php
 */

declare(strict_types=1);

const RAIZ = __DIR__ . '/..';
const SAIDA = RAIZ . '/_build';

function versaoDoPacote(string $pastaPacote): string
{
    $versao = trim((string) @file_get_contents($pastaPacote . '/VERSAO'));
    if (preg_match('/^\d+\.\d+\.\d+$/', $versao) !== 1) {
        throw new RuntimeException("VERSAO ausente ou inválida em {$pastaPacote}");
    }

    return $versao;
}

function comVersao(string $conteudo, string $versao): string
{
    return (string) preg_replace('#<version>[^<]*</version>#', "<version>{$versao}</version>", $conteudo, 1);
}

/** Manifesto é o XML na raiz da extensão; só nele a versão é trocada. */
function adicionarArquivo(ZipArchive $zip, string $caminho, string $nome, string $versao): void
{
    $ehManifesto = !str_contains($nome, '/') && str_ends_with($nome, '.xml');
    if ($ehManifesto) {
        $zip->addFromString($nome, comVersao((string) file_get_contents($caminho), $versao));
        return;
    }
    $zip->addFile($caminho, $nome);
}

function zipar(string $pasta, string $destino, string $versao): void
{
    $zip = new ZipArchive();
    if ($zip->open($destino, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException("Não foi possível criar {$destino}");
    }
    $arquivos = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($arquivos as $arquivo) {
        $nome = str_replace('\\', '/', substr($arquivo->getPathname(), strlen($pasta) + 1));
        adicionarArquivo($zip, $arquivo->getPathname(), $nome, $versao);
    }
    $zip->close();
}

function empacotar(string $pastaPacote, string $manifesto): string
{
    $versao = versaoDoPacote($pastaPacote);
    $temporaria = sys_get_temp_dir() . '/empacotar-' . bin2hex(random_bytes(4));
    mkdir($temporaria);
    foreach (array_merge([$manifesto], glob($pastaPacote . '/*.php') ?: []) as $arquivoDoPacote) {
        copy($arquivoDoPacote, $temporaria . '/' . basename($arquivoDoPacote));
    }
    foreach (glob($pastaPacote . '/*', GLOB_ONLYDIR) ?: [] as $extensao) {
        zipar($extensao, $temporaria . '/' . basename($extensao) . '.zip', $versao);
    }
    $destino = SAIDA . '/' . basename($manifesto, '.xml') . '.zip';
    zipar($temporaria, $destino, $versao);
    array_map('unlink', glob($temporaria . '/*') ?: []);
    rmdir($temporaria);

    return $destino;
}

if (!is_dir(SAIDA)) {
    mkdir(SAIDA, 0777, true);
}
$gerados = 0;
foreach (glob(RAIZ . '/extensoes/*/pkg_*.xml') ?: [] as $manifesto) {
    echo 'Gerado: ' . basename(empacotar(dirname($manifesto), $manifesto)) . PHP_EOL;
    $gerados++;
}
echo $gerados === 0 ? "Nenhum pacote em extensoes/ (falta o manifesto pkg_*.xml).\n" : '';
