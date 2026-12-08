<?php
/**
 * Versioned settings of the wiki, loaded at the end of the server's LocalSettings.php
 * (the deploy adds the require_once once: scripts/wiki-ftp.sh wire).
 * Never put passwords or keys here: this file is in git; they stay in LocalSettings.php.
 */
if (!defined('MEDIAWIKI')) {
    exit;
}

// Friendly URLs: /wiki/Página instead of /index.php?title=Página (rewrite in public/.htaccess).
// Old /index.php?title=... links keep working.
$wgArticlePath = '/wiki/$1';
$wgUsePathInfo = true;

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
