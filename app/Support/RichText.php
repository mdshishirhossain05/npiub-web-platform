<?php

namespace App\Support;

/**
 * Whether a rich-text field holds anything a reader would see.
 *
 * An editor that has been opened and cleared leaves markup behind ("<p></p>",
 * "<p><br></p>", "&nbsp;"), which is not blank to filled(), so a section's
 * heading would show over nothing.
 */
final class RichText
{
    public static function hasText(?string $value): bool
    {
        $value = (string) $value;
        if (preg_match('/<(img|iframe|video|table)\b/i', $value)) {
            return true;
        }
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', '', $text);

        return $text !== '';
    }
}
