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

    /**
     * Mask every e-mail address in a text.
     *
     * Only the usual written form (name@domain.ending) is recognised: disguised spellings ("name at domain",
     * "name [at] domain", encoded characters) and addresses without a domain ending are not.
     *
     * @param string $text Free text.
     * @return string The text safe to send, or WITHHELD when it could not be checked.
     */
    public static function mask(string $text): string {
        // The name takes every character an address may carry unquoted (RFC 5322 atext) and the combining marks
        // (\pM) of decomposed accents; \x60 is the backtick. The ending is a word or a punycode label. No repetition is nested.
        $pattern = '/[\pL\pM\pN.!#$%&\'*+\/=?^_\x60{|}~\-]++@[\pL\pM\pN.\-]+\.(?:xn--[a-z0-9\-]+|\pL[\pL\pM]+)/iu';
        return preg_replace($pattern, self::PLACEHOLDER, $text) ?? self::WITHHELD;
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
