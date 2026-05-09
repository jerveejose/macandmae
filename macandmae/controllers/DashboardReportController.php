<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Dashboard.php';

class DashboardReportController
{
    private Dashboard $dashboard;

    private array $reportTypes = [
        'total' => [
            'title' => 'Total Residences',
            'field' => null,
            'label_field' => null,
            'fallback' => 'Total Residences',
        ],
        'precinct' => [
            'title' => 'Residences per Precinct',
            'field' => 'precinct_id',
            'label_field' => 'precinct_number',
            'fallback' => 'No Precinct',
        ],
        'super_leader' => [
            'title' => 'Residences per Super Leader',
            'field' => 'super_leader_id',
            'label_field' => 'super_leader_name',
            'fallback' => 'No Super Leader',
        ],
        'team_leader' => [
            'title' => 'Residences per Team Leader',
            'field' => 'team_leader_id',
            'label_field' => 'leader_name',
            'fallback' => 'No Team Leader',
        ],
    ];

    private array $columns = [
        'row_number' => 'No.',
        'name' => 'Name',
        'address' => 'Address',
        'precinct_number' => 'Precinct',
        'super_leader_name' => 'Super Leader',
        'leader_name' => 'Team Leader',
        'contact_number' => 'Contact',
        'remarks' => 'Remarks',
        'created_by_username' => 'Created By',
    ];

    public function __construct()
    {
        $this->dashboard = new Dashboard();
    }

    public function download(array $request): void
    {
        AuthService::requireLogin();

        $type = strtolower((string) ($request['type'] ?? 'total'));
        $format = strtolower((string) ($request['format'] ?? ''));
        $value = isset($request['value']) ? trim((string) $request['value']) : null;

        if (!isset($this->reportTypes[$type])) {
            $this->sendBadRequest('Invalid dashboard report type.');
        }

        if (!in_array($format, ['excel', 'pdf'], true)) {
            $this->sendBadRequest('Invalid dashboard report format.');
        }

        if ($type !== 'total' && ($value === null || $value === '')) {
            $this->sendBadRequest('Please choose a dashboard filter before downloading this report.');
        }

        $createdBy = AuthService::isEncoder() ? AuthService::id() : null;
        $rows = $this->rowsForReport($type, $value, $createdBy);
        $title = $this->reportTitle($type, $value, $rows);
        $generatedAt = date('F d Y, h:i a');

        if ($format === 'excel') {
            $this->downloadExcel($title, $rows, $generatedAt);
        }

        $this->downloadPdf($title, $rows, $generatedAt);
    }

    private function rowsForReport(string $type, ?string $value, ?int $createdBy): array
    {
        $rows = $this->dashboard->residences($createdBy);
        $typeConfig = $this->reportTypes[$type];

        if ($typeConfig['field'] === null) {
            return $rows;
        }

        $field = $typeConfig['field'];

        return array_values(array_filter($rows, function (array $row) use ($field, $value): bool {
            $rowValue = $row[$field] ?? null;

            if ($value === 'missing') {
                return empty($rowValue);
            }

            return (string) (int) $rowValue === (string) (int) $value;
        }));
    }

    private function reportTitle(string $type, ?string $value, array $rows): string
    {
        $typeConfig = $this->reportTypes[$type];

        if ($type === 'total') {
            return $typeConfig['title'];
        }

        $label = '';
        $labelField = $typeConfig['label_field'];

        if ($rows && $labelField !== null) {
            $label = trim((string) ($rows[0][$labelField] ?? ''));
        }

        if ($label === '' && $value === 'missing') {
            $label = $typeConfig['fallback'];
        }

        if ($label === '') {
            $label = 'Selected Group';
        }

        return $typeConfig['title'] . ' - ' . $label;
    }

