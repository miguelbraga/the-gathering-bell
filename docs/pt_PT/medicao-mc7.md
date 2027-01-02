# MC7 — Medição temporária no alojamento PTISP

Aplicar exclusivamente em `tgb-test.portasdecoimbra.pt` com os dados fictícios da MC7. O [observador](../../tools/mc7-host/mc7-capacity.php) funciona no catálogo migrado do candidato corrigido. O [plano oficial, §7](aceitacao-mc7.md) continua a definir a aceitação. Os resultados funcionais já comunicados para B servem de referência.

## Instalação pelo Gestor de Ficheiros do cPanel

1. Em **Domínios**, confirme a raiz do subdomínio de ensaio. No Gestor de Ficheiros, identifique o caminho absoluto da pasta pessoal da conta. Confirme que a pasta a criar fica fora de todas as raízes web, incluindo domínios adicionais e aliases. Se alguma raiz abranger a pasta pessoal, interrompa a instalação.
2. Na pasta pessoal, crie `mc7-private` com permissões **0700**. Dentro dela crie um ficheiro vazio `mc7.jsonl` com permissões **0600**. Use **Alterar permissões** e confirme que o PHP do site corre com o mesmo utilizador. Não use ligações simbólicas.
3. Numa cópia local de `tools/mc7-host/mc7-capacity.php`, substitua apenas `/REPLACE_WITH_CPANEL_HOME` pelo caminho absoluto da pasta pessoal, por exemplo `/home/conta`. O código acrescenta `/mc7-private`. Se o caminho ou as permissões falharem, o observador fica inativo.
4. Na instalação de ensaio, abra `wp-content` e crie `mu-plugins` se necessário. Carregue apenas `mc7-capacity.php` diretamente nessa pasta, com permissões **0644**. Nunca carregue o teste, o repositório ou o ZIP. Confirme em **Plugins → Obrigatórios** a presença de MC7 temporary capacity observer.
5. Consulte a rota pública `/wp-json/the-gathering-bell/v1/info` no domínio de ensaio. Confirme no Gestor de Ficheiros que o registo contém uma linha com `kind: info`. Se estiver vazio, confira o domínio exato, a pasta, as permissões, o limite de 1 MiB e a passagem do pedido pelo PHP. Não alargue permissões. Uma resposta servida pelo proxy pode não chegar ao WordPress.

## Etapas B e C

Para a transição entre etapas, a preservação dos registos e o procedimento detalhado, seguir o [plano da etapa C](etapa-c-mc7.md). O ensaio com `limit=1` aplica-se a `/upcoming`. A federação tem teto fixo de 5 000 eventos.

1. Registe em UTC o início, a etapa, o intervalo de 300 segundos, a validade configurada e os limites do ambiente. Em Diagnósticos, anote por fonte fictícia o número de eventos, a última tentativa, o último sucesso, a expiração, a origem e o resultado. Use letras locais para distinguir fontes. Guarde apenas contagens e estados.
2. Para B, mantenha as três fontes com 500 eventos cada. Faça uma sincronização manual global. Aguarde o fim do bloqueio e compare os diagnósticos. Registe a hora da operação e a linha correspondente. Aproveite a execução automática seguinte, com o tráfego habitual do site de ensaio. Distinga uma execução sem fontes vencidas de uma rotação. Não force um cron externo.
3. Para C, prepare dez fontes autorizadas com 500 eventos fictícios cada, dentro do horizonte e da mesma janela REST inferior a 93 dias. Repita a medição global. Acompanhe os ciclos até cada fonte ter renovado a cache antes da respetiva expiração. Registe fontes repetidamente omitidas e o tempo até à recuperação. Evite sobrepor operações manuais.
4. Em cada etapa, consulte `/wp-json/the-gathering-bell/v1/events?start=AAAA-MM-DD&end=AAAA-MM-DD` com datas que incluam todos os eventos elegíveis. Compare com `/?rest_route=/the-gathering-bell/v1/events&start=AAAA-MM-DD&end=AAAA-MM-DD`. Confira contagem, IDs distintos, `no-store`, `X-TGB-Sync`, cobertura e truncagem. Use `limit=1` para distinguir truncagem de perda de cache. Confirme também o feed autorizado, a alternativa sem JavaScript e as páginas renderizadas no servidor pelo proxy.
5. Quando houver uma cache vencida, observe um pedido público com atualização a pedido ativa. Registe se houve sincronização e se a vista recuperou. Para verificar falha e recuperação, use uma fonte fictícia isolada, retire temporariamente a partilha de leitura, sincronize e confirme a retirada após deteção. Verifique que o proxy não serve eventos antigos. Reponha a partilha e confirme a recuperação na sincronização seguinte. Registe o tempo decorrido e as fontes preservadas.
6. Descarregue o ficheiro privado pelo Gestor de Ficheiros para armazenamento local protegido após cada etapa. Identifique as linhas pelo intervalo UTC. A gravação para ao atingir aproximadamente 1 MiB. Se necessário, após terminar os pedidos, descarregue e esvazie o ficheiro mantendo 0600. Não divulgue respostas integrais, URLs com identificadores ou dados de eventos.

