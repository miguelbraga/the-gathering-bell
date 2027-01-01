THE GATHERING BELL 1.1.0 — Calendário Pastoral Católico
Autor: Miguel Braga (WordPress.org: miguelbraga) | GPL-2.0-or-later | Versão 1.1.0
Código-fonte e documentação: https://github.com/miguelbraga/the-gathering-bell

Publicação de uma agenda a partir de um ou mais calendários Google dedicados à divulgação, partilhados com a mesma conta de serviço (reader). Não ligar a agenda pastoral interna. Testar com dados fictícios antes da utilização em produção. WordPress 6.4+, PHP 8.2+, OpenSSL, MySQL/MariaDB. Sem Composer, SSH ou Cron externo. O FullCalendar 7.1.5 e os cinco temas permanecem incluídos localmente. A ativação em rede multisite não é suportada.

INSTALAÇÃO NOVA
1. Criar calendário destinado à divulgação, separado da agenda interna. Ativar Google Calendar API no Google Cloud, criar Service Account dedicada, gerar JSON e partilhar apenas o calendário de divulgação com a permissão reader.
2. Guardar o JSON fora da raiz pública e da instalação WordPress, com permissões restritas. Nunca o enviar para a biblioteca multimédia. No wp-config.php, antes do carregamento do WordPress:
   define('GATHERING_BELL_GOOGLE_CREDENTIALS', '/home/UTILIZADOR/private/google-calendar.json');
3. Instalar o ZIP, ativar e definir o ID do calendário em The Gathering Bell > Definições. Guardar e sincronizar manualmente no Diagnóstico. Manter o WP-Cron nativo.
4. Configurar Apresentação e Integração. Inserir shortcodes e verificar exclusões da cache.
5. Para usar vários calendários, confirmar a migração em Definições. A migração limpa a cache e mantém o calendário inicial como predefinido. Partilhar cada calendário com a mesma conta de leitura, autorizar a publicação, escolher a vista pública e sincronizar. A publicação pode ficar temporariamente indisponível.

ATUALIZAÇÃO
Antes de atualizar o The Gathering Bell, faz uma cópia de segurança. As definições próprias são mantidas. Usa os três shortcodes canónicos e revê as exclusões de cache. O The Gathering Bell não importa nem elimina configurações, conteúdos, credenciais ou tarefas de outros plugins.

SHORTCODES
[gathering_bell_agenda]
[gathering_bell_agenda days="7" limit="20"]
[gathering_bell_upcoming limit="5" days="30"]
[gathering_bell_calendar]
[gathering_bell_calendar view="week" mobile="list"]
[gathering_bell_calendar view="day" height="650" navigation="no" view_selector="no" details="no"]
Listas: days=1..366, incluindo hoje, ou 0/omisso para horizonte disponível; limit=1..500 (lista geral 100, próximos eventos conforme definição). Inclui eventos em curso; exclui terminados. Calendário: view=month|week|day|list; mobile=list|month|same; height=auto|300..1200; navigation, view_selector, details=yes|no. Vista móvel selecionada inicialmente abaixo de 640px. Navegação apenas no horizonte futuro disponível.
Todos: loading=dynamic|server; last_sync=yes|no; status=yes|no; sync_format=absolute|relative|both; sync_alignment=left|center|right. Sem valor, prevalecem as definições globais quando aplicável. Identificadores ingleses independentes do idioma. Os atributos são aceites em inglês e português. Em conflito, os ingleses prevalecem.
O gerador permite restringir a vista pública com sources. Sem seleção, o shortcode acompanha a vista pública atual. Com seleção, os identificadores ficam fixos e têm de continuar autorizados.

SINCRONIZAÇÃO, PRIVACIDADE E CACHE
WP-Cron nativo, atualização a pedido e manual. Intervalo 1,5,10,15,30 min; validade máxima 5,15,30,60 min (nunca inferior ao intervalo); horizonte 1,3,6,12 meses. A última sincronização bem-sucedida determina a atualidade dos eventos, não a hora da visita. Em falha temporária, a última cópia válida pode ser usada até à expiração original. HTTP 401/403/404, OAuth 400, configuração de credenciais inválida ou papel diferente de reader suprimem a cópia no pedido que observa a falha e levam a uma tentativa de invalidar a cópia e o token. Se a invalidação não for gravada, outros pedidos podem apresentar a cópia até à expiração original ou a uma invalidação confirmada. Não há revogação instantânea entre consultas. Com JavaScript ativo, os eventos são retirados da apresentação e dos detalhes ao expirar a cache, mesmo com o rodapé oculto. Respostas sem cabeçalho de sincronização válido são rejeitadas. Isto não elimina informação já recebida, copiada ou armazenada pelo visitante. Sem JavaScript, ou na lista HTML alternativa independente (estática), não é possível retirar automaticamente os eventos de uma página aberta. Os dados públicos dos eventos incluem título, início, fim, indicação de dia inteiro, local, expressões de data e hora e identificador opaco do evento. As respostas públicas também podem incluir o nome editorial, a cor e o identificador opaco de cada fonte publicada. O identificador da fonte é gerado pelo plugin e não corresponde ao ID do Google Calendar. Eventos privados, confidenciais, não confirmados e de tipos não convencionais são excluídos. Não são publicados convidados, descrições, organizadores, notas, credenciais ou tokens. Proteger backups; a utilização do plugin não garante por si o cumprimento do RGPD.

