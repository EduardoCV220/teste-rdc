<?php

namespace App\Domain\ValueObjects;

class Name
{
    private string $value;

    public function __construct(string $value)
    {
        if ($value === '') {
            throw new \InvalidArgumentException('Nome não pode ser vazio.');
        }

        if (strlen($value) > 255) {
            throw new \InvalidArgumentException('Nome não pode exceder 255 caracteres.');
        }

        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
