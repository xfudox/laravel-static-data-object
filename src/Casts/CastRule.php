<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Casts;

final readonly class CastRule
{
    public function __construct(
        public CastType $type,
        public ?string $class,
        public bool $nullable,
    ) {}

    /**
     * Name of the expected type, used in error messages.
     */
    public function target(): string
    {
        return $this->class ?? $this->type->value;
    }
}
