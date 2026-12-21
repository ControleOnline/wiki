# Wiki

MediaWiki em `public/`, publicada por FTP pelo GitHub Actions.

## Deploy

- **Automático:** push na `master` que mexa em `public/` envia só os arquivos alterados (`.github/workflows/wiki-deploy.yml`).
- **Manual:** Actions → *Deploy wiki (FTP)* → *Run workflow*. Por padrão só simula (lista o que seria enviado); desmarque *Simular* para enviar.
- **Trava:** antes de enviar, o deploy baixa o FTP e compara com o repositório. Se o servidor tiver algum arquivo que não está no repositório (ou diferente), ele para sem enviar nada; rode antes o *Pull wiki from FTP* e faça o merge do PR.
- O deploy nunca apaga nada no servidor e nunca envia `LocalSettings.php`, `images/`, `cache/`, logs ou `.env`.
- Configurações versionadas ficam em `public/settings/site.php` (sem senhas). Na primeira vez, o deploy acrescenta ao `LocalSettings.php` do servidor a linha que carrega esse arquivo, guardando antes uma cópia `LocalSettings.backup-<data>.php`.

## Páginas versionadas (`pages/`) e kit de layout

As predefinições do kit de layout da documentação ficam em `pages/` e são publicadas pela API depois do deploy dos arquivos (job `pages` de `wiki-deploy.yml`, com `MEDIAWIKI_USERNAME`/`MEDIAWIKI_PASSWORD`). Também ficam lá as páginas migradas para o kit.

- `pages/<Namespace>/<Título>.wiki` publica `<Namespace>:<Título>`, e `pages/(Principal)/<Título>.wiki` publica uma página do domínio principal.
- `.css` publica como `sanitized-css` (TemplateStyles).
- Push na `master` publica só as páginas alteradas; a execução manual publica todas (por padrão só simula).
- As páginas de `Predefinição:` ficam protegidas (edição e movimentação só por administradores) quando a conta pode proteger. Senão o job avisa.
- Nada é apagado na wiki: uma página removida de `pages/` só é listada.

Kit (`Predefinição:Hero`, `Cards`/`Card`, `Callout`, `Passos`/`Passo`, `Abas`, `Ficha`, `Botao`): cada uma tem o próprio `/styles.css` (TemplateStyles) e `/doc` com exemplo e TemplateData, na [[Categoria:Kit de layout]]. As cores são neutras (texto herdado, fundos translúcidos), então servem na skin escura ControleOnline, na MinervaNeue e no papel, sem CSS em `MediaWiki:Common.css`. Extensões: ParserFunctions e TemplateData (do MediaWiki), TemplateStyles REL1_40 (com o `css-sanitizer` no `vendor/` dela) e TabberNeue 2.7.4.

## Trazer a wiki do servidor

Actions → *Pull wiki from FTP* → informe a branch da task. Os arquivos do servidor vêm para `public/` e um PR é aberto.

## URLs amigáveis

As páginas ficam em `/wiki/Página`. Os links antigos `/index.php?title=Página` continuam funcionando.

## Diagramas Mermaid

Extensão [Mermaid](https://github.com/SemanticMediaWiki/Mermaid) 6.0.2 em `public/extensions/Mermaid` (só os arquivos de execução), carregada em `public/settings/site.php`. O desenho é feito no navegador, então o servidor não precisa de Node. Cada diagrama fica num cartão claro, que se lê bem na skin ControleOnline, na MinervaNeue e na impressão/PDF. Um diagrama com erro de sintaxe mostra a mensagem no próprio lugar (`public/settings/mermaid/`).

```
{{#mermaid:graph LR
  A[Cliente abre solicitação] --> B{Tem IA?}
  B -->|Sim| C[IA responde]
  B -->|Não| D[Equipe atende]
}}

{{#mermaid:sequenceDiagram
  Cliente->>App: Envia mensagem
  App->>API: POST /tasks
  API-->>App: 201 Created
}}

{{#mermaid:stateDiagram-v2
  [*] --> open
  open --> pending
  pending --> closed
  closed --> [*]
}}
```

Dentro de `{{#mermaid:...}}`, `|` pode ser usado normalmente. Evite `[[` e `}}` no texto do diagrama, porque o MediaWiki interpreta esses caracteres antes.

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

## Baixar PDF

Toda página de conteúdo mostra "Baixar PDF". A extensão própria [PdfExport](https://github.com/ControleOnline/mediawiki-extension-PdfExport) fica em `public/extensions/PdfExport`, copiada da tag ou commit do repositório dela, e não deve ser editada aqui. O navegador imprime a página sem menus, como PDF, com imagens, galerias e diagramas Mermaid. Para linkar direto use `index.php?title=Página&action=pdf`. As opções ficam no fim de `public/settings/site.php`: seletores da skin, logo invertido e blocos que não podem quebrar. Para atualizar a extensão, copie de novo os arquivos de uma nova tag do repositório dela.

## Guia de estilo

[`Ajuda:Guia de estilo`](https://ajuda.controleonline.com/wiki/Ajuda:Guia_de_estilo) é a referência viva da documentação. Tem o código e o resultado de cada componente, as regras de UX e o checklist de revisão. É a fonte citada pela skin de layout rico dos agentes, no `agents-brain-community`. Para criar uma página nova com o `Predefinição:Modelo de artigo`, use a caixa do guia (InputBox, que já vem com o MediaWiki). A Home linka as duas páginas na "Área de editores". As duas ficam versionadas em `pages/` e são protegidas para administradores, como as páginas em `Predefinição:` e `Ajuda:`.
