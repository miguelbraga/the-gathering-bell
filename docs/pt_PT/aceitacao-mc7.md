# MC7 — Aceitação manual do candidato 1.1.0

Este procedimento destina-se a uma instalação descartável do WordPress Local. Registe a data, versões, tema, limites do PHP e da base de dados, resultado de cada passo e motivo de qualquer falha. Utilize apenas calendários e eventos fictícios. Nunca inclua a chave JSON, tokens, IDs Google ou dados pessoais nas capturas ou no relatório.

## Repetição dirigida de UAT-001 e UAT-002

Utilize o ZIP corrigido identificado em [evidence/mc7-uat-administration.md](../../evidence/mc7-uat-administration.md). Numa cópia de ensaio com o catálogo já configurado, conserve o WP-Cron e a atualização a pedido. Não é necessário repetir a migração.

1. Abra as Definições e mantenha o formulário aberto. Noutro separador, conclua uma sincronização em Diagnósticos. Adicione um calendário fictício com um único clique em «Adicionar calendário». Confirme que surge uma única vez e que as outras fontes conservam as suas definições.
2. Repita com uma alteração de cor e depois com uma alteração de nome. Clique uma única vez em «Guardar calendário» em cada ensaio. Reabra a página e confira os valores, a seleção predefinida, as autorizações e a cache mais recente.
3. Abra duas cópias do mesmo formulário. Guarde uma alteração na primeira e tente guardar uma alteração diferente na segunda. A segunda deve ser rejeitada e a primeira deve prevalecer. Uma sincronização ainda em curso também pode impedir a gravação. Distinga estes casos de uma sincronização já concluída.
4. Confirme que a remoção ou substituição continua a invalidar os dados incompatíveis. Repita a revogação individual e verifique que uma alteração editorial posterior não volta a publicar os eventos retirados.

UAT-003 e UAT-004 continuam registadas para tratamento separado. Estes passos não constituem aceitação dessas anomalias.

## 1. Preparação e cópias de segurança

1. Crie um site Local de instalação única, com HTTPS, OpenSSL, WP-Cron e fuso Europe/Lisbon. Use primeiro o ambiente habitual e repita os pontos críticos no WordPress 6.4 com PHP 8.2. Registe a versão da base de dados, o limite PHP efetivo e o valor de max_allowed_packet. Para o perfil de 10 fontes, use como referência de ensaio 128 MiB e 8 MiB, respetivamente.
2. Instale a versão publicada 1.0.1. Guarde uma cópia dos ficheiros e da base de dados antes de atualizar. Confirme que consegue restaurar a cópia num site separado. Mantenha os salts do WordPress para verificar os IDs públicos.
3. Numa conta Google gratuita de teste, crie três calendários de divulgação fictícios A, B e C. Ative a Calendar API e partilhe cada calendário privadamente com a mesma conta de serviço como leitora. Guarde a chave fora de todas as raízes públicas e configure GATHERING_BELL_GOOGLE_CREDENTIALS. Se o ambiente CLI omitir a raiz pública, configure GATHERING_BELL_PUBLIC_ROOT. Mantenha a verificação TLS ativa.
4. Em A, crie um evento em curso, um evento de dia inteiro, um evento noturno, uma série recorrente com uma ocorrência alterada e outra cancelada, e um evento privado. Em B, crie um evento com título e horário iguais a um de A e outro com local e título longos. Deixe C vazio. Use descrições e convidados fictícios facilmente identificáveis para detetar fugas.
5. Configure A na 1.0.1, sincronize e guarde os IDs públicos de dois eventos através de /upcoming. Confirme que os eventos privados, cancelados e terminados não aparecem. Guarde uma cópia de segurança deste estado.

## 2. Atualização e migração

1. Verifique o SHA-256 do ZIP candidato e instale-o sobre a 1.0.1 através de Plugins > Adicionar plugin > Carregar plugin. Confirme a versão 1.1.0. Sem migrar, carregue os shortcodes existentes e compare os IDs e os eventos com o registo anterior.
2. Abra Definições. Confirme que a migração exige confirmação e avisa sobre a interrupção temporária. Migre e verifique que A continua predefinido. A cache antiga deve desaparecer. Sincronize e confirme os mesmos IDs públicos.
3. Adicione B e C com nomes e cores distintas. Ative-os e autorize a publicação. Tente adicionar B de novo e introduza uma cor inválida. Ambos os casos devem ser rejeitados. Sem agregação, a vista pública continua a mostrar apenas A.
4. Selecione todos os calendários autorizados. Sincronize em Diagnósticos. Confirme o estado das credenciais, a última tentativa e sucesso, a data de expiração e o número de eventos por fonte. C deve ter uma cache válida com zero eventos.
5. Abra Definições em dois separadores. Guarde uma alteração no primeiro e tente gravar a outra no segundo. O formulário desatualizado deve ser rejeitado. Renomeie B e confirme que o seletor existente continua válido.

## 3. Vistas e acessibilidade

