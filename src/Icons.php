<?php

declare(strict_types=1);

/**
 * The one icon set of the project: 24 px grid, 2 px round strokes, no fills.
 * Icons are decorative by default (aria-hidden); the text next to them carries the meaning.
 */
function icon(string $name, int $size = 24): string
{
    static $paths = [
        'play'     => '<path d="M7 4.5v15l12-7.5z"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'x'        => '<path d="M6 6l12 12M18 6L6 18"/>',
        'check'    => '<path d="M4.5 12.5l5 5 10-11"/>',
        'pairs'    => '<rect x="3" y="6" width="11" height="14" rx="2"/><path d="M8 6V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-1"/>',
        'trophy'   => '<path d="M8 4h8v6a4 4 0 0 1-8 0z"/><path d="M8 6H4.5a3.5 3.5 0 0 0 3.6 4M16 6h3.5a3.5 3.5 0 0 1-3.6 4M12 14v4M8 20h8"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 4.5-5.5 8-5.5s6.5 1.500 8 5.5"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'back'     => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'repeat'   => '<path d="M4 12a8 8 0 0 1 13.700-5.600L20 8.500M20 4v4.500h-4.500M20 12a8 8 0 0 1-13.700 5.600L4 15.500M4 20v-4.500h4.500"/>',
        'chart'    => '<path d="M4 20V4M4 20h16M9 16v-5M13.500 16V8M18 16v-8"/>',
        'cards'    => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'sliders'  => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        'download' => '<path d="M12 4v11M7 10.500l5 5 5-5M5 20h14"/>',
        'document' => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
        'quote'    => '<path d="M5 17v-5a5 5 0 0 1 4-5M14 17v-5a5 5 0 0 1 4-5M5 12h4v5H5zM14 12h4v5h-4z"/>',
        'lock'     => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'alert'    => '<path d="M12 4l9 16H3z"/><path d="M12 10v4.500M12 17.500v.01"/>',
        'pencil'   => '<path d="M4 20l1-4.500L16.500 4l3.500 3.500L8.500 19z"/><path d="M14 6.500l3.500 3.500"/>',
        'logout'   => '<path d="M10 4H5v16h5M9 12h11M16 8l4 4-4 4"/>',
    ];

    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}
