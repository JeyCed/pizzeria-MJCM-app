<?php

namespace App\Support;

/**
 * Ilustraciones vectoriales (SVG) de la comida, generadas con código.
 * Así la página se ve bien sin fotos; cuando tengas fotos reales solo cambias la etiqueta en
 * resources/views/components/food-art.blade.php.
 *
 * El nombre del producto SOLO se usa para elegir ingredientes; nunca se escribe dentro del SVG,
 * por lo que no hay riesgo de inyectar HTML.
 */
final class FoodArt
{
    private const RED = '#d7141f';

    /** Generador pseudoaleatorio determinista: el mismo nombre dibuja siempre la misma pizza. */
    private static function rng(string $seed): \Closure
    {
        $state = crc32($seed) ?: 1;

        return function () use (&$state): float {
            $state = ($state * 1103515245 + 12345) & 0x7fffffff;

            return $state / 0x7fffffff;
        };
    }

    private static function plain(string $text): string
    {
        $text = mb_strtolower($text);

        return strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }

    /** SVG listo para imprimir con {!! !!}. $category ayuda a elegir el dibujo (bebida, postre…). */
    public static function svg(string $name, ?string $category = null, string $class = ''): string
    {
        $n = self::plain($name);
        $c = self::plain((string) $category);

        $body = match (true) {
            str_contains($c, 'bebida') => self::drink($n),
            str_contains($c, 'postre') => self::dessert($n),
            str_contains($c, 'complemento') => self::side($n),
            str_contains($c, 'combo') => self::combo($n),
            default => self::pizza($n),
        };

        $class = htmlspecialchars($class, ENT_QUOTES);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" class="'.$class.'" role="img" aria-hidden="true" focusable="false">'.$body.'</svg>';
    }

    // ── Pizza ────────────────────────────────────────────────────────────────

    /** Pizza redonda con los ingredientes que sugiere el nombre. */
    public static function pizza(string $n, int $slices = 8): string
    {
        $rand = self::rng($n);
        $out = '<ellipse cx="100" cy="178" rx="70" ry="9" fill="#000" opacity=".25"/>';
        $out .= '<circle cx="100" cy="100" r="92" fill="#d98a2b"/>';
        $out .= '<circle cx="100" cy="100" r="92" fill="none" stroke="#a9611a" stroke-width="3"/>';
        $out .= '<circle cx="100" cy="100" r="86" fill="#eab25a" opacity=".55"/>';
        $out .= '<circle cx="100" cy="100" r="79" fill="'.self::RED.'"/>';
        $out .= '<circle cx="100" cy="100" r="75" fill="#f6c453"/>';

        // Manchas de queso derretido.
        for ($i = 0; $i < 9; $i++) {
            $a = $rand() * 6.2832;
            $d = sqrt($rand()) * 62;
            $out .= self::ellipse(100 + cos($a) * $d, 100 + sin($a) * $d, 9 + $rand() * 12, 6 + $rand() * 8, $rand() * 180, $i % 2 ? '#fbdc86' : '#e9a92f', .55);
        }

        $out .= self::toppings($n, $rand);

        // Cortes en rebanadas.
        for ($i = 0; $i < $slices; $i++) {
            $a = $i * (6.2832 / $slices) + .39;
            $out .= '<line x1="100" y1="100" x2="'.round(100 + cos($a) * 79, 1).'" y2="'.round(100 + sin($a) * 79, 1).'" stroke="#8a4a12" stroke-width="1.6" opacity=".35"/>';
        }

        return $out;
    }

