<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/AidSupport.php';

class AidSupportReportController
{
    private AidSupport $aidSupport;

    private array $columns = [
        'row_number' => 'No.',
        'status' => 'Status',
        'name' => 'Name',
        'address' => 'Address',
        'precinct_number' => 'Precinct',
        'super_leader_name' => 'Super Leader',
        'leader_name' => 'Team Leader',
        'contact_number' => 'Contact',
        'received_at' => 'Received Date',
        'checked_by_username' => 'Checked By',
    ];

    public function __construct()
    {
        $this->aidSupport = new AidSupport();
    }

    public function download(array $request): void
    {
        AuthService::requireAdmin();

        $id = (int) ($request['id'] ?? 0);
        $format = strtolower((string) ($request['format'] ?? ''));
        $status = strtolower((string) ($request['status'] ?? 'all'));

        if ($id <= 0) {
            $this->sendBadRequest('Invalid aid support ID.');
        }

        if (!in_array($format, ['excel', 'pdf'], true)) {
            $this->sendBadRequest('Invalid aid support report format.');
        }

        if (!in_array($status, ['all', 'received', 'not_received'], true)) {
            $this->sendBadRequest('Invalid aid support report status.');
        }

        $aid = $this->aidSupport->find($id);

        if (!$aid) {
            $this->sendBadRequest('Aid support record not found.');
        }

        $allRows = $this->sortRows($this->normalizeRows($this->aidSupport->recipients($id)));
        $rows = $this->filterRows($allRows, $status);
        $summary = $this->summary($allRows);
        $title = $this->reportTitle($aid, $status);
        $generatedAt = date('F d Y, h:i a');

        if ($format === 'excel') {
            $this->downloadExcel($title, $aid, $rows, $summary, $generatedAt);
        }

        $this->downloadPdf($title, $aid, $rows, $summary, $generatedAt);
    }

    private function normalizeRows(array $rows): array
    {
        return array_map(function (array $row): array {
            $received = (int) ($row['received'] ?? 0) === 1;
            $row['status'] = $received ? 'Received' : 'Not Received';
            $row['received_at'] = $received ? ($row['received_at'] ?? '') : '';
            $row['checked_by_username'] = $received ? ($row['checked_by_username'] ?? '') : '';

            return $row;
        }, $rows);
    }

    private function filterRows(array $rows, string $status): array
    {
        if ($status === 'all') {
            return $rows;
        }

        return array_values(array_filter($rows, function (array $row) use ($status): bool {
            $received = (int) ($row['received'] ?? 0) === 1;

            return $status === 'received' ? $received : !$received;
        }));
    }

    private function sortRows(array $rows): array
    {
        usort($rows, function (array $first, array $second): int {
            $firstReceived = (int) ($first['received'] ?? 0);
            $secondReceived = (int) ($second['received'] ?? 0);

            if ($firstReceived !== $secondReceived) {
                return $secondReceived <=> $firstReceived;
            }

            foreach (['last_name', 'first_name', 'middle_name'] as $field) {
                $comparison = strcasecmp((string) ($first[$field] ?? ''), (string) ($second[$field] ?? ''));

                if ($comparison !== 0) {
                    return $comparison;
                }
            }

            return 0;
        });

        return $rows;
    }

    private function summary(array $rows): array
    {
        $received = 0;

        foreach ($rows as $row) {
            if ((int) ($row['received'] ?? 0) === 1) {
                $received++;
            }
        }

        return [
            'total' => count($rows),
            'received' => $received,
            'not_received' => count($rows) - $received,
        ];
    }

    private function reportTitle(array $aid, string $status): string
    {
        $prefix = 'Aid Support Recipients';

        if ($status === 'received') {
            $prefix = 'Received Residents';
        } elseif ($status === 'not_received') {
            $prefix = 'Not Received Residents';
        }

        return $prefix . ' - ' . trim((string) $aid['aid_name']);
    }