## Leitura dos resultados

Cada linha JSON representa um pedido observado. `observations` agrega as sincronizações e respostas REST desse pedido. A hora UTC marca o fim. Os limites são lidos no momento da observação e no encerramento. Compare os valores reais com os 128 MiB e 120 segundos comunicados. Os valores WP_MEMORY_LIMIT e WP_MAX_MEMORY_LIMIT são referências de configuração. O pacote SQL reportado pelo fornecedor é 256 MiB.

| Campo | Interpretação |
|---|---|
| `peak_bytes`, `peak_so_far_bytes` | Pico de memória alocada pelo PHP desde o início do pedido, incluindo WordPress e o observador. O segundo valor é recolhido ao fechar a observação. Não mede RSS nem o consumo isolado do plugin. |
| `request_ms`, `offset_ms` | Tempo monotónico desde o carregamento do MU-plugin até ao encerramento e até ao início da aquisição. Exclui o arranque anterior e a escrita do registo. |
| `release_start_ms`, `release_readback_ms` | Janela observada desde a primeira leitura de aquisição até ao início da escrita de libertação e até à observação da leitura seguinte. Esta última pode incluir trabalho posterior até à próxima consulta ou ao encerramento. São aproximações da duração da sincronização. Um valor ausente impede concluir que houve libertação. |
| `origin` | Inferência pelo contexto e pilha. `cron` indica WP-Cron, `manual` administração, `on_demand` vista pública e `worker` execução fora do contexto habitual. Confirmar nos diagnósticos. |
| `calendar`, `oauth`, `http_failures` | Respostas observadas no hook HTTP, incluindo erros de transporte e estados diferentes de 200. Não contam tentativas internas do transporte nem pedidos que não chegam ao hook. |
| `source_writes`, `distinct_cursors` | Tentativas de escrita por fonte e número de cursores distintos observados nas releituras. Uma repetição pode aumentar as escritas. Confirmar fontes efetivamente processadas e resultados nos diagnósticos. |
| `row_bytes`, `max_sql_bytes` | Bytes da última autoridade lida e da maior consulta observada da autoridade durante a sincronização. A consulta inclui os valores anterior e novo. Não representa o pacote completo nem confirma uma escrita bem-sucedida. |
| `page_budget_used`, `source_budget_observed` | Sinais de 20 respostas Calendar ou 10 cursores. Atingir o orçamento pode ser normal. Verificar se ficaram fontes por renovar. |
| `events`, `partial`, `truncated`, `export_complete` | Contagem devolvida pela REST, cobertura parcial da cache, truncagem e declaração de completude do feed. A ausência de cabeçalho em erro não prova cobertura. Um 503 indica indisponibilidade. |
| `fatal`, `external_object_cache` | Último erro fatal observável e indicador WordPress de cache externa de objetos. Uma interrupção abrupta pode impedir o registo. Verificar também erros PHP e HTTP no cPanel. |

O número de eventos processados antes da filtragem e o motivo exato de uma interrupção antecipada não estão disponíveis externamente. Use o total por fonte nos diagnósticos para os eventos em cache e os resultados REST para os publicados. A capacidade excedida pode resultar de páginas, tempo, eventos, bytes ou reserva de memória. Registe a mensagem e os valores observados sem atribuir uma causa não demonstrada.

## Aceitação e remoção

Exigir 3/3 ou 10/10 caches válidas, rotação completa antes da expiração e 1 500 ou 5 000 eventos elegíveis distintos na janela integral, sem truncagem. Verificar os orçamentos de 10 fontes e 20 pedidos Calendar por execução, 5 000 eventos e 2 MiB de autoridade agregada. Confirmar margem face aos limites efetivos de memória, execução e pacote SQL. O candidato reserva tempo para a escrita final dentro dos orçamentos de 45 segundos para o trabalhador e 8 segundos a pedido. Os tempos observados não demonstram por si só o cumprimento destes prazos.

Uma fonte sistematicamente excluída, erro fatal, perda de configuração, exposição de dados, falha de recuperação ou exportação truncada declarada completa impede a aprovação do perfil. Uma medição ausente exige confirmação antes da decisão. Para estimar o impacto do observador, compare pedidos equivalentes com e sem o ficheiro, mantendo o mesmo conjunto de dados e estado da cache. O custo inclui inspeção da pilha, contadores e uma escrita privada por pedido observado. Não há estimativa quantitativa prévia.

Após recolher os resultados, elimine apenas `wp-content/mu-plugins/mc7-capacity.php`. Confirme que desapareceu dos plugins obrigatórios. Aguarde o fim dos pedidos em curso, descarregue o registo final e elimine `mc7.jsonl` e a pasta privada criada para o ensaio. Remova a pasta `mu-plugins` apenas se foi criada para este procedimento e estiver vazia. Elimine eventuais cópias temporárias do Gestor de Ficheiros. Preserve a evidência local protegida.
