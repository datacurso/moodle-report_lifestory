## [1.0.11-wp] - 2026-12-23

**Compatibility note:** This version is compatible only with **Moodle Workplace 4.5**.

Brings release 1.0.11 of the Moodle 4.5 line to Workplace 4.5, keeping the per-tenant behaviour of the earlier `-wp` releases.

Request limit v2, privacy fixes and clearer messages when the AI usage limit is reached. The AI provider now words the refusals in plain language and tells the moment to try again as "today at 9:03 PM", "tomorrow at 8:00 AM" or "on Monday 21 December at 8:00 AM", in the time zone and language of the user, without the year.

### 🐞 Fixed

- Workplace only: the privacy declaration names the number of the tenant of the user, which the AI Provider adds to the requests to the Datacurso AI service.
- Mask also the disguised e-mail addresses in the free text sent to the AI service: separators between brackets (`name [at] domain [dot] com`, `name(punto)`, `{at}`) and the Spanish word «arroba» between a name and a domain. A bare «at» is never read as a separator, and a bare «dot» or «punto» only counts after a bracketed at sign or «arroba» (with «arroba» and no brackets, only before a common ending such as `com` or `es`). Encoded characters and addresses without a domain ending are still not recognised. The privacy declaration of every language pack says so (`tests/local/email_masker_test.php`)
- Mask the e-mail addresses written in teacher feedback and in course, section and activity names before they are sent to the AI service, and say so in the privacy declaration of every language pack. Addresses with special characters, decomposed accents or a punycode ending are included; the spelling "name at domain", encoded characters and addresses without a domain ending, such as `user@localhost`, are not recognised (`tests/local/email_masker_test.php`)

### 🔄 Changed

- The refusals of the request limit that the AI Provider words for the user and the page did not list (license over its site limit, request counter unavailable, signature not accepted) are shown as the provider words them, as a plain notification, instead of the generic error with its developer debugging line (`tests/local/ai_failure_test.php`)
- AI request limit: the Datacurso AI Provider limits the AI feedback per user and has it on by default with a documented value of 10 requests per user per hour (charged to the user who clicks, not to the analyzed student). An unconfigured site is not refused: the default applies and an administrator can lower it; the AI service enforces the default as a maximum. The README documents it
- When the limit is reached the page shows a normal error notification with the time to try again, without going through the developer debugging line that turned it into an error page on development sites. Any other AI failure keeps its debugging line and notification (`tests/local/ai_failure_test.php`)

- Requires `aiprovider_datacurso` 2026121802 (release 1.10.3-wp).

## [1.0.9-wp] - 2026-12-15

**Compatibility note:** This version is compatible only with **Moodle Workplace 4.5**.

### 🔄 Changed

- Send the user pseudonym of the AI provider (the one shared by the whole Datacurso suite) instead of a plugin-specific code, so the requester can be linked to their data across the suite
- Show a generic message when the AI feedback fails with an unexpected error instead of the raw exception text (LIFESTORY-AUD-005); the detail is kept for developers in the debugging output, and the new string `error_airequest_unexpected` is available in every language pack
- Show the student email in the search results, on the report page and in the `report_lifestory_search_students` web service, and match the search text against it, only when the site shows it to the current user (`showuseridentity` and `moodle/site:viewuseridentity`); otherwise the email is neither read, matched nor displayed (LIFESTORY-AUD-003)

### 🐞 Fixed

- Neutralise spreadsheet formulas in the CSV export: course, section, activity and feedback texts that start with `=`, `+`, `-`, `@`, a tab or a carriage return (also after leading spaces) get a leading single quote, so they are shown as literal text; the grade and range columns are unchanged (REPORT-LIFESTORY-SEC-001; `csv_exporter_test::test_build_csv_neutralises_formula_texts`, `csv_exporter_test::test_build_csv_keeps_normal_texts_and_numeric_columns`)
- Anonymise the user in the feedback they generated for other students when their personal data is deleted through the privacy API: those rows are kept for their students and `usermodified` is set to 0 (REPORT-LIFESTORY-PRIV-002, LIFESTORY-AUD-001; `privacy_provider_test::test_delete_data_for_user_keeps_rows_the_user_only_generated`, `privacy_provider_test::test_delete_data_for_users_anonymises_the_generator`)
- Include the `scope` of each stored AI feedback in the privacy export, as the privacy declaration already stated (REPORT-LIFESTORY-PRIV-001, LIFESTORY-AUD-002; `privacy_provider_test::test_export_user_data_includes_scope`)
- Delete the AI feedback stored for a course when that course is deleted; feedback stored for all courses is kept (LIFESTORY-AUD-004)
- Stop reading the unused `feedbackraw` request parameter in the report page (LIFESTORY-AUD-006)
- Stop sending the student identifier to the AI service, which does not use it; the CSV file name keeps using the student id locally
- Remove the timezone, which the plugin never sends, and the student identifier from the privacy declaration, and describe the requester pseudonym accurately in every language pack
- Enable the Datacurso provider in the API client tests, which failed wherever the provider is installed and disabled

## [1.0.8-wp] - 2026-11-12

**Compatibility note:** This version is compatible only with **Moodle Workplace 4.5**.

### 🔄 Changed