    private function downloadExcel(string $title, array $aid, array $rows, array $summary, string $generatedAt): void
    {
        $filename = $this->filename($title, 'xls');

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo "\xEF\xBB\xBF";
        echo '<!doctype html><html><head><meta charset="utf-8">';
        echo '<style>body{font-family:Arial,sans-serif}table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:6px;vertical-align:top}th{background:#e9eef7}.summary td{border:0;padding:3px 6px 3px 0}.status-cell{font-weight:bold;text-align:center}.status-received{background:#dff3e6;color:#146c43}.status-not-received{background:#fde2e1;color:#b42318}</style>';
        echo '</head><body>';
        echo '<h2>' . $this->html($title) . '</h2>';
        echo '<table class="summary">';
        echo '<tr><td><strong>Aid Support:</strong></td><td>' . $this->html($aid['aid_name'] ?? '') . '</td></tr>';
        echo '<tr><td><strong>Description:</strong></td><td>' . $this->html($aid['description'] ?? '-') . '</td></tr>';
        echo '<tr><td><strong>Generated:</strong></td><td>' . $this->html($generatedAt) . '</td></tr>';
        echo '<tr><td><strong>Total Residents:</strong></td><td>' . number_format($summary['total']) . '</td></tr>';
        echo '<tr><td><strong>Received:</strong></td><td>' . number_format($summary['received']) . '</td></tr>';
        echo '<tr><td><strong>Not Received:</strong></td><td>' . number_format($summary['not_received']) . '</td></tr>';
        echo '<tr><td><strong>Requested By:</strong></td><td>' . $this->html(AuthService::username()) . '</td></tr>';
        echo '</table><br>';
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
                $attributes = $key === 'status' ? $this->statusExcelAttributes($row) : '';
                echo '<td' . $attributes . '>' . $this->html($this->cellValue($row, $key, $index + 1)) . '</td>';
            }
            echo '</tr>';
        }

        echo '</tbody></table></body></html>';
        exit;
    }

    private function downloadPdf(string $title, array $aid, array $rows, array $summary, string $generatedAt): void
    {
        $pdf = $this->buildPdf($title, $aid, $rows, $summary, $generatedAt);
        $filename = $this->filename($title, 'pdf');

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));

        echo $pdf;
        exit;
    }

    private function buildPdf(string $title, array $aid, array $rows, array $summary, string $generatedAt): string
    {
        $pageWidth = 842.0;
        $pageHeight = 595.0;
        $margin = 28.0;
        $bottomMargin = 28.0;
        $lineHeight = 9.5;
        $columns = [
            ['key' => 'row_number', 'label' => 'No.', 'width' => 26.0],
            ['key' => 'status', 'label' => 'Status', 'width' => 66.0],
            ['key' => 'name', 'label' => 'Name', 'width' => 108.0],
            ['key' => 'address', 'label' => 'Address', 'width' => 128.0],
            ['key' => 'precinct_number', 'label' => 'Precinct', 'width' => 48.0],
            ['key' => 'super_leader_name', 'label' => 'Super Leader', 'width' => 85.0],
            ['key' => 'leader_name', 'label' => 'Team Leader', 'width' => 85.0],
            ['key' => 'contact_number', 'label' => 'Contact', 'width' => 68.0],
            ['key' => 'received_at', 'label' => 'Received Date', 'width' => 80.0],
            ['key' => 'checked_by_username', 'label' => 'Checked By', 'width' => 88.0],
        ];

        $pages = [];
        $content = '';
        $y = 0.0;

        $startPage = function () use (&$content, &$y, $pageHeight, $margin, $columns, $title, $aid, $summary, $generatedAt): void {
            $content = '';
            $y = $pageHeight - $margin;
            $content .= $this->pdfText($margin, $y, $title, 14, true);
            $y -= 15;
            $content .= $this->pdfText($margin, $y, 'Aid Support: ' . ($aid['aid_name'] ?? ''), 8);
            $y -= 11;
            $content .= $this->pdfText($margin, $y, 'Description: ' . (($aid['description'] ?? '') !== '' ? $aid['description'] : '-'), 8);
            $y -= 11;
            $content .= $this->pdfText($margin, $y, 'Generated: ' . $generatedAt . '    Total: ' . $summary['total'] . '    Received: ' . $summary['received'] . '    Not Received: ' . $summary['not_received'] . '    Requested By: ' . AuthService::username(), 8);
            $y -= 20;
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
                if ($column['key'] === 'status') {
                    $fill = $this->statusColor($row, true);
                    $content .= sprintf(
                        "q %.3F %.3F %.3F rg\n",
                        $fill[0],
                        $fill[1],
                        $fill[2]
                    );
                    $content .= $this->pdfRect($x, $y - $rowHeight, $column['width'], $rowHeight, 'f');
                    $content .= "Q\n";
                }

                $content .= $this->pdfRect($x, $y - $rowHeight, $column['width'], $rowHeight, 'S');
                $lineY = $y - 12;
                $textColor = $column['key'] === 'status' ? $this->statusColor($row, false) : null;

                foreach ($wrapped[$column['key']] as $line) {
                    $content .= $this->pdfText($x + 3, $lineY, $line, 7.5, $column['key'] === 'status', $textColor);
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

    private function pdfText(float $x, float $y, string $text, float $size, bool $bold = false, ?array $color = null): string
    {
        $weight = $bold ? '0 Tr ' : '';
        $prefix = '';
        $suffix = '';

        if ($color !== null) {
            $prefix = sprintf("q %.3F %.3F %.3F rg\n", $color[0], $color[1], $color[2]);
            $suffix = "Q\n";
        }

        return $prefix . sprintf(
            "BT /F1 %.2F Tf %s1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $size,
            $weight,
            $x,
            $y,
            $this->pdfEscape($text)
        ) . $suffix;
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

    private function statusClass(array $row): string
    {
        return ((int) ($row['received'] ?? 0) === 1)
            ? 'status-cell status-received'
            : 'status-cell status-not-received';
    }

    private function statusExcelAttributes(array $row): string
    {
        $received = (int) ($row['received'] ?? 0) === 1;
        $background = $received ? '#DFF3E6' : '#FDE2E1';
        $color = $received ? '#146C43' : '#B42318';

        return ' class="' . $this->statusClass($row) . '" bgcolor="' . $background . '" style="font-weight:bold;text-align:center;background-color:' . $background . ';color:' . $color . ';"';
    }

    private function statusColor(array $row, bool $background): array
    {
        $received = (int) ($row['received'] ?? 0) === 1;

        if ($background) {
            return $received ? [0.875, 0.953, 0.902] : [0.992, 0.886, 0.882];
        }

        return $received ? [0.078, 0.424, 0.263] : [0.706, 0.137, 0.094];
    }

    private function filename(string $title, string $extension): string
    {
        $safeTitle = preg_replace('/[^A-Za-z0-9 -]+/', ' ', $title);
        $safeTitle = preg_replace('/\s+/', ' ', trim((string) $safeTitle));
        $safeTitle = $safeTitle !== '' ? $safeTitle : 'Aid Support Report';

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
