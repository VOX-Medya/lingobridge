# Lingobridge – Tradutor com IA para WPML

[English](README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Español](README.es.md) · [Italiano](README.it.md) · **Português (Brasil)** · [Русский](README.ru.md) · [العربية](README.ar.md)

**[Baixar no WordPress.org](https://wordpress.org/plugins/lingobridge/)**

> **Requer WPML.** O Lingobridge é um complemento de tradução para o plugin WPML Multilingual CMS. Ele preenche os idiomas do seu site WPML com traduções por IA ou automáticas e não funciona sem o WPML, que você instala e licencia por conta própria.

Traduza um site WordPress pronto para novos idiomas de uma só vez: páginas e posts, Elementor, blocos do Gutenberg, campos do ACF, dados do Yoast SEO / All in One SEO / Rank Math, slugs de URL, categorias, menus, imagens, produtos do WooCommerce, formulários e os textos do site do WPML String Translation. O Lingobridge usa a sua própria instalação do WPML e a sua própria chave de API de tradução. Ele é gratuito e de código aberto (GPL-2.0-or-later): todos os recursos estão incluídos e não existe versão paga.

> **Versão 2.0.0.** Faça um backup completo antes de traduzir um site no ar e traduza primeiro uma página como teste.

---

## Sumário

- [Por que o Lingobridge](#por-que-o-lingobridge)
- [O que é traduzido](#o-que-é-traduzido)
- [Serviços de tradução](#serviços-de-tradução)
- [Requisitos](#requisitos)
- [Instalação](#instalação)
- [Início rápido](#início-rápido)
- [Configurações](#configurações)
- [Traduções existentes e slugs de URL](#traduções-existentes-e-slugs-de-url)
- [Memória de tradução](#memória-de-tradução)
- [WP-CLI](#wp-cli)
- [Configuração no wp-config.php](#configuração-no-wp-configphp)
- [Segurança e privacidade](#segurança-e-privacidade)
- [Idiomas da interface](#idiomas-da-interface)
- [Problemas conhecidos e limites](#problemas-conhecidos-e-limites)
- [Estendendo o Lingobridge](#estendendo-o-lingobridge)
- [Desenvolvimento](#desenvolvimento)
- [Estrutura do projeto](#estrutura-do-projeto)
- [Contribuição, segurança, suporte](#contribuição-segurança-suporte)
- [Licença e marcas registradas](#licença-e-marcas-registradas)

---

## Por que o Lingobridge

O WPML é muito bom em armazenar e entregar traduções: seletores de idioma, tags hreflang, URLs traduzidas e sitemaps. A parte demorada é levar um site pronto *para* um novo idioma. É essa parte que o Lingobridge faz:

- **Um único assistente.** Verifique a configuração → escolha os idiomas e o conteúdo → traduza uma página como teste → traduza o site inteiro em segundo plano → publique os rascunhos com um clique.
- **Nada quebrado é gravado.** Marcação, links, shortcodes, comentários de bloco, variáveis de SEO e as suas palavras protegidas são substituídos por marcadores antes da tradução e conferidos depois. Se algo estiver faltando ou tiver sido adicionado, o item falha e a página fica como estava.
- **Suas chaves, seus custos.** O conteúdo vai direto do seu servidor para o serviço que você escolher. Sem conta, sem créditos, sem dados enviados ao autor do plugin.
- **Feito para sites reais.** Layouts do Elementor, campos aninhados do ACF, plugins de SEO, lojas, formulários e menus são tratados por adaptadores dedicados, e não traduzindo HTML bruto e torcendo para dar certo.

## O que é traduzido

| Área | Detalhes |
| --- | --- |
| Posts e páginas | Todos os tipos de post que o WPML traduz: título, conteúdo, resumo. As páginas ascendentes vêm antes das descendentes, para que a árvore de páginas fique intacta. |
| Editor de blocos | O conteúdo é traduzido como HTML; o texto dentro das configurações dos blocos (rótulos, placeholders, textos alternativos, botões) também é traduzido. |
| Elementor | Widgets, modelos, widgets globais, widgets atômicos do Elementor 4; os links internos apontam para as páginas traduzidas. |
| ACF | Campos de texto, área de texto, WYSIWYG e link, inclusive dentro de repetidores, grupos e conteúdo flexível. Os campos que o WPML copia ou ignora ficam a cargo do WPML. |
| Campos personalizados | Campos definidos como *Traduzir* (*Translate*) no WPML. |
| Yoast SEO | Título de SEO, meta descrição, frase-chave principal e frases-chave relacionadas, textos de Open Graph e X, título do breadcrumb, categoria principal, dados de SEO dos termos. |
| All in One SEO | Título de SEO, descrição, frases-chave, textos de redes sociais. |
| Rank Math | Título, descrição, palavras-chave, textos de redes sociais; as `%variables%` são mantidas. |
| Slugs de URL | A partir do título traduzido, em letras latinas, palavras em inglês para todos os idiomas ou o slug original. URLs publicadas nunca são alteradas. |
| Taxonomias | Categorias, tags e taxonomias personalizadas com hierarquia, descrições e dados de SEO. |
| Menus | Os itens apontam para as páginas e categorias traduzidas; os itens do seletor de idiomas do WPML não são copiados. |
| Textos do site | WPML String Translation: modelos de título de SEO, breadcrumbs, rótulos e opções do ACF, nomes de tipos de post, títulos de widgets, descrição do site, e-mails da loja, textos do WPForms e do Ninja Forms. |
| Imagens | WPML Media Translation: título, texto alternativo, legenda e descrição das imagens que o seu conteúdo usa; as páginas apontam para a cópia da imagem do idioma delas. |
| WooCommerce | Com o WooCommerce Multilingual: produtos, os atributos próprios do produto e as descrições das variações após a sincronização do WCML. |
| Formulários | Rótulos, botões, mensagens e e-mails do Contact Form 7 (tags de formulário e de e-mail mantidas), WPForms e Ninja Forms. |

## Serviços de tradução

| Serviço | Tipo | Observações |
| --- | --- | --- |
| OpenAI | Modelo de IA | Modelo padrão `gpt-4.1-mini`; qualquer modelo de chat pode ser informado. |
| Anthropic Claude | Modelo de IA | Padrão `claude-haiku-4-5`. |
| Google Gemini | Modelo de IA | Padrão `gemini-2.5-flash`. |
| OpenRouter | Gateway de IA | Muitos modelos com uma só chave. |
| DeepSeek, Mistral, Groq | Modelo de IA | APIs compatíveis com OpenAI. |
| Endpoint personalizado | Modelo de IA | Qualquer servidor compatível com OpenAI, por exemplo Ollama ou LM Studio (modelos locais, sem custo de API). |
| DeepL | Mecanismo de tradução | API Free e Pro; suporta formalidade. |
| Google Cloud Translation | Mecanismo de tradução | API v2. |
| LibreTranslate | Mecanismo de tradução | Servidor público ou auto-hospedado. |

Os modelos de IA também recebem a descrição do seu site e as instruções de tradução, para que possam seguir o seu tom e a sua terminologia. O DeepL usa essas informações apenas como contexto; o Google e o LibreTranslate as ignoram.

## Requisitos

- WordPress 6.5 ou mais recente (testado até a 7.2), PHP 7.4 ou mais recente (testado com 8.1 e 8.3)
- **WPML Multilingual CMS**, instalado, configurado e licenciado por você. O Lingobridge usa a API pública do WPML e não contém nenhum código do WPML.
- Complementos do WPML recomendados, conforme o que o seu site usa: String Translation (textos do site), Media Translation (imagens), WooCommerce Multilingual (loja), Yoast SEO Multilingual, ACFML.
- Uma chave de API de um dos serviços acima ou um servidor local compatível com OpenAI.
- Extensão `sodium` do PHP (incluída no PHP 7.2+) para o armazenamento criptografado das chaves.

## Instalação

**Pelo WordPress.org (recomendado).** Acesse *Plugins → Adicionar novo plugin*, pesquise *Lingobridge*, instale e ative. Você também pode baixá-lo na [página do WordPress.org](https://wordpress.org/plugins/lingobridge/).

**A partir de um ZIP de versão.** Baixe o ZIP, acesse *Plugins → Adicionar novo plugin → Enviar plugin*, envie o arquivo e ative.

**A partir deste repositório.**

```bash
cd wp-content/plugins
git clone https://github.com/VOX-Medya/lingobridge.git
wp plugin activate lingobridge
```

O plugin não tem dependências de execução; o `composer install` só é necessário para as ferramentas de desenvolvimento.

**Gerar um ZIP limpo** (sem testes e arquivos de desenvolvimento, usando o `.distignore`):

```bash
wp dist-archive . ../lingobridge.zip
```

## Início rápido

1. Configure o WPML e adicione os seus idiomas.
2. Abra **Lingobridge → Configurações** (*Settings*), escolha um serviço de tradução, informe a sua chave de API e clique em **Testar a conexão salva** (*Test saved connection*).
3. Se quiser, descreva o seu site (leitores, tom, termos preferidos) e liste as palavras que nunca devem ser traduzidas (nomes de marcas e produtos).
4. Abra **Lingobridge → Traduzir site** (*Translate site*):
   1. A verificação mostra se o WPML, os seus idiomas e o serviço estão prontos.
   2. Escolha os idiomas de destino e o conteúdo. Você vê quantos caracteres serão enviados.
   3. Traduza primeiro uma página e confira o resultado (são exibidos links para visualizar e editar).
   4. Inicie o trabalho. Primeiro vêm as categorias e as imagens, depois as páginas e os posts, depois os menus e os textos do site. Você pode fechar a tela; o trabalho continua em segundo plano. Pausar, retomar, interromper e tentar novamente estão sempre disponíveis.
5. Abra **Trabalhos e relatórios** (*Jobs & reports*), confira cada item e clique em **Publicar todos os rascunhos** (*Publish all drafts*).

## Configurações

| Seção | Configuração | O que faz |
| --- | --- | --- |
| Serviço de tradução | Serviço, chave de API, modelo, URL do endpoint | Qual serviço traduz. As chaves são armazenadas criptografadas; a tela mostra apenas os últimos caracteres. |
| | Servidores locais | Permite endpoints neste servidor ou na rede local (desativado por padrão, protege contra SSRF). |
| Estilo de tradução | Descrição do site e instruções de tradução | Até 2.000 caracteres enviados aos serviços de IA com cada solicitação. |
| | Nunca traduzir | Nomes de marcas, produtos e lugares, um por linha; eles ficam exatamente como foram escritos. |
| | Forma de tratamento | Formal, informal ou deixar o tradutor decidir. |
| Padrões para novos trabalhos | Salvar traduções como | Rascunhos (padrão), igual ao original ou publicado. |
| | Traduções existentes | Mantê-las, atualizar as desatualizadas ou traduzir novamente (veja abaixo). |
| | Slugs de URL | Traduzido, traduzido em letras latinas, slug em inglês ou original. |
| | Quais originais | Originais publicados, privados, agendados e/ou em rascunho. |
| Idioma do plugin | Mostrar o Lingobridge em | Idioma das próprias telas do plugin, independente do idioma do WordPress. |
| Avançado | Memória de tradução | Reutilizar traduções anteriores do mesmo texto (economiza custos). |
| | Log de depuração | Grava erros no log de erros do PHP quando o `WP_DEBUG_LOG` está ativado. Nenhum conteúdo ou chave é registrado. |
| | Limpar ao desinstalar | Exclui configurações, chaves, trabalhos e memória. As páginas traduzidas sempre permanecem. |

## Traduções existentes e slugs de URL

**Traduções existentes**

- **Mantê-las** (*Keep them*, padrão): apenas as traduções que faltam são criadas.
- **Atualizar as desatualizadas** (*Update outdated ones*): uma tradução é atualizada quando o original dela foi alterado desde que o Lingobridge a gravou. Páginas e menus editados manualmente são mantidos. As duplicatas do WPML são traduzidas e perdem a marca de duplicata.
- **Traduzir novamente** (*Translate again*): todas as traduções são gravadas de novo, inclusive as editadas manualmente.

**Slugs de URL**

- **Slug traduzido** a partir do título traduzido, **letras latinas** para russo, árabe, chinês e outros, **slug em inglês** (palavras em inglês na URL de todos os idiomas: o slug da tradução em inglês ou o título traduzido para o inglês) ou **Original**.
- O slug de uma tradução publicada nunca é alterado, então as URLs existentes continuam funcionando. Só um rascunho não publicado que ainda tem o slug do original recebe um novo.

## Memória de tradução

Todo texto que um serviço devolve é armazenado com o seu par de idiomas e reutilizado, então você nunca paga duas vezes pela mesma frase. A tela **Memória** (*Memory*, somente para administradores) permite pesquisar, filtrar por par de idiomas, editar e excluir entradas. Uma entrada editada precisa manter os seus marcadores de formatação (`<x1/>`); a partir daí ela é usada por todas as traduções seguintes, inclusive por *Traduzir novamente*, e uma nova resposta do serviço nunca a substitui. As páginas traduzidas só mudam quando são traduzidas novamente.

## WP-CLI

```bash
# Traduzir o site inteiro para inglês e alemão como o usuário "admin"
wp lingobridge translate --langs=en,de --user=admin

# Apenas páginas e produtos, sem os menus, publicar na hora, atualizar as traduções desatualizadas
wp lingobridge translate --langs=fr --post-types=page,product --no-menus --status=publish --existing=outdated --user=admin

# Processar os trabalhos na fila (útil a partir de um cron do servidor em vez do WP-Cron)
wp lingobridge run

# Mostrar os trabalhos recentes ou um trabalho
wp lingobridge status
wp lingobridge status 12
```

Opções do `translate`: `--langs` (obrigatória, códigos do WPML), `--post-types`, `--taxonomies`, `--[no-]menus`, `--[no-]strings` (textos do site), `--[no-]media` (textos das imagens), `--status=draft|publish|source`, `--existing=skip|outdated|overwrite`, `--user`. O comando termina com o código 1 se algum item tiver falhado.

## Configuração no wp-config.php

```php
// Chaves de API (sempre têm prioridade sobre as chaves salvas na tela de configurações)
define( 'LINGOBRIDGE_API_KEY_OPENAI', 'sk-...' );
define( 'LINGOBRIDGE_API_KEY_ANTHROPIC', '...' );
define( 'LINGOBRIDGE_API_KEY_DEEPL', '...' );
// Outros serviços: LINGOBRIDGE_API_KEY_GEMINI, _GOOGLE, _OPENROUTER, _DEEPSEEK, _MISTRAL, _GROQ, _CUSTOM, _LIBRETRANSLATE

// Chave de criptografia própria para as chaves de API armazenadas (padrão: derivada dos salts do seu WordPress)
define( 'LINGOBRIDGE_ENCRYPTION_KEY', 'a-long-random-string' );

// Ocultar todos os links de apoio e o banner de apoio
define( 'LINGOBRIDGE_DONATE_URL', '' );
```

## Segurança e privacidade

- **Marcadores e validação.** Tags HTML, comentários e comentários de bloco, shortcodes, URLs, endereços de e-mail, `%%yoast%%`, `#aioseo`, `%rankmath%`, `{placeholders}` e termos protegidos viram marcadores no estilo `<x1/>`. Cada um precisa voltar exatamente uma vez. Uma resposta do serviço que adicione HTML, atributos ou shortcodes que não estavam no original é rejeitada, então um serviço não consegue injetar `<script>` ou `onerror=` nas suas páginas.
- **Nada de resultados pela metade.** Itens com falha nunca são gravados, e o texto de origem nunca é salvo como "tradução". Páginas longas são divididas nos limites dos blocos, e os itens que continuam travando são marcados como falha após cinco tentativas.
- **Permissões.** Todas as rotas REST verificam as capacidades (`lingobridge_translate` ou `manage_options`, mais `edit_post` para páginas individuais). Usuários que não podem publicar só geram rascunhos.
- **Chaves.** Armazenadas criptografadas com o `secretbox` da libsodium, nunca exibidas, nunca registradas em log, ou definidas no `wp-config.php`.
- **Fluxo de dados.** Nada é enviado até que você inicie uma tradução ou teste a conexão. Apenas o texto selecionado, o par de idiomas e a descrição opcional do seu site vão para o serviço que você escolheu; a sua chave vai apenas para esse serviço. Nada é enviado ao autor do plugin. Sem rastreamento, sem atualizações remotas, sem scripts, fontes ou estilos externos.

A lista completa dos serviços com os termos e as políticas de privacidade deles está no [readme.txt](readme.txt), na seção *External services*.

## Idiomas da interface

As telas do plugin estão disponíveis em **inglês, turco, alemão, francês, espanhol, italiano, português (Brasil), russo e árabe**. Por padrão, elas seguem o idioma do WordPress do usuário. Em **Configurações → Idioma do plugin** (*Settings → Plugin language*) você pode mostrar o Lingobridge em um idioma diferente do WordPress, por exemplo em inglês em um site em turco. O árabe é exibido da direita para a esquerda.

Para adicionar um idioma, copie `languages/lingobridge.pot` para `lingobridge-{locale}.po`, traduza-o e depois gere os arquivos binários e de JavaScript:

```bash
wp i18n make-mo languages
wp i18n make-php languages
wp i18n make-json languages --no-purge
```

e adicione o locale com o filtro `lingobridge_interface_languages` (ou envie um pull request).

## Problemas conhecidos e limites

Os pontos em aberto conhecidos, com as soluções alternativas, estão listados em **[docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md)**. Os mais importantes:

- Traduções de categorias editadas manualmente podem ser sobrescritas por *Atualizar as desatualizadas* (páginas e menus são protegidos).
- Escolher *Rascunhos* não transforma de volta em rascunho uma tradução já publicada quando ela é atualizada.
- Uma tradução de teste e uma execução do WP-CLI iniciadas no mesmo momento podem traduzir a mesma página duas vezes.
- Ainda não testado com WPML String Translation, Yoast SEO Multilingual, ACF Pro e Elementor Pro em uma matriz de testes completa, nem em redes multisite do WordPress.

## Estendendo o Lingobridge

Filtros:

| Filtro | Finalidade |
| --- | --- |
| `lingobridge_post_adapters` | Adicionar um `Content\PostAdapter` para outro construtor de páginas, plugin de SEO ou de campos. |
| `lingobridge_elementor_widgets` | Mapear tipos de widget do Elementor para as configurações de texto deles. |
| `lingobridge_block_attributes` | Atributos de bloco a traduzir, por nome de bloco. |
| `lingobridge_translated_custom_fields` | Chaves de campos personalizados a traduzir. |
| `lingobridge_meta_denylist` | Chaves de meta que nunca são copiadas para as traduções. |
| `lingobridge_post_segments` | Alterar os segmentos de um post antes da tradução. |
| `lingobridge_job_units` | Alterar a lista de itens de um trabalho. |
| `lingobridge_provider_definitions`, `lingobridge_make_provider` | Adicionar ou substituir um serviço de tradução. |
| `lingobridge_deepl_target_code` | Mapear um código de idioma do WPML para um código de destino do DeepL. |
| `lingobridge_interface_languages` | Idiomas oferecidos para as telas do plugin. |
| `lingobridge_donate_url` | URL da página de apoio; uma string vazia oculta todos os links de apoio. |

Ações: `lingobridge_post_translated` (depois que um post foi gravado), `lingobridge_job_finished` (depois que um trabalho terminou).

Assinaturas e exemplos: **[docs/HOOKS.md](docs/HOOKS.md)**.

## Desenvolvimento

```bash
composer install                                   # PHPUnit 9, PHPCS + WordPress Coding Standards
vendor/bin/phpcs                                   # padrões de código (phpcs.xml.dist)
LINGOBRIDGE_WP_DIR=/path/to/wordpress vendor/bin/phpunit
```

Os testes unitários e de integração rodam em uma instalação real do WordPress com um dublê de testes do WPML (`tests/fixtures/wpml-mock.php`) e um serviço de tradução falso, porque o WPML não pode ser baixado no CI. Os testes de ponta a ponta com as suas próprias licenças do WPML, Elementor, ACF, WooCommerce e plugins de SEO rodam no Docker: veja [tests/e2e/README.md](tests/e2e/README.md). As notas de arquitetura estão em [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) e o guia de testes em [docs/TESTING.md](docs/TESTING.md).

Os ícones são gerados em `views/icons.php` com `php bin/build-icons.php /path/to/mx-icons/assets/icons`.

## Estrutura do projeto

```
lingobridge.php        Plugin header, constants, autoloader
uninstall.php          Clean-up (only when chosen in Settings)
src/
  Text/                Segment, Masker (placeholders), Markup, HtmlChunker, SlugMaker
  Translation/         Pipeline (batch, validate, split, retry), Memory
  Providers/           OpenAI-compatible, Anthropic, Gemini, DeepL, Google, LibreTranslate, Registry
  Content/             PostAdapter, Context, Links, Media, BlockAttributes, Adapters/*
  Writer/              PostWriter, TermWriter, MenuWriter, MediaWriter, StringWriter, MetaCopier
  Jobs/                JobRepository, Inventory, Runner, Scheduler, JobService
  Wpml/                The only class that talks to WPML
  Rest/                REST API for the admin screens and the memory screen
  Admin/               Screens, icons, support card
  Cli/                 WP-CLI commands
  I18n.php             Interface language of the plugin's screens
assets/                Admin JavaScript (no build step) and CSS
views/                 Settings screen, icon sprite
languages/             POT, translations (.po/.mo/.l10n.php) and JavaScript translations (.json)
tests/                 unit/, integration/, fixtures/, e2e/ (Docker)
docs/                  Architecture, hooks, testing guide, known issues
```

## Contribuição, segurança, suporte

- Leia o **[CONTRIBUTING.md](CONTRIBUTING.md)** antes de enviar um pull request.
- Informe problemas de segurança de forma privada, conforme descrito no **[SECURITY.md](SECURITY.md)**, e não em issues públicas.
- O Lingobridge é gratuito. Se ele economizar o seu tempo, você pode apoiar o desenvolvimento em [Buy Me a Coffee](https://buymeacoffee.com/mehmetaksoy).

## Licença e marcas registradas

GPL-2.0-or-later, veja [LICENSE](LICENSE). Ícones: [MX Icons](https://github.com/ig-imanish/mx-icons), licença MIT ([licenses/mx-icons.txt](licenses/mx-icons.txt)).

WPML, Yoast SEO, All in One SEO, Rank Math, Elementor, ACF, WooCommerce, Contact Form 7, WPForms, Ninja Forms e os nomes dos serviços de tradução são marcas registradas dos respectivos proprietários. O Lingobridge não é afiliado a eles nem endossado por eles e não contém nenhum código deles.