    /** @param \Closure():float $rand */
    private static function toppings(string $n, \Closure $rand): string
    {
        $has = fn (string ...$words) => (bool) array_filter($words, fn ($w) => str_contains($n, $w));

        $kinds = [];
        if ($has('pepperoni')) {
            $kinds = ['pepperoni' => 11];
        } elseif ($has('hawaian')) {
            $kinds = ['ham' => 8, 'pineapple' => 8];
        } elseif ($has('quesos')) {
            $kinds = ['cheese' => 14];
        } elseif ($has('mexican')) {
            $kinds = ['chorizo' => 9, 'jalapeno' => 5, 'onion' => 4];
        } elseif ($has('vegetarian')) {
            $kinds = ['mushroom' => 6, 'pepper' => 6, 'olive' => 6, 'tomato' => 3];
        } elseif ($has('suprema')) {
            $kinds = ['pepperoni' => 6, 'mushroom' => 4, 'pepper' => 4, 'ham' => 4, 'olive' => 3];
        } elseif ($has('margherita', 'margarita')) {
            $kinds = ['tomato' => 6, 'basil' => 8];
        } else {
            $kinds = ['pepperoni' => 7, 'olive' => 4, 'basil' => 3];
        }

        // Posiciones repartidas en espiral dorada para que no se encimen demasiado.
        $total = array_sum($kinds);
        $points = [];
        for ($i = 0; $i < $total; $i++) {
            $r = 14 + 52 * sqrt(($i + .5) / $total);
            $a = $i * 2.39996 + $rand() * .5;
            $points[] = [100 + cos($a) * $r, 100 + sin($a) * $r];
        }
        // Mezcla estable: los tipos se alternan por la espiral en vez de agruparse.
        $queue = [];
        while (array_sum($kinds) > 0) {
            foreach ($kinds as $kind => $left) {
                if ($left > 0) {
                    $queue[] = $kind;
                    $kinds[$kind]--;
                }
            }
        }

        $out = '';
        foreach ($queue as $i => $kind) {
            [$x, $y] = $points[$i];
            $out .= self::topping($kind, $x, $y, $rand);
        }

        return $out;
    }

