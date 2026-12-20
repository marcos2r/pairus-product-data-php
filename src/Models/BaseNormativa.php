<?php

declare(strict_types=1);

namespace Pairus\Models;

/**
 * Regras e tabelas oficiais que fundamentavam a classificação na data da predição (trilha de boa-fé).
 */
class BaseNormativa
{
    /**
     * @param TabelaNormativa[] $tabelas
     */
    public function __construct(
        public readonly string $versaoSistema = '',
        public readonly array $tabelas = []
    ) {}

    public static function fromArray(?array $data): ?self
    {
        if ($data === null) {
            return null;
        }

        $tabelas = [];
        if (is_array($data['tabelas'] ?? null)) {
            foreach ($data['tabelas'] as $item) {
                if (is_array($item)) {
                    $tabelas[] = TabelaNormativa::fromArray($item);
                }
            }
        }

        return new self(
            versaoSistema: (string) ($data['versao_sistema'] ?? ''),
            tabelas: $tabelas
        );
    }
}
