<?php
/* =====================================================================
 * Theme system for the customer chat (and later the client dashboard).
 * LOCKED in code (no business can change them): type scale, spacing grid,
 * 44px touch targets, focus ring, reduced motion, minimum contrast
 * (text 4.5:1, controls 3:1), no web fonts or third-party requests.
 * ADAPTABLE per business (cfg 'theme'): preset, brand colour, mode
 * (light/dark/auto), corners, density, font family, header style.
 * Colours that would fail contrast are corrected automatically.
 * ===================================================================== */
function bz_theme_presets(){
    return ['hview' => ['H View blue', '#1E4CFF'], 'emerald' => ['Emerald', '#0F8A5F'], 'saffron' => ['Saffron', '#E8590C'], 'rose' => ['Rose', '#D6336C'],
        'violet' => ['Violet', '#6741D9'], 'teal' => ['Teal', '#0B7285'], 'slate' => ['Slate', '#334155'], 'gold' => ['Gold', '#C99A06']];
}
function bz_theme_options(){
    return ['mode' => ['light' => 'Light', 'dark' => 'Dark', 'auto' => 'Follow the customer\'s phone'],
        'radius' => ['sharp' => 'Sharp', 'soft' => 'Soft', 'round' => 'Round'],
        'density' => ['comfortable' => 'Comfortable', 'compact' => 'Compact'],
        'font' => ['system' => 'System (fastest)', 'rounded' => 'Rounded', 'indic' => 'Best for Hindi & Telugu'],
        'header' => ['brand' => 'Brand colour', 'light' => 'Light']];
}
function bz_theme_clean($t){
    $t = is_array($t) ? $t : []; $o = bz_theme_options(); $p = bz_theme_presets();
    $c = ['preset' => isset($p[$t['preset'] ?? '']) ? $t['preset'] : 'hview', 'brand' => preg_match('/^#[0-9a-f]{6}$/i', (string)($t['brand'] ?? '')) ? strtoupper($t['brand']) : ''];
    foreach ($o as $k => $vals) { $d = array_keys($vals)[0]; $c[$k] = isset($vals[$t[$k] ?? '']) ? $t[$k] : $d; }
    return $c;
}
/* ---------------- colour maths (WCAG 2.x relative luminance) */
function bz_c_rgb($h){ $h = ltrim($h, '#'); return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))]; }
function bz_c_hex(array $c){ return sprintf('#%02X%02X%02X', max(0, min(255, (int)round($c[0]))), max(0, min(255, (int)round($c[1]))), max(0, min(255, (int)round($c[2])))); }
function bz_c_lum($h){ $o = 0; foreach (bz_c_rgb($h) as $i => $v) { $v /= 255; $v = $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4); $o += [0.2126, 0.7152, 0.0722][$i] * $v; } return $o; }
function bz_c_contrast($a, $b){ $x = bz_c_lum($a); $y = bz_c_lum($b); return (max($x, $y) + 0.05) / (min($x, $y) + 0.05); }
function bz_c_mix($a, $b, $t){ $x = bz_c_rgb($a); $y = bz_c_rgb($b); return bz_c_hex([$x[0] + ($y[0] - $x[0]) * $t, $x[1] + ($y[1] - $x[1]) * $t, $x[2] + ($y[2] - $x[2]) * $t]); }
/* move $c toward black (light backgrounds) or white (dark) until it reaches $min contrast against $bg */
function bz_c_fit($c, $bg, $min){
    if (bz_c_contrast($c, $bg) >= $min) return $c;
    $to = bz_c_lum($bg) > 0.4 ? '#000000' : '#FFFFFF';
    for ($t = 0.05; $t <= 1.0; $t += 0.05) { $x = bz_c_mix($c, $to, $t); if (bz_c_contrast($x, $bg) >= $min) return $x; }
    return $to;
}
/* resolved tokens + a short report of automatic corrections */
function bz_theme_resolve(array $w, $override = null){
    $t = bz_theme_clean(is_array($override) ? $override : ($w['cfg']['theme'] ?? []));
    if ($t['brand'] === '' && empty($w['cfg']['theme']) && preg_match('/^#[0-9a-f]{6}$/i', (string)($w['cfg']['color'] ?? '')) && strtoupper($w['cfg']['color']) !== '#1E4CFF' && !is_array($override)) $t['brand'] = strtoupper($w['cfg']['color']); /* older colour setting */
    $brand = $t['brand'] ?: bz_theme_presets()[$t['preset']][1];
    $pal = ['light' => ['bg' => '#F5F6FB', 'surface' => '#FFFFFF', 'ink' => '#14182B', 'soft' => '#5D6478', 'line' => '#E3E6EE', 'staff' => '#FFF7E0', 'staffline' => '#F2D98A', 'err' => '#B42318', 'ok' => '#08773D'],
        'dark' => ['bg' => '#0E1120', 'surface' => '#171B2E', 'ink' => '#EEF0F7', 'soft' => '#A9AFC3', 'line' => '#2B3150', 'staff' => '#3A2F0B', 'staffline' => '#6B5714', 'err' => '#FF8A80', 'ok' => '#3DDC84']];
    $mk = function ($m) use ($brand, $pal, $t) {
        $p = $pal[$m]; $notes = [];
        $on = bz_c_contrast('#FFFFFF', $brand) >= bz_c_contrast('#111827', $brand) ? '#FFFFFF' : '#111827';
        $fill = $brand;
        if (bz_c_contrast($on, $fill) < 4.5) { $fill = bz_c_fit($brand, $on, 4.5); $notes[] = 'Buttons use a deeper shade of your colour so their text stays readable.'; }
        $text = bz_c_fit($brand, $p['surface'], 4.5); if ($text !== $brand) $notes[] = 'Links and labels use a ' . ($m === 'dark' ? 'lighter' : 'darker') . ' shade of your colour for readability.';
        $ui = bz_c_fit($brand, $p['surface'], 3.0);
        $head = $t['header'] === 'light' ? ['bg' => $p['surface'], 'ink' => $p['ink'], 'chip' => bz_c_mix($brand, $p['surface'], 0.88)] : ['bg' => $fill, 'ink' => $on, 'chip' => $on === '#FFFFFF' ? 'rgba(255,255,255,.2)' : 'rgba(0,0,0,.1)'];
        return ['--bz' => $fill, '--bz-on' => $on, '--bz-text' => $text, '--bz-ui' => $ui, '--bz-soft' => bz_c_mix($brand, $p['surface'], $m === 'dark' ? 0.8 : 0.9),
            '--bg' => $p['bg'], '--surface' => $p['surface'], '--ink' => $p['ink'], '--soft' => $p['soft'], '--line' => $p['line'], '--staff' => $p['staff'], '--staff-line' => $p['staffline'],
            '--err' => $p['err'], '--ok' => $p['ok'], '--head-bg' => $head['bg'], '--head-ink' => $head['ink'], '--head-chip' => $head['chip'], 'notes' => $notes];
    };
    $r = ['sharp' => ['6px', '10px'], 'soft' => ['16px', '14px'], 'round' => ['22px', '20px']][$t['radius']];
    $d = $t['density'] === 'compact' ? ['7px', '11px', '6px'] : ['10px', '13px', '8px'];
    $f = ['system' => 'system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans",sans-serif', 'rounded' => 'ui-rounded,"SF Pro Rounded","Nunito","Segoe UI",system-ui,sans-serif',
        'indic' => '"Noto Sans","Noto Sans Telugu","Noto Sans Devanagari","Nirmala UI","Mangal","Gautami",system-ui,sans-serif'][$t['font']];
    $shared = ['--r-bubble' => $r[0], '--r-card' => $r[1], '--pad-y' => $d[0], '--pad-x' => $d[1], '--gap' => $d[2], '--font' => $f];
    return ['theme' => $t, 'brand' => $brand, 'light' => $mk('light') + $shared, 'dark' => $mk('dark') + $shared];
}
function bz_theme_css(array $R){
    $vars = function (array $v) { $o = ''; foreach ($v as $k => $x) if ($k !== 'notes') $o .= $k . ':' . $x . ';'; return $o; };
    $m = $R['theme']['mode'];
    /* locked tokens: type, spacing, tap size, focus */
    $locked = '--fs-xs:12px;--fs-sm:13.5px;--fs-md:15px;--fs-lg:16px;--tap:44px;--focus:3px;';
    if ($m === 'auto') return ':root{' . $locked . $vars($R['light']) . 'color-scheme:light dark}@media (prefers-color-scheme:dark){:root{' . $vars($R['dark']) . '}}';
    return ':root{' . $locked . $vars($R[$m]) . 'color-scheme:' . $m . '}';
}
/* admins can preview a theme before saving: ?tp=<base64url JSON> */
function bz_theme_preview_override(){
    if (empty($_GET['tp']) || !function_exists('is_admin') || !is_admin()) return null;
    $j = json_decode((string)base64_decode(strtr((string)$_GET['tp'], '-_', '+/')), true);
    return is_array($j) ? $j : null;
}
