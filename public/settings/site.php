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
