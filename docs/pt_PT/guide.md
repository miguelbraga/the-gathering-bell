# Instalação e utilização — 1.1.0

Consulta a [referência técnica completa](reference.txt) para parâmetros, API, cache e desinstalação. Começa numa instalação descartável de testes com eventos fictícios. O autor confirmou a compatibilidade mínima em WordPress 6.4 / PHP 8.2.29.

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

Indica um caminho absoluto do sistema de ficheiros para um ficheiro regular e legível pelo PHP. Em Windows, podes usar, por exemplo, `C:/site-private/google-calendar.json`. São rejeitados caminhos relativos, wrappers PHP, caminhos UNC explícitos e caminhos de dispositivos. Mantém o caminho configurado e o destino resolvido fora da instalação WordPress e de todas as raízes públicas.

Num alojamento partilhado, confirma a raiz pública com o fornecedor. Se o servidor HTTP não fornecer `DOCUMENT_ROOT`, ou se o WP-CLI ou o cron executado por CLI receberem um valor ausente ou vazio, indica a diretoria pública real no `wp-config.php`:

```php
define('GATHERING_BELL_PUBLIC_ROOT', '/home/UTILIZADOR/public_html');
```

O PHP tem de conseguir verificar a diretoria. Esta é avaliada juntamente com o WordPress e qualquer raiz pública conhecida do servidor. Em HTTP, incluindo no WP-Cron acionado por HTTP, um `DOCUMENT_ROOT` presente mas vazio, inválido ou inacessível bloqueia a leitura, mesmo com a constante. Em CLI, só a ausência ou o valor vazio equivalem a omissão. Restringe as permissões do ficheiro e das diretorias superiores. Cabe ao administrador verificar outros virtual hosts, aliases, ligações a partir de locais públicos (incluindo hard links), unidades mapeadas, montagens remotas e aliases de armazenamento. O PHP não consegue detetar todos estes casos de forma fiável nem comprovar que o ficheiro esteja protegido do acesso HTTP ou que o armazenamento seja fisicamente local.

Carrega o **ZIP instalável**, não o pacote de desenvolvimento. Ativa, acede a The Gathering Bell → Definições, introduz o ID e guarda. Em Diagnóstico, seleciona Sincronizar agora. Confirma o sucesso e a contagem de eventos. Mantém o WP-Cron nativo ativo. Não necessitas de Composer, cron externo ou chave de API para o navegador. Escolhe o tema, paleta e indicador em Apresentação; o método em Integração; gera a sintaxe em Shortcodes.

```text
[gathering_bell_calendar view="month"]
[gathering_bell_agenda days="30"]
[gathering_bell_upcoming limit="5" days="7"]
```

Usa um bloco Shortcode ou módulo compatível. Recomenda-se o modo dinâmico com cache integral. Exclui `/wp-json/the-gathering-bell/v1/*`, `/wp-json/the-gathering-bell/federation/v1/*`, alternativa pública `admin-post.php`, e URLs equivalentes `rest_route`. Exclui todas as páginas em modo servidor. Limpa caches antigas de páginas e recursos após configuração/atualizações. Testa criação, alteração, eliminação e marcação privada de eventos no Google e verifica a agenda após sincronização sem limpar a cache das páginas.

### Vários calendários

A configuração inicial usa um calendário. Para adicionar outros, guarda uma cópia conjunta dos ficheiros e da base de dados e confirma a migração opcional em Definições. A migração limpa a cache. A fonte original continua predefinida. Partilha cada calendário de divulgação com a mesma conta de leitura, autoriza a publicação e escolhe a vista pública. Sincroniza em Diagnósticos. Consulta a [referência técnica](reference.txt) para a seleção, a federação e a reversão.

### Divi 4.27.9

Insere o shortcode num módulo **Texto**, guarda e verifica a página publicada. No ambiente ensaiado com o Divi 4.27.9, o módulo Texto apresentou o calendário, a agenda e os próximos eventos. O módulo **Código** não apresentou o calendário gráfico, embora as duas listas tenham funcionado. Se o calendário estiver ausente, transfere o shortcode para o módulo Texto e limpa a cache da página. Esta observação refere-se à versão ensaiada.

## Resolução de problemas
| Sintoma | Verificação |
|---|---|
| Sem eventos | ID, papel reader, sucesso da sincronização, horizonte e filtros; uma agenda vazia pode ser válida. |
| Erro de autorização | Caminho/permissões do JSON, API ativa, conta de serviço correta, papel reader e política Workspace; nunca envies a chave real para suporte. |
| Eventos desatualizados | Data no diagnóstico, WP-Cron, atualização a pedido, no-store da REST API e exclusões da cache. Uma página aberta pode expirar e retirar os eventos. |
| Idioma/hora errados | Idioma do site/utilizador, fuso horário e formatos WordPress. Os títulos não são traduzidos. |
| Atualização | Faz uma cópia de segurança e confirma as definições e os shortcodes canónicos após atualizar. |

Revê os conteúdos antes da publicação. Mantém a agenda interna privada e não partilhada. Em caso de divulgação acidental de dados sensíveis, retira-os, força a sincronização, verifica a REST API e limpa caches indevidas. Não é possível revogar informação já recebida. Não se alega certificação RGPD ou WCAG. Para desinstalar, consulta a referência; elimina definições apenas quando pretenderes remover definitivamente o plugin.

## Desinstalação e instalação de raiz
As definições são preservadas por defeito. Para as eliminar explicitamente, segue a referência técnica, incluindo a constante no wp-config.php e os cuidados com uma sincronização ativa. O aviso de eliminação apresentado pelo WordPress pode indicar que os dados serão apagados mesmo quando as definições são preservadas. A limpeza efetiva segue a política acima. Para testar uma instalação de raiz, utiliza um ambiente novo sem definições do The Gathering Bell nem constante de ID do calendário.
