<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ChatAttachmentHelper
{
    /**
     * Save an uploaded chat attachment (PDF, doc, or image) via PersistentUpload.
     *
     * @return array{url: string, type: string, original_name: string, extension: string}
     */
    public static function storeAttachment(UploadedFile $file): array
    {
        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin'));
        $baseName = pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeBase = Str::slug($baseName) ?: 'attachment';
        $filename = Str::limit($safeBase, 45, '') . '-' . time() . '-' . Str::random(5) . '.' . $extension;

        $relativePath = PersistentUpload::save($file, 'chat_attachments', $filename);

        $imageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $type = in_array($extension, $imageExtensions, true)
            ? 'image'
            : ($extension === 'pdf' ? 'pdf' : 'document');

        return [
            'url'           => '/' . ltrim($relativePath, '/'),
            'type'          => $type,
            'original_name' => (string) $file->getClientOriginalName(),
            'extension'     => $extension,
        ];
    }

    /**
     * Format chat message safely: escape HTML, preserve line breaks, render **bold** cleanly.
     */
    public static function formatHtml(?string $text): string
    {
        $escaped = e((string) ($text ?? ''));
        $formatted = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escaped) ?? $escaped;

        return nl2br($formatted, false);
    }

    /**
     * Strip markdown bold markers for compact list snippets.
     */
    public static function plainSnippet(?string $text, int $limit = 90): string
    {
        $clean = str_replace('**', '', (string) ($text ?? ''));
        $clean = preg_replace('/\s+/', ' ', trim($clean)) ?? '';

        return Str::limit($clean, $limit);
    }

    /**
     * Compute 1-2 uppercase initials from a display name.
     */
    public static function initials(?string $name, string $fallback = 'U'): string
    {
        $parts = preg_split('/\s+/', trim((string) ($name ?? '')), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($parts)) {
            return $fallback;
        }
        if (count($parts) === 1) {
            return strtoupper(mb_substr($parts[0], 0, 2));
        }

        return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
    }

    /**
     * Resolve whether a stored avatar path is loadable (returns null if local file is missing so UI renders initials).
     */
    public static function resolveAvatarUrl(?string $rawUrl): ?string
    {
        $raw = trim((string) ($rawUrl ?? ''));
        if ($raw === '') {
            return null;
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            if (preg_match('/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?\//i', $raw)) {
                $pathOnly = ltrim((string) parse_url($raw, PHP_URL_PATH), '/');
                return PersistentUpload::exists($pathOnly) ? ('/' . $pathOnly) : null;
            }
            return $raw;
        }

        $clean = ltrim($raw, '/');
        if (str_starts_with($clean, 'uploads/')) {
            return PersistentUpload::exists($clean) ? ('/' . $clean) : null;
        }

        return is_file(public_path($clean)) ? ('/' . $clean) : null;
    }

    /**
     * Extract clean display filename for a stored attachment URL.
     */
    public static function attachmentDisplayName(?string $url, ?string $type = null): string
    {
        $clean = trim((string) ($url ?? ''));
        if ($clean === '' || str_contains($clean, '/brochure/')) {
            return 'Course_Curriculum_Brochure.pdf';
        }
        $path = parse_url($clean, PHP_URL_PATH) ?: $clean;
        $base = basename($path);
        if ($base === '' || $base === 'course-syllabus.pdf') {
            return 'Course_Curriculum_Brochure.pdf';
        }

        return $base;
    }

    /**
     * Build a standards-compliant single-page PDF 1.4 document binary for brochure downloads.
     *
     * @param  string[]  $lines
     */
    public static function buildBrochurePdf(string $heading, array $lines): string
    {
        $encodePdfText = static function (string $text): string {
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($ascii === false || $ascii === '') {
                $ascii = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
            }
            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
        };

        $stream = "BT\n/F1 18 Tf\n50 780 Td\n(" . $encodePdfText($heading) . ") Tj\n";
        $stream .= "/F2 11 Tf\n0 -28 Td\n16 TL\n";
        foreach ($lines as $line) {
            $wrappedLines = explode("\n", wordwrap((string) $line, 86, "\n", true));
            foreach ($wrappedLines as $wLine) {
                $stream .= '(' . $encodePdfText($wLine) . ") Tj\nT*\n";
            }
            $stream .= "0 -6 Td\n";
        }
        $stream .= "ET";

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[] = "6 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
