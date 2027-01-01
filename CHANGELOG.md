# Changelog

## 0.8.6 (2027-01-02)

- Changed: Bundled packages updated
- Fixed: Opening hours lost the note saved with a time range when a theme asked for the range open now, and failed on a midnight closing time shown with seconds

## 0.8.5 (2026-12-28)

- Changed: Bundled packages updated

## 0.8.4 (2026-12-22)

- Fixed: A page showing an Advanced Forms Pro form that subscribes to Mailchimp waited on Mailchimp every time it loaded, which added most of a second. Advanced Forms asked for the account's audiences on every request; it now asks only in wp-admin

## 0.8.3 (2026-12-21)

- Changed: Bundled packages updated

## 0.8.2 (2026-12-21)

- Changed: Internal maintenance

## 0.8.1 (2026-12-21)

- Changed: Maintenance to how updates are delivered

## 0.8.0 (2026-12-21)

- Added: Report fatal errors to Tomorrow, a switch on Settings › Security that is on for every site. When a page on the live site ends in a PHP fatal error, the site posts the error, its file and line, the plugin or theme it is in and the page that was asked for to the studio's monitoring channel
- Added: Nothing personal is in a report: no visitor's address, name, email, cookies, form answers or the values in a page address, and email addresses, keys, tokens and passwords are taken out of the error message
- Added: A site reports only once it has `TOMORROW_MONITOR_WEBHOOK` in the `.env` file above its folder. Until then nothing is sent and Settings › Security says it is waiting for the key. Local and staging copies never report
- Added: The same error is reported once an hour, and a site sends at most ten different errors an hour before one notice that the rest are muted
- Added: `wp tomorrow monitor test` posts a test message to the channel, and `wp tomorrow status` says whether the site is reporting

## 0.7.0 (2026-12-21)

- Changed: The site overview is on for every site, where it was a switch to turn on. Untick Show a site overview on the dashboard on Settings › General to go back to WordPress's own dashboard
- Changed: The site overview is as wide as the whole dashboard. Its upper section takes the admin menu's own colours, whichever colour scheme the person uses, and holds the site's name, a New button and up to two charts; under it sit columns for site health, the newest submissions, recent updates and the most viewed pages
- Changed: With the overview on, every other dashboard box and the welcome panel start hidden for everyone it is shown to, whatever they had chosen before. Each person can bring them back under Screen Options, and their first change there is kept
- Changed: The charts are form submissions and visitors. Where the site has only one of them, the pages and posts edited each day take the other place, and a site with neither shows that chart alone
- Changed: A chart has a scale and is drawn in the colour scheme's highlight. Days that are mostly empty, or never have more than two, are drawn as a bar each instead of a line. Submissions are compared over 30 days, not 7
- Added: A New button in the overview lists Post, Page and each of the site's own post types the person may add, leaving out any whose menu the site has removed
- Added: The overview shows how WordPress's Site Health last rated the site, to those who may open Site Health, with comments waiting to be approved beside the updates and search engine warning
- Added: A Request Support button at the foot of the site health column, for administrators
- Added: Recent updates show each post's type icon and who edited it, with a badge on those not yet published

## 0.6.0 (2026-12-21)

- Added: Show a site overview on the dashboard, a switch on Settings › General. It adds one box, two columns wide, that sums the site up: form submissions over the last 7 and 30 days with the newest entries, and the pages and posts edited most recently with those still in draft
- Added: Submissions are charted by day, with each day's count under the pointer or the arrow keys and as a table for screen readers. A month with only a few is marked by its days instead of a line. The box draws itself in once as the dashboard loads, and not at all for someone who asks for reduced motion
- Added: The overview shows visitors, page views and the most viewed pages once Site Kit is connected to Google Analytics, to the people Site Kit shows its own dashboard. Without Site Kit that part stays out
- Added: Updates waiting to be installed are shown only to someone signed in with a studio email address, which the `tomorrow_wordpress_studio_member` filter can widen
- Added: Each part of the overview is left out where the site has no source for it or the person signed in may not see it, and the box with it when nothing is left

## 0.5.4 (2026-12-21)

- Fixed: Text a visitor put in a form's paragraph field, through the page address or a submission sent back with errors, could run as code in their browser on a theme whose Vue app reads the page markup
- Fixed: A theme that asks for the bootstrap under its older package name, `tomorrow/wp-bootstrap`, was given the plugin's Timber and classes before it had moved to them

## 0.5.3 (2026-12-18)

