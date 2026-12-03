<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Aplicacao;

use Blx\Component\Achados\Administrator\Aplicacao\Portas\ArmazemDeImagens;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\Auditoria;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\Parametros;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\RepositorioDeAchados;
use Blx\Component\Achados\Administrator\Dominio\Achado;
use Blx\Component\Achados\Administrator\Dominio\DadosDoRegistro;
use Blx\Component\Achados\Administrator\Dominio\FormatoDaCaptura;
use Blx\Component\Achados\Administrator\Dominio\LimiteDiario;
use Blx\Component\Achados\Administrator\Dominio\RegistroInvalido;

/** Registra o achado e guarda a captura já marcada, a única imagem que sai do navegador (RN-ACH-05). */
final class RegistrarAchado
{
    public function __construct(
        private readonly RepositorioDeAchados $repositorio,
        private readonly ArmazemDeImagens $armazem,
        private readonly Parametros $parametros,
        private readonly Auditoria $auditoria
    ) {
    }

    public function executar(DadosDoRegistro $dados, ?string $captura, bool $ehAdministracao): int
    {
        if (!$this->parametros->ligado()) {
            throw new RegistroInvalido('desligado');
        }
        $inicioDoDia = $dados->quando->setTime(0, 0);
        $jaHoje = $this->repositorio->quantosDesde($dados->autorId, $inicioDoDia);
        if (!LimiteDiario::permite($jaHoje, $this->parametros->limiteDiario(), $ehAdministracao)) {
            throw new RegistroInvalido('limite_diario');
        }
        $extensao = $captura === null
            ? null : FormatoDaCaptura::conferir($captura, $this->parametros->tamanhoMaximoDaCaptura());
        $achado = Achado::registrar($dados, $this->parametros->limiteDeMarcacoes());
        $id = $this->repositorio->registrar($achado, $dados);
        if ($captura !== null && $extensao !== null) {
            $this->repositorio->anexarImagem($id, $this->armazem->gravar($id, $captura, $extensao));
        }
        $this->auditoria->registrar('registrado', $id, $dados->autorId);

        return $id;
    }
}
