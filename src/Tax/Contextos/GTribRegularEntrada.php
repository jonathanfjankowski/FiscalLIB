<?php

declare(strict_types=1);

namespace FiscalLib\Tax\Contextos;

/**
 * Entrada da Tributação Regular do IBS/CBS (NT 2025.002): CST/cClassTrib e
 * alíquotas efetivas do cenário sem o benefício ou a suspensão. Os valores
 * são calculados pelo TaxEngine sobre a base própria do item.
 */
final class GTribRegularEntrada
{
    private function __construct(
        public readonly string $cstReg,
        public readonly string $cClassTribReg,
        public readonly ?string $aliquotaIbsEstadual,
        public readonly ?string $aliquotaIbsMunicipal,
        public readonly ?string $aliquotaCbs,
    ) {
    }

    public static function criar(
        string $cstReg,
        string $cClassTribReg,
        string|int|float|null $aliquotaIbsEstadual = null,
        string|int|float|null $aliquotaIbsMunicipal = null,
        string|int|float|null $aliquotaCbs = null,
    ): self {
        $norm = static fn (string|int|float|null $v): ?string => $v === null
            ? null
            : \FiscalLib\Common\Matematica::normalizar($v);

        return new self(
            $cstReg,
            $cClassTribReg,
            $norm($aliquotaIbsEstadual),
            $norm($aliquotaIbsMunicipal),
            $norm($aliquotaCbs),
        );
    }
}
