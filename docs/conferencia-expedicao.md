# Conferência Expedição

## Homologação

- Aplicar as migrations da conferência em homologação. O módulo utiliza a tabela de Auditoria do WMS (`_tb_system_logs`). Veja a migration `2026_05_19_000001_create_tb_system_logs_table.php` se ela ainda estiver pendente.
- Atribuir o papel `lider_conferencia_expedicao` aos usuários aprovadores autorizados. A atribuição pode ser feita pelo RBAC existente. O papel é criado sem usuários.
- Realizar a coleta no app com um operador autenticado. No WMS, o painel **Divergências de conferência** lista as DTs da unidade do líder.
- A origem é a demanda de expedição importada (`_tb_demanda.fo` e `_tb_demanda_itens`). O cadastro `_tb_materiais` liga os SKUs aos EANs na unidade da conta. A primeira sincronização congela essa referência.
- Validar com DTs reais de homologação a correspondência ao consultar a DT/FO completa, com até nove dígitos e que os vínculos SKU/EAN estão completos. A base de demanda consultada fornece SKUs e não fornece o total esperado de caixas por SKU. O campo sobra tem semântica própria do picking.
- Desconectar com a tela aberta, lançar itens, reconectar e conferir a sincronização. A coleta pendente permanece no dispositivo. Uma DT aberta simultaneamente em dois dispositivos sem rede pode produzir conflito de reserva ao reconectar; a segunda sincronização preserva os dados locais e exibe o conflito.
- Conferir casos de carga correta, SKU faltante, EAN extra e mesmo total com troca de item. Aprovar e devolver divergências com contas da unidade e verificar o histórico e o PDF.

## API v1

O app autenticado usa Sanctum.

- `GET /api/v1/conferencias-expedicao/{dt}/referencia` consulta o total de SKUs importado e os SKUs sem vínculo de EAN.
- `POST /api/v1/conferencias-expedicao/sync` recebe o estado completo da coleta com `client_uuid`, `revisao`, `dt`, `cracha`, `enviar` e `itens`. Cada item leva `palete`, `ean`, `quantidade` e `fabricacao` em DDMMAA. Preserve DT, crachá e EAN como strings.
- Use o mesmo UUID para a DT e aumente a revisão em cada mudança. Reenviar a revisão confirmada consulta o estado atual sem reaplicar a mudança. Depois de uma devolução, envie a revisão corrigida com `enviar: true` para reavaliar.
- Com `enviar: false`, a DT fica em conferência. Com `enviar: true`, o servidor finaliza se a composição bater ou aguarda decisão do líder. O retorno contém estado, revisão confirmada, comparação, decisão e link do PDF quando finalizada. O link do PDF usa a mesma autenticação da chamada de sincronização.
- A decisão é registrada pelo servidor na sessão do líder, com usuário, horário, revisão e comparação. Apenas o painel do WMS oferece essa ação.

Na tela **Auditoria**, filtre pelo módulo `conferencia_expedicao`. Novas revisões sincronizadas, envios para decisão, devoluções, autorizações, finalizações sem divergência e emissões de PDF ficam registradas. Consultas e reenvios idênticos de uma revisão não repetem o evento.

## Etapas da demanda

- A Timeline usa os horários de início e conclusão da separação que o WMS já registra. A primeira sincronização da conferência marca seu início na demanda vinculada.
- Divergência pendente e devolução aparecem na Timeline e mantêm a etapa aberta. A confirmação sem divergência pela API ou a autorização do líder grava o encerramento. Os horários existentes válidos são preservados.
- O apontamento manual da conferência fica indisponível para a DT já vinculada à conferência do app na unidade da conta. Os apontamentos de carregamento continuam no fluxo existente.