    /** @param \Closure():float $rand */
    private static function topping(string $kind, float $x, float $y, \Closure $rand): string
    {
        $x = round($x, 1);
        $y = round($y, 1);
        $rot = round($rand() * 360);

        return match ($kind) {
            'pepperoni' => '<circle cx="'.$x.'" cy="'.$y.'" r="10.5" fill="#a3121b"/><circle cx="'.$x.'" cy="'.$y.'" r="8.5" fill="#c4202a"/>'
                .'<circle cx="'.($x - 3).'" cy="'.($y - 2).'" r="1.3" fill="#8a0f17"/><circle cx="'.($x + 3).'" cy="'.($y + 2.5).'" r="1.3" fill="#8a0f17"/><circle cx="'.($x + 1).'" cy="'.($y - 4).'" r="1" fill="#8a0f17"/>',
            'chorizo' => '<circle cx="'.$x.'" cy="'.$y.'" r="6.5" fill="#b5391a"/><circle cx="'.($x - 1.5).'" cy="'.($y - 1.5).'" r="2" fill="#d9622f"/><circle cx="'.($x + 2).'" cy="'.($y + 2).'" r="1.6" fill="#8e2a12"/>',
            'ham' => '<rect x="'.($x - 7).'" y="'.($y - 5).'" width="14" height="10" rx="2" fill="#f1a1a8" transform="rotate('.$rot.' '.$x.' '.$y.')"/><rect x="'.($x - 5).'" y="'.($y - 3).'" width="10" height="3" rx="1.5" fill="#f8c6ca" transform="rotate('.$rot.' '.$x.' '.$y.')"/>',
            'pineapple' => '<path d="M'.($x - 7).' '.($y + 5).' L'.($x).' '.($y - 7).' L'.($x + 7).' '.($y + 5).' Z" fill="#f7e04a" stroke="#d9b92a" stroke-width="1.2" stroke-linejoin="round" transform="rotate('.$rot.' '.$x.' '.$y.')"/>',
            'mushroom' => '<g transform="rotate('.$rot.' '.$x.' '.$y.')"><path d="M'.($x - 8).' '.($y + 1).' A8 7 0 0 1 '.($x + 8).' '.($y + 1).' Z" fill="#e8dcc6" stroke="#b9a98a" stroke-width="1"/><rect x="'.($x - 2.5).'" y="'.($y + 1).'" width="5" height="6" rx="1.5" fill="#f4ecdc" stroke="#b9a98a" stroke-width="1"/></g>',
            'pepper' => '<path d="M'.($x - 8).' '.$y.' A8 8 0 0 1 '.($x + 8).' '.$y.'" fill="none" stroke="#2f8a3a" stroke-width="3.4" stroke-linecap="round" transform="rotate('.$rot.' '.$x.' '.$y.')"/>',
            'olive' => '<circle cx="'.$x.'" cy="'.$y.'" r="5.4" fill="#232323"/><circle cx="'.$x.'" cy="'.$y.'" r="2.1" fill="#f6c453"/>',
            'jalapeno' => '<circle cx="'.$x.'" cy="'.$y.'" r="5.8" fill="#3e9a2c"/><circle cx="'.$x.'" cy="'.$y.'" r="3.2" fill="#b7e07a"/><circle cx="'.($x + 1).'" cy="'.($y - 1).'" r=".9" fill="#f6f1c8"/>',
            'onion' => '<circle cx="'.$x.'" cy="'.$y.'" r="7" fill="none" stroke="#e9d3f0" stroke-width="2.2"/><circle cx="'.$x.'" cy="'.$y.'" r="3.6" fill="none" stroke="#c9a3d6" stroke-width="1.6"/>',
            'tomato' => '<circle cx="'.$x.'" cy="'.$y.'" r="10" fill="#d7141f"/><circle cx="'.$x.'" cy="'.$y.'" r="7.6" fill="#ef4a52"/><circle cx="'.($x - 2.5).'" cy="'.($y - 1).'" r="1.2" fill="#f9c9a0"/><circle cx="'.($x + 2.5).'" cy="'.($y + 1.5).'" r="1.2" fill="#f9c9a0"/>',
            'basil' => '<path d="M'.$x.' '.($y + 7).' C'.($x - 9).' '.($y + 1).' '.($x - 5).' '.($y - 8).' '.$x.' '.($y - 7).' C'.($x + 5).' '.($y - 8).' '.($x + 9).' '.($y + 1).' '.$x.' '.($y + 7).' Z" fill="#2f8a3a" transform="rotate('.$rot.' '.$x.' '.$y.')"/><path d="M'.$x.' '.($y + 6).' L'.$x.' '.($y - 5).'" stroke="#8ed08f" stroke-width="1" transform="rotate('.$rot.' '.$x.' '.$y.')"/>',
            'cheese' => self::ellipse($x, $y, 11, 7, $rot, ['#fff3cf', '#e9a92f', '#c9d8e8', '#f4e2b0'][(int) floor($rand() * 4)], .95),
            default => '',
        };
    }

    private static function ellipse(float $x, float $y, float $rx, float $ry, float $rot, string $fill, float $opacity): string
    {
        return '<ellipse cx="'.round($x, 1).'" cy="'.round($y, 1).'" rx="'.round($rx, 1).'" ry="'.round($ry, 1).'" fill="'.$fill.'" opacity="'.$opacity.'" transform="rotate('.round($rot).' '.round($x, 1).' '.round($y, 1).')"/>';
    }

    // ── Otras categorías ─────────────────────────────────────────────────────

