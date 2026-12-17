# Conferência Expedição

## Homologação

- Aplicar as migrations da conferência em homologação.
- Atribuir o papel `lider_conferencia_expedicao` aos usuários aprovadores autorizados. A atribuição pode ser feita pelo RBAC existente. O papel é criado sem usuários.
- Abrir **Conferência Expedição** no WMS com a sessão do operador ativa. O painel **Divergências de conferência** lista as DTs da unidade do líder.
- A origem é a demanda de expedição importada (`_tb_demanda.fo` e `_tb_demanda_itens`). O cadastro `_tb_materiais` liga os SKUs aos EANs na unidade da conta. A primeira sincronização congela essa referência.
- Validar com DTs reais de homologação que a chave de transporte importada corresponde ao número informado no coletor e que os vínculos SKU/EAN estão completos. A base de demanda consultada fornece SKUs e não fornece o total esperado de caixas por SKU. O campo sobra tem semântica própria do picking.
- Desconectar com a tela aberta, lançar itens, reconectar e conferir a sincronização. A coleta pendente permanece no navegador. Uma DT aberta simultaneamente em dois dispositivos sem rede pode produzir conflito de reserva ao reconectar; a segunda sincronização preserva os dados locais e exibe o conflito.
- Conferir casos de carga correta, SKU faltante, EAN extra e mesmo total com troca de item. Aprovar e devolver divergências com contas da unidade e verificar o histórico e o PDF.

## API v1

O app autenticado usa Sanctum. A tela web do coletor reutiliza a mesma operação com a sessão do WMS e proteção CSRF.

- `GET /api/v1/conferencias-expedicao/{dt}/referencia` consulta o total de SKUs importado e os SKUs sem vínculo de EAN.
- `POST /api/v1/conferencias-expedicao/sync` recebe o estado completo da coleta com `client_uuid`, `revisao`, `dt`, `cracha`, `enviar` e `itens`. Cada item leva `palete`, `ean`, `quantidade` e `fabricacao` em DDMMAA. Preserve DT, crachá e EAN como strings.
- Use o mesmo UUID para a DT e aumente a revisão em cada mudança. Reenviar a revisão confirmada consulta o estado atual sem reaplicar a mudança. Depois de uma devolução, envie a revisão corrigida com `enviar: true` para reavaliar.
- Com `enviar: false`, a DT fica em conferência. Com `enviar: true`, o servidor finaliza se a composição bater ou aguarda decisão do líder. O retorno contém estado, revisão confirmada, comparação, decisão e link do PDF quando finalizada. O link do PDF usa a mesma autenticação da chamada de sincronização.
- A decisão é registrada pelo servidor na sessão do líder, com usuário, horário, revisão e comparação. Apenas o painel do WMS oferece essa ação.
