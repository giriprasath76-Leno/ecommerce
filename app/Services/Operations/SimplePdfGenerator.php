<?php

namespace App\Services\Operations;

class SimplePdfGenerator
{
    /** @param list<string> $lines */
    public function render(array $lines): string
    {
        $streamLines = ["BT\n", "/F1 11 Tf\n", "48 760 Td\n", "16 TL\n"];
        foreach ($lines as $index => $line) {
            $clean = preg_replace('/[^\x20-\x7E]/', ' ', $line) ?? '';
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
            if ($index === 0) {
                $streamLines[] = "({$escaped}) Tj\n";
            } else {
                $streamLines[] = "T* ({$escaped}) Tj\n";
            }
        }
        $streamLines[] = "ET\n";
        $stream = implode('', $streamLines);
        $length = strlen($stream);

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => "<< /Length {$length} >>\nstream\n{$stream}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