    private function downloadExcel(string $title, array $rows, string $generatedAt): void
    {
        $filename = $this->filename($title, 'xls');

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo "\xEF\xBB\xBF";
        echo '<!doctype html><html><head><meta charset="utf-8">';
        echo '<style>body{font-family:Arial,sans-serif}table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:6px;vertical-align:top}th{background:#e9eef7}</style>';
        echo '</head><body>';
        echo '<h2>' . $this->html($title) . '</h2>';
        echo '<p>Generated: ' . $this->html($generatedAt) . '<br>Total Records: ' . number_format(count($rows)) . '<br>Requested By: ' . $this->html(AuthService::username()) . '</p>';
        echo '<table><thead><tr>';

        foreach ($this->columns as $label) {
            echo '<th>' . $this->html($label) . '</th>';
        }

        echo '</tr></thead><tbody>';

        if (!$rows) {
            echo '<tr><td colspan="' . count($this->columns) . '">No residence records found.</td></tr>';
        }

        foreach ($rows as $index => $row) {
            echo '<tr>';
            foreach (array_keys($this->columns) as $key) {
                echo '<td>' . $this->html($this->cellValue($row, $key, $index + 1)) . '</td>';
            }
            echo '</tr>';
        }

        echo '</tbody></table></body></html>';
        exit;
    }

