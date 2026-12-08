[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/controleonline/mediawiki-extension-PdfExport/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/controleonline/mediawiki-extension-PdfExport/?branch=master)

# PdfExport (MediaWiki)

Extensão do MediaWiki (1.40+) que coloca **"Baixar PDF"** nas páginas de conteúdo. O próprio navegador gera o PDF pela impressão ("Salvar como PDF"): sai uma cópia limpa, sem os menus da skin e com imagens, galerias e diagramas desenhados em JavaScript (Mermaid). Não precisa de Node, Chromium nem serviço no servidor, então roda em hospedagem compartilhada.

## Escopo

- Link "Baixar PDF" nas abas da página, no menu Ferramentas e, se quiser, no topo do conteúdo (para skins que escondem as abas no celular).
- Atalho por URL: `index.php?title=Página&action=pdf` abre a página e a janela de impressão.
- CSS de impressão: cabeçalho com logo e título, rodapé com URL e data, links externos com o endereço, sem quebra no meio de blocos e carrossel impresso como grade.
- Seletores configuráveis para esconder menus, evitar quebras e imprimir skins escuras em papel branco.

## Instalacao

```php
wfLoadExtension( 'PdfExport' );
```

Configuração completa: [Instalacao na wiki](https://github.com/ControleOnline/mediawiki-extension-PdfExport/wiki/Instalacao)

### Contact for Developers

<a href="https://chat.whatsapp.com/EjMN2VQ8jnf2J02FYtzitq" target="_blank">
  <img src="https://static.whatsapp.net/rsrc.php/yZ/r/JvsnINJ2CZv.svg" />
</a>

### Top contributors

<a href="https://github.com/ControleOnline/mediawiki-extension-PdfExport/graphs/contributors" target="_blank">
  <img src="https://contrib.rocks/image?repo=ControleOnline/mediawiki-extension-PdfExport" />
</a>

## Links obrigatorios

- [Documentacao para clientes](http://ajuda.controleonline.com/)
- [Site institucional](http://controleonline.com/)
- [Wiki tecnica](https://github.com/ControleOnline/mediawiki-extension-PdfExport/wiki)
