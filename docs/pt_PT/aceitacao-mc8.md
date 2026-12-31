# MC8.7 — Aceitação definitiva da candidata 1.1.0

A publicação continua bloqueada. Em 30/12/2026 o maintainer aceitou tecnicamente a MC8.7.2.4 no âmbito das verificações disponíveis. A próxima etapa é a MC8.7.2.5. Consultar a [matriz de acessibilidade](../../evidence/mc8-accessibility.md), o [plano MC8](plano-mc8.md) e a [aceitação MC7](aceitacao-mc7.md).

Em cada registo indique data, ambiente, versão, árvore, SHA-256, idioma, tema, navegador, largura, ampliação e resultado. Use PASS, FAIL, não aplicável com motivo ou não verificado. Guarde capturas e cópias de segurança em privado. Oculte credenciais, tokens, identificadores Google, dados pessoais e caminhos privados. Utilize apenas dados fictícios. Pare perante exposição indevida, perda de configuração, erro fatal ou divergência de identidade. Registe a ocorrência antes de qualquer recuperação.

## MC8.7.1 — Consolidação e preparação

**Precondições.** Aceitação provisória da MC8.6 e revisão da árvore da MC7. O commit de base é `6fccce3407e08c03d151c56546e7cb5956710534`. A árvore do commit é `a143be91f0202e940ac91aa4f1df440bd2e3ee6f`. A candidata inclui ainda três alterações documentais locais em `readme.txt`, `readme-pt_PT.txt` e `THIRD-PARTY-NOTICES.txt`.

**Automatizado.** A [consolidação](../../evidence/mc8-candidate.md) regista os ensaios e a verificação de todos os ficheiros. O ZIP em `dist/the-gathering-bell-1.1.0-mc8.7.1-unpublished.zip` tem 397 391 bytes, 67 ficheiros e árvore instalável `c05a211b7eceb3886c6648748a7d5bbeaca178ae`.

**Maintainer.**

```powershell
$zip = Get-Item -LiteralPath 'dist/the-gathering-bell-1.1.0-mc8.7.1-unpublished.zip'
$hash = (Get-FileHash -LiteralPath $zip.FullName -Algorithm SHA256).Hash
if ($zip.Length -ne 397391 -or $hash -ne '41192a7c2aaf05fe953e99d6c4e33dde128c6d3beab3680aac0fbc4e8f134442') { throw 'Candidata diferente. Interromper.' }
$hash
```

**Aceitação.** Guardar o resultado, a identidade da árvore e o relatório de regressão. Parar se a verificação falhar ou se houver alterações no conteúdo. O Plugin Check fica pendente para a etapa seguinte.

## MC8.7.2.4-R1 — Reteste concluído no WordPress Local

O resultado inicial foi de oito erros e sete avisos. A R1 passou com zero erros e zero avisos, nas mesmas categorias e opções. As verificações em tempo de execução estavam indisponíveis. O [registo R1.5](../../evidence/mc8-plugin-check.md) contém os resultados confirmados. Os passos seguintes documentam o reteste já realizado. A instalação atual corresponde aos 67 ficheiros R1.

1. Verificar a nova candidata na raiz do repositório, guardar o resultado e preservar ambos os ZIP. A árvore instalável R1 é `e1c4164150cbf699ed2b09e7bebbd88c7c20ec9a`.

```powershell
$zip = Get-Item -LiteralPath 'dist/the-gathering-bell-1.1.0-mc8.7.2.4-r1-unpublished.zip'
$hash = (Get-FileHash -LiteralPath $zip.FullName -Algorithm SHA256).Hash
if ($zip.Length -ne 397631 -or $hash -ne '3f57e47a8e32822787ef225dff1c3e74031e779f9cae08ff8f443b34c6a3fb46') { throw 'Candidata diferente. Interromper.' }
$hash
```

