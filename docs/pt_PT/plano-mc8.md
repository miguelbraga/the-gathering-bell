# MC8 — Plano de implementação e aceitação

A [auditoria MC8.1](../../evidence/mc8-ux-audit.md) documenta as causas, prioridades, riscos e decisões por área. A MC7 está encerrada com ressalvas. A implementação aguarda autorização. A publicação da 1.1.0 permanece bloqueada pela legibilidade das vistas semanal e diária. A reversão no PTISP é um requisito independente de distribuição.

O [procedimento de aceitação definitiva](aceitacao-mc8.md) identifica a candidata consolidada na MC8.7.1 e as verificações ainda pendentes.

## Sequência proposta

| Etapa | Âmbito e dependências | Critério de passagem |
|---|---|---|
| MC8.1 | Auditoria e linha de base | Evidência reproduzível e plano revisto pelo maintainer. |
| MC8.2 | Calendário público, começando pelo P0. Definir o acesso ao conteúdo completo em articulação com MC8.3. | Semana e dia legíveis, todos os eventos alcançáveis e navegação acessível. |
| MC8.3 | Agenda, próximos eventos, alternativa HTML e UAT-006. Reutilizar o tratamento da identidade e dos estados. | Paridade dos modos, seleção preservada e alternativa utilizável sem JavaScript. |
| MC8.4 | Diagnóstico e gestão operacional, UAT-003 e UAT-004. | Uma, três e dez fontes, resultados compreensíveis e ações seguras. |
| MC8.5 | Definições, aparência, integração e gerador. | Configuração válida, acessível e sem alargamento do âmbito público. |
| MC8.6 | Validação transversal dos resultados das etapas anteriores. | Matriz de acessibilidade e compatibilidade preenchida com falhas e limitações explícitas. |
| MC8.7 | Regressão dirigida e aceitação pelo maintainer. | Reteste visual P0, decisões sobre pendências e verificação dos requisitos de distribuição. |

Cada etapa inclui testes de teclado, foco, semântica, ampliação, contraste e tradução dos componentes alterados. A MC8.6 cruza as interfaces. P0 bloqueia publicação, P1 integra a MC8, P2 depende de benefício demonstrado e P3 fica adiado ou rejeitado. Preservar WordPress 6.4+, PHP 8.2+, EN e pt_PT, os contratos REST, federação e shortcodes, as permissões e os limites de sincronização. Não editar o fornecedor.

## MC8.2 — Calendário

1. Reutilizar a montagem de tests/mc6_browser.py com respostas locais. Fixar data, fuso e dimensão do contentor. Reproduzir um e dez eventos simultâneos de 15 minutos às 09:00, título longo e fonte identificada, a 960 px. Acrescentar intervalos de 5, 30, 45 e 90 minutos, simultaneidade parcial, eventos consecutivos, noturnos e de dia inteiro. Incluir duas fontes homónimas e duas cores iguais. Testar também uma fonte sem identificação explícita.
2. Comparar a configuração atual com slotEventOverlap falso e eventMaxStack limitado em TimeGrid. Começar com dois eventos visíveis como hipótese de ensaio. A vista semanal ainda precisa de composição compacta. Usar opções e dados de renderização do FullCalendar, com CSS circunscrito ao calendário. Evitar alterar a duração representada, depender de seletores internos instáveis ou esconder informação sem alternativa.
3. Em espaço suficiente, apresentar hora, título e fonte. Em espaço reduzido, escolher uma linha curta legível com acesso inequívoco ao conteúdo integral. Validar o nome acessível com hora, título e fonte quando disponível. Nos casos em que nem uma linha cabe, avaliar o agrupamento nativo e uma passagem para lista no mesmo período. Não impor uma mudança automática de vista após uma escolha explícita.
4. Confirmar que os eventos adicionais estão acessíveis por teclado e toque, que o contador corresponde aos ocultos e que a lista ou o popover permite distinguir todos. Testar com detalhes, navegação e seletor de vista ligados e desligados. Quando os detalhes estão desligados, garantir acesso ao texto integral sem exigir o diálogo. Se a solução depender de uma opção desativável, rever a estratégia.
5. Na vista mensal, verificar títulos longos, fontes, dias com muitos eventos, contagem adicional e popover. Confirmar abertura, fecho, Escape e regresso do foco. Na lista gráfica preservar o agrupamento e espaçamento aceites. Testar a passagem entre vistas e datas, sem alterar a seleção ou o fuso.
6. Repetir em 320, 430, 639, 640 e 960 px de contentor, incluindo uma coluna estreita num ecrã largo. Testar redimensionamento, separador inicialmente oculto, dois calendários na mesma página, altura automática e limites configuráveis. Confirmar que o foco não fica atrás de cabeçalhos, cartões ou diálogos.

**P0** — Em semana e dia, exigir zero sobreposição que oculte informação ou controlos, zero texto a invadir outro evento e identificação integral acessível de todos os eventos. Confrontar as caixas e o texto visível com a lista de IDs da resposta simulada. Validar o percurso até cada item oculto e rever capturas dos mesmos casos nos cinco temas. Uma caixa contida com texto ilegível ou sem acesso ao conteúdo completo continua a falhar.

## MC8.3 — Listas e alternativas

