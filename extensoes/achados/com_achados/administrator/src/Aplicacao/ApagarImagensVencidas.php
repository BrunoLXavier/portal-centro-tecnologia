<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Aplicacao;

use Blx\Component\Achados\Administrator\Aplicacao\Portas\ArmazemDeImagens;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\Parametros;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\RepositorioDeAchados;
use Blx\Component\Achados\Administrator\Dominio\PoliticaDeRetencao;
use DateTimeImmutable;

/** RN-ACH-11: rotina diária que apaga as capturas vencidas; o registro do chamado continua. */
final class ApagarImagensVencidas
{
    public function __construct(
        private readonly RepositorioDeAchados $repositorio,
        private readonly ArmazemDeImagens $armazem,
        private readonly Parametros $parametros
    ) {
    }

    public function executar(DateTimeImmutable $agora): int
    {
        $apagadas = 0;
        $dias = $this->parametros->diasDeRetencao();
        foreach ($this->repositorio->encerradosComImagem() as $chamado) {
            if (PoliticaDeRetencao::imagemVencida($chamado['encerradoEm'], $agora, $dias)) {
                $this->armazem->apagar($chamado['imagem']);
                $this->repositorio->retirarImagem($chamado['id']);
                $apagadas++;
            }
        }

        return $apagadas;
    }
}
