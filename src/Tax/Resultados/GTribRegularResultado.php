<?php

declare(strict_types=1);

namespace FiscalLib\Tax\Resultados;

/**
 * Grupo de Tributação Regular do IBS/CBS (NT 2025.002): como seria a
 * tributação se a condição resolutória/suspensiva não se aplicasse.
 * Serializa com os nomes do XML da NF-e.
 */
final class GTribRegularResultado
{
    use Serializavel;

    public function __construct(
        public readonly string $cstReg,
        public readonly string $cClassTribReg,
        public readonly ?string $pAliqEfetRegIBSUF = null,
        public readonly ?string $vTribRegIBSUF = null,
        public readonly ?string $pAliqEfetRegIBSMun = null,
        public readonly ?string $vTribRegIBSMun = null,
        public readonly ?string $pAliqEfetRegCBS = null,
        public readonly ?string $vTribRegCBS = null,
    ) {
    }
}
