<?php

session_start();
require_once '../controller/header.php';

if (empty($_SESSION['alogin'])) {
	header('Location: ' . SITE_URL . 'login');
	exit();
}

$downloadAll = isset($_GET['all']) && $_GET['all'] === '1';
$cardId = $_GET['id'] ?? '';
if (!$downloadAll && (!is_string($cardId) || !ctype_digit($cardId) || (int) $cardId < 1)) {
	http_response_code(400);
	exit('Select one available card or choose the bulk download.');
}

try {
	if ($downloadAll) {
		$statement = $db->prepare("SELECT `sn`, `pin` FROM `tblscracth_card` WHERE `available` = '1' ORDER BY `id`");
	} else {
		$statement = $db->prepare("SELECT `sn`, `pin` FROM `tblscracth_card` WHERE `id` = ? AND `available` = '1' LIMIT 1");
	}

	if (!$statement || (!$downloadAll && !$statement->bind_param('i', $cardId)) || !$statement->execute()) {
		throw new RuntimeException('Unable to prepare scratch card export: ' . $db->error);
	}

	$result = $statement->get_result();
	if (!$result) {
		throw new RuntimeException('Unable to read scratch cards for export: ' . $statement->error);
	}

	$cards = $result->fetch_all(MYSQLI_ASSOC);
	$statement->close();
} catch (mysqli_sql_exception $exception) {
	error_log('Unable to export scratch cards: ' . $exception->getMessage());
	http_response_code(500);
	exit('Unable to export scratch cards right now. Please try again.');
} catch (RuntimeException $exception) {
	error_log($exception->getMessage());
	http_response_code(500);
	exit('Unable to export scratch cards right now. Please try again.');
}

if (!$cards) {
	http_response_code(404);
	exit($downloadAll ? 'There are no available scratch cards to download.' : 'This card is unavailable or does not exist.');
}

$encodeText = static function ($value) {
	$text = iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $value);
	if ($text === false) {
		throw new RuntimeException('Unable to encode scratch card text for PDF.');
	}

	return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $text);
};

$drawText = static function ($x, $y, $size, $font, $text) use ($encodeText) {
	return sprintf("BT /%s %s Tf 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n", $font, $size, $x, $y, $encodeText($text));
};

$pageWidth = 595.28;
$pageHeight = 841.89;
$margin = 40;
$gapX = 12;
$gapY = 12;
$cardWidth = ($pageWidth - (2 * $margin) - $gapX) / 2;
$cardHeight = 230;
$cardsPerPage = 6;
$pages = array();
$instructions = 'Use ' . SITE_URL . 'check-result with the student details below.';

foreach (array_chunk($cards, $cardsPerPage) as $pageCards) {
	$content = "0.12 0.30 0.45 RG 1.2 w [5 3] 0 d\n";
	foreach ($pageCards as $index => $card) {
		$row = intdiv($index, 2);
		$column = $index % 2;
		$x = $margin + $column * ($cardWidth + $gapX);
		$y = $pageHeight - $margin - $cardHeight - $row * ($cardHeight + $gapY);
		$content .= sprintf("%.2f %.2f %.2f %.2f re S\n", $x, $y, $cardWidth, $cardHeight);
		$content .= "[] 0 d\n0.12 0.20 0.32 rg\n";

		$schoolName = (string) SCHOOL_NAME;
		$encodedSchoolName = iconv('UTF-8', 'Windows-1252//TRANSLIT', $schoolName);
		if ($encodedSchoolName === false) {
			throw new RuntimeException('Unable to encode school name for scratch card PDF.');
		}
		$schoolWidth = strlen($encodedSchoolName) * 7.2;
		$content .= $drawText(max($x + 12, $x + ($cardWidth - $schoolWidth) / 2), $y + 201, 13, 'F2', $schoolName);
		$content .= sprintf("%.2f %.2f m %.2f %.2f l S\n", $x + 12, $y + 188, $x + $cardWidth - 12, $y + 188);
		$content .= $drawText($x + 12, $y + 166, 10, 'F2', 'STUDENT RESULT SCRATCH CARD');
		$content .= $drawText($x + 12, $y + 139, 9, 'F1', 'SERIAL NUMBER');
		$content .= $drawText($x + 12, $y + 119, 13, 'F2', $card['sn']);
		$content .= $drawText($x + 12, $y + 85, 9, 'F1', 'PIN');
		$content .= $drawText($x + 12, $y + 59, 20, 'F2', $card['pin']);
		$instructionLines = explode("\n", wordwrap($instructions, 52, "\n", true));
		foreach (array_slice($instructionLines, 0, 2) as $lineIndex => $line) {
			$content .= $drawText($x + 12, $y + 34 - ($lineIndex * 11), 8, 'F1', $line);
		}
		$content .= $drawText($x + 12, $y + 10, 8, 'F1', 'Keep this PIN private.');
		$content .= "0.12 0.30 0.45 RG 1.2 w [5 3] 0 d\n";
	}
	$pages[] = $content;
}

$pageCount = count($pages);
$fontRegularId = 3 + (2 * $pageCount);
$fontBoldId = $fontRegularId + 1;
$objects = array();
$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
$pageReferences = array();
foreach ($pages as $index => $content) {
	$pageId = 3 + (2 * $index);
	$contentId = $pageId + 1;
	$pageReferences[] = $pageId . ' 0 R';
	$objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '
		. $pageWidth . ' ' . $pageHeight . '] /Resources << /Font << /F1 '
		. $fontRegularId . ' 0 R /F2 ' . $fontBoldId . ' 0 R >> >> /Contents '
		. $contentId . ' 0 R >>';
	$objects[$contentId] = '<< /Length ' . strlen($content) . " >>\nstream\n"
		. $content . "endstream";
}
$objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageReferences) . '] /Count ' . $pageCount . ' >>';
$objects[$fontRegularId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
$objects[$fontBoldId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

ksort($objects);
$pdf = "%PDF-1.4\n";
$offsets = array(0);
foreach ($objects as $objectId => $object) {
	$offsets[$objectId] = strlen($pdf);
	$pdf .= $objectId . " 0 obj\n" . $object . "\nendobj\n";
}
$xrefOffset = strlen($pdf);
$objectCount = count($objects);
$pdf .= "xref\n0 " . ($objectCount + 1) . "\n0000000000 65535 f \n";
for ($objectId = 1; $objectId <= $objectCount; $objectId++) {
	$pdf .= sprintf("%010d 00000 n \n", $offsets[$objectId]);
}
$pdf .= "trailer\n<< /Size " . ($objectCount + 1) . " /Root 1 0 R >>\nstartxref\n"
	. $xrefOffset . "\n%%EOF\n";

$filename = $downloadAll ? 'available-scratch-cards.pdf' : 'scratch-card-' . (int) $cardId . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
exit();
