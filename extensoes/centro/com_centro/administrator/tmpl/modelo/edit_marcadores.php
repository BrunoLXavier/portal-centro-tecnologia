<?php

/** RN-153: um marcador por linha, na ordem do Word; o que falta configurar vem em destaque. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Modelos\TipoDeMarcador;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Modelo\HtmlView $this */

$escolhido = static fn (string $opcao, string $atual): string => $opcao === $atual ? ' selected' : '';
$enviados = is_array($this->enviado['marcadores'] ?? null) ? $this->enviado['marcadores'] : [];
?>
<div class="table-responsive">
    <table class="table align-middle" id="marcadoresList">
        <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_MODELO_MARCADORES_ACHADOS'); ?></caption>
        <thead>
            <tr>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_MARCADOR'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_MARCADOR_NOME'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_MARCADOR_AJUDA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_MARCADOR_TIPO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_MARCADOR_OBRIGATORIO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_MARCADOR_SENSIVEL'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_MARCADOR_ORIGEM'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->modelo->marcadores ?? [] as $marcador) : ?>
                <?php
                $chave = $marcador->chave;
                $nome = 'jform[marcadores][' . $chave . ']';
                $rotulo = static fn (string $coluna): string
                    => Text::_('COM_CENTRO_MODELO_MARCADOR_' . $coluna) . ' {{' . $chave . '}}';
                $volta = is_array($enviados[$chave] ?? null) ? $enviados[$chave] : [];
                $valor = static fn (string $campo, string $padrao): string => (string) ($volta[$campo] ?? $padrao);
                $tipo = $valor('tipo', $marcador->tipo->value);
                $origem = $valor('origem', (string) $marcador->origem);
                $marcado = static fn (string $campo, bool $padrao): string
                    => ($volta === [] ? $padrao : ($volta[$campo] ?? '') === '1') ? ' checked' : '';
                ?>
                <tr class="<?php echo $marcador->configurado() ? '' : 'table-warning'; ?>">
                    <th scope="row"><code>{{<?php echo $this->escape($chave); ?>}}</code>
                        <?php if (!$marcador->configurado()) : ?>
                            <span class="badge bg-warning text-dark">
                                <?php echo Text::_('COM_CENTRO_MODELO_A_CONFIGURAR'); ?></span>
                        <?php endif; ?>
                    </th>
                    <td><input type="text" class="form-control" maxlength="150" name="<?php echo $nome; ?>[nome]"
                        value="<?php echo $this->escape($valor('nome', $marcador->nome)); ?>"
                        aria-label="<?php echo $rotulo('NOME'); ?>"></td>
                    <td><input type="text" class="form-control" maxlength="500" name="<?php echo $nome; ?>[ajuda]"
                        value="<?php echo $this->escape($valor('ajuda', $marcador->ajuda)); ?>"
                        aria-label="<?php echo $rotulo('AJUDA'); ?>"></td>
                    <td><select class="form-select" name="<?php echo $nome; ?>[tipo]"
                        aria-label="<?php echo $rotulo('TIPO'); ?>">
                        <?php foreach (TipoDeMarcador::cases() as $caso) : ?>
                            <option value="<?php echo $caso->value; ?>"<?php echo $escolhido($caso->value, $tipo); ?>>
                                <?php echo Text::_('COM_CENTRO_MODELO_TIPO_' . strtoupper($caso->value)); ?></option>
                        <?php endforeach; ?>
                    </select></td>
                    <td class="text-center"><input type="checkbox" class="form-check-input" value="1"
                        name="<?php echo $nome; ?>[obrigatorio]"
                        <?php echo $marcado('obrigatorio', $marcador->obrigatorio); ?>
                        aria-label="<?php echo $rotulo('OBRIGATORIO'); ?>"></td>
                    <td class="text-center"><input type="checkbox" class="form-check-input" value="1"
                        name="<?php echo $nome; ?>[sensivel]"
                        <?php echo $marcado('sensivel', $marcador->sensivel); ?>
                        aria-label="<?php echo $rotulo('SENSIVEL'); ?>"></td>
                    <td><select class="form-select" name="<?php echo $nome; ?>[origem]"
                        aria-label="<?php echo $rotulo('ORIGEM'); ?>">
                        <option value=""><?php echo Text::_('COM_CENTRO_MODELO_ORIGEM_NENHUMA'); ?></option>
                        <?php foreach ($this->origens as $valorDaOrigem => $nomeDaOrigem) : ?>
                            <option value="<?php echo $this->escape($valorDaOrigem); ?>"
                                <?php echo $escolhido($valorDaOrigem, $origem); ?>>
                                <?php echo $this->escape($nomeDaOrigem); ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
