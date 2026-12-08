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
