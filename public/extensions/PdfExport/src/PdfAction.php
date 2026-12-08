<?php

namespace MediaWiki\Extension\PdfExport;

use ViewAction;

/**
 * index.php?title=Page&action=pdf: the page as usual, then the browser print dialog opens
 * (the reader picks "Save as PDF"). A stable URL that documentation and agents can link to.
 */
class PdfAction extends ViewAction {

	public function getName() {
		return 'pdf';
	}

	public function show() {
		$out = $this->getOutput();
		parent::show();
		// After the view, which sets its own robot policy: the print copy is never indexed.
		$out->setRobotPolicy( 'noindex,nofollow' );
		$out->addModules( [ 'ext.pdfExport.print' ] );
	}
}