O modo dinâmico não incorpora dados de eventos no HTML; obtém-nos pela REST API. O modo servidor exige exclusão da página da cache integral. Excluir /wp-json/the-gathering-bell/v1/* e admin-post.php da cache/CDN. Excluir ainda os pedidos rest_route correspondentes caso sejam utilizados. Verificar Cache-Control: no-store. Limpar cache após alterações às definições, shortcodes ou versão. Atualizações de eventos não exigem limpar cache da página em modo dinâmico, desde que os endpoints não estejam em cache. A atualização periódica (0,1,5,10,15 min) é suspensa nos separadores ocultos. A lista alternativa sem JS é uma página HTML independente, também a excluir da cache.

REST API V1
GET /wp-json/the-gathering-bell/v1/events?start=2026-12-01&end=2027-01-01 (93 dias no máximo, fim exclusivo)
GET /wp-json/the-gathering-bell/v1/upcoming?days=7&limit=5
GET /wp-json/the-gathering-bell/v1/info
Estrutura JSON anterior preservada: id, title, start, end, allDay, extendedProps (location, dateLabel). Datas ISO/RFC3339 independentes do idioma; labels localizados. 400 para parâmetros inválidos, 503 sem cache válida, [] para ausência de eventos. Cabeçalho X-TGB-Sync: at, label, age, fresh_for, valid_for, state. /info inclui sync ou null sem iniciar consulta Google. CORS não equivale a autenticação: a API é pública. Uma consulta válida à lista pode provocar uma atualização limitada quando a atualização a pedido está ativa. A API não disponibiliza operações de escrita.
A seleção de fontes só pode restringir a vista pública. X-TGB-Coverage indica a cobertura e X-TGB-Truncated assinala o limite de resultados. A exportação em /wp-json/the-gathering-bell/federation/v1/events inclui apenas fontes públicas com autorização explícita de federação.

IDIOMAS
Inglês como idioma original, tradução pt_PT incluída. Seleção pelo WordPress, incluindo idioma pessoal do administrador. FullCalendar acompanha o idioma da página. Datas/horas respeitam os formatos do WordPress e o fuso do plugin. Os títulos e locais vindos do Google e o nome personalizado da agenda não são traduzidos. Ficheiros POT, PO, MO e JSON em languages. Alterações de idioma podem exigir limpeza da cache. Ainda não foi validada a integração com Loco Translate nem com os pacotes de idiomas do WordPress.org.

PRIVACIDADE
Utilize um calendário Google dedicado à publicação, partilhado apenas com uma conta de serviço com acesso de leitura. O WordPress guarda uma cópia dos eventos elegíveis e pode conservar um token de acesso temporário e diagnósticos. Tokens expirados e registos anteriores podem permanecer no armazenamento ou em cópias de segurança até serem substituídos ou limpos. Os títulos e locais podem conter dados pessoais. O editor da política de privacidade do WordPress disponibiliza texto sugerido para o responsável do sítio rever e adaptar.

Uma consulta válida à lista pública pode iniciar uma atualização limitada quando a atualização a pedido está ativa. /info apenas consulta o estado. Perante uma revogação observada, o pedido em curso não apresenta a cópia. Se a invalidação não puder ser gravada, outros pedidos poderão apresentar a cópia anterior até à expiração original ou a uma invalidação confirmada.

SERVIÇOS EXTERNOS E LICENÇAS
O servidor utiliza https://oauth2.googleapis.com/token e https://www.googleapis.com/calendar/v3/ com a chave configurada pelo administrador. Aplicam-se os termos e política de privacidade da Google (https://developers.google.com/terms e https://policies.google.com/privacy). Não há telemetria nem plataforma intermediária. Licença GPL-2.0-or-later; licença FullCalendar incluída. Os 32 recursos correspondem ao arquivo FullCalendar fornecido para o projeto. Fontes oficiais: https://github.com/fullcalendar/fullcalendar/releases/tag/v7.1.5 e https://fullcalendar.io/license . O autor confirma ter descarregado o arquivo original diretamente do repositório oficial online. O SHA-256 local consta de THIRD-PARTY-NOTICES.txt; não foi verificada uma assinatura autenticada do fornecedor. As versões e os avisos legais das dependências de execução identificadas foram verificados; consultar THIRD-PARTY-NOTICES.txt. Não foi reproduzida independentemente a compilação do fornecedor.

LIMITAÇÕES
Os testes isolados usam funções WordPress e respostas HTTP simuladas e Chromium real. Verificar a integração no tema e no construtor do sítio. A validação de acessibilidade é parcial. Os requisitos mínimos não são recomendações de segurança para produção. Utilizar WordPress e PHP atualizados e com suporte.


DESINSTALAÇÃO E RECUPERAÇÃO
Desativar antes de eliminar e aguardar o fim de qualquer sincronização (pelo menos os 120 segundos de validade do bloqueio, em caso de dúvida). Em instalações simples, a desinstalação elimina a tarefa própria, cache, diagnóstico, token e bloqueio expirado, preservando as definições por defeito. Para remover também as definições, colocar define('GATHERING_BELL_DELETE_DATA_ON_UNINSTALL', true); no wp-config.php antes de eliminar, retirando a constante depois. Se houver um bloqueio ativo, a limpeza é interrompida; reinstalar, desativar, aguardar e eliminar novamente. Não existe limpeza automática de toda a rede multisite. Nunca são eliminados ficheiros de credenciais, dados do Google Calendar, configurações de outros plugins ou wp-config.php. Para reverter para 1.0.1, interromper a publicação, aguardar o fim das sincronizações e restaurar em conjunto os ficheiros e a base de dados da cópia anterior à atualização. Não substituir apenas os ficheiros sobre um catálogo ativo.

O aviso de eliminação apresentado pelo WordPress pode indicar que os dados serão apagados mesmo quando as definições são preservadas. A limpeza efetiva segue a política acima. Para testar uma instalação realmente limpa, utiliza um ambiente novo sem definições do The Gathering Bell nem constante de ID do calendário.

ALTERAÇÕES 0.9.0
Expiração efetiva dos eventos no navegador, mesmo com o rodapé oculto; rejeição de metadados inválidos; reforço da autenticação e validação de respostas Google; revisão de nonces, escapes e comentários de tradução; CSS da alternativa HTML carregado pelo WordPress; redução do trabalho de formatação REST; desinstalação controlada. Mantêm-se os shortcodes, opções, contrato REST e FullCalendar 7.1.5. Os sistemas de cache/CDN devem continuar a excluir os endpoints e as páginas em modo servidor. Limites de tráfego ao nível do servidor poderão ser necessários; não foi introduzido um limitador de pedidos PHP por IP.

ALTERAÇÕES 0.9.1
Registo do ambiente de testes WordPress 7.2 / PHP 8.4; justificação da constante DONOTCACHEPAGE; limites explícitos de 250 itens por página Google e 5000 por snapshot; remoção de eventos em falha de pedidos dinâmicos; consideração do cabeçalho HTTP Age na validade; melhoria da gestão do foco de teclado. A versão 0.9.1 foi validada pelo autor.


ALTERAÇÕES 1.1.0
Gestão opcional de vários calendários, sincronização por fonte, seleção pública e exportação facultativa para federação. Melhorias na legibilidade das vistas densas, listas, alternativas HTML, diagnóstico e navegação por teclado.

ALTERAÇÕES 1.0.1
Reforço da validação do calendário, das credenciais, dos métodos administrativos e do CORS. Coordenação da publicação e da revogação entre sincronizações concorrentes. Orientações de privacidade em ambos os idiomas. Substituir shortcodes antigos pelos identificadores canónicos documentados.

ALTERAÇÕES 1.0.0
Correção do cabeçalho MO português para WordPress 6.4, avisos legais verificados e documentação atualizada. Sem novas funcionalidades. A vista Lista do calendário gráfico adapta-se a contentores com menos de 640 píxeis CSS: data acima dos eventos, hora acima do título, títulos e locais com quebra de linha e barra de navegação ajustável. Espaçamento uniforme: 24 px acima da data, 8 px entre o cabeçalho e a lista de eventos, 12 px entre eventos e 16 px de margem lateral; separador entre dias preservado. 

ALTERAÇÕES 0.9.2
Deteção de falhas de escrita do snapshot de eventos na base de dados, diagnóstico correto da falha e preservação da última cache válida até à expiração. Um snapshot idêntico já persistido continua a ser aceite. Registo da proveniência do FullCalendar confirmada pelo autor e dos resultados da validação da 0.9.1. Sem alterações aos shortcodes, configurações, REST API ou bibliotecas.

NOTAS DE VALIDAÇÃO OPERACIONAL
Consultar THIRD-PARTY-NOTICES.txt: inventário e avisos legais originais das dependências de execução identificadas. A compilação original não foi reproduzida independentemente. Limitar tráfego ao nível do servidor/CDN/WAF nos namespaces REST e na alternativa pública, incluindo variantes rest_route. Não armazenar essas respostas em cache; preservar no-store, testar os limites com tráfego realista e não bloquear a atualização normal. Não existe limitador por IP na base de dados. Em ambiente de testes, validar navegação por teclado, foco após repetição/expiração, leitores de ecrã, ampliação/refluxo e contraste no tema real. Testar a desinstalação com e sem a constante de remoção explícita numa instalação descartável, preservando opções e tarefas alheias.
