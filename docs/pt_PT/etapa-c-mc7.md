# MC7 — Etapa C no PTISP

Usar exclusivamente o site de ensaio e uma conta de teste. Consultar o [registo B](../../evidence/mc7-host-b.md), o [plano oficial](aceitacao-mc7.md) e a [leitura dos indicadores](medicao-mc7.md). O operador confirmou que o MU-plugin voltou a estar ativo.

## 1. Preservar a etapa B

1. B.7.1 concluída. Preservar a cópia privada `Documents\TGB-Evidence\MC7-B-2026-12-29.jsonl` fora do Git. Foram confirmados 54 079 bytes e SHA-256 `de9f158ccda2c50a2e2da6abca1256160b87fcc75ba72bcbe167f2b22d75ef68`. Arquivar separadamente qualquer registo adicional.
2. No cPanel, confirmar que `mc7-private` está fora das raízes públicas, com 0700, e que `mc7.jsonl` tem 0600. A gravação cessa perto de 1 MiB e não há rotação automática. O ficheiro B ocupa cerca de 5,2% desse espaço.
3. Para separar as etapas, escolher um período sem pedidos de ensaio, aguardar o fim das sincronizações e retirar temporariamente apenas o observador da pasta MU para uma pasta privada. Aguardar os pedidos em curso. Descarregar o registo final do servidor e verificar o tamanho e SHA-256. Se diferir da cópia anterior, conservar ambos com nomes distintos. Só depois de confirmar as cópias, renomear o registo no servidor para `MC7-B-final.jsonl` e criar um `mc7.jsonl` vazio com 0600. Repor o observador e confirmar uma linha de `/info`. Registar a hora UTC da transição e qualquer intervalo sem observação.
4. Durante C, controlar a dimensão após cada fase. Aos 750 KiB, interromper os pedidos de ensaio e repetir a preservação e mudança de ficheiro com partes C numeradas. Guardar os registos de cada fase com SHA-256 e intervalos UTC. Nunca substituir um arquivo anterior.

## 2. Preparar dados estáveis

Preferir dez calendários novos e vazios. Reutilizar os três anteriores pouparia três criações, mas exigiria eliminar ou isolar os eventos antigos, confirmar a ausência de resíduos e arriscar alterar a referência B. Dez importações são necessárias em ambos os casos. Conservar B intacta e excluir as fontes B da publicação e da federação durante C. Confirmar que apenas as dez fontes C participam na autoridade.

1. Escolher uma data inicial posterior ao último dia previsto de ensaio, com margem para atrasos. Confirmar que os 50 dias seguintes cabem no horizonte configurado. No computador local, a partir da raiz do repositório, executar, por exemplo, `python -B tools/mc7-host/generate.py 2027-02-01 "$env:USERPROFILE\MC7-C-01"` substituindo a data e o caminho por valores adequados. A pasta deve ser nova e exterior ao Git.
2. Guardar o identificador da execução e as datas impressas. O gerador produz dez ficheiros ICS independentes para importação manual no Google Calendar. Valida 500 eventos por ficheiro, 5 000 títulos e UID distintos e a janela de 50 dias. Os eventos têm duração de 45 minutos, horários UTC e locais sintéticos. Os UID de importação são distintos dos IDs públicos atribuídos pelo plugin.
3. Criar dez calendários privados C01–C10. Importar cada ficheiro uma única vez no destino correspondente e conferir a contagem. Se uma importação falhar, verificar o destino antes de recomeçar. Não sobrepor importações. Partilhar cada calendário com a mesma conta de serviço como leitora. Verificar os dez destinos e a ausência de dados pessoais.
4. Registar o estado B para reposição. No catálogo de ensaio, desativar as fontes B e configurar as fontes C. Autorizar a publicação e a federação exclusivamente das fontes C e selecionar a vista agregada. Confirmar intervalo de 300 s, validade de 1 800 s, atualização a pedido e WP-Cron ativo. Verificar no painel se existe cache persistente de objetos. O valor nulo do observador não basta para concluir que está ausente.

## 3. Medir a rotação

1. Ativar apenas C01–C03. Recolher uma sincronização global instrumentada e uma resposta REST integral na mesma janela. Confirmar 3/3 caches válidas, 500 eventos por fonte, exatamente 1 500 eventos simultaneamente elegíveis com IDs distintos, cobertura completa e ausência de truncagem. Guardar a hora UTC e as métricas antes de ativar as restantes sete. Esta medição resolve a ressalva quantitativa de B sem repetir a bateria.
2. Com as dez fontes, registar a hora UTC e iniciar uma sincronização manual global. Aguardar a libertação do bloqueio. Registar por fonte a tentativa, o último sucesso, a expiração, a origem, o resultado e o número de eventos. Confirmar 500 por fonte, 5 000 no total e 10/10 caches válidas.
3. Observar o WP-Cron com tráfego habitual. Comparar pelo menos duas rotações completas, sem lançar operações manuais concorrentes. Para cada fonte, comparar o novo sucesso com a expiração anterior. Anotar tentativas sem trabalho, fontes omitidas e tempo até à recuperação. A frequência de execução pode diferir do intervalo configurado.
4. Em cada pedido relevante, conservar limites PHP, pico do pedido, janela de libertação, respostas Calendar e OAuth, falhas, cursores, escritas, bytes da autoridade e maior SQL. Confrontar com os diagnósticos. Uma rotação de dez fontes com duas páginas por fonte pode consumir exatamente 20 pedidos. Uma renovação OAuth é contabilizada separadamente. Atingir o orçamento não implica falha.

