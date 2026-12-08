# Wiki

MediaWiki em `public/`, publicada por FTP pelo GitHub Actions.

## Deploy

- **Automático:** push na `master` que mexa em `public/` envia só os arquivos alterados (`.github/workflows/wiki-deploy.yml`).
- **Manual:** Actions → *Deploy wiki (FTP)* → *Run workflow*. Por padrão só simula (lista o que seria enviado); desmarque *Simular* para enviar.
- **Trava:** antes de enviar, o deploy baixa o FTP e compara com o repositório. Se o servidor tiver algum arquivo que não está no repositório (ou diferente), ele para sem enviar nada; rode antes o *Pull wiki from FTP* e faça o merge do PR.
- O deploy nunca apaga nada no servidor e nunca envia `LocalSettings.php`, `images/`, `cache/`, logs ou `.env`.
- Configurações versionadas ficam em `public/settings/site.php` (sem senhas). Na primeira vez, o deploy acrescenta ao `LocalSettings.php` do servidor a linha que carrega esse arquivo, guardando antes uma cópia `LocalSettings.backup-<data>.php`.

## Trazer a wiki do servidor

Actions → *Pull wiki from FTP* → informe a branch da task. Os arquivos do servidor vêm para `public/` e um PR é aberto.

## URLs amigáveis

As páginas ficam em `/wiki/Página`. Os links antigos `/index.php?title=Página` continuam funcionando.

## Páginas versionadas (`pages/`) e kit de layout

As predefinições do kit de layout da documentação ficam em `pages/` e são publicadas pela API depois do deploy dos arquivos (job `pages` de `wiki-deploy.yml`, com `MEDIAWIKI_USERNAME`/`MEDIAWIKI_PASSWORD`). Também ficam lá as páginas migradas para o kit.

- `pages/<Namespace>/<Título>.wiki` publica `<Namespace>:<Título>`, e `pages/(Principal)/<Título>.wiki` publica uma página do domínio principal.
- `.css` publica como `sanitized-css` (TemplateStyles).
- Push na `master` publica só as páginas alteradas; a execução manual publica todas (por padrão só simula).
- As páginas de `Predefinição:` ficam protegidas (edição e movimentação só por administradores) quando a conta pode proteger. Senão o job avisa.
- Nada é apagado na wiki: uma página removida de `pages/` só é listada.

Kit (`Predefinição:Hero`, `Cards`/`Card`, `Callout`, `Passos`/`Passo`, `Abas`, `Ficha`, `Botao`): cada uma tem o próprio `/styles.css` (TemplateStyles) e `/doc` com exemplo e TemplateData, na [[Categoria:Kit de layout]]. As cores são neutras (texto herdado, fundos translúcidos), então servem na skin escura ControleOnline, na MinervaNeue e no papel, sem CSS em `MediaWiki:Common.css`. Extensões: ParserFunctions e TemplateData (do MediaWiki), TemplateStyles REL1_40 (com o `css-sanitizer` no `vendor/` dela) e TabberNeue 2.7.4.

## Secrets (Settings → Secrets and variables → Actions)

| Nome | O que é |
| --- | --- |
| `FTP_HOST` | servidor FTP |
| `FTP_USER` | usuário FTP |
| `FTP_PASSWORD` | senha FTP |
| `FTP_PORT` | porta (opcional, padrão 21) |

Variável `WIKI_FTP_DIR` (Settings → Secrets and variables → Actions → Variables): pasta da wiki no FTP, a que tem o `LocalSettings.php` (ex.: `/public_html`). Os workflows se recusam a rodar se não encontrarem o `LocalSettings.php` nela, para nunca enviar ou baixar a pasta errada.
