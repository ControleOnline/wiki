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

## Secrets (Settings → Secrets and variables → Actions)

| Nome | O que é |
| --- | --- |
| `FTP_HOST` | servidor FTP |
| `FTP_USER` | usuário FTP |
| `FTP_PASSWORD` | senha FTP |
| `FTP_PORT` | porta (opcional, padrão 21) |

Variável `WIKI_FTP_DIR` (Settings → Secrets and variables → Actions → Variables): pasta da wiki no FTP, a que tem o `LocalSettings.php` (ex.: `/public_html`). Os workflows se recusam a rodar se não encontrarem o `LocalSettings.php` nela, para nunca enviar ou baixar a pasta errada.

## Carrosséis e galerias de imagens

Use `{{Carrossel}}` (uma imagem por vez) e `{{Galeria}}` (grade com a mesma altura), predefinições em `pages/Predefinição/`. As duas usam a `<gallery>` do núcleo (`mode=slideshow` e `mode=packed`), sem extensão de terceiros, e ganham estilo só por TemplateStyles. Clicar na imagem abre o MultimediaViewer, que já vem com o MediaWiki e é carregado em `public/settings/site.php`. O carrossel recebe de `public/settings/gallery/gallery.js` a posição (1 / N), o rótulo das setas, a navegação pelas setas do teclado e o deslizar no celular. Na impressão/PDF, o carrossel vira uma grade com todas as imagens.

Toda imagem tem `altN` (texto alternativo). Sem ele, a página entra na categoria oculta *Páginas com imagem sem texto alternativo*.
