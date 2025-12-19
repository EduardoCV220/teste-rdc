<?php

namespace App\Domain\ValueObjects;

class Status
{
    private string $value;

    private const DRAFT     = 'draft';
    private const PENDING   = 'pending';
    private const PAID      = 'paid';
    private const CANCELLED = 'cancelled';

    private const WORKFLOW = [
        self::DRAFT => [self::PENDING],
        self::PENDING => [self::PAID, self::CANCELLED],
        self::PAID => [],
        self::CANCELLED => [],
    ];

    public function __construct(string $value)
    {
        if (!in_array($value, ['draft', 'pending', 'paid', 'cancelled'])) {
            throw new \InvalidArgumentException('Status inválido.');
        }

        if (!array_key_exists($value, self::WORKFLOW)) {
            throw new \InvalidArgumentException("Pedido não pode avançar para esse Status.");
        }

        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next->value, self::WORKFLOW[$this->value], true);
    }
}