2. Confirmar que a cópia de segurança é restaurável e guardar o estado atual do site de teste se tiver mudado. Conservar a cópia anterior e o registo da MC8.7.2.1. Aguardar o fim de qualquer sincronização.
3. Repetir a MC8.7.2.2 com o ZIP R1, usando a substituição da versão instalada pela carregada. Não eliminar o plugin, migrar novamente ou alterar credenciais. Confirmar a identidade dos 67 ficheiros e repetir a comparação da MC8.7.2.3 das definições, calendários, autorizações, vista pública e federação. Distinguir a expiração natural da perda de dados.
4. Repetir a MC8.7.2.4 em Ferramentas > Plugin Check com todas as categorias selecionadas. Registar versão, opções, exclusões, disponibilidade das verificações em tempo de execução e resultado completo. Comparar as 15 ocorrências com a matriz R1. Se persistir uma ocorrência ou surgir outra, guardar a regra, o ficheiro, a linha e a coluna e interromper para análise. Não classificar verificações indisponíveis como aprovadas.
5. Confirmar a abertura do relatório correto e do painel de adição, os campos de cor e ID, as etiquetas de Apresentação, a ajuda das opções globais e a geração e cópia dos três shortcodes. Confirmar que as páginas administrativas continuam protegidas e que a lista HTML pública funciona sem sessão. Reutilizar os resultados anteriores das áreas inalteradas.

A decisão foi registada. Manter a publicação bloqueada.

## MC8.7.2.5 — Validação funcional local pendente

Reutilizar a preparação da cópia, instalação, preservação, comparação dos 67 ficheiros, reteste dirigido e Plugin Check já aprovados. O restauro da cópia continua por ensaiar. Não repetir a atualização.

1. Em Ferramentas > Saúde do site > Informação, registar as versões efetivas do WordPress e PHP do pedido HTTP, tema e estado do plugin. Confirmar WordPress 6.4 e PHP 8.2 no ambiente mínimo. Identificar a combinação atual suportada numa instalação separada se ainda faltar essa evidência.
2. Em Diagnósticos, registar o intervalo, o agendamento único, a atualização a pedido, a validade por fonte e a última tentativa. Observar um ciclo automático com tráfego normal antes de pedir a sincronização global. Distinguir WP-Cron de atualização a pedido apenas quando demonstrável. Registar uma origem ambígua como não verificada.
3. Executar uma sincronização global manual e comparar resultados por fonte, cobertura e validade. Confirmar a reutilização da cache válida e a recuperação após expiração natural, sem mudar os limites. Observar a remoção dos dados expirados com JavaScript ativo e o acesso após recuperação.
4. Completar apenas os percursos administrativos, permissões, idiomas, shortcodes, REST e federação ainda sem evidência R1 nos passos abaixo. Registar os resultados e interromper perante perda de configuração, publicação indevida, falha persistente ou incompatibilidade. Aguardar a decisão do maintainer antes do PTISP.

**Referência histórica.** O site tgb-compatibility-test corresponde a tgb-compatibility.local. A [MC7-R1](../../evidence/mc7-r1.md) registou WordPress 6.4, PHP 8.2.29, MySQL 8.4.0 e Twenty Twenty-Four. Antes da atualização estavam instalados os 66 ficheiros MC7. A versão 1.1.0 por si só não identifica a candidata.

**Verificações complementares, apenas quando pendentes.**

4. Percorrer Visão geral, Definições, Apresentação, Shortcodes, Integração e Diagnósticos em inglês e pt_PT. Verificar os formulários com uma conta administradora e confirmar que um utilizador sem gestão de opções não os pode operar. Validar o carregamento de CSS, JavaScript e traduções, sem erros PHP ou de consola.
5. O Plugin Check no Local foi concluído na R1. Confirmar a combinação atual suportada em ambiente separado quando ainda estiver pendente.
6. Confirmar em páginas de teste os três shortcodes, os endpoints REST, a seleção autorizada, a rejeição de fontes excluídas, o feed e os cabeçalhos de validade, cobertura e cache. Testar uma edição de cor ou nome após uma atualização operacional e uma edição genuinamente obsoleta. A primeira deve ser aceite e a segunda rejeitada.

**Automatizável.** Comparar caminhos e hashes, verificar respostas HTTP e recolher erros. A substituição, a confirmação das permissões e a análise dos avisos são do maintainer.

**Aceitação.** Guardar inventário, versões, resultados do Plugin Check e evidência antes e depois. Exigir identidade integral, configuração preservada, compatibilidade mínima, ausência de erros e justificação dos avisos. Interromper antes da MC8.7.3 perante regressão ou risco por esclarecer. Para recuperar a instalação anterior, restaurar a cópia coerente dos ficheiros e da base de dados.

## MC8.7.3 — Atualização controlada no PTISP

