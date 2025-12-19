<?php

namespace App\Domain\ValueObjects;

use App\Domain\Entities\Items;

use function PHPUnit\Framework\assertInstanceOf;

class ItemsArr
{
    private array $value;

    public function __construct(array $value)
    {

        if ($value === []) {
            throw new \InvalidArgumentException('Array de items não pode ser vazio.');
        }

        foreach ($value as $item) {
            if (!assertInstanceOf(Items::class, $item)) {
                throw new \InvalidArgumentException('Array mal formatado.');
            }
        }
    }


    public function getValue(): array
    {
        return $this->value;
    }
}
