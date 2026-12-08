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

// Mermaid diagrams (app-community#1843): {{#mermaid:...}} rendered in the browser (mermaid.js through
// ResourceLoader), so it needs no Node on the server. Version 6.0.2 runs on MediaWiki 1.39+ and fixes
// 5.0.x drawing only the first of several diagrams on a page.
wfLoadExtension( 'Mermaid' );
// "neutral": grey lines and dark text, sharp in print/PDF. The extension reads this through the main
// config, which looks up the "wg" name, so both names are set.
$mermaidgDefaultTheme = 'neutral';
$wgmermaidgDefaultTheme = 'neutral';

// Security: the extension starts mermaid.js with securityLevel "loose", which lets any editor put
// "click ... call fn()" in a diagram and run JavaScript in the reader's browser. Every diagram is
// forced to "strict" (and a securityLevel= parameter written on the page is dropped). Registered
// after the extensions are loaded, so this function hook replaces the one Mermaid registers.
$wgExtensionFunctions[] = static function () {
	\MediaWiki\MediaWikiServices::getInstance()->getHookContainer()->register(
		'ParserFirstCallInit',
		static function ( $parser ) {
			$parser->setFunctionHook( 'mermaid', static function ( $parser, ...$params ) {
				$params = array_values( array_filter( $params, static function ( $param ) {
					return !preg_match( '/^\s*securityLevel\s*=/i', (string)$param );
				} ) );
				$params[] = 'securityLevel=strict';
				return \Mermaid\MermaidParserFunction::onParserFunction( $parser, ...$params );
			} );
		}
	);
};

// Diagram card (works on every skin and in print) and a readable message for a diagram with a syntax
// error, instead of an empty block: settings/mermaid/. Loaded only on pages that have a diagram.
$wgResourceModules['ext.mermaid.controleonline.styles'] = [
	'localBasePath' => __DIR__ . '/mermaid',
	'remoteBasePath' => $wgScriptPath . '/settings/mermaid',
	'styles' => [ 'mermaid.css' ],
	'targets' => [ 'desktop', 'mobile' ],
];
$wgResourceModules['ext.mermaid.controleonline'] = [
	'localBasePath' => __DIR__ . '/mermaid',
	'remoteBasePath' => $wgScriptPath . '/settings/mermaid',
	'scripts' => [ 'mermaid.js' ],
	'dependencies' => [ 'ext.mermaid' ],
	'targets' => [ 'desktop', 'mobile' ],
];
$wgHooks['BeforePageDisplay'][] = static function ( $out ) {
	if ( in_array( 'ext.mermaid', $out->getModules(), true ) ) {
		$out->addModuleStyles( [ 'ext.mermaid.controleonline.styles' ] );
		$out->addModules( [ 'ext.mermaid.controleonline' ] );
	}
};

// Image carousels and galleries ({{Carrossel}}, {{Galeria}}): core <gallery mode="slideshow|packed">,
// enlarged with MultimediaViewer (bundled with MediaWiki). The carousel gets position, button labels,
// arrow keys and swipe from gallery/gallery.js, loaded only on pages with a slideshow gallery.
wfLoadExtension( 'MultimediaViewer' );
$wgResourceModules['ext.gallery.controleonline'] = [
	'localBasePath' => __DIR__ . '/gallery',
	'remoteBasePath' => $wgScriptPath . '/settings/gallery',
	'scripts' => [ 'gallery.js' ],
	'dependencies' => [ 'mediawiki.page.gallery.slideshow' ],
	'targets' => [ 'desktop', 'mobile' ],
];
$wgHooks['BeforePageDisplay'][] = static function ( $out ) {
	if ( in_array( 'mediawiki.page.gallery.slideshow', $out->getModules(), true ) ) {
		$out->addModules( [ 'ext.gallery.controleonline' ] );
	}
};

// "Baixar PDF" on every content page (app-community#1846): own extension PdfExport
// (github.com/ControleOnline/mediawiki-extension-PdfExport). The reader's browser prints the page
// as PDF, so Mermaid diagrams and galleries are included; shortcut: ?action=pdf.
wfLoadExtension( 'PdfExport' );
// The skin hides the toolbar on phones: also a button at the top of the content (skin CSS shows it
// only on small screens).
$wgPdfExportContentButton = true;
// The skin logo is white (made for the dark header): dark on paper.
$wgPdfExportLogoInvert = true;
// ControleOnline skin: header, toolbar, drawer, hero (title goes in the PDF header) and footer.
$wgPdfExportHideSelectors = [ '.co-header', '.co-toolbar', '.co-drawer', '.co-menu-toggle', '.co-hero', '.co-footer' ];
// Dark skin: its containers print as white paper with black text.
$wgPdfExportPaperSelectors = [ '.co-app', '.co-shell', '.co-content', '.co-article' ];
// Documentation kit blocks are never split across two pages.
$wgPdfExportAvoidBreakSelectors = [ '.co-card', '.co-callout', '.co-step', '.co-ficha', '.co-hero-block', '.co-carousel li.gallerybox', '.co-gallery li.gallerybox' ];

// Style guide (app-community#1847): Ajuda:Guia de estilo creates new pages from Predefinição:Modelo de
// artigo with an <inputbox type=create>. InputBox ships with MediaWiki.
wfLoadExtension( 'InputBox' );
