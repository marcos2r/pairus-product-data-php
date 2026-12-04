<?php

declare(strict_types=1);

namespace Pairus\Resources;

/**
 * PAIRUS Arquivo Fiscal: busca unificada (entrada e saída), XML avulso e exportação .ZIP em massa.
 */
class ArquivoResource extends BaseResource
{
    /**
     * Pesquisa documentos fiscais guardados no cofre do CNPJ.
     *
     * @param string $cnpj CNPJ da empresa dona dos documentos
     * @param string $ambiente 'producao' ou 'homologacao'
     * @param array<string, mixed> $filtros Filtros opcionais (data_inicio, data_fim, direcao, tipo, emitente, situacao, valor_min, valor_max, chave_acesso, pagina, limite)
     * @return array Resultado paginado com contadores e metadados de guarda
     */
    public function buscar(string $cnpj, string $ambiente = 'producao', array $filtros = []): array
    {
        $params = array_merge(['cnpj' => $cnpj, 'ambiente' => $ambiente], $filtros);
        $query = array_filter($params, static fn ($v): bool => $v !== null && $v !== '');
        return $this->request('GET', '/v1/arquivo/documentos', queryParams: $query);
    }

    /**
     * Baixa o XML guardado no cofre pela chave de acesso.
     */
    public function baixarXml(
        string $chaveAcesso,
        string $cnpj,
        string $ambiente = 'producao',
        ?string $tipo = null,
        ?string $direcao = null
    ): string {
        $params = array_filter(
            ['cnpj' => $cnpj, 'ambiente' => $ambiente, 'tipo' => $tipo, 'direcao' => $direcao],
            static fn ($v): bool => $v !== null && $v !== ''
        );
        return $this->requestRaw('GET', "/v1/arquivo/documentos/{$chaveAcesso}/xml", queryParams: $params);
    }

    /**
     * Solicita exportação assíncrona em massa de XMLs (.ZIP no GCS).
     *
     * @param array<string, mixed> $filtros Filtros opcionais (direcao, tipo, emitente, situacao, valor_min, valor_max, incluir_planilha, notificar_email, notificar_webhook)
     */
    public function criarExportacao(
        string $cnpj,
        string $dataInicio,
        string $dataFim,
        string $ambiente = 'producao',
        array $filtros = []
    ): array {
        $body = array_merge([
            'cnpj' => $cnpj,
            'ambiente' => $ambiente,
            'data_inicio' => $dataInicio,
            'data_fim' => $dataFim,
        ], $filtros);
        $limpo = array_filter($body, static fn ($v): bool => $v !== null && $v !== '');
        return $this->request('POST', '/v1/arquivo/exportacoes', jsonData: $limpo);
    }

    /**
     * Lista o histórico de exportações do Arquivo Fiscal da conta.
     */
    public function listarExportacoes(?string $cnpj = null): array
    {
        $query = $cnpj ? ['cnpj' => $cnpj] : [];
        return $this->request('GET', '/v1/arquivo/exportacoes', queryParams: $query);
    }

    /**
     * Consulta o andamento e renova a URL assinada da exportação.
     */
    public function obterExportacao(string $exportacaoId): array
    {
        return $this->request('GET', "/v1/arquivo/exportacoes/{$exportacaoId}");
    }

    /**
     * Baixa os bytes brutos do pacote ZIP concluído.
     */
    public function baixarExportacao(string $exportacaoId): string
    {
        return $this->requestRaw('GET', "/v1/arquivo/exportacoes/{$exportacaoId}/download");
    }
}
