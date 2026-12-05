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