- Changed: The forms' code lives in this plugin's own `forms/` folder. Nothing changes for a site or its theme
- Changed: A file in an entry saved by Advanced Forms is deleted with the entry only when it is certain the submission uploaded it; any other file stays in the media library
- Changed: A failed send through SMTP2GO is tried again only when the host was not found or the connection was refused, so an email SMTP2GO may already hold is not sent twice
- Fixed: The settings page called the channel's release the "Latest version", which read as wrong on a site updated by hand to a newer one. It now names the channel and says when the site is ahead of it
- Fixed: The forms stay off, and say why, on a site whose theme has loaded its own class under a name the forms use. Every request failed there before
- Fixed: With Force From on, an email that gave only a From address lost it without a Reply-To
- Fixed: A fault or a rate limit at SMTP2GO was reported as the site's API key being turned down
- Fixed: An expired entry's upload was deleted while a gallery, playlist or block still listed the file in a spelling WordPress accepts
- Fixed: A required file shown only when another file in the same group is uploaded was reported missing when both were sent together

## 0.5.2 (2026-12-18)

- Changed: The first clean-up of old entries waits a day after the forms are switched on, leaving time to set another limit under Forms › Settings › Privacy
- Changed: A form embedded by its ID prints nothing once it is drafted or binned
- Fixed: Entries saved by Advanced Forms expired without the files uploaded with them
- Fixed: An expired entry's upload was deleted while a gallery, playlist or block elsewhere still listed the file
- Fixed: A required answer shown only when a file in the same group is uploaded was not asked for
- Fixed: An error a theme added late in a submission deleted uploads the saved entry already pointed to

## 0.5.1 (2026-12-18)

- Fixed: A file added to an email without saying how it is shown was left off emails sent through SMTP2GO since 0.4.0
- Fixed: With the forms switched on in the settings, a theme that switches them off in code could get the plugin's class where it has one of its own under the same name

## 0.5.0 (2026-12-18)

- Added: Two choices under Send email through SMTP2GO, both carried over from the SMTP2GO plugin. One sends every email from the From address in the settings, keeping the name it was sent under and pointing replies at the address it named. The other hands each email over without waiting for SMTP2GO to check it
- Added: A notice across the admin area when SMTP2GO turns the site's API key down, or the key is not allowed to send
- Added: A warning on Settings › Email when the server already sends its email through a mail relay, which sending through SMTP2GO overrules for the site
- Changed: An email that could not reach SMTP2GO is tried once more before it fails

## 0.4.0 (2026-12-18)

- Added: Use Tomorrow Forms, a switch on Settings › General that runs the site's forms from this plugin in place of Advanced Forms and deactivates that plugin. Forms, entries, settings and theme code carry over. Switching it off stops the forms: Advanced Forms stays deactivated until someone activates it again
- Added: The forms keep what themes built on Advanced Forms lean on: its AJAX address, uploads, validation filters, error markup and the parts of ACF's script they call
- Added: With the forms switched on, entries older than 90 days are deleted each day with their uploads, those Advanced Forms saved included. Forms › Settings › Privacy sets another limit, or 0 to keep them forever
- Fixed: On a post type nobody had dragged into order, a list asking for oldest first came out newest first
- Fixed: Previous and next links found no post on an ordered post type whose posts share a position
- Fixed: The Packages tab listed a theme's old vendor folder as outdated packages after the theme moved onto the plugin's
- Fixed: An image embedded in an email sent through SMTP2GO arrived as an attachment with a broken image in the body
- Fixed: An email with several reply-to addresses, sent through SMTP2GO, carried one Reply-To header each
- Fixed: On a search results page, other lookups that filter by a custom field failed, so a form in the footer could go missing

## 0.3.0 (2026-12-17)

- Added: Send email through SMTP2GO, in place of the SMTP2GO plugin. It keeps that plugin's API key and sender, and the key is saved sealed with the site's own keys
- Added: Duplicate posts, in place of Duplicate Post and Duplicate Page. A Duplicate link in each post list makes a draft copy with the same content, custom fields, featured image and categories
- Added: Drag posts into order, in place of Simple Custom Post Order, for the post types ticked under Settings › Writing. A site that orders categories or tags with that plugin keeps it
- Added: A Sender verification section on Settings › Email, for a site with an SMTP2GO key. It says whether the From address, its domain and that domain's DNS records are verified in the account, since SMTP2GO refuses email from a sender that is not
- Added: A "Send a test email" button on Settings › Email
- Changed: A saved API key shows as dots in its field. Leaving the dots keeps the key, and emptying the field removes it
- Changed: Each setting has a one-line description, with the longer detail in a tooltip beside its label
- Changed: Security and email settings have their own pages, Settings › Security and Settings › Email, and no longer sit on Settings › General. Settings › Email also has the test email button and the list of held email
- Changed: A feature can take over from more than one plugin, and leaves a plugin running where it cannot take on that plugin's settings
- Changed: With the login address moved, wp-login.php shows the theme's own "page not found", and a signed-out visitor to wp-admin is sent to one
- Changed: Someone already signed in who opens the login address goes straight to the dashboard
- Changed: The login address box follows the site's URL, hides while the feature is off, and is saved without slashes, spaces or capitals. WordPress's own folders, such as wp-admin, are refused
- Changed: Rows are dragged into order by a grip beside the title, with a drop slot, a flash once saved and arrow keys for the keyboard
- Changed: Scripts and stylesheets are versioned by when they last changed, so a browser never keeps an old copy
- Fixed: /wp-signup.php and /wp-register.php no longer redirect a visitor to the moved login address
- Fixed: A redirect to another site's wp-login.php, such as WordPress.com, is no longer pointed at this site's login
- Fixed: Deleting WPS Hide Login no longer moves the login address back to /login, because the address is now copied into this plugin's own setting

