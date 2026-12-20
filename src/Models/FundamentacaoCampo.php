<?php

declare(strict_types=1);

namespace Pairus\Models;

/**
 * Origem, regra aplicada e base legal de um campo ou grupo fiscal da predição.
 */
class FundamentacaoCampo
{
    public function __construct(
        public readonly string $campo,
        public readonly mixed $valor,
        public readonly string $origem,
        public readonly string $regra = '',
        public readonly string $fundamentacao = ''
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            campo: (string) ($data['campo'] ?? ''),
            valor: $data['valor'] ?? null,
            origem: (string) ($data['origem'] ?? ''),
            regra: (string) ($data['regra'] ?? ''),
            fundamentacao: (string) ($data['fundamentacao'] ?? '')
        );
    }
}
