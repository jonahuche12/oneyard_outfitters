<?php

namespace App\Support\Pdf;

/** Minimal server-side SVG bar charts for PDFs (dompdf cannot run Chart.js). Returns null when there is nothing to draw. */
class SvgChart
{
    private static function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public static function horizontal(array $data, string $color = '#4f46e5', int $width = 520): ?string
    {
        $rows = array_slice($data, 0, 12, true);
        if ($rows === []) {
            return null;
        }

        $labelW = 150;
        $valueW = 70;
        $barMax = $width - $labelW - $valueW;
        $rowH = 20;
        $max = max(1.0, ...array_values(array_map(fn ($v) => max(0.0, (float) $v), $rows)));
        $height = count($rows) * $rowH + 6;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">';
        $i = 0;
        foreach ($rows as $label => $value) {
            $y = $i++ * $rowH + 3;
            $w = max(0.0, (float) $value) / $max * $barMax;
            $svg .= '<text x="0" y="'.($y + 11).'" font-family="Helvetica" font-size="9" fill="#334155">'.self::esc(mb_strimwidth((string) $label, 0, 28, '...')).'</text>';
            $svg .= '<rect x="'.$labelW.'" y="'.($y + 2).'" width="'.round($w, 1).'" height="12" fill="'.$color.'"/>';
            $svg .= '<text x="'.round($labelW + $w + 4, 1).'" y="'.($y + 11).'" font-family="Helvetica" font-size="9" fill="#0f172a">'.number_format((float) $value, 0).'</text>';
        }

        return $svg.'</svg>';
    }

    public static function daily(array $revenue, array $collections, int $width = 520, int $height = 170): ?string
    {
        $days = array_keys($revenue + $collections);
        sort($days);
        $days = array_slice($days, -31);
        if ($days === []) {
            return null;
        }

        $padL = 48;
        $padB = 22;
        $padT = 8;
        $plotW = $width - $padL - 4;
        $plotH = $height - $padB - $padT;
        $max = 1.0;
        foreach ($days as $d) {
            $max = max($max, (float) ($revenue[$d] ?? 0), (float) ($collections[$d] ?? 0));
        }

        $slot = $plotW / count($days);
        $barW = max(1.0, ($slot - 2) / 2);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">';
        $svg .= '<line x1="'.$padL.'" y1="'.($padT + $plotH).'" x2="'.($width - 4).'" y2="'.($padT + $plotH).'" stroke="#94a3b8" stroke-width="1"/>';
        $svg .= '<text x="0" y="'.($padT + 8).'" font-family="Helvetica" font-size="8" fill="#64748b">'.number_format($max, 0).'</text>';
        $svg .= '<text x="0" y="'.($padT + $plotH).'" font-family="Helvetica" font-size="8" fill="#64748b">0</text>';

        $step = (int) ceil(count($days) / 10);
        foreach ($days as $i => $d) {
            $x = $padL + $i * $slot + 1;
            foreach ([[$revenue, '#4f46e5', 0], [$collections, '#059669', $barW]] as [$set, $color, $off]) {
                $h = max(0.0, (float) ($set[$d] ?? 0)) / $max * $plotH;
                $svg .= '<rect x="'.round($x + $off, 1).'" y="'.round($padT + $plotH - $h, 1).'" width="'.round($barW, 1).'" height="'.round($h, 1).'" fill="'.$color.'"/>';
            }
            if ($i % $step === 0) {
                $svg .= '<text x="'.round($x + $barW, 1).'" y="'.($height - 8).'" font-family="Helvetica" font-size="7" text-anchor="middle" fill="#64748b">'.self::esc(substr((string) $d, 5)).'</text>';
            }
        }

        return $svg.'</svg>';
    }
}
