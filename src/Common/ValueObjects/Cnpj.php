<?php

declare(strict_types=1);

namespace FiscalLib\Common\ValueObjects;

use FiscalLib\Exceptions\InvalidValueException;

/**
 * CNPJ com validação de dígito verificador.
 * Aceita o formato numérico clássico (14 dígitos) e o formato alfanumérico
 * (IN RFB 2229/2024 / NT 009/2026: 12 posições [0-9A-Z] + 2 DVs [0-9],
 * cálculo módulo 11 usando valor ASCII - 48).
 */
final class Cnpj implements \Stringable
{
    private function __construct(
        private readonly string $valor,
        private readonly bool $alfanumerico,
    ) {
    }

    public static function criar(string $valor): self
    {
        $limpo = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $valor) ?? '');

        if ($limpo === '') {
            throw InvalidValueException::campo('cnpj', $valor, 'vazio.');
        }

        $ehNumerico = ctype_digit($limpo);
        if (!preg_match('/^[0-9A-Z]{12}\d{2}$/', $limpo)) {
            throw InvalidValueException::campo(
                'cnpj',
                $valor,
                $ehNumerico
                    ? 'CNPJ numérico deve ter 14 dígitos.'
                    : 'CNPJ alfanumérico deve ter 12 posições [0-9A-Z] seguidas de 2 dígitos verificadores [0-9].',
            );
        }

        if (!self::dvValido($limpo)) {
            throw InvalidValueException::campo('cnpj', $valor, 'dígito verificador inválido.');
        }

        return new self($limpo, !$ehNumerico);
    }

    /** Valida sem lançar. */
    public static function valido(string $valor): bool
    {
        try {
            self::criar($valor);

            return true;
        } catch (InvalidValueException) {
            return false;
        }
    }

    private static function dvValido(string $cnpj): bool
    {
        if (preg_match('/^(.)\1{13}$/', $cnpj)) {
            return false;
        }

        $calcular = function (string $base): int {
            // Pesos: 12 posições → 5..2; 13 posições → 6..2 (reiniciando em 9)
            $peso = strlen($base) === 13 ? 6 : 5;
            $soma = 0;
            foreach (str_split($base) as $caractere) {
                $soma += (ord($caractere) - 48) * $peso;
                $peso = $peso === 2 ? 9 : $peso - 1;
            }
            $resto = $soma % 11;

            return $resto < 2 ? 0 : 11 - $resto;
        };

        return $calcular(substr($cnpj, 0, 12)) === (int) $cnpj[12]
            && $calcular(substr($cnpj, 0, 13)) === (int) $cnpj[13];
    }

    public function isAlfanumerico(): bool
    {
        return $this->alfanumerico;
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
