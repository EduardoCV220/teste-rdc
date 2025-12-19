<?php

namespace App\Domain\ValueObjects;

class Decimal
{
    private float $value;

    public function __construct(float $value)
    {
        if (!is_float($value)) {
            throw new \InvalidArgumentException('Decimal Invalido.');
        }

        $this->value = $value;
    }

    public function getValue(): float
    {
        return $this->value;
    }
}
