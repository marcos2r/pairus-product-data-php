<?php

declare(strict_types=1);

namespace Pairus\Models;

/**
 * Uma tabela oficial em vigor no sistema na data da predição.
 */
class TabelaNormativa
{
    public function __construct(
        public readonly string $tabela,
        public readonly string $fonte = '',
        public readonly string $data = ''
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            tabela: (string) ($data['tabela'] ?? ''),
            fonte: (string) ($data['fonte'] ?? ''),
            data: (string) ($data['data'] ?? '')
        );
    }
}
