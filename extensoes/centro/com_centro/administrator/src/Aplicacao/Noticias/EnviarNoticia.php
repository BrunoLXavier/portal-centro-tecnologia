<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjusteDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\EnviarNoticia as Catalogo;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RespostasOutro;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;

/**
 * Tela 7: qualquer pessoa envia notícia (RN-30). O envio vira notícia enviada, que a administração transforma ou
 * descarta. O bloco Solicitante (RN-37, RN-55, RN-56); sem login, valem a armadilha e o
 * limite (RN-23, RN-38). Seção, "Mais fotos" e botão são opcionais (RN-44, chamado 68). Segue a configuração do
 * formulário (RN-114, RN-120): o campo desligado não grava, nem forjado, e as fotos seguem os limites dela.
 */
final class EnviarNoticia
{
    private const TAMANHO_DO_TITULO = 200;
    private const TAMANHO_CURTO = 150;
    private const AUTORIZACOES = ['sem-pessoas', 'autorizada'];
    private const TAMANHO_DO_BOTAO = 60;
    private const TAMANHO_DO_ENDERECO = 255;
    private const MEGABYTE = 1024 * 1024;

    public function __construct(
        private readonly RepositorioDeNoticiasEnviadas $repositorio,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        private readonly ?ConsultarConfiguracao $configuracao = null,
        private readonly ?RespostasOutro $outros = null,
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
        $ajuste = AjusteDoEnvio::de($this->configuracao, Catalogo::CHAVE);
        $noticia = new NoticiaEnviada($ajuste->semDesligados($noticia->campos));
        $fotos = $ajuste->aparece('fotos') ? $fotos : new FotosDoEnvio();
        $erros = $this->conferirTexto($noticia) + $this->conferirFotos($noticia, $fotos, $ajuste)
            + $this->conferirBotao($noticia) + $this->conferirQuem($noticia)
            + (new ConferenciaDoSobre($this->repositorio))->erros($noticia, $conta);
        $tamanhos = array_values(array_map(static fn (FotoDoEnvio $foto): int => $foto->bytes(), $fotos->enviadas()));
        $erros = $ajuste->erros($erros, $noticia->campos, ['fotos' => $tamanhos]);
        if ($erros !== []) {
            return ResultadoDoEnvio::invalido($erros);
        }
        $id = $this->repositorio->registrar($noticia, $this->gravar($noticia, $fotos), $conta?->id, $agora);
        // RN-179: o texto de cada "Outro" fica com a notícia enviada e vira sugestão.
        $this->outros?->guardar(new OrigemDaSugestao(Catalogo::CHAVE, $id), [
            ...$noticia->solicitante->outros->respostas(),
            ...($noticia->atividade?->outros->respostas() ?? []),
        ], $agora);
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
     * PNG ou WebP, até 5 MB; a configuração pode baixar os dois (RN-118). O primeiro problema vai para as fotos.
     *
     * @return array<string, string>
     */
    private function conferirFotos(NoticiaEnviada $noticia, FotosDoEnvio $fotos, AjusteDoEnvio $ajuste): array
    {
        $enviadas = $fotos->enviadas();
        $limites = $ajuste->limites('fotos');
        $maximo = $limites->arquivos ?? FotosDoEnvio::LIMITE;
        if (count($enviadas) > $maximo) {
            return ['fotos' => "Envie até {$maximo} fotos."];
        }
        $megabytes = $limites?->megabytes;
        foreach ($enviadas as $posicao => $foto) {
            $numero = $posicao + 1;
            $erro = self::mensagemDaFoto($foto, 'A foto ' . $numero, $megabytes)
                ?? self::erroDaLinha($noticia, $posicao);
            if ($erro !== null) {
                return ['fotos' => $erro];
            }
        }

        return [];
    }

    /** A descrição e a autorização da foto na mesma posição. */
    private static function erroDaLinha(NoticiaEnviada $noticia, int $posicao): ?string
    {
        $numero = $posicao + 1;
        if (!self::descricaoValida($noticia->fotosDescricoes[$posicao] ?? '')) {
            return 'Descreva a foto ' . $numero . ', com até 150 caracteres.';
        }

        return in_array($noticia->fotosAutorizacoes[$posicao] ?? '', self::AUTORIZACOES, true) ? null
            : 'Diga se a foto ' . $numero . ' mostra pessoas e se elas autorizaram.';
    }

    private static function mensagemDaFoto(FotoDoEnvio $foto, string $nome, ?int $megabytes): ?string
    {
        if ($megabytes !== null && $foto->bytes() > $megabytes * self::MEGABYTE) {
            return "{$nome} passa de {$megabytes} MB. Envie uma menor.";
        }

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
        $quem = $noticia->solicitante;
        $erros = $quem->erros();
        if ($quem->unidadeId !== null && !in_array($quem->unidadeId, $this->repositorio->unidadesAceitas(), true)) {
            $erros['unidade_id'] = 'Escolha a unidade na lista.';
        }
        if ($quem->cargoId !== null && !in_array($quem->cargoId, $this->repositorio->cargosAceitos(), true)) {
            $erros['cargo_id'] = 'Escolha o cargo na lista.';
        }

        return $erros;
    }
}
