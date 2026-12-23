## [1.0.11] - 2026-12-23

**Compatibility note:** This version is compatible only with **Moodle 4.5**.

Request limit v2, privacy fixes and clearer messages when the AI usage limit is reached. The AI provider now words the refusals in plain language and tells the moment to try again as "today at 9:03 PM", "tomorrow at 8:00 AM" or "on Monday 21 December at 8:00 AM", in the time zone and language of the user, without the year.

### 🐞 Fixed

- Mask also the disguised e-mail addresses in the free text sent to the AI service: separators between brackets (`name [at] domain [dot] com`, `name(punto)`, `{at}`) and the Spanish word «arroba» between a name and a domain. A bare «at» is never read as a separator, and a bare «dot» or «punto» only counts after a bracketed at sign or «arroba» (with «arroba» and no brackets, only before a common ending such as `com` or `es`). Encoded characters and addresses without a domain ending are still not recognised. The privacy declaration of every language pack says so (`tests/local/email_masker_test.php`)
- Mask the e-mail addresses written in teacher feedback and in course, section and activity names before they are sent to the AI service, and say so in the privacy declaration of every language pack. Addresses with special characters, decomposed accents or a punycode ending are included; the spelling "name at domain", encoded characters and addresses without a domain ending, such as `user@localhost`, are not recognised (`tests/local/email_masker_test.php`)

### 🔄 Changed

- The refusals of the request limit that the AI Provider words for the user and the page did not list (license over its site limit, request counter unavailable, signature not accepted) are shown as the provider words them, as a plain notification, instead of the generic error with its developer debugging line (`tests/local/ai_failure_test.php`)
- AI request limit: the Datacurso AI Provider limits the AI feedback per user and has it on by default with a documented value of 10 requests per user per hour (charged to the user who clicks, not to the analyzed student). An unconfigured site is not refused: the default applies and an administrator can lower it; the AI service enforces the default as a maximum. The README documents it
- When the limit is reached the page shows a normal error notification with the time to try again, without going through the developer debugging line that turned it into an error page on development sites. Any other AI failure keeps its debugging line and notification (`tests/local/ai_failure_test.php`)

## [1.0.10] - 2026-12-15

**Compatibility note:** This version is compatible only with **Moodle 4.5**.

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

## [1.0.9] - 2026-11-12

**Compatibility note:** This version is compatible only with **Moodle 4.5**.

### 🔄 Changed

- Narrow `$plugin->supported` to `[405, 405]`: Moodle 5.0 to 5.3 are served by the `MOODLE_503_STABLE` branch and Moodle Workplace by the `WORKPLACE_405_STABLE` branch
- The README lists Moodle 4.5 only
- CI runs on Jenkins only, against Moodle 4.5 (mariadb and pgsql)

### ❌ Removed

- Remove the GitHub Actions workflows (`plugin-ci.yml` and `moodle-release.yml`)

### 🐞 Fixed

- Leave hidden grades out of the data sent to the AI service when the requester cannot see them, and hide, recalculate or keep course and category totals that contain them following the course setting "Hide totals if they contain hidden items"
- Record the scope of each stored AI feedback (analysed courses and courses where hidden grades were included) in the new `scope` field of `report_lifestory_feedback`, added by the upgrade step 2026111200
- Show a stored AI feedback, on the page and in the PDF, only to users who can see the grades of every course it analysed and, where it included hidden grades, those hidden grades
- Lock the "Generate AI feedback" button in the same click so a double click no longer sends two generation requests
- Require the student to be enrolled in the filtered course before showing its grades and the generate and CSV buttons
- Show "No report data available." for a course without graded activities instead of a course total with "Error"
- Send the grade items of each course and category to the AI service in gradebook order, so the payload no longer depends on the database row order (it differed on PostgreSQL)

## [1.0.7] - 2026-11-06

### 🚀 Added

- The plugin can be switched off from the Datacurso AI provider (Site administration > AI > Datacurso plugins list > Settings); the plugin has no "Enabled" setting of its own. While it is off, the report category and page under Site administration > Reports and the course navigation entry are hidden, and the report page (including the AI feedback, CSV and PDF exports) and the `report_lifestory_search_students` web service refuse with the Datacurso AI provider's message: users are told to contact the administrator, and site administrators get a link to the provider's plugins list. With the plugin on, nothing changes. Requires `aiprovider_datacurso` 2026110400.

### 🔄 Changed

### ⚠️ Deprecated

### ❌ Removed

### 🐞 Fixed

### 🔐 Security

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
