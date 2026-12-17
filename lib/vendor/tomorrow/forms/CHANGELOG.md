# Changelog

## 0.20.2 (2026-12-18)

- Changed: A file in an entry saved by Advanced Forms is deleted with the entry only when it is certain the submission uploaded it: stored unattached, by a visitor who was not signed in, within five minutes of the entry. Any other file stays in the media library
- Fixed: An expired entry's upload was deleted while a gallery, playlist or block still listed the file in a spelling WordPress accepts, such as `[gallery ids = "1,2"]`, IDs split by spaces or `"id": 123`
- Fixed: A required file shown only when another file in the same group is uploaded was reported missing when both were sent together

## 0.20.1 (2026-12-18)

- Changed: The first clean-up of old entries runs a day after the forms start, leaving time to set "Delete entries after" on a site that already holds older entries
- Changed: An embed renders a saved form only while it is published; a drafted or binned form embedded by its ID prints nothing. The preview page still shows a draft
- Fixed: An expired entry's upload was deleted while a gallery or playlist shortcode, or a block's settings, still listed the file by its ID
- Fixed: An expired entry saved by Advanced Forms was deleted without the files uploaded with it
- Fixed: A required answer shown only when a file in the same group is uploaded was not asked for
- Fixed: An error a theme added late in `af/form/submission` deleted the uploads the saved entry or post already pointed to

## 0.20.0 (2026-12-18)

- Changed: Entries older than 90 days are now deleted, with the files uploaded with them, on a site whose "Delete entries after" setting is blank. Enter 0 there, or on a form's Entries tab, to keep entries forever
- Fixed: An expired entry's upload was deleted while a link or an editor field elsewhere still pointed to the file
- Fixed: A form that updates a user and saves a post left the user changed when the post could not be saved
- Fixed: A required file waived through `acf/validate_value` still stopped a multi-page form at its page
- Fixed: An answer shown only when a file in the same group is filled in was emptied when that file was uploaded with it
- Fixed: Forms booted after ACF had already started, as when a theme calls `acf_init()` while loading, registered no field types, settings or forms

## 0.19.1 (2026-12-18)

- Changed: A repeater with no maximum stops at 50 rows in the browser, as it already did when saved
- Fixed: Adding a repeater row after removing one could give two rows the same name, so one was lost on submit
- Fixed: Rows past a repeater's maximum were dropped without an error instead of being refused
- Fixed: A repeater that is not required could be submitted with fewer rows than its minimum by posting none
- Fixed: A repeater row holding only unticked boxes was not counted as a row
- Fixed: An expired entry's upload was deleted while a field on an options page still used it
- Fixed: An expired entry's uploads could be deleted after a failed check for where else they are used
- Fixed: Errors from `admin-ajax.php?action=af_submission` named inputs in repeater rows by position, not by the name on the form
- Fixed: A required file inside a group on a multi-page form showed its error on the group, without the form's wording

## 0.19.0 (2026-12-17)

- Added: The parts of ACF's script themes built on Advanced Forms call (`acf.addAction`, `acf.getField().showError()` and the validation, page and row actions), with the same moments as plain `af:` events
- Added: Submissions through `admin-ajax.php?action=af_submission`, answered as Advanced Forms answered them
- Added: `acf/validate_value` filters can reword or waive a required field's message
- Changed: A field's error and the form's errors are marked up as ACF's notices were, and the field's sits above its input, so theme styles written for Advanced Forms apply
- Fixed: Theme handlers found no uploads: their attachment IDs are now in `$_POST['acf']` before `af/form/before_submission`
- Fixed: A handler on `af/form/submission` that redirects or checks for failed mail ran before the emails were sent
- Fixed: Work a theme left for the end of the request ran before the emails went out
- Fixed: A page of a multi-page form said a missing file in the browser's words, not the form's
- Fixed: "There are 0 problems with this form." after a submission refused without field errors
- Fixed: The `af_form` input theme code reads to recognise a posted form was missing

## 0.18.5 (2026-12-11)

- Fixed: A new release could take up to six hours to show, even after "Check again", because the latest release was cached too long

## 0.18.4 (2026-12-11)

- Added: A Forms menu icon in the style of WordPress 7.2's new admin icons

## 0.18.3 (2026-12-11)

- Added: A Reply to address on each notification email, which takes merge tags
- Fixed: Auto-updates are on by default but can now be switched off from the Plugins list
- Fixed: The "View details" link was missing from the Plugins list straight after an update or a fresh install

## 0.18.2 (2026-12-11)

- Added: Description, installation notes and changelog in the plugin's "View details" window
- Fixed: "View details" said "Plugin not found" when GitHub could not be reached

## 0.18.1 (2026-12-11)

- Fixed: Tuck the retention explanation into a tooltip

## 0.18.0 (2026-12-11)

- Added: Update from GitHub releases
- Added: Export a form's entries from the form itself
- Added: List a form's field groups on its edit screen
- Added: Save form progress in the visitor's browser
- Added: Export, search and read state for entries
- Added: Count form views, starts and completions
- Added: Preview forms on the front end
- Added: Conditional emails and webhooks
- Added: Delete entries after a retention period
- Added: Notification delivery log and resend
- Added: Turnstile and minimum fill time
- Fixed: No empty name chip for page fields
- Fixed: Security and correctness fixes from an audit of the new features
- Fixed: Harden entry retention after audit
- Fixed: Keep retention safe for drafts and number lists

## 0.17.1 (2026-12-11)

- Fixed: Shape step tabs as Advanced Forms did

## 0.17.0 (2026-12-11)

- Fixed: Make the form settings more consistent

## 0.16.2 (2026-12-11)

- Fixed: Taller shortcode box

## 0.16.1 (2026-12-11)

- Fixed: Show the key and shortcode as Advanced Forms did

## 0.16.0 (2026-12-11)

- Fixed: Show the custom format input only when chosen

## 0.15.0 (2026-12-11)

- Added: {count} tag, tooltips and a Both option

## 0.14.0 (2026-12-11)

- Added: Validation tab on forms, logos on Settings

## 0.13.0 (2026-12-11)

- Added: Per-field required messages, validation per form

## 0.12.0 (2026-12-11)

- Added: Per-form validation notice settings

## 0.11.0 (2026-12-11)

- Added: Choose toast or bar for validation notices

## 0.10.1 (2026-12-11)

- Fixed: Drop the error list above the form

## 0.10.0 (2026-12-11)

- Added: Announce failed submits with a summary and toast

## 0.9.0 (2026-12-11)

- Added: Custom field types and files inside groups

## 0.8.5 (2026-12-11)

- Fixed: Tone down the date picker's month arrows

## 0.8.4 (2026-12-11)

- Fixed: Bigger month arrows in the date picker

## 0.8.3 (2026-12-11)

- Added: Animate repeater rows as they are reordered

## 0.8.2 (2026-12-11)

- Fixed: Plainer repeater rows and buttons

## 0.8.1 (2026-12-11)

- Added: Reorder repeater rows and style them

## 0.8.0 (2026-12-11)

- Added: Support ACF repeater fields

## 0.7.0 (2026-12-11)

- Added: Support ACF image fields

## 0.6.0 (2026-12-11)

- Added: Support ACF group fields
