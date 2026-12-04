<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/**
 * Tela 7: qualquer pessoa envia notícia (RN-30). O envio vira notícia enviada, que a administração transforma ou
 * descarta. Nome, unidade, cargo e e-mail obrigatórios (RN-37, chamado 65); sem login, valem a armadilha e o
 * limite (RN-23, RN-38). Seção, "Mais fotos" e botão são opcionais (RN-44, chamado 68).
 */
final class EnviarNoticia
{
    private const TAMANHO_DO_TITULO = 200;
    private const TAMANHO_CURTO = 150;
    private const AUTORIZACOES = ['sem-pessoas', 'autorizada'];
    private const TAMANHO_DO_BOTAO = 60;
    private const TAMANHO_DO_ENDERECO = 255;

    public function __construct(
        private readonly RepositorioDeNoticiasEnviadas $repositorio,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
    ) {
    }

    public function executar(
        NoticiaEnviada $noticia,
        FotosDoEnvio $fotos,
        ?Conta $conta,
        string $chave,
    ): ResultadoDoEnvio {
        // O robô recebe a mesma confirmação de quem enviou, para não aprender a desviar (RN-23).
        if ($noticia->caiuNaArmadilha) {
            return ResultadoDoEnvio::enviado(null);
        }
        $agora = $this->relogio->agora();
        if ($conta === null && !$this->limitador->permite($chave, $agora)) {
            return ResultadoDoEnvio::bloqueado();
        }
        $erros = $this->conferirTexto($noticia) + $this->conferirFotos($noticia, $fotos)
            + $this->conferirBotao($noticia) + $this->conferirQuem($noticia);
        if ($erros !== []) {
            return ResultadoDoEnvio::invalido($erros);
        }
        $id = $this->repositorio->registrar($noticia, $this->gravar($noticia, $fotos), $conta?->id, $agora);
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
        if ($noticia->secaoId !== null && !in_array($noticia->secaoId, $this->repositorio->secoesAceitas(), true)) {
            $erros['secao_id'] = 'Escolha uma seção da lista.';
        }

        return $erros;
    }

    /**
     * RN-31: com foto, a descrição e a autorização são obrigatórias; RN-38: só JPEG, PNG ou WebP, até 5 MB.
     * RN-44: até 10 em "Mais fotos", cada uma com a descrição; a autorização vale para todas.
     *
     * @return array<string, string>
     */
    private function conferirFotos(NoticiaEnviada $noticia, FotosDoEnvio $fotos): array
    {
        $erros = [];
        if ($fotos->principal->enviada()) {
            $erro = self::mensagemDaFoto($fotos->principal, 'A foto');
            if ($erro !== null) {
                $erros['foto'] = $erro;
            }
            if (!self::descricaoValida($noticia->fotoDescricao)) {
                $erros['foto_descricao'] = 'Descreva a foto, com até 150 caracteres.';
            }
        }
        $mais = $this->conferirMaisFotos($noticia, $fotos);
        if ($mais !== null) {
            $erros['mais_fotos'] = $mais;
        }
        if ($fotos->algumaEnviada() && !in_array($noticia->autorizacao, self::AUTORIZACOES, true)) {
            $erros['autorizacao'] = 'Diga se as fotos mostram pessoas e se elas autorizaram.';
        }

        return $erros;
    }

    private function conferirMaisFotos(NoticiaEnviada $noticia, FotosDoEnvio $fotos): ?string
    {
        $enviadas = $fotos->maisEnviadas();
        if (count($enviadas) > FotosDoEnvio::LIMITE_DE_MAIS_FOTOS) {
            return 'Envie até 10 fotos em "Mais fotos".';
        }
        foreach ($enviadas as $posicao => $foto) {
            $nome = 'A foto ' . ($posicao + 1) . ' de "Mais fotos"';
            $erro = self::mensagemDaFoto($foto, $nome);
            if ($erro !== null) {
                return $erro;
            }
            if (!self::descricaoValida($noticia->maisFotosDescricoes[$posicao] ?? '')) {
                return 'Descreva a foto ' . ($posicao + 1) . ' de "Mais fotos", com até 150 caracteres.';
            }
        }

        return null;
    }

    private static function mensagemDaFoto(FotoDoEnvio $foto, string $nome): ?string
    {
        return match ($foto->erro()) {
            null => null,
            FotoDoEnvio::GRANDE => $nome . ' passa de 5 MB. Envie uma menor.',
            FotoDoEnvio::FORMATO => $nome . ' precisa estar em JPEG, PNG ou WebP.',
            default => $nome . ' não chegou. Tente de novo.',
        };
    }

    private static function descricaoValida(string $descricao): bool
    {
        return $descricao !== '' && mb_strlen($descricao) <= self::TAMANHO_CURTO;
    }

    /**
     * RN-44: o botão é opcional; com um dos dois campos, os dois são obrigatórios e o endereço é http ou https.
     *
     * @return array<string, string>
     */
    private function conferirBotao(NoticiaEnviada $noticia): array
    {
        if ($noticia->botaoTexto === '' && $noticia->botaoEndereco === '') {
            return [];
        }
        $erros = [];
        if ($noticia->botaoTexto === '' || mb_strlen($noticia->botaoTexto) > self::TAMANHO_DO_BOTAO) {
            $erros['botao_texto'] = 'Escreva o texto do botão, com até 60 caracteres.';
        }
        $endereco = $noticia->botaoEndereco;
        if (
            mb_strlen($endereco) > self::TAMANHO_DO_ENDERECO
            || filter_var($endereco, FILTER_VALIDATE_URL) === false
            || preg_match('#^https?://#i', $endereco) !== 1
        ) {
            $erros['botao_endereco'] = 'Informe o endereço completo, começando por https://.';
        }

        return $erros;
    }

    /** @return array{principal: string, mais: list<array{foto: string, descricao: string}>} */
    private function gravar(NoticiaEnviada $noticia, FotosDoEnvio $fotos): array
    {
        $mais = [];
        foreach ($fotos->maisEnviadas() as $posicao => $foto) {
            $mais[] = ['foto' => $foto->gravar(), 'descricao' => $noticia->maisFotosDescricoes[$posicao] ?? ''];
        }

        return ['principal' => $fotos->principal->enviada() ? $fotos->principal->gravar() : '', 'mais' => $mais];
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