    private static function drink(string $n): string
    {
        [$liquid, $foam] = match (true) {
            str_contains($n, 'jamaica') => ['#8f1226', null],
            str_contains($n, 'cerveza') => ['#e9a92f', '#fff6dc'],
            str_contains($n, 'agua') => ['#7cc4e8', null],
            default => ['#3a1d12', '#e8d9cf'],
        };

        $out = '<ellipse cx="100" cy="182" rx="52" ry="8" fill="#000" opacity=".25"/>';
        $out .= '<path d="M62 62 H138 L128 176 Q127 183 120 183 H80 Q73 183 72 176 Z" fill="#f4f4f4" opacity=".92"/>';
        $out .= '<path d="M65 84 H135 L127 174 Q126 180 120 180 H80 Q74 180 73 174 Z" fill="'.$liquid.'"/>';
        $out .= '<rect x="86" y="110" width="28" height="3" rx="1.5" fill="#fff" opacity=".18"/>';
        $out .= '<path d="M68 70 H132 L131 82 H69 Z" fill="'.($foam ?? '#ffffff').'" opacity="'.($foam ? '1' : '.28').'"/>';
        if (! str_contains($n, 'cerveza')) {
            $out .= '<path d="M104 62 L116 22 H146" fill="none" stroke="'.self::RED.'" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>';
        }
        if (str_contains($n, 'refresco')) {
            $out .= '<rect x="76" y="120" width="48" height="32" rx="4" fill="'.self::RED.'"/><circle cx="100" cy="136" r="9" fill="#fff"/>';
        }
        $out .= '<path d="M70 70 L76 172" stroke="#fff" stroke-width="4" stroke-linecap="round" opacity=".35"/>';

        return $out;
    }

    private static function dessert(string $n): string
    {
        $out = '<ellipse cx="100" cy="176" rx="76" ry="11" fill="#000" opacity=".25"/>';
        $out .= '<ellipse cx="100" cy="160" rx="74" ry="16" fill="#f3f3f3"/><ellipse cx="100" cy="156" rx="58" ry="11" fill="#fff"/>';
        if (str_contains($n, 'churro')) {
            foreach ([[-22, 0], [0, -6], [22, 0]] as [$dx, $dy]) {
                $out .= '<rect x="'.(88 + $dx).'" y="'.(86 + $dy).'" width="24" height="74" rx="10" fill="#d89a3c" transform="rotate('.($dx * .6).' '.(100 + $dx).' '.(150 + $dy).')"/>';
                foreach ([100, 116, 132] as $yy) {
                    $out .= '<line x1="'.(92 + $dx).'" y1="'.($yy + $dy).'" x2="'.(108 + $dx).'" y2="'.($yy + $dy + 4).'" stroke="#b27424" stroke-width="2" opacity=".7"/>';
                }
            }

            return $out;
        }
        if (str_contains($n, 'cannoli')) {
            foreach ([[-26, 8, -14], [20, 4, 12]] as [$dx, $dy, $rot]) {
                $out .= '<rect x="'.(76 + $dx).'" y="'.(110 + $dy).'" width="64" height="26" rx="13" fill="#d89a3c" transform="rotate('.$rot.' '.(108 + $dx).' '.(123 + $dy).')"/>';
                $out .= '<ellipse cx="'.(76 + $dx + 3).'" cy="'.(123 + $dy).'" rx="5" ry="10" fill="#fff3dc" transform="rotate('.$rot.' '.(108 + $dx).' '.(123 + $dy).')"/>';
            }

            return $out;
        }

        // Brownie con helado (por omisión).
        $out .= '<rect x="46" y="112" width="108" height="44" rx="8" fill="#4a2616"/><rect x="46" y="112" width="108" height="14" rx="7" fill="#6b3820"/>';
        $out .= '<circle cx="100" cy="98" r="30" fill="#fbeed2"/><circle cx="90" cy="88" r="8" fill="#fff8e8" opacity=".8"/>';
        $out .= '<path d="M76 116 Q100 132 124 116" fill="none" stroke="#fbeed2" stroke-width="7" stroke-linecap="round"/>';
        $out .= '<circle cx="100" cy="70" r="6" fill="'.self::RED.'"/><path d="M100 66 Q104 56 112 54" stroke="#2f8a3a" stroke-width="2.5" fill="none" stroke-linecap="round"/>';

        return $out;
    }