**Precondições.** MC8.7.2 aprovada e autorização do maintainer para intervir apenas em `tgb-test.portasdecoimbra.pt`. Confirmar a identidade do site, a versão e os ficheiros atuais. Consultar a [evidência MC7-C](../../evidence/mc7-host-c.md). Não instalar o instrumento MC7 nem repetir a campanha de capacidade.

**Maintainer.**

1. Confirmar que os dez calendários sintéticos continuam disponíveis, autorizados e dentro do horizonte de publicação. Escolher uma data com dez eventos simultâneos e intervalos curtos. Registar as fontes, os horários, as contagens elegíveis e a cobertura atual. A contagem histórica de 5 000 não é uma precondição. Se a amostra for insuficiente, suspender o reteste de densidade até dispor de dados fictícios adequados.
2. Guardar uma cópia privada restaurável dos ficheiros e da base de dados. Registar seleções, autorizações, validade, intervalo, atualização a pedido, estado do WP-Cron e identificadores públicos de referência. Confirmar que não há sincronização ativa.
3. Verificar o SHA-256 e substituir o plugin pelo ZIP como no Local. Confirmar a árvore no alojamento, limpar caches de página e recursos de teste, e comparar o estado anterior e posterior. Não alterar limites.
4. Observar uma atualização automática com tráfego normal após o intervalo configurado. Registar a evolução dos horários por fonte e distinguir WP-Cron de atualização a pedido quando houver evidência. Executar depois uma sincronização manual e verificar o diagnóstico, a cobertura e a recuperação. Confirmar a seleção pública e o âmbito editorial da federação.

**Automatizável.** Comparação de ficheiros, contagens e cabeçalhos. A autorização, a atualização e a observação do agendamento exigem o maintainer.

**Aceitação.** Guardar estado antes e depois, horários e resultados. Exigir configuração preservada, uma tarefa agendada, caches coerentes com a validade, sincronizações confirmadas e ausência de exposição indevida. Se a origem de uma atualização for ambígua, marcar a origem como não verificada. Parar perante perda de configuração, falhas persistentes ou fontes indevidamente públicas.

## MC8.7.4 — Validação visual e funcional

**Precondições.** Candidata verificada, dados elegíveis e páginas de teste identificadas. Usar Twenty Twenty-Four e uma instalação Divi não produtiva. Registar a indisponibilidade de qualquer ambiente.

**Maintainer.**

1. Comparar Classic com as capturas anteriores, usando a mesma data, largura e densidade. Repetir com Monarch Yellow e Pulse Green pelos problemas de contraste, e Breezy Emerald pela data ativa. Esta amostra complementa as 18 paletas automatizadas. Guardar capturas comparáveis antes e depois.
2. Percorrer mês, semana, dia e lista em ecrã largo e coluna estreita. Confirmar a leitura de eventos curtos, de dia inteiro, parcialmente sobrepostos e dez simultâneos. Verificar a altura da grelha, o deslocamento horizontal limitado à grelha e a ausência de sobreposição ou extravasamento. Conferir os títulos e as fontes dos eventos ocultos no controlo de eventos adicionais e na lista do período.
3. Abrir o mesmo evento pela grelha e pela lista. Confirmar os detalhes e o regresso do foco. Desativar detalhes e seletor de vistas e confirmar a leitura de todos os eventos na lista do período. Testar duas instâncias na mesma página.
4. Comparar Agenda e Próximos eventos nos modos dinâmico e servidor. Verificar ordem, limites, homónimos, fontes com cores iguais, seleção individual e combinada e títulos extensos. Conferir a alternativa incorporada e a autónoma. Desativar JavaScript e confirmar acesso imediato sem indicador de carregamento persistente.
5. Em ambiente isolado, observar cobertura parcial com uma fonte indisponível e posterior recuperação. Distinguir cobertura parcial, truncagem e ausência de dados. Confirmar que o feed respeita a autorização editorial e a vista pública. Verificar que a revogação da autorização de federação preserva a publicação local.
6. Em Diagnósticos, consultar dez fontes, identificar problemas, abrir relatórios e distinguir sincronização, remoção e limpeza da cache. Verificar os indicadores recuperados e a designação dos limites. Testar o gerador com seleção vazia, uma fonte e todas as fontes. Copiar os três códigos para a área de transferência real e colar num editor de texto. Confirmar que só a seleção explícita fixa identificadores.

