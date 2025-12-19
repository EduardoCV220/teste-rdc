<?php

namespace App\Domain\ValueObjects;

class Price
{
    private float $value;

    public function __construct(float $value)
    {
        if ($value <= 0.0) {
            throw new \InvalidArgumentException('Preço deve ser maior que zero.');
        }

        $this->value = $value;
    }

    public function getValue(): float
    {
        return $this->value;
    }
}
