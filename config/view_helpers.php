<?php




if (!function_exists('normalize_text_linebreaks')) {
    function normalize_text_linebreaks(?string $s): string
    {
        if ($s === null || $s === '') {
            return '';
        }
        $s = str_replace(['\\r\\n', '\\n', '\\r'], "\n", $s);
        return str_replace(["\r\n", "\r"], "\n", $s);
    }
}






if (!function_exists('normalize_display_text')) {
    function normalize_display_text(?string $s): string
    {
        if ($s === null || $s === '') {
            return '';
        }

        
        if (preg_match('/\\\\[nrt"\\\\]/', $s)) {
            for ($i = 0; $i < 2; $i++) {
                $next = stripslashes($s);
                if ($next === $s) {
                    break;
                }
                $s = $next;
            }
        }

        return normalize_text_linebreaks($s);
    }
}
