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
            + $this->conferirBotao($noticia) + $this->conferirQuem($noticia)
            + (new ConferenciaDoSobre($this->repositorio))->erros($noticia, $conta);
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
        // Sem categoria, a administração escolhe (achado 84).
        $categoria = $noticia->categoriaId;
        if ($categoria !== null && !in_array($categoria, $this->repositorio->categoriasAceitas(), true)) {
            $erros['categoria_id'] = 'Escolha uma categoria da lista.';
        }

        return $erros;
    }

    /**
     * RN-31, RN-44, achado 86: até 10 fotos, cada uma com a descrição e a própria autorização; RN-38: só JPEG,
     * PNG ou WebP, até 5 MB. O primeiro problema encontrado vai para o campo das fotos.
     *
     * @return array<string, string>
     */
    private function conferirFotos(NoticiaEnviada $noticia, FotosDoEnvio $fotos): array
    {
        $enviadas = $fotos->enviadas();
        if (count($enviadas) > FotosDoEnvio::LIMITE) {
            return ['fotos' => 'Envie até 10 fotos.'];
        }
        foreach ($enviadas as $posicao => $foto) {
            $numero = $posicao + 1;
            $erro = self::mensagemDaFoto($foto, 'A foto ' . $numero)
                ?? (self::descricaoValida($noticia->fotosDescricoes[$posicao] ?? '') ? null
                    : 'Descreva a foto ' . $numero . ', com até 150 caracteres.')
                ?? (in_array($noticia->fotosAutorizacoes[$posicao] ?? '', self::AUTORIZACOES, true) ? null
                    : 'Diga se a foto ' . $numero . ' mostra pessoas e se elas autorizaram.');
            if ($erro !== null) {
                return ['fotos' => $erro];
            }
        }

        return [];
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

    /** @return list<array{foto: string, descricao: string, autorizacao: string}> a primeira é a capa */
    private function gravar(NoticiaEnviada $noticia, FotosDoEnvio $fotos): array
    {
        $gravadas = [];
        foreach ($fotos->enviadas() as $posicao => $foto) {
            $gravadas[] = [
                'foto' => $foto->gravar(),
                'descricao' => $noticia->fotosDescricoes[$posicao] ?? '',
                'autorizacao' => $noticia->fotosAutorizacoes[$posicao] ?? '',
            ];
        }

        return $gravadas;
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