## 4. Validar publicação e limites

1. Usar as datas impressas pelo gerador, com início inclusivo e fim exclusivo. Consultar `/wp-json/the-gathering-bell/v1/events?start=INICIO&end=FIM`, a variante `/?rest_route=/the-gathering-bell/v1/events&start=INICIO&end=FIM` e `/wp-json/the-gathering-bell/federation/v1/events?start=INICIO&end=FIM`. A janela de 50 dias fica abaixo de 93 dias.
2. Comparar localmente os conjuntos de IDs e registar apenas contagens. Exigir 5 000 eventos e 5 000 IDs distintos, zero diferenças, dez fontes com 500 eventos cada no feed, cobertura completa, ausência de truncagem e cabeçalhos de frescura e no-store. Confirmar que nenhuma fonte B surge. Verificar uma seleção individual e a rejeição de uma fonte excluída.
3. Consultar `/upcoming?days=90&limit=1` na REST v1. Confirmar um evento e `X-TGB-Truncated: 1` sem cobertura parcial. O feed tem teto fixo de 5 000 e ignora limit. No teto exato deve continuar completo. O teste automatizado de excesso é a evidência disponível para a truncagem federada. Não introduzir um evento adicional para tentar ultrapassar o teto agregado.
4. Em páginas isoladas, usar `[gathering_bell_agenda days="90" limit="20"]` e repetir com 500. Contar os elementos de evento dentro da instância, comparar a ordem e os títulos com os primeiros 20 e 500 resultados elegíveis. Repetir na alternativa HTML e confirmar a correspondência individual. Verificar calendário, agenda e próximos eventos com carregamento dinâmico e servidor, com e sem JavaScript. Registar separadamente qualquer indicador persistente sem JavaScript.

## 5. Exercitar falhas e recuperação

1. Com WP-Cron ativo, observar uma atualização a pedido quando houver fontes a renovar. Para o cenário de expiração integral, usar apenas o ambiente isolado e o procedimento de suspensão temporária já aplicado em B. Guardar a configuração anterior, aguardar a expiração sem pedidos de atualização e confirmar o estado em `/info`. Fazer um pedido público agregado. Repor imediatamente o WP-Cron, mesmo em caso de falha.
2. Registar o resultado inicial, a cobertura e o tempo até recuperar todas as fontes. O orçamento a pedido é de 8 s, com 1 s reservado para persistência. Uma recuperação em vários ciclos exige registo explícito de cada ciclo. Verificar que o trabalhador recupera as fontes restantes sem exclusão sistemática.
3. Retirar a partilha de uma fonte fictícia. Após deteção, confirmar 9/10 caches, 4 500 eventos, cobertura parcial nas vistas agregadas, HTTP 503 para a fonte isolada e ausência dos seus eventos no feed, HTML e páginas servidas pelo proxy. Confirmar que o estado se mantém num pedido independente, incluindo a cache persistente se aplicável.
4. Repor a partilha, sincronizar e confirmar 10/10, 5 000 eventos e os mesmos IDs. Guardar a duração e os resultados da recuperação. Confirmar a reposição do WP-Cron e das permissões originais.

## 6. Decisão e limpeza

Interromper perante erro fatal, perda de configuração, dados privados, seleção indevida, conteúdo revogado servido após deteção, truncagem apresentada como completa ou limites efetivos excedidos. Se faltar uma medição, preservar o registo e esclarecer a lacuna antes de continuar. Não aumentar limites nem repetir indiscriminadamente pedidos.

Exigir rotação integral antes da expiração, recuperação demonstrada e ausência de exclusão sistemática. Distinguir os limites de sincronização por execução (10 fontes, 20 pedidos, 45 s para trabalhador e 8 s a pedido) dos limites de armazenamento (5 000 eventos e 2 MiB) e apresentação. Comparar o pico com o limite efetivo do pedido e o SQL com o pacote disponível. Registar a margem. Os tempos do observador são aproximados. Uma fonte que não recupera ou uma falha de privacidade, capacidade ou reversão bloqueia a aprovação do perfil.

Arquivar os registos finais com os respetivos checksums. Repor a configuração de ensaio anterior e confirmar os estados. Remover apenas o MU-plugin e os ficheiros privados criados para o ensaio após verificar as cópias, conforme o [procedimento de remoção](medicao-mc7.md). Manter os calendários fictícios isolados até decisão do operador. A aprovação pertence ao maintainer.