**Automatizável.** Contagens, comparação de identificadores, respostas e geometria. A legibilidade, a facilidade de utilização e a integração com o construtor exigem revisão humana.

**Aceitação.** Guardar a comparação visual P0, os resultados por tema e dispositivo e os registos de UAT-003, UAT-004 e UAT-006. Exigir leitura e acesso a todos os eventos da amostra, estados coerentes e seleção correta. Interromper perante bloqueio P0 ou P1, exposição indevida ou perda de informação.

## MC8.7.5 — Acessibilidade manual

**Precondições.** Windows com navegador atualizado, teclado e, se disponível, NVDA com Firefox. Preparar um dispositivo tátil físico. Registar versões e ferramentas indisponíveis. Usar a [matriz MC8.6](../../evidence/mc8-accessibility.md) como referência.

**Maintainer.**

1. Sem rato, usar Tab, Shift+Tab, Enter, Espaço e Escape. Percorrer navegação, vistas, relatórios, formulários, seleção e cópia. Verificar foco visível, ordem, ausência de armadilhas e visibilidade sob cabeçalhos fixos.
2. Com NVDA, percorrer títulos, regiões, listas e controlos. Registar os nomes, funções e estados ouvidos. Expandir e recolher relatórios. Abrir o painel de eventos adicionais e o diálogo. Verificar o fecho em ordem inversa e o regresso do foco. Repetir pela lista do período.
3. Observar os anúncios de carregamento, vazio, cobertura parcial, falha, recuperação, expiração, erro de validação e cópia. Registar omissões e repetições. A árvore de acessibilidade do navegador não substitui esta escuta.
4. Usar a ampliação real do navegador a 200% e 400%. Testar também a ampliação apenas do texto a 200% no Firefox. Registar a largura resultante. Verificar reflow a 320 píxeis CSS e acesso à alternativa linear. Ativar contraste elevado e movimento reduzido. Medir ícones, contornos e indicadores essenciais face às cores adjacentes, com referência de 3:1.
5. No dispositivo físico, executar os mesmos percursos com toque. Confirmar o acesso aos eventos curtos pela lista e a ausência de ativações acidentais em controlos adjacentes.

**Automatizável.** Geometria, amostragem de contraste e árvore de acessibilidade. A fala, a ampliação real, o toque e o impacto do tema exigem observação humana.

**Aceitação.** Guardar evidência por critério, ferramenta e ambiente. Assinalar como não verificado o que não pôde ser observado. Parar perante tarefa essencial inacessível, perda de foco ou outra barreira P0 ou P1. A decisão não constitui certificação WCAG.

## MC8.7.6 — Decisão do maintainer

**Precondições.** Reunir a identidade da candidata, os registos das etapas anteriores, as comparações P0 e os resultados do Plugin Check. Confirmar que a árvore ensaiada corresponde à que será avaliada.

**Tarefas.** Consolidar automaticamente as contagens e os resultados. O maintainer revê as falhas, as verificações em falta e os riscos residuais. UAT-001 e UAT-002 permanecem encerradas. UAT-003, UAT-004 e UAT-006 têm aceitação provisória. UAT-005 aguarda identificação, sem descrição ou resolução confirmada.

**Aceitação.** Registar decisão, data, árvore, SHA-256, evidências e tratamento das pendências. Exigir o reteste visual P0, acesso sem JavaScript, preservação da publicação e das autorizações, verificação de acessibilidade e decisão explícita sobre lacunas. Qualquer P0 ou P1 por resolver bloqueia a aceitação e a publicação. Corrigir e repetir os ensaios afetados se a árvore mudar.

**Distribuição.** A aceitação da MC8 não autoriza a publicação. A reversão no PTISP continua pendente como requisito separado. Preservar as cópias anteriores à atualização e reservar uma janela própria depois de recolher as evidências. Seguir a [MC7, secção 6](aceitacao-mc7.md#6-ciclo-de-vida-e-reversão). Para regressar à 1.0.1, exigir uma cópia coerente da instalação singular ou uma conversão previamente validada num ambiente isolado. A cópia da MC7 com catálogo ativo só permite repor esse estado. Verificar configuração, cache e IDs após a recuperação. A distribuição exige decisão expressa posterior do maintainer.