    private static function side(string $n): string
    {
        $out = '<ellipse cx="100" cy="178" rx="72" ry="9" fill="#000" opacity=".25"/>';
        if (str_contains($n, 'alita')) {
            foreach ([[60, 120, -18], [118, 116, 14], [92, 78, -4]] as [$x, $y, $rot]) {
                $out .= '<g transform="rotate('.$rot.' '.$x.' '.$y.')"><ellipse cx="'.$x.'" cy="'.$y.'" rx="34" ry="22" fill="#a8421b"/><ellipse cx="'.($x - 6).'" cy="'.($y - 6).'" rx="18" ry="8" fill="#c9622e" opacity=".8"/>'
                    .'<rect x="'.($x + 28).'" y="'.($y - 5).'" width="22" height="10" rx="5" fill="#f1e6d3"/><circle cx="'.($x + 52).'" cy="'.($y - 5).'" r="6" fill="#f1e6d3"/><circle cx="'.($x + 52).'" cy="'.($y + 5).'" r="6" fill="#f1e6d3"/></g>';
            }

            return $out;
        }
        if (str_contains($n, 'ensalada')) {
            $out .= '<ellipse cx="100" cy="132" rx="72" ry="36" fill="#f3f3f3"/><ellipse cx="100" cy="124" rx="62" ry="28" fill="#2f8a3a"/>';
            foreach ([[70, 116], [100, 108], [130, 118], [86, 132], [116, 134]] as [$x, $y]) {
                $out .= '<ellipse cx="'.$x.'" cy="'.$y.'" rx="16" ry="9" fill="#6fbf6a" transform="rotate('.($x % 50).' '.$x.' '.$y.')"/>';
            }
            foreach ([[84, 112], [118, 124], [98, 130]] as [$x, $y]) {
                $out .= '<rect x="'.$x.'" y="'.$y.'" width="10" height="10" rx="2" fill="#e8b45c"/>';
            }

            return $out;
        }

        // Palitos de queso / pan de ajo.
        foreach ([[52, 78], [74, 66], [96, 56], [118, 50]] as $i => [$x, $y]) {
            $out .= '<rect x="'.$x.'" y="'.$y.'" width="22" height="108" rx="11" fill="#d98a2b" transform="rotate(14 '.($x + 11).' '.($y + 54).')"/>';
            $out .= '<rect x="'.($x + 4).'" y="'.($y + 4).'" width="8" height="98" rx="4" fill="#f6c453" opacity=".85" transform="rotate(14 '.($x + 11).' '.($y + 54).')"/>';
        }
        $out .= '<ellipse cx="50" cy="168" rx="22" ry="10" fill="'.self::RED.'"/>';

        return $out;
    }

    private static function combo(string $n): string
    {
        $out = '<ellipse cx="100" cy="180" rx="84" ry="9" fill="#000" opacity=".25"/>';
        // Caja de pizza.
        $out .= '<rect x="14" y="70" width="128" height="108" rx="8" fill="#151515"/><rect x="14" y="70" width="128" height="22" rx="8" fill="#2a2a2a"/>';
        $out .= '<rect x="22" y="110" width="112" height="8" rx="4" fill="'.self::RED.'"/><rect x="40" y="126" width="76" height="6" rx="3" fill="#fff" opacity=".85"/>';
        // Pizza asomando.
        $out .= '<g transform="translate(34 4) scale(.55)">'.self::pizza($n.'combo', 6).'</g>';
        // Vaso.
        $out .= '<path d="M132 92 H184 L177 176 Q176 182 170 182 H146 Q140 182 139 176 Z" fill="#f4f4f4"/><path d="M135 108 H181 L175 174 Q174 178 170 178 H147 Q143 178 142 174 Z" fill="#3a1d12"/>';
        $out .= '<rect x="144" y="126" width="30" height="22" rx="3" fill="'.self::RED.'"/><path d="M158 92 L164 56 H182" fill="none" stroke="'.self::RED.'" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>';

        return $out;
    }
}
