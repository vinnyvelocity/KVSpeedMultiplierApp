<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Deliberately small markdown renderer for model output.
 * Escapes all HTML first, then supports headings, lists, tables, code,
 * blockquotes and the usual inline emphasis.
 */
class Markdown
{
    public static function render(string $markdown): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $markdown));
        if ($text === '') {
            return '';
        }

        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $lines = explode("\n", $text);
        $html = [];
        $paragraph = [];
        $listType = null;
        $inCode = false;
        $codeLines = [];
        $count = count($lines);

        $flushParagraph = static function () use (&$paragraph, &$html): void {
            if ($paragraph !== []) {
                $html[] = '<p>' . self::inline(implode(' ', $paragraph)) . '</p>';
                $paragraph = [];
            }
        };

        $closeList = static function () use (&$listType, &$html): void {
            if ($listType !== null) {
                $html[] = '</' . $listType . '>';
                $listType = null;
            }
        };

        for ($i = 0; $i < $count; $i++) {
            $line = $lines[$i];
            $trimmed = trim($line);

            if (str_starts_with($trimmed, '```')) {
                $flushParagraph();
                $closeList();
                if ($inCode) {
                    $html[] = '<pre><code>' . implode("\n", $codeLines) . '</code></pre>';
                    $codeLines = [];
                    $inCode = false;
                } else {
                    $inCode = true;
                }
                continue;
            }

            if ($inCode) {
                $codeLines[] = $line;
                continue;
            }

            if ($trimmed === '') {
                $flushParagraph();
                $closeList();
                continue;
            }

            if (preg_match('/^(#{1,4})\s+(.*)$/', $trimmed, $match)) {
                $flushParagraph();
                $closeList();
                $level = min(4, strlen($match[1]));
                $html[] = '<h' . $level . '>' . self::inline($match[2]) . '</h' . $level . '>';
                continue;
            }

            if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $trimmed)) {
                $flushParagraph();
                $closeList();
                $html[] = '<hr>';
                continue;
            }

            if (preg_match('/^>\s?(.*)$/', $trimmed, $match)) {
                $flushParagraph();
                $closeList();
                $html[] = '<blockquote>' . self::inline($match[1]) . '</blockquote>';
                continue;
            }

            // Table: a header row followed by a |---|---| separator.
            if (str_contains($line, '|') && isset($lines[$i + 1])) {
                $separator = trim($lines[$i + 1]);
                if (str_contains($separator, '-') && preg_match('/^\|?[\s:|-]+\|[\s:|-]*$/', $separator)) {
                    $flushParagraph();
                    $closeList();

                    $header = array_map('trim', explode('|', trim($line, '| ')));
                    $html[] = '<div class="table-wrap"><table><thead><tr>';
                    foreach ($header as $cell) {
                        $html[] = '<th>' . self::inline($cell) . '</th>';
                    }
                    $html[] = '</tr></thead><tbody>';

                    $i += 2;
                    while ($i < $count && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
                        $cells = array_map('trim', explode('|', trim($lines[$i], '| ')));
                        $html[] = '<tr>';
                        foreach ($cells as $cell) {
                            $html[] = '<td>' . self::inline($cell) . '</td>';
                        }
                        $html[] = '</tr>';
                        $i++;
                    }
                    $html[] = '</tbody></table></div>';
                    $i--;
                    continue;
                }
            }

            if (preg_match('/^\s*[-*+]\s+(.*)$/', $line, $match)) {
                $flushParagraph();
                if ($listType !== 'ul') {
                    $closeList();
                    $html[] = '<ul>';
                    $listType = 'ul';
                }
                $html[] = '<li>' . self::inline($match[1]) . '</li>';
                continue;
            }

            if (preg_match('/^\s*\d+[.)]\s+(.*)$/', $line, $match)) {
                $flushParagraph();
                if ($listType !== 'ol') {
                    $closeList();
                    $html[] = '<ol>';
                    $listType = 'ol';
                }
                $html[] = '<li>' . self::inline($match[1]) . '</li>';
                continue;
            }

            $closeList();
            $paragraph[] = $trimmed;
        }

        if ($inCode && $codeLines !== []) {
            $html[] = '<pre><code>' . implode("\n", $codeLines) . '</code></pre>';
        }
        $flushParagraph();
        $closeList();

        return implode("\n", $html);
    }

    private static function inline(string $text): string
    {
        $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text) ?? $text;
        $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/(?<!\w)__([^_]+)__(?!\w)/', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/(?<![\w*])\*([^*\n]+)\*(?!\w)/', '<em>$1</em>', $text) ?? $text;
        $text = preg_replace(
            '/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/',
            '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>',
            $text
        ) ?? $text;

        return $text;
    }
}
