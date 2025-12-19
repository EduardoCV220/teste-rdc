<?php

namespace App\Domain\ValueObjects;

class Json
{
    private string $value;

    public function __construct(array $value)
    {
        if (!is_array(json_decode(json_encode($value), true))) {
            throw new \InvalidArgumentException('JSON inválido.');
        }

        $this->value = json_encode($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
