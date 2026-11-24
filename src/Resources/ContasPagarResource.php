<?php

declare(strict_types=1);

namespace Pairus\Resources;

/**
 * Contas a pagar: duplicatas das notas recebidas e validação de boletos. Valores em centavos inteiros.
 */
class ContasPagarResource extends BaseResource
{
    /**
     * Lista as parcelas a pagar das NF-e e CT-e recebidos pela empresa.
     *
     * @param string $cnpj CNPJ da empresa pagadora
     * @param string $ambiente 'producao' ou 'homologacao'
     * @param string|null $vencimentoDe Vencimento a partir de (AAAA-MM-DD)
     * @param string|null $vencimentoAte Vencimento até (AAAA-MM-DD)
     * @param string|null $atualizadoDesde ISO 8601; sincronização incremental (não combina com os filtros de vencimento)
     * @param string|null $cursor 'proximo_cursor' da página anterior
     * @param int $limite Parcelas por página (1 a 500)
     * @return array Página com 'duplicatas' e 'proximo_cursor'
     */
    public function listarDuplicatas(
        string $cnpj,
        string $ambiente = 'producao',
        ?string $vencimentoDe = null,
        ?string $vencimentoAte = null,
        ?string $atualizadoDesde = null,
        ?string $cursor = null,
        int $limite = 100
    ): array {
        $params = ['cnpj' => $cnpj, 'ambiente' => $ambiente, 'limite' => $limite];
        $filtros = [
            'vencimento_de' => $vencimentoDe,
            'vencimento_ate' => $vencimentoAte,
            'atualizado_desde' => $atualizadoDesde,
            'cursor' => $cursor,
        ];
        foreach ($filtros as $nome => $valor) {
            if ($valor !== null && $valor !== '') {
                $params[$nome] = $valor;
            }
        }
        return $this->request('GET', '/v1/dfe/duplicatas', queryParams: $params);
    }

    /**
     * Lê e valida a linha digitável ou o código de barras de um boleto ou guia (nada é guardado).
     *
     * @param string $codigo Linha digitável (47 ou 48 dígitos) ou código de barras (44), com ou sem pontos
     * @return array Tipo, banco, valor em centavos, vencimento e 'valido' (com 'motivo' quando falso)
     */
    public function validarBoleto(string $codigo): array
    {
        return $this->request('POST', '/v1/boletos/validar', jsonData: ['codigo' => $codigo]);
    }
}
