<?php

namespace MediaWiki\Extension\PdfExport;

use Html;
use IContextSource;
use MediaWiki\Hook\BeforePageDisplayHook;
use MediaWiki\Hook\SidebarBeforeOutputHook;
use MediaWiki\Hook\SkinTemplateNavigation__UniversalHook;
use MediaWiki\MediaWikiServices;
use MediaWiki\ResourceLoader\SkinModule;
use OutputPage;
use Skin;
use SkinTemplate;

/**
 * "Download PDF" link on content pages, plus the print-only header and footer.
 * The PDF itself is made by the reader's browser (print / "Save as PDF"), so diagrams and
 * images drawn by JavaScript are on paper too and the server needs nothing beyond MediaWiki.
 */
class Hooks implements BeforePageDisplayHook, SidebarBeforeOutputHook, SkinTemplateNavigation__UniversalHook {

	/**
	 * A page that exists, read with action=view (or our action=pdf): no special pages,
	 * history, edit, diff or old revisions.
	 */
	public static function isExportable( IContextSource $context ): bool {
		$title = $context->getTitle();
		if ( !$title || $title->isSpecialPage() || !$title->canExist() || !$title->exists() ) {
			return false;
		}
		$request = $context->getRequest();
		if ( $request->getCheck( 'diff' ) || $request->getCheck( 'oldid' ) ) {
			return false;
		}
		$action = MediaWikiServices::getInstance()->getActionFactory()->getActionName( $context );
		return $action === 'view' || $action === 'pdf';
	}

	private static function link( IContextSource $context ): array {
		return [
			'text' => $context->msg( 'pdfexport-button' )->text(),
			'title' => $context->msg( 'pdfexport-button-tooltip' )->text(),
			'href' => $context->getTitle()->getLocalURL( [ 'action' => 'pdf' ] ),
			'rel' => 'nofollow',
		];
	}

	/**
	 * In the page tabs/views (shown by most skins on desktop and mobile).
	 *
	 * @param SkinTemplate $sktemplate
	 * @param array &$links
	 */
	public function onSkinTemplateNavigation__Universal( $sktemplate, &$links ): void {
		if ( self::isExportable( $sktemplate->getContext() ) ) {
			$links['views']['pdfexport'] = self::link( $sktemplate->getContext() ) + [
				'class' => false,
				'id' => 'ca-pdfexport',
			];
		}
	}

	/**
	 * And in the "Tools" menu, for skins that show it instead of the tabs.
	 *
	 * @param Skin $skin
	 * @param array &$sidebar
	 */
	public function onSidebarBeforeOutput( $skin, &$sidebar ): void {
		if ( self::isExportable( $skin->getContext() ) ) {
			$sidebar['TOOLBOX']['pdfexport'] = self::link( $skin->getContext() ) + [
				'id' => 't-pdfexport',
			];
		}
	}

	/**
	 * @param OutputPage $out
	 * @param Skin $skin
	 */
	public function onBeforePageDisplay( $out, $skin ): void {
		if ( !self::isExportable( $out->getContext() ) ) {
			return;
		}
		$config = $out->getConfig();
		$out->addModuleStyles( [ 'ext.pdfExport.styles' ] );
		$out->addInlineStyle( self::printRules(
			(array)$config->get( 'PdfExportHideSelectors' ),
			(array)$config->get( 'PdfExportAvoidBreakSelectors' ),
			(array)$config->get( 'PdfExportPaperSelectors' )
		) );
		$out->prependHTML( self::header( $out, $config ) );
		if ( $config->get( 'PdfExportContentButton' ) ) {
			$link = self::link( $out->getContext() );
			$out->prependHTML( Html::rawElement( 'div', [ 'class' => [ 'pdfexport-content-button', 'noprint' ] ],
				Html::element( 'a', [
					'href' => $link['href'],
					'title' => $link['title'],
					'rel' => 'nofollow',
				], $link['text'] )
			) );
		}
		$out->addHTML( self::footer( $out ) );
	}

	/**
	 * Selectors come from LocalSettings; characters that could close the rule are dropped.
	 */
	public static function printRules( array $hide, array $avoidBreak, array $paper = [] ): string {
		$clean = static function ( array $selectors ): string {
			$selectors = array_filter( array_map( static function ( $selector ) {
				return trim( str_replace( [ '{', '}', '<', '>', ';', '@' ], '', (string)$selector ) );
			}, $selectors ), 'strlen' );
			return implode( ',', $selectors );
		};
		$css = '';
		$hide = $clean( $hide );
		if ( $hide !== '' ) {
			$css .= $hide . '{display:none!important}';
		}
		$avoidBreak = $clean( $avoidBreak );
		if ( $avoidBreak !== '' ) {
			$css .= $avoidBreak . '{break-inside:avoid;page-break-inside:avoid}';
		}
		$paper = $clean( $paper );
		if ( $paper !== '' ) {
			$css .= $paper . '{background:#fff!important;color:#000!important;box-shadow:none!important}';
		}
		return $css === '' ? '' : '@media print{' . $css . '}';
	}

	private static function logoUrl( $config ): ?string {
		$logo = $config->get( 'PdfExportLogo' );
		if ( $logo ) {
			return (string)$logo;
		}
		$logos = SkinModule::getAvailableLogos( $config );
		return $logos['1x'] ?? $logos['icon'] ?? null;
	}

	private static function header( OutputPage $out, $config ): string {
		$logo = self::logoUrl( $config );
		$site = $config->get( 'Sitename' );
		$inner = '';
		if ( $logo ) {
			$inner .= Html::element( 'img', [ 'src' => $logo, 'alt' => $site, 'class' => 'pdfexport-logo' ] );
		}
		$inner .= Html::rawElement( 'div', [ 'class' => 'pdfexport-heading' ],
			Html::element( 'div', [ 'class' => 'pdfexport-site' ], $site ) .
			Html::element( 'div', [ 'class' => 'pdfexport-title' ], $out->getTitle()->getPrefixedText() )
		);
		$classes = [ 'pdfexport-print-only', 'pdfexport-header' ];
		if ( $config->get( 'PdfExportLogoInvert' ) ) {
			$classes[] = 'pdfexport-header--invert';
		}
		return Html::rawElement( 'div', [ 'class' => $classes, 'aria-hidden' => 'true' ], $inner );
	}

	private static function footer( OutputPage $out ): string {
		$url = $out->getTitle()->getCanonicalURL();
		$date = $out->getLanguage()->userDate( wfTimestampNow(), $out->getUser() );
		return Html::rawElement( 'div', [ 'class' => [ 'pdfexport-print-only', 'pdfexport-footer' ], 'aria-hidden' => 'true' ],
			$out->msg( 'pdfexport-footer' )
				->rawParams(
					Html::element( 'span', [ 'class' => 'pdfexport-url' ], $url ),
					Html::element( 'span', [ 'class' => 'pdfexport-date' ], $date )
				)->escaped()
		);
	}
}
