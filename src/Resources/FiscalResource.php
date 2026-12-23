<?php

declare(strict_types=1);

namespace Pairus\Resources;

use Pairus\Models\TaxPredictionResponse;

/**
 * Namespace de recursos para o motor de predição fiscal e Reforma Tributária.
 */
class FiscalResource extends BaseResource
{
    /**
     * Executa a predição fiscal completa (IBS, CBS, Imposto Seletivo, ICMS, IPI, PIS, COFINS e regras anti-rejeição).
     *
     * @param string $regimeTributario 'simples_nacional', 'mei' (ou '4'), 'lucro_presumido' ou 'lucro_real'
     * @param string $ufOrigem Sigla da UF emissora da mercadoria (2 letras)
     * @param string|null $ufDestino Sigla da UF destinatária (2 letras). Se nulo, assume a UF de origem.
     * @param string $finalidade 'revenda' (comprado para revender), 'industrializacao' (fabricado pelo vendedor) ou 'consumo_final' (o comprador usa e não revende)
     * @param bool $destinatarioContribuinte Se o comprador é contribuinte do ICMS (false na venda a pessoa física)
     * @param string|null $xProd Descrição do produto (modo individual)
     * @param string|null $gtin Código de barras (modo individual)
     * @param string|null $ncm Código NCM (modo individual)
     * @param string|null $cest Código CEST (modo individual)
     * @param array|null $itens Lista de itens para cálculo em lote da Nota Fiscal; cada item aceita `id`, devolvido no resultado, e `finalidade`, que substitui a do topo
     * @param float|null $aliquotaCreditoIcmsSn Alíquota de crédito de ICMS do Simples Nacional (pCredSN)
     * @param bool|null $destinatarioSuframa Se o destinatário tem inscrição SUFRAMA ativa (ZFM/ALC)
     * @param string|null $inscricaoSuframa Inscrição SUFRAMA do adquirente
     * @param string|null $tipoRegimeIbscbs tpRegimeIBSCBS (NT 2026.005): '1' Simples no regime regular; '2'/'3'/'4' CRT 3 com opção pendente
     * @param array|null $veiculo Características do veículo para o Imposto Seletivo: `propulsao`, `potencia_cv` ou `potencia_kw`, `eficiencia_energetica`, `desempenho_estrutural` e `reciclabilidade`. No lote, informe em cada item
     * @return TaxPredictionResponse Estrutura tributária completa e validada
     */
    public function predict(
        string $regimeTributario,
        string $ufOrigem,
        ?string $ufDestino = null,
        string $finalidade = 'revenda',
        bool $destinatarioContribuinte = true,
        ?string $xProd = null,
        ?string $gtin = null,
        ?string $ncm = null,
        ?string $cest = null,
        ?array $itens = null,
        ?float $aliquotaCreditoIcmsSn = null,
        ?bool $destinatarioSuframa = null,
        ?string $inscricaoSuframa = null,
        ?string $tipoRegimeIbscbs = null,
        ?array $veiculo = null
    ): TaxPredictionResponse {
        $payload = [
            'regime_tributario' => $regimeTributario,
            'uf_origem' => strtoupper(trim($ufOrigem)),
            'uf_destino' => strtoupper(trim($ufDestino ?? $ufOrigem)),
            'finalidade' => $finalidade,
            'destinatario_contribuinte' => $destinatarioContribuinte,
        ];

        if ($xProd !== null) {
            $payload['xProd'] = $xProd;
        }
        if ($gtin !== null) {
            $payload['gtin'] = preg_replace('/\D/', '', $gtin);
        }
        if ($ncm !== null) {
            $payload['ncm'] = preg_replace('/\D/', '', $ncm);
        }
        if ($cest !== null) {
            $payload['cest'] = preg_replace('/\D/', '', $cest);
        }
        if ($itens !== null) {
            $payload['itens'] = $itens;
        }
        if ($aliquotaCreditoIcmsSn !== null) {
            $payload['aliquota_credito_icms_sn'] = $aliquotaCreditoIcmsSn;
        }
        if ($destinatarioSuframa !== null) {
            $payload['destinatario_suframa'] = $destinatarioSuframa;
        }
        if ($inscricaoSuframa !== null) {
            $payload['inscricao_suframa'] = $inscricaoSuframa;
        }
        if ($tipoRegimeIbscbs !== null && trim($tipoRegimeIbscbs) !== '') {
            $payload['tipo_regime_ibscbs'] = trim($tipoRegimeIbscbs);
        }
        if ($veiculo !== null) {
            $payload['veiculo'] = $veiculo;
        }

        $data = $this->request('POST', '/v2/fiscal/predict', jsonData: $payload);

        return TaxPredictionResponse::fromArray($data);
    }

    /**
     * Audita cadastros de produtos em lote (/v2/fiscal/sanitize): vigência do NCM, CEST e alíquotas.
     *
     * Cada item precisa de `ncm`; `cest`, `xProd`, `gtin` e `id` são opcionais. Os nomes `NCM`,
     * `CEST` e `descricao` também são aceitos.
     *
     * @param array $itens Lista de itens (arrays associativos)
     * @param string|null $ufOrigem UF de referência das alíquotas e da regra de ST
     * @return array `status`, `total_itens`, `consumo_creditos` e `itens` (cada um com `NCM_informado`, `CEST_informado` e `auditoria_fiscal`)
     */
    public function sanitize(array $itens, ?string $ufOrigem = null): array
    {
        $apenasDigitos = static fn($valor): ?string => $valor !== null && $valor !== ''
            ? preg_replace('/\D/', '', (string) $valor)
            : null;

        $payload = array_map(static function (array $item) use ($apenasDigitos): array {
            return array_filter([
                'ncm' => $apenasDigitos($item['ncm'] ?? $item['NCM'] ?? null),
                'cest' => $apenasDigitos($item['cest'] ?? $item['CEST'] ?? null),
                'xProd' => $item['xProd'] ?? $item['descricao'] ?? null,
                'gtin' => $apenasDigitos($item['gtin'] ?? null),
                'id' => isset($item['id']) ? (string) $item['id'] : null,
            ], fn($v) => $v !== null);
        }, $itens);

        $corpo = ['itens' => array_values($payload)];
        if ($ufOrigem !== null) {
            $corpo['uf_origem'] = strtoupper(trim($ufOrigem));
        }

        return $this->request('POST', '/v2/fiscal/sanitize', jsonData: $corpo);
    }
}
