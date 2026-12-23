<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * E-mail masking of free text for report_lifestory.
 *
 * @package     report_lifestory
 * @copyright   2026 Datacurso
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace report_lifestory\local;

/**
 * Replaces the e-mail addresses written inside a free text before it leaves the site.
 */
class email_masker {
    /** @var string Placeholder of an e-mail address. */
    public const PLACEHOLDER = '[EMAIL]';

    /** @var string Sent instead of a text that could not be checked. */
    public const WITHHELD = '[TEXT_WITHHELD]';

    /** @var string Dot written between brackets: "[dot]", "(punto)", "{.}". */
    private const BRACKET_DOT = '[(\\[{]\\s{0,5}+(?:dot|punto|\\.)\\s{0,5}+[)\\]}]';

    /** @var string At sign written between brackets: "[at]", "(arroba)", "{@}". */
    private const BRACKET_AT = '[(\\[{]\\s{0,5}+(?:at|arroba|@)\\s{0,5}+[)\\]}]';

    /** @var string Endings accepted after a bare «dot» or «punto» when the at sign is only the word «arroba». */
    private const SPELLED_ENDINGS = 'com|net|org|edu|gov|gob|mil|int|info|biz|co|es|mx|ar|cl|pe|ec|uy|py|bo|ve|br|cr|gt|us|uk';

    /**
     * Mask every e-mail address in a text.
     *
     * Recognised forms: the usual one (name@domain.ending), separators between brackets ("name [at] domain [dot] com")
     * and the word «arroba» between a name and a domain. A bare «at» is never a separator, and a bare «dot» or «punto»
     * only counts after a bracketed at sign or «arroba». Encoded characters and addresses without a domain ending
     * are not recognised.
     *
     * @param string $text Free text.
     * @return string The text safe to send, or WITHHELD when it could not be checked.
     */
    public static function mask(string $text): string {
        return preg_replace([self::disguised_pattern(), self::usual_pattern()], self::PLACEHOLDER, $text) ?? self::WITHHELD;
    }

    /**
     * Pattern of an address whose at sign is between brackets or spelled «arroba».
     *
     * Every repetition is bounded or possessive, and a match can only start at the beginning of a name, so the time
     * grows linearly with the text.
     *
     * @return string
     */
    private static function disguised_pattern(): string {
        $char = '[\pL\pM\pN.!#$%&\'*+\/=?^_\x60~\-]';
        $label = '[\pL\pM\pN\-]++';
        $ending = '(?:xn--[a-z0-9\-]++|\pL[\pL\pM]++)';
        $mark = '(?:\.|\s{0,5}+' . self::BRACKET_DOT . '\s{0,5}+)';
        $word = '\s{1,5}+(?:dot|punto)\s{1,5}+';
        $domain = "{$label}(?:(?:{$mark}|{$word}){$label}){0,10}";

        $bracketed = '\s{0,5}+' . self::BRACKET_AT . "\s{0,5}+{$domain}(?:{$mark}|{$word}){$ending}";
        $spelled = "\s{1,5}+arroba\s{1,5}+{$domain}(?:{$mark}{$ending}|{$word}(?:" . self::SPELLED_ENDINGS . '))';

        return "/(?<!{$char}){$char}++(?:{$bracketed}|{$spelled})(?![\pL\pM\pN])/iu";
    }

    /**
     * Pattern of an address written with "@", whose dots may be between brackets.
     *
     * @return string
     */
    private static function usual_pattern(): string {
        // The name takes every character an address may carry unquoted (RFC 5322 atext) and the combining marks
        // (\pM) of decomposed accents; \x60 is the backtick. The ending is a word or a punycode label.
        $bracketdot = '\s{0,5}+' . self::BRACKET_DOT . '\s{0,5}+';
        return '/[\pL\pM\pN.!#$%&\'*+\/=?^_\x60{|}~\-]++@(?:[\pL\pM\pN.\-]++' . $bracketdot . '){0,10}'
            . '[\pL\pM\pN.\-]+(?:\.|' . $bracketdot . ')(?:xn--[a-z0-9\-]+|\pL[\pL\pM]+)/iu';
    }

    /**
     * Mask every e-mail address in the strings of a payload branch.
     *
     * @param array $data Payload branch.
     * @return array The branch with every string masked.
     */
    public static function mask_all(array $data): array {
        array_walk_recursive($data, static function (&$value): void {
            if (is_string($value)) {
                $value = self::mask($value);
            }
        });
        return $data;
    }
}
