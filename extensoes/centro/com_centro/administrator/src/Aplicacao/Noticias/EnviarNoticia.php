<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/**
 * Tela 7: qualquer pessoa envia notícia (RN-30). O envio vira notícia enviada, que a administração transforma ou
 * descarta. Nome, unidade, cargo e e-mail obrigatórios (RN-37, chamado 65); sem login, valem a armadilha e o
 * limite (RN-23, RN-38).
 */
final class EnviarNoticia
{
    private const TAMANHO_DO_TITULO = 200;
    private const TAMANHO_CURTO = 150;
    private const AUTORIZACOES = ['sem-pessoas', 'autorizada'];

    public function __construct(
        private readonly RepositorioDeNoticiasEnviadas $repositorio,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
    ) {
    }

    public function executar(NoticiaEnviada $noticia, FotoDoEnvio $foto, ?Conta $conta, string $chave): ResultadoDoEnvio
    {
        // O robô recebe a mesma confirmação de quem enviou, para não aprender a desviar (RN-23).
        if ($noticia->caiuNaArmadilha) {
            return ResultadoDoEnvio::enviado(null);
        }
        $agora = $this->relogio->agora();
        if ($conta === null && !$this->limitador->permite($chave, $agora)) {
            return ResultadoDoEnvio::bloqueado();
        }
        $erros = $this->conferirTexto($noticia) + $this->conferirFoto($noticia, $foto) + $this->conferirQuem($noticia);
        if ($erros !== []) {
            return ResultadoDoEnvio::invalido($erros);
        }
        $caminho = $foto->enviada() ? $foto->gravar() : '';
        $id = $this->repositorio->registrar($noticia, $caminho, $conta?->id, $agora);
        if ($conta === null) {
            $this->limitador->registrar($chave, $agora);
        }

        return ResultadoDoEnvio::enviado($id);
    }

    /** @return array<string, string> */
    private function conferirTexto(NoticiaEnviada $noticia): array
    {
        $erros = [];
        if ($noticia->titulo === '' || mb_strlen($noticia->titulo) > self::TAMANHO_DO_TITULO) {
            $erros['titulo'] = 'Escreva o título, com até 200 caracteres.';
        }
        if ($noticia->texto === '') {
            $erros['texto'] = 'Escreva o texto da notícia.';
        }
        if (!in_array($noticia->categoriaId, $this->repositorio->categoriasAceitas(), true)) {
            $erros['categoria_id'] = 'Escolha uma categoria da lista.';
        }
        if ($noticia->edicaoId !== null && !in_array($noticia->edicaoId, $this->repositorio->edicoesAbertas(), true)) {
            $erros['edicao_id'] = 'Escolha uma edição aberta da lista.';
        }

        return $erros;
    }

    /**
     * RN-31: com foto, a descrição e a autorização são obrigatórias; RN-38: só JPEG, PNG ou WebP, até 5 MB.
     *
     * @return array<string, string>
     */
    private function conferirFoto(NoticiaEnviada $noticia, FotoDoEnvio $foto): array
    {
        if (!$foto->enviada()) {
            return [];
        }
        $erros = [];
        $erro = $foto->erro();
        if ($erro !== null) {
            $erros['foto'] = match ($erro) {
                FotoDoEnvio::GRANDE => 'A foto passa de 5 MB. Envie uma menor.',
                FotoDoEnvio::FORMATO => 'Envie a foto em JPEG, PNG ou WebP.',
                default => 'A foto não chegou. Tente de novo.',
            };
        }
        if ($noticia->fotoDescricao === '' || mb_strlen($noticia->fotoDescricao) > self::TAMANHO_CURTO) {
            $erros['foto_descricao'] = 'Descreva a foto, com até 150 caracteres.';
        }
        if (!in_array($noticia->autorizacao, self::AUTORIZACOES, true)) {
            $erros['autorizacao'] = 'Diga se a foto mostra pessoas e se elas autorizaram.';
        }

        return $erros;
    }

    /** @return array<string, string> */
    private function conferirQuem(NoticiaEnviada $noticia): array
    {
        $erros = [];
        if ($noticia->nome === '' || mb_strlen($noticia->nome) > self::TAMANHO_CURTO) {
            $erros['nome'] = 'Escreva seu nome, com até 150 caracteres.';
        }
        if (
            mb_strlen($noticia->email) > self::TAMANHO_CURTO
            || filter_var($noticia->email, FILTER_VALIDATE_EMAIL) === false
        ) {
            $erros['email'] = 'Informe um e-mail válido, como nome@exemplo.invalid.';
        }
        if (!in_array($noticia->unidadeId, $this->repositorio->unidadesAceitas(), true)) {
            $erros['unidade_id'] = 'Escolha a unidade na lista.';
        }
        if (!in_array($noticia->cargoId, $this->repositorio->cargosAceitos(), true)) {
            $erros['cargo_id'] = 'Escolha o cargo na lista.';
        }

        return $erros;
    }
}