1. Use o gerador para criar os três shortcodes oficiais, com A, B e A+B. Teste os aliases sources e fontes. Coloque duas seleções diferentes na mesma página. Verifique a ordem cronológica, o limite após filtragem e a presença dos dois eventos semelhantes com IDs distintos.
2. Repita em carregamento dinâmico e servidor. Desative JavaScript e siga a ligação da lista alternativa. A seleção deve ser a mesma. Os nomes das fontes e as cores devem distinguir os eventos sem depender apenas da cor.
3. Teste Classic, Breezy, Forma, Monarch e Pulse. Use vistas mensal, semanal, diária e lista, com o calendário dentro de um contentor estreito e depois largo. Verifique a largura de transição de 640 px, a quebra dos títulos e locais, zoom a 200%, navegação por teclado, abertura por Enter e Espaço, fecho e regresso do foco.
4. Mude o idioma entre inglês e português de Portugal. Verifique os textos administrativos, estados, avisos e botões. Os títulos e locais editoriais devem conservar o texto original.

## 4. REST e exportação

1. Em janela anónima, consulte /wp-json/the-gathering-bell/v1/events com start e end, /upcoming e /info. Repita com sources e com fontes. Use um intervalo inferior a 93 dias. A resposta sem filtro deve manter o formato v1. A seleção explícita inclui nome, cor e ID opaco.
2. Teste um valor vazio, um ID malformado, um ID desconhecido e uma combinação de A com um ID desconhecido. Espere 400 para os dois primeiros e 404 para os restantes. Confirme que não houve tentativa de sincronização. Repita com B fora do âmbito administrativo.
3. Verifique Cache-Control com no-store, X-TGB-Sync e, quando aplicável, X-TGB-Coverage com partial. Use limit=1 com mais de um evento. X-TGB-Truncated deve indicar 1 independentemente da cobertura da cache. /info não deve atualizar os diagnósticos.
4. Consulte /wp-json/the-gathering-bell/federation/v1/events?start=AAAA-MM-DD&end=AAAA-MM-DD. Antes da autorização espere 404. Autorize apenas B e confirme que só B aparece. Autorize C e teste uma janela vazia. Espere 200, cobertura completa e uma lista vazia. A seleção de A deve devolver 404 enquanto não estiver autorizada para exportação.
5. Procure nos corpos, cabeçalhos, HTML e dados JavaScript os marcadores privados. Nenhum ID Google, credencial, token, descrição, convidado ou diagnóstico interno deve aparecer. A autorização editorial de exportação não impede o consumo da informação já publicada através da REST pública.

## 5. Falhas, expiração e recuperação

1. Desligue a atualização a pedido para controlar o ensaio. Limpe só a cache de B. A e C devem continuar disponíveis com aviso de cobertura parcial. B isolado deve devolver 503. Sincronize B e confirme que o aviso desaparece.
2. Retire a partilha de B na Google e sincronize. Confirme a retirada de B e a permanência de A. Reponha o papel de leitora e sincronize. Confirme a recuperação. Para testar uma falha partilhada, use uma configuração de credenciais fictícia inválida no site descartável, sincronize e reponha a configuração de teste.
3. Com os indicadores de atualização ocultos, configure a validade para cinco minutos e desative temporariamente a execução automática no ambiente de ensaio. Mantenha uma lista e um calendário abertos. Após expiração, os eventos e o diálogo devem desaparecer. Recupere a sincronização e confirme o regresso dos dados. Reponha o WP-Cron e as definições originais.
4. Desative ou remova a fonte predefinida na vista singular. Nenhuma alternativa deve ser escolhida automaticamente. Selecione outra fonte explicitamente. A substituição do ID Google deve exigir nova autorização. Confirme que os seletores antigos devolvem 404.

## 6. Ciclo de vida e reversão

1. Desative e reative. Confirme que o catálogo permanece e que a sincronização reconstrói a cache. Verifique que existe apenas um agendamento do plugin.
2. Em duas cópias descartáveis, teste a desinstalação normal e a limpeza explícita com GATHERING_BELL_DELETE_DATA_ON_UNINSTALL definido como booleano true. A primeira conserva as definições. A segunda elimina as definições próprias. Ambas preservam os calendários Google, o ficheiro de credenciais e dados de terceiros.
3. Para regressar à 1.0.1, pare a publicação e aguarde o fim dos trabalhadores. Restaure a cópia pré-atualização dos ficheiros e da base de dados em conjunto. Verifique a fonte singular, a cache e os IDs públicos. Nunca troque apenas os ficheiros sobre um catálogo ativo. Se for necessário preservar alterações posteriores, prepare primeiro a conversão singular com SourceCatalog::rollback e valide-a numa cópia isolada.

## 7. Alojamento partilhado

Repita num ambiente de ensaio do alojamento real, com os limites do fornecedor. Meça pico PHP, tamanho da autoridade, tamanho das consultas, duração e pedidos durante uma rotação. Teste primeiro 1 a 3 calendários e depois 10 com 500 eventos cada, usando dados fictícios. Verifique o tempo de recuperação após falhas, a frequência real do WP-Cron, o comportamento da cache persistente e os limites de execução e de pacote SQL. Teste as rotas REST, rest_route, o fallback e páginas com renderização no servidor através do proxy ou CDN. Confirme que não são servidas respostas antigas após revogação. Não use um site de produção.

## Critérios de aceitação

Registe aprovação apenas se o cenário previsto completar a rotação antes da expiração, sem erros fatais, dados privados, alargamento de seleção, perda de configuração ou publicação de resultados truncados como completos. Registe as fontes que excedem repetidamente o orçamento e a cobertura efetiva. Uma falha de privacidade, recuperação, reversão ou capacidade no perfil pretendido bloqueia a distribuição até resolução. A aceitação manual e a decisão de publicação pertencem ao maintainer.
