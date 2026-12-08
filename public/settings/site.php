<?php
/**
 * Versioned settings of the wiki, loaded at the end of the server's LocalSettings.php
 * (the deploy adds the require_once once: scripts/wiki-ftp.sh wire).
 * Never put passwords or keys here: this file is in git; they stay in LocalSettings.php.
 */
if (!defined('MEDIAWIKI')) {
    exit;
}

// Documentation layout kit (app-community#1845): templates {{Hero}}, {{Cards}}/{{Card}}, {{Callout}},
// {{Passos}}/{{Passo}}, {{Abas}}, {{Ficha}} and {{Botao}}, kept in pages/ and published by the deploy.
// ParserFunctions (optional parameters) and TemplateData (documentation) ship with MediaWiki;
// TemplateStyles REL1_40 (CSS per template, with its css-sanitizer in its own vendor/) and
// TabberNeue 2.7.4 (the last line that runs on MediaWiki 1.39/1.40) live in extensions/.
wfLoadExtension( 'ParserFunctions' );
// {{#pos:}} in {{Card}} and {{Botao}} tells a URL from a wiki page.
$wgPFEnableStringFunctions = true;
wfLoadExtension( 'TemplateData' );
wfLoadExtension( 'TemplateStyles' );
wfLoadExtension( 'TabberNeue' );
// Selecting a tab does not rewrite the page URL.
$wgTabberNeueUpdateLocationOnTabChange = false;

// Friendly URLs: /wiki/Página instead of /index.php?title=Página (rewrite in public/.htaccess).
// Old /index.php?title=... links keep working.
$wgArticlePath = '/wiki/$1';
$wgUsePathInfo = true;