## 0.2.9 (2026-12-17)

- Fixed: A fatal error on sites where another plugin saves an option or transient while plugins are loading. The activity log looked up who was signed in for every option saved, before WordPress could answer, and now does so only for this plugin's own settings

## 0.2.8 (2026-12-16)

- Added: A Support tab that emails the studio about a problem, sent as the site's admin address, with steps, the page, screenshots, the reporter's browser, site details and the end of the error log
- Changed: `WP_Mail` is now the plugin's own class, with the same calls, so the anthonybudd/wp_mail package is no longer bundled. HTML is set as the content type only while that email sends

## 0.2.7 (2026-12-16)

- Added: The plugin says which WordPress it was tested with, so update screens and "View details" show its compatibility along with the WordPress and PHP it needs

## 0.2.6 (2026-12-16)

- Added: "View details" on the Plugins screen has the Tomorrow banner, a description and the list of features
- Changed: Classic Editor and WPS Hide Login are deactivated once the plugin's own feature has taken over from them, and the Debugging tab records it
- Changed: The changelog on the Updates tab shows each release as a card, with its date, a label for each kind of change and a mark on the installed version

## 0.2.5 (2026-12-16)

- Changed: Features are grouped as Security, Signing in, Dashboard, Content, Uploads and Test sites, on the Features tab and on the settings screens. The Features tab also says what each one does

## 0.2.4 (2026-12-16)

- Changed: The classic editor and login address features switch themselves on where Classic Editor or WPS Hide Login is active, so those plugins can be deleted with nothing changing
- Changed: Holding email now only applies to a copy on a developer's machine, as `hold-local-email`. Staging always sends
- Fixed: A site that set Classic Editor to use blocks by default keeps the block editor

## 0.2.3 (2026-12-16)

- Added: Move the login address, in place of WPS Hide Login. Off until switched on, and it keeps the address a site already used
- Added: A feature can have a text box as well as its checkbox

## 0.2.2 (2026-12-16)

- Added: Hold email on test sites, with the held email listed under Debugging
- Added: Use the classic editor, in place of the Classic Editor plugin
- Added: Hide the ACF field editor on the staging and live sites
- Added: Limit password guessing
- Added: Send security headers
- Changed: Nothing on a site until one of these is switched on

## 0.2.1 (2026-12-16)

- Added: SVG files are cleaned of scripts as they are uploaded, and refused if they cannot be read. On by default

## 0.2.0 (2026-12-16)

- Added: Timber, the bootstrap classes and the theme's own classes are loaded by the plugin when the theme has no copy of Timber
- Added: A list of the site's packages, showing which are outdated
- Added: The plugin cannot be deactivated from the dashboard while the theme runs on it
- Added: `bin/migrate-theme` moves a theme onto the plugin's packages
- Changed: Updates wait for pages that are still loading, so visitors do not see an error
- Changed: Settings > Tomorrow® is split into Updates, Features, Packages and Debugging tabs
- Changed: The emoji script is removed by default, as the bootstrap package already did

## 0.1.2 (2026-12-16)

- Fixed: New releases being missed for a while because GitHub caches the update file

## 0.1.1 (2026-12-16)

- Changed: Nothing on the site. This is the first release sent out as an automatic update

## 0.1.0 (2026-12-16)

- Added: Features that can be set by the theme, a saved setting or a default
- Added: Disable comments and pingbacks
- Added: Security, dashboard, login, revision, emoji, image and test site features
- Added: Features are set on the WordPress screen they belong to, such as comments under Settings > Reading
- Added: Settings > Tomorrow®, with each feature's state, updates, an activity log, debug information and this site's PHP errors
- Added: `wp tomorrow status`, `wp tomorrow feature` and `wp tomorrow channel`
- Added: Signed updates from GitHub, on a Stable or Early channel
- Fixed: WordPress checking for updates half as often on sites with Advanced Forms Pro
