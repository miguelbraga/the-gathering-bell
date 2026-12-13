# Instalação e utilização — 1.0.0

Consulta a [referência técnica completa](reference.txt) para parâmetros, API, migração, cache e desinstalação. Começa numa instalação descartável de testes com eventos fictícios. O autor confirmou a compatibilidade mínima em WordPress 6.4 / PHP 8.2.29.

## Preparar o Google Calendar
1. Numa conta controlada pela instituição, cria um calendário de divulgação separado da agenda pastoral interna. Atribui permissões de edição às contas individuais dos colaboradores. Introduz apenas eventos públicos.
2. Na [Google Cloud Console](https://console.cloud.google.com/), cria ou seleciona um projeto dedicado, ativa a Google Calendar API e cria uma conta de serviço em IAM e administração. Não atribuas delegação ao nível do domínio nem acessos desnecessários. Cria uma chave JSON se a política da organização permitir. Se houver restrições à criação ou partilha, pede uma configuração aprovada ao administrador Workspace; não tornes o calendário público nem enfraqueças políticas.
3. Partilha apenas o calendário de divulgação com o endereço da conta de serviço, com a permissão **Ver todos os detalhes dos eventos** (reader), nunca como editor ou proprietário. Copia o ID em Integrar calendário. Mantém o calendário privado.
4. Guarda o JSON fora do WordPress e de todas as diretorias públicas, com permissões restritas (0600 quando exequível e legível pelo PHP). Nunca o coloques na biblioteca multimédia ou no repositório. Protege as cópias de segurança. [Partilha](https://developers.google.com/workspace/calendar/api/concepts/sharing) · [Contas de serviço](https://developers.google.com/identity/protocols/oauth2/service-account).

## Instalar no WordPress
Faz uma cópia de segurança. Acrescenta ao wp-config.php, antes do carregamento do WordPress, utilizando o caminho privado real:

```php
define('GATHERING_BELL_GOOGLE_CREDENTIALS', '/home/UTILIZADOR/private/google-calendar.json');
```

Carrega o **ZIP instalável**, não o pacote de desenvolvimento. Ativa, acede a The Gathering Bell → Definições, introduz o ID e guarda. Em Diagnóstico, seleciona Sincronizar agora. Confirma o sucesso e a contagem de eventos. Mantém o WP-Cron nativo ativo. Não necessitas de Composer, cron externo ou chave de API para o navegador. Escolhe o tema, paleta e indicador em Apresentação; o método em Integração; gera a sintaxe em Shortcodes.

```text
[gathering_bell_calendar view="month"]
[gathering_bell_agenda days="30"]
[gathering_bell_upcoming limit="5" days="7"]
```

Usa um bloco Shortcode ou módulo compatível. Recomenda-se o modo dinâmico com cache integral. Exclui `/wp-json/the-gathering-bell/v1/*`, alternativa pública `admin-post.php`, URLs equivalentes `rest_route` e namespace REST legado nas instalações migradas. Exclui todas as páginas em modo servidor. Limpa caches antigas de páginas e recursos após configuração/atualizações. Testa criação, alteração, eliminação e marcação privada de eventos no Google e verifica a agenda após sincronização sem limpar a cache das páginas.

## Resolução de problemas
| Sintoma | Verificação |
|---|---|
| Sem eventos | ID, papel reader, sucesso da sincronização, horizonte e filtros; uma agenda vazia pode ser válida. |
| Erro de autorização | Caminho/permissões do JSON, API ativa, conta de serviço correta, papel reader e política Workspace; nunca envies a chave real para suporte. |
| Eventos desatualizados | Data no diagnóstico, WP-Cron, atualização a pedido, no-store da REST API e exclusões da cache. Uma página aberta pode expirar e retirar os eventos. |
| Idioma/hora errados | Idioma do site/utilizador, fuso horário e formatos WordPress. Os títulos não são traduzidos. |
| Migração | Desativa primeiro o plugin antigo; segue a referência de migração e recuperação. Não apagues o anterior sem assegurar a recuperação. |

Revê os conteúdos antes da publicação. Mantém a agenda interna privada e não partilhada. Em caso de divulgação acidental de dados sensíveis, retira-os, força a sincronização, verifica a REST API e limpa caches indevidas. Não é possível revogar informação já recebida. Não se alega certificação RGPD ou WCAG. Para desinstalar, consulta a referência; elimina definições apenas quando pretenderes remover definitivamente o plugin.

## Desinstalação e instalação de raiz
As definições são preservadas por defeito. Para as eliminar explicitamente, segue a referência técnica, incluindo a constante no wp-config.php e os cuidados com uma sincronização ativa. O aviso de eliminação apresentado pelo WordPress pode indicar que os dados serão apagados mesmo quando as definições são preservadas. A limpeza efetiva segue a política acima. Numa instalação migrada, a ativação seguinte pode voltar a importar as definições da Agenda Paroquial, mesmo após a remoção explícita das definições do The Gathering Bell. Para uma instalação realmente limpa, utiliza um ambiente novo de testes, sem opções legadas nem constantes que forneçam o ID do calendário. Numa instalação existente, efetua uma cópia de segurança da base de dados e confirma que a Agenda Paroquial já não é necessária antes de remover deliberadamente as três opções legadas (apgc_settings, apgc_display_settings, apgc_integration_settings). Não elimines estas opções numa atualização normal.