- Comparar os três shortcodes em modo servidor e dinâmico, com seleção singular, agregada e explícita. Distinguir a lista integrada no calendário da página autónoma admin-post.php. Verificar a presença dos nomes públicos das fontes nos dois percursos quando disponíveis. Usar títulos iguais de fontes diferentes e nomes com caracteres especiais. Confirmar escape, ausência de IDs Google e preservação do âmbito.
- Para 20 e 500 resultados, comparar cada item com a sequência de eventos elegíveis após filtragem. Verificar contagens, ordem, títulos, fonte, data e local. Distinguir uma lista limitada de uma cache parcial. Confirmar que a hierarquia é compreensível a 200% e que nomes e locais longos quebram sem deslocamento horizontal.
- Sem JavaScript, verificar o link e a lista do servidor, sem mensagem de carregamento permanente. Repetir com scripts bloqueados, falha REST, retry, resposta vazia válida, cobertura parcial e indisponibilidade total. Confirmar o destino do foco e a comunicação do estado. Escalar UAT-006 para P0 se o acesso à alternativa estiver impedido.
- Testar expiração com indicador oculto, incluindo diálogo aberto. Confirmar remoção dos eventos e recuperação, preservação de no-store e aviso de cobertura independente da frescura. Não inferir que uma cache válida foi atualizada recentemente.

## MC8.4 — Diagnóstico e gestão

- Com uma, três e dez fontes, verificar que a sincronização global está disponível antes dos relatórios. Distinguir a limpeza de cache e as ações individuais. Confirmar que o resumo indica quantas fontes estão elegíveis, válidas e com problemas. Testar ausência de catálogo, fonte desativada, sem autorização, vazia válida, expirada e falha transitória com cache ainda válida.
- Verificar os relatórios recolhidos por teclado e leitor de ecrã. Nome, estado, resultado e contagem devem ser percetíveis antes de expandir. Usar details e summary nativos, sem botões aninhados no resumo. Comparar o tempo para localizar uma falha e executar a ação correta antes de considerar controlos globais adicionais.
- Confirmar próxima tarefa agendada, intervalo efetivo, configuração automática e a pedido, idade, duração, fuso, OpenSSL, configuração e estado do token. Distinguir agendamento de execução observada. Não mostrar segredos. Explicar os orçamentos por execução e os limites agregados em separado.
- Verificar que uma tentativa iniciada não aparece como sucesso confirmado. Após POST, identificar a fonte e o resultado, manter contexto e permitir corrigir erros. Testar conflito editorial, bloqueio ativo, sincronização concluída, quota, revogação individual e partilhada. Preservar cancelamento, confirmação de remoção, autorizações e invalidação após substituição.

## MC8.5 — Configuração e integração

- Percorrer Visão geral, Definições, Aparência, Shortcodes, Integração e Diagnósticos com teclado. Separar configuração essencial de opções avançadas. Verificar associação das descrições e mensagens aos controlos. Testar cor, origem inválida, seleção pública e autorização editorial de federação.
- Selecionar duas fontes não adjacentes e dez fontes, limpar a seleção, alternar entre tipos de shortcode e copiar com e sem acesso à área de transferência. Confirmar que as opções ocultas não entram no resultado. Verificar limites 1–500 e altura 300–1200, rejeitando valores inválidos. Preservar os aliases e a seleção predefinida.
- Manter os links existentes e explicar a diferença entre acesso público, origens JavaScript e exportação. Adiar o gerador de URLs. Não acrescentar preferências persistentes, filtros complexos ou novas dependências.

## MC8.6–MC8.7 — Validação e decisão

Usar a [WCAG 2.2 AA](https://www.w3.org/TR/WCAG22/) como referência. Verificar títulos, listas, tabelas, nomes, estados, ordem de leitura, foco visível e não totalmente oculto, ausência de armadilhas e anúncios de alterações sem deslocação desnecessária do foco. Verificar contraste de texto de 4,5:1 ou 3:1 para texto grande, componentes essenciais a 3:1 e alvos de 24 × 24 CSS px ou exceção aplicável documentada. Testar ampliação de texto a 200%, reflow a 320 CSS px, espaçamento de texto e cores forçadas. Onde a grelha exigir duas dimensões, validar a alternativa linear e os controlos envolventes. Não declarar conformidade integral.

Automatizar os casos dirigidos com tests/browser.py, mobile_list.py, list_spacing.py, mc5_browser.py e mc6_browser.py. Reutilizar tests/mc5.php, mc6.php, uat-administration.php, regression.php e translations.py conforme a alteração. Seguir [TESTING.md](../../TESTING.md) para o navegador gerido. Testar as 18 combinações de tema e paleta, incluindo cores personalizadas claras e escuras. Não repetir a bateria de capacidade.

Validar manualmente em WordPress 6.4/PHP 8.2 e numa combinação suportada atual, com Twenty Twenty-Four e Divi quando disponível. Comparar o componente isolado com o integrado. Identificar interferências do tema, do construtor ou da biblioteca antes de corrigir CSS. Usar teclado, toque e pelo menos NVDA com Firefox ou VoiceOver com Safari. Registar navegador, tema, largura, zoom, idioma, resultado e motivo de qualquer omissão.

A decisão final exige evidências de antes e depois para P0, verificação do acesso sem JavaScript, regressões de publicação e decisão sobre as pendências. UAT-001 e UAT-002 permanecem encerradas. UAT-005 aguarda identificação. A validação de reversão no PTISP e a autorização expressa de distribuição permanecem separadas.