    private function downloadPdf(string $title, array $rows, string $generatedAt): void
    {
        $pdf = $this->buildPdf($title, $rows, $generatedAt);
        $filename = $this->filename($title, 'pdf');

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));

        echo $pdf;
        exit;
    }

    private function buildPdf(string $title, array $rows, string $generatedAt): string
    {
        $pageWidth = 842.0;
        $pageHeight = 595.0;
        $margin = 28.0;
        $bottomMargin = 28.0;
        $lineHeight = 9.5;
        $columns = [
            ['key' => 'row_number', 'label' => 'No.', 'width' => 28.0],
            ['key' => 'name', 'label' => 'Name', 'width' => 122.0],
            ['key' => 'address', 'label' => 'Address', 'width' => 156.0],
            ['key' => 'precinct_number', 'label' => 'Precinct', 'width' => 52.0],
            ['key' => 'super_leader_name', 'label' => 'Super Leader', 'width' => 95.0],
            ['key' => 'leader_name', 'label' => 'Team Leader', 'width' => 95.0],
            ['key' => 'contact_number', 'label' => 'Contact', 'width' => 72.0],
            ['key' => 'remarks', 'label' => 'Remarks', 'width' => 66.0],
            ['key' => 'created_by_username', 'label' => 'Created By', 'width' => 100.0],
        ];

        $pages = [];
        $content = '';
        $y = 0.0;

        $startPage = function () use (&$content, &$y, $pageHeight, $margin, $columns, $title, $generatedAt, $rows): void {
            $content = '';
            $y = $pageHeight - $margin;
            $content .= $this->pdfText($margin, $y, $title, 14, true);
            $y -= 16;
            $content .= $this->pdfText($margin, $y, 'Generated: ' . $generatedAt . '    Total Records: ' . count($rows) . '    Requested By: ' . AuthService::username(), 8);
            $y -= 22;
            $content .= $this->pdfTableHeader($margin, $y, $columns);
            $y -= 18;
        };

        $finishPage = function () use (&$pages, &$content): void {
            $pages[] = $content;
        };

        $startPage();

        if (!$rows) {
            $content .= $this->pdfText($margin, $y - 14, 'No residence records found.', 9);
        }

        foreach ($rows as $index => $row) {
            $wrapped = [];
            $lineCount = 1;
            $rowNumber = $index + 1;

            foreach ($columns as $column) {
                $lines = $this->wrapPdfText($this->cellValue($row, $column['key'], $rowNumber), $column['width'] - 6, 7.5, 4);
                $wrapped[$column['key']] = $lines;
                $lineCount = max($lineCount, count($lines));
            }

            $rowHeight = max(22.0, ($lineCount * $lineHeight) + 8.0);

            if (($y - $rowHeight) < $bottomMargin) {
                $finishPage();
                $startPage();
            }

            $x = $margin;
            foreach ($columns as $column) {
                $content .= $this->pdfRect($x, $y - $rowHeight, $column['width'], $rowHeight, 'S');
                $lineY = $y - 12;

                foreach ($wrapped[$column['key']] as $line) {
                    $content .= $this->pdfText($x + 3, $lineY, $line, 7.5);
                    $lineY -= $lineHeight;
                }

                $x += $column['width'];
            }

            $y -= $rowHeight;
        }

        $finishPage();

        return $this->compilePdf($pages, $pageWidth, $pageHeight);
    }

    private function pdfTableHeader(float $x, float $y, array $columns): string
    {
        $content = "q 0.91 0.94 0.98 rg\n";
        $totalWidth = array_sum(array_column($columns, 'width'));
        $content .= $this->pdfRect($x, $y - 18, $totalWidth, 18, 'f');
        $content .= "Q\n";

        foreach ($columns as $column) {
            $content .= $this->pdfRect($x, $y - 18, $column['width'], 18, 'S');
            $content .= $this->pdfText($x + 3, $y - 12, $column['label'], 7.5, true);
            $x += $column['width'];
        }

        return $content;
    }

    private function compilePdf(array $pages, float $pageWidth, float $pageHeight): string
    {
        $objects = [];
        $kids = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        foreach ($pages as $index => $content) {
            $pageObject = 4 + ($index * 2);
            $contentObject = $pageObject + 1;
            $kids[] = $pageObject . ' 0 R';
            $objects[$pageObject] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $pageWidth . ' ' . $pageHeight . '] /Resources << /Font << /F1 3 0 R >> >> /Contents ' . $contentObject . ' 0 R >>';
            $objects[$contentObject] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $objectCount = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($objectCount + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= $objectCount; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size " . ($objectCount + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    private function pdfText(float $x, float $y, string $text, float $size, bool $bold = false): string
    {
        $weight = $bold ? '0 Tr ' : '';
        return sprintf(
            "BT /F1 %.2F Tf %s1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $size,
            $weight,
            $x,
            $y,
            $this->pdfEscape($text)
        );
    }

    private function pdfRect(float $x, float $y, float $width, float $height, string $style): string
    {
        return sprintf("%.2F %.2F %.2F %.2F re %s\n", $x, $y, $width, $height, $style);
    }

    private function wrapPdfText(string $text, float $width, float $fontSize, int $maxLines): array
    {
        $text = preg_replace('/\s+/', ' ', trim($this->pdfClean($text)));

        if ($text === '') {
            return ['-'];
        }

        $maxChars = max(6, (int) floor($width / ($fontSize * 0.48)));
        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            while (strlen($word) > $maxChars) {
                $part = substr($word, 0, $maxChars);
                $word = substr($word, $maxChars);
                if ($current !== '') {
                    $lines[] = $current;
                    $current = '';
                }
                $lines[] = $part;
            }

            $candidate = $current === '' ? $word : $current . ' ' . $word;

            if (strlen($candidate) <= $maxChars) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
            }

            $current = $word;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $last = $lines[$maxLines - 1];
            $lines[$maxLines - 1] = strlen($last) > 3 ? substr($last, 0, -3) . '...' : $last;
        }

        return $lines ?: ['-'];
    }

    private function pdfEscape(string $text): string
    {
        $text = $this->pdfClean($text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function pdfClean(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
        $text = str_replace(["\r", "\n", "\t"], ' ', $text);

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                return $converted;
            }
        }

        return preg_replace('/[^\x20-\x7E]/', '', $text);
    }

    private function cellValue(array $row, string $key, int $rowNumber = 0): string
    {
        if ($key === 'row_number') {
            return (string) $rowNumber;
        }

        if ($key === 'name') {
            return trim(($row['last_name'] ?? '') . ', ' . ($row['first_name'] ?? '') . ' ' . ($row['middle_name'] ?? ''));
        }

        $value = trim((string) ($row[$key] ?? ''));
        return $value !== '' ? $value : '-';
    }

    private function filename(string $title, string $extension): string
    {
        $safeTitle = preg_replace('/[^A-Za-z0-9 -]+/', ' ', $title);
        $safeTitle = preg_replace('/\s+/', ' ', trim((string) $safeTitle));
        $safeTitle = $safeTitle !== '' ? $safeTitle : 'Dashboard Report';

        return $safeTitle . ' - ' . date('F d Y, h-i a') . '.' . $extension;
    }

    private function html(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    private function sendBadRequest(string $message): void
    {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        exit;
    }
}