- CI runs on Jenkins only, against Moodle 4.5 (`moodleBranch: 'MOODLE_405_STABLE'`)

### ❌ Removed

- Remove the GitHub Actions plugin CI workflow (`plugin-ci.yml`)

### 🐞 Fixed

- Leave hidden grades out of the data sent to the AI service when the requester cannot see them, and hide, recalculate or keep course and category totals that contain them following the course setting "Hide totals if they contain hidden items"
- Record the scope of each stored AI feedback (analysed courses and courses where hidden grades were included) in the new `scope` field of `report_lifestory_feedback`, added by the upgrade step 2026111200
- Show a stored AI feedback, on the page and in the PDF, only to users who can see the grades of every course it analysed and, where it included hidden grades, those hidden grades
- Lock the "Generate AI feedback" button in the same click so a double click no longer sends two generation requests
- Require the student to be enrolled in the filtered course before showing its grades and the generate and CSV buttons
- Show "No report data available." for a course without graded activities instead of a course total with "Error"
- Send the grade items of each course and category to the AI service in gradebook order, so the payload no longer depends on the database row order (it differed on PostgreSQL)

## [1.0.7-wp] - 2026-11-10

### 🚀 Added

- Add `\report_lifestory\local\plugin_state`, which asks the Datacurso AI provider whether the report is enabled for the Moodle Workplace tenant of the current user
- Add PHPUnit coverage for the report disabled in the provider, per tenant (`tests/plugin_disabled_test.php`)

### 🔄 Changed

- The report is switched on and off only from the Datacurso AI provider, per tenant, through `\aiprovider_datacurso\local\plugin_settings`; turning it off for one tenant never affects another tenant
- The tenant that decides is always the tenant of the current user, never the tenant that owns the course: when a tenant disables the report, none of its users can use it in any course, including courses of another tenant and shared courses, while users of an enabled tenant keep it in every course. This matches billing, as the provider charges each AI call to the tenant of the current user
- When the report is disabled for the tenant, the report page and the `report_lifestory_search_students` web service refuse with the provider message (`plugindisabled`, or `plugindisabled_admin` for site administrators), and the course navigation entry and the entries under Site administration > Reports are hidden (also hidden while the provider is missing)
- The minimum required version of `aiprovider_datacurso` is raised to 2026110901 (1.7.0-wp), the first release that keeps the state of the suite plugins per tenant
- The README states that this branch supports Moodle Workplace 4.5 only and requires the Datacurso AI provider 1.7.0-wp or later
- No upgrade step is needed: the report never had an "Enabled" setting of its own, so it stays enabled until it is switched off in the provider

### ⚠️ Deprecated

### ❌ Removed

### 🐞 Fixed

- Skip the PHPUnit tests that reach the provider when `aiprovider_datacurso` is not installed, as the CI pipeline does not install declared dependencies

### 🔐 Security

## [1.0.6-wp] - 2026-10-08

### 🚀 Added

- Add Jenkins CI (`Jenkinsfile.moodleplugin`) running the plugin checks on Moodle 4.5 with MariaDB and PostgreSQL

### 🔄 Changed

- Transliterate accents and non-Latin scripts in the PDF filename instead of dropping them ("Mejía" becomes "Mejia"), synchronized from `MOODLE_500_STABLE` (1.0.6)

### ⚠️ Deprecated

### ❌ Removed

### 🐞 Fixed

- Keep the leading zero of the day in the PDF filename date so it always has eight digits (`20261006` instead of `2026106`)
- Stop including `lib/navigationlib.php` manually in the PHPUnit tests: it is already loaded by core
- Skip the AI client PHPUnit tests when `aiprovider_datacurso` is not installed

### 🔐 Security

## [1.0.5-wp] - 2026-10-05

### 🚀 Added

- First Moodle Workplace 4.5 release, synchronized from `main` (1.0.5)
- Student search with pagination, scoped to courses whose grades the viewer can see
- Course filter in the life story report
- Server-side storage of AI-generated feedback with generation timestamps
- Event logging for report actions
- Pseudonymization of student names in the AI payload
- Grade range and percentage in the AI payload
- Handling for nonexistent users and students without course enrolments

### 🔄 Changed

- `$plugin->supported` restricted to `[405, 405]` (Moodle Workplace 4.5)
- PDF export layout and language support
- CSV export handles UTF-8 directly instead of normalizing text
- Privacy metadata now declares the data sent to the AI provider

### ⚠️ Deprecated

### ❌ Removed

- `.github/workflows/moodle-release.yml` (Workplace releases are created manually)

### 🐞 Fixed

- Session key required for CSV export and feedback actions
- Capability and student-role checks for AI feedback generation
- Load the user grade report library to handle hidden grades
- Remove unneeded JavaScript initialization for the user grade report

### 🔐 Security

- Course access control before showing student grades

## [1.0.4] - 2026-04-21

### 🚀 Added

- Add PHPUnit regression test to verify report link visibility for non-admin roles with `report/lifestory:view`

### 🔄 Changed

- Keep the plugin category under Site administration > Reports while using explicit capability checks for access

### ⚠️ Deprecated

### ❌ Removed

### 🐞 Fixed

- Fix report link visibility for non-admin roles by removing `$hassiteconfig` gate and requiring `report/lifestory:view`

### 🔐 Security
