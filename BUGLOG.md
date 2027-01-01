# Campaign Bug Log — laravel-hexa-package-wordpress

Permanent record of critical and high-severity article campaign bugs involving
WordPress delivery and verification in this package. Bug IDs are shared with the
Publish application's `BUGLOG.md`.

## WORDPRESS-AVATAR-003 — Setting one author photo cleared the whole site's cache

- **Symptom:** `profiles:journalist-photo` for Celebrity Leader Staff (2026-11-06 01:16 EST) ran `wp_cache_flush` and `litespeed_purge_all` on celebrityleader.com.
- **Impact:** every author photo change emptied the full page cache of the site, which the owner forbids; every visitor then hit uncached pages.
- **Root cause:** `UserAvatarDestination::purgeCache` called the site-wide purge.
- **Patch:** it now calls `WordPressMediaGateway::purgeAuthorCache`, which clears only that user's object cache and their author page URL in LiteSpeed, with no site-wide fallback.
- **Guard:** comments in `UserAvatarDestination::purgeCache` and `purgeAuthorCache` point here.

## WORDPRESS-POST-001 — Pending Review posts lost their slug on WP Toolkit sites

- **Severity:** High
- **Status:** Fixed in 2.10.4, 2026-10-01 17:39:40 EST.
- **Symptom:** Grit Daily (WP Toolkit) article 8130, Publish operation 7806:
  "WordPress changed one or more fields while finalizing the post:
  post_name." The reviewed slug `selena-gomez-sued-wondermind-investors-securities-fraud`
  read back empty after the move to `pending`; the post was forced back to
  draft (WordPress #183120).
- **Impact:** Every Pending Review delivery over WP Toolkit failed its final
  readback, and a retry left another draft.
- **Root cause:** `wp_insert_post()` clears a pending post's `post_name`
  unless the acting user may publish it. The WP-CLI mutation script runs as no
  user, so WordPress dropped the slug on the status change.
- **Patch:** The WP-CLI script acts as the post's own author for any write that
  leaves the post pending (the staged update of a pending post and the final
  move to pending) when that author may publish it, then restores the previous
  user. Without such an author the readback expects WordPress's cleared slug.
- **Guard:** `CRITICAL — see BUGLOG.md WORDPRESS-POST-001` in
  `VerifiesWordPressPostMutations`.

## WORDPRESS-MEDIA-001 — Stock photos arrived as AVIF and failed the import check

- **Status:** Fixed in 2.10.3, 2026-09-29.
- **Symptom:** Publish article 7993 (Grit Daily): every upload attempt of two Pexels picks failed with "Downloaded file is not an allowed WordPress image (detected application/octet-stream)".
- **Root cause:** `WordPressMediaSourceService` sent `Accept: image/avif,...`; Pexels served AVIF, and the host's `file` command in the WP Toolkit import check does not recognise AVIF.
- **Fix:** The media fetch accepts JPEG, PNG, WebP and GIF only.

## JOURNALIST-BUG-012 — Author photos could not be set on REST or HWS Base Tools sites

- **Severity:** High
- **Status:** Fixed in 2.10.2, 2026-09-28 19:48:35 EST.
- **Symptom:** A journalist push to bombreport.com uploaded the photo, then
  failed with "PHP evaluation is only available on WP Toolkit targets." Every
  retry would upload the image again, and on an Application Password site
  without HWS Base Tools the cache purge after the photo change failed and
  rolled the photo back.
- **Root cause:** The media gateway verified attachments and looked for an
  already-uploaded copy only with evaluated WordPress programs (WP Toolkit
  only), and the site cache purge treated a missing Base Tools route as a
  failure.
- **Patch:** `WordPressMediaGateway::restInspect()` verifies an attachment
  from its REST record (image, valid URL, non-empty file);
  `restCurrentMatch()` reuses the current attachment when type, size and
  dimensions match; `getMedia()` reads one attachment over REST or the signed
  bridge. A site with no purge route skips the purge with a warning.
- **Guard:** `WordPressUserProfileRouteTest::test_an_application_password_site_without_base_tools_skips_the_cache_purge`;
  full avatar pipeline on a throwaway WordPress on server 236 passed on both
  transports, and the second run reused the same attachment.

## JOURNALIST-BUG-011 — Full user lists failed on every REST connection

- **Severity:** High
- **Status:** Fixed in 2.10.1, 2026-09-28 19:50:00 EST.
- **Symptom:** On Application Password and HWS Base Tools sites, author syncs
  and the "does this author already exist" check failed with "Invalid
  parameter(s): per_page", so a journalist push to an external outlet stopped
  before touching it (seen on bombreport.com).
- **Root cause:** `listUsers()` passed the caller's `per_page` (9999 for a
  full inventory) straight to WordPress REST, which allows at most 100.
- **Patch:** The REST path asks for at most 100 users per page and pages until
  it has them all (a 400 past the last page ends the list).
- **Guard:** `WordPressUserProfileRouteTest::test_a_full_rest_user_inventory_is_paged_at_one_hundred`;
  live read-only check listed all 91 Bomb Report users.

## JOURNALIST-BUG-009 — Author photo, bio and fields could only be written over WP Toolkit

- **Severity:** High
- **Status:** Fixed in 2.10.0 with HexaWP Core 3.6.1, HWS Base Tools 13.3.3 and Hexa PR Wire Distributor 3.5.7, 2026-09-28 19:31:57 EST.
- **Symptom:** On a site connected by Application Password or HWS Base Tools,
  `setUserAvatar()` returned "Profile avatar writes require WP Toolkit.", user
  ACF fields were refused, and bio or meta writes depended on the site
  registering each meta key for REST. Journalist pushes to external outlets
  (Hexa PR Wire) could not set the author's photo.
- **Root cause:** The only author-profile reader and writer was an evaluated
  WordPress program, which exists only on WP Toolkit connections.
- **Patch:** HexaWP Core 3.6.1 adds `hexa-plugin-core/v1/users/{id}/profile`
  (needs `list_users` and `edit_user`; refuses role, login, password,
  capability and session keys). `userProfileBridge()` calls it directly with an
  Application Password and through the signed HWS Base Tools route
  `external-publishing/users/{id}/profile`. Profile reads, avatar writes,
  native fields, meta and `user_<id>` fields use it on both external
  transports; a site without the route falls back to plain REST reads, and a
  refused write is reported, never retried another way.
- **Guard:** `tests/Unit/WordPressUserProfileRouteTest.php`; end-to-end run
  against a throwaway WordPress on server 236 passed 18/18 on both transports.

## Rules for every contributor and AI agent

1. Read this file before changing post creation, update, staging, readback or
   rollback code.
2. Code marked `CRITICAL — see ... BUGLOG.md CAMPAIGN-BUG-NNN` is a regression
   guard. Do not remove or "simplify" it; a refactor that moves it must keep the
   behavior and update the entry in the same commit.
3. Log every new critical or high-severity delivery bug here in the same commit
   as its patch, with the bug ID in the commit message. Never delete an entry.
4. Timestamps are EST (UTC−05:00).

---

## VERIFIED-BUG-004 — Reading WordPress marked unwritten local changes as written

- **Severity:** High (data loss)
- **Status:** Fixed in 2.7.0, 2026-09-28 02:33:26 EST (with laravel-hexa-package-smp-verified-profiles 0.6.0).
- **Root cause:** `AttachesToWordPressObject::wordpressPullAttributes()` always
  set the sync status to `synced`, so a verified-profile scan cleared the
  "outdated" mark of changes still waiting to be written; they were never written.
- **Patch:** A pull refreshes the stored copy and keeps an outdated record
  outdated (`hasPendingWordPressChanges()`); only a push marks it synced.
- **Guard:** `AttachesToWordPressObjectTest::test_a_pull_refreshes_the_copy_but_keeps_changes_that_still_need_writing`.
  Full entry: laravel-hexa-package-smp-verified-profiles BUGLOG.md VERIFIED-BUG-004.

## JOURNALIST-BUG-005 — Changing a journalist's WordPress username always failed

- **Severity:** High
- **Status:** Fixed in 2.6.0, 2026-09-28 01:57:16 EST (with laravel-hexa-package-profiles 3.4.0).
- **Symptom:** "Change username" on a journalist stopped with an error before
  touching WordPress.
- **Impact:** No journalist username could be changed from 2026-06-20 on.
- **Root cause:** Changing a username creates a replacement user and copies
  the old one onto it with `exportUserCloneSnapshot()` and
  `applyUserCloneSnapshot()`. The merge 1243fa7 (2026-06-20) kept the calls in
  the profiles package but dropped both methods from `WordPressManagerService`.
  Tests replaced the service with mocks that accept any method name, so nothing
  failed. (The profiles package separately lost `emailWithSuffix()`; see its entry.)
- **Patch:** Both methods are restored as `ClonesWordPressUsers`. Login sessions
  and application passwords are still never copied.
- **Guard:** `WordPressUserCloneTest`; the profiles package checks that every
  WordPress method a journalist action calls exists on `WordPressManagerService`.

## JOURNALIST-BUG-003 — Profile fields panel unmounted during every refresh

- **Severity:** High
- **Status:** Fixed in 2.0.85, 2026-09-27 18:29:25 EST (with laravel-hexa-package-profiles 3.0.73).
- **Root cause:** `user-field-bridge/panel.blade.php` rendered the field list only
  while `field_busy !== "load"`, so every load or reload removed all field cards.
- **Patch:** The list renders whenever fields are loaded; a fixed-height status
  line shows the live check, and placeholder cards cover the first load only.
- **Guard:** see laravel-hexa-package-profiles BUGLOG.md JOURNALIST-BUG-003.

## JOURNALIST-BUG-002 — Journalist snapshots stored WordPress login sessions and API password hashes

- **Severity:** High (security)
- **Status:** Fixed in 2.0.84, 2026-09-27 18:04:31 EST.
- **Symptom:** Stored journalist snapshots (`profile_publication_user_links.wp_snapshot`)
  contained `session_tokens` and `_application_passwords` user meta.
- **Impact:** WordPress login-session identifiers and hashed Application
  Passwords for connected authors were copied into the Publish database each
  time a journalist panel was opened. Two rows were affected at the time of the
  fix (links 86 and 1625).
- **Root cause:** `getUserProfile()` merged every user meta row from
  `wp user meta list` into the returned profile, and callers persisted it.
- **Patch:** The single-bootstrap profile reader skips credential meta inside
  WordPress, so it never reaches Publish. Existing rows were scrubbed.
- **Guard:** `WordPressSnapshot::clean()` (2.4.0) strips credential and session keys from every stored WordPress copy (journalist links, verified sources) through `AttachesToWordPressObject`; `protectedUserMetaKeys()` in `ManagesWordPressUsersAndMeta`;
  `WordPressUserProfileReadTest::test_credential_meta_is_excluded_inside_wordpress`.

## JOURNALIST-BUG-001 — Opening one journalist took 30-45 seconds

- **Severity:** High
- **Status:** Fixed in 2.0.84 with laravel-hexa-package-wptoolkit 3.3.8, 2026-09-27 18:04:31 EST.
- **Symptom:** The journalist panel showed "Loading fields" for about 42
  seconds; `/profiles/journalists/links/{link}/field-bridge` took 42.2 s.
- **Root cause:** `getUserProfile()` reloaded the entire user inventory of the
  site (every user with avatars and post counts; 1,078 users on Financial Tech
  Times) to return one user, then made separate WP-CLI round trips for user
  meta, the avatar provider and the legacy avatar URL. Each round trip also
  paid WP Toolkit setup costs that were never reused between requests.
- **Patch:** One WordPress bootstrap returns the requested user's row, meta,
  legacy avatar URL and avatar provider (`loadToolkitUserProfile()`). The row
  PHP is shared with the full inventory (`toolkitUserRowsPhp()`), so both
  return identical shapes. Output matched the previous reader field for field
  (393 fields for Her Forward user 2).
- **Guard:** `WordPressUserProfileReadTest` requires exactly one evaluation,
  scoped to the requested user.

## CAMPAIGN-BUG-136 — The manifest probe hung on Cloudflare for every hosted site

- **Severity:** High
- **Status:** Fixed in 2.0.83, 2026-09-27 03:55:14 EST (with Publish application release 18.27.0).
- **Symptom:** Campaign rescans failed with "the manifest request failed" while
  the same site answered from the origin and from WP-CLI.
- **Root cause:** the manifest was fetched over public HTTPS. Cloudflare does
  not answer uncached requests that start on this server.
- **Patch:** `WordPressManagerService::publicationManifest()` is the one
  reader. WP Toolkit sites answer in-process through `rest_do_request` over
  WP-CLI; external sites use REST. `connectionReport()` uses it too.
- **Guard:** `tests/Unit/WordPressPublicationManifestTest.php`.

---

## CAMPAIGN-BUG-126 — The WordPress host fetched caller-supplied image URLs

- **Severity:** High (security)
- **Status:** Patched 2026-09-26 21:50 EST; released in 2.0.82.
- **Impact:** For WP Toolkit sites, `uploadMedia()` passed any remote image URL
  to `wp media import` on the WordPress server, which only checked
  `FILTER_VALIDATE_URL`. A search-result or chat-picked URL could make the
  hosting server request an internal address.
- **Root cause:** Remote media for WP Toolkit bypassed the guarded
  `WordPressMediaSourceService` that the REST and plugin transports use.
- **Patch:** `uploadToolkitRemoteFile()` downloads through
  `WordPressMediaSourceService::acquire()` (guarded outbound transport and
  image inspection) and imports the verified local file; the temporary file is
  always released.
- **Guard:** `CRITICAL — see BUGLOG.md CAMPAIGN-BUG-126` in
  `ManagesWordPressMedia::uploadToolkitRemoteFile()`.

## CAMPAIGN-BUG-089 — Connection reports confused transport with SMP features

- **Severity:** High (campaigns could generate and deliver unsupported metadata)
- **Status:** Patched 2026-09-21 20:44:19 EST in 2.0.81.
- **Impact:** Publish inferred Summary and FAQ support from a generic ACF REST
  namespace, inferred article taxonomy and audio from unrelated REST surfaces,
  and did not verify the SMP plugin manifest independently of WP Toolkit,
  native REST, or HWS Base Tools. Test Connection also returned only after all
  probes finished, leaving operators without live progress or a durable trace.

**Root cause.** Connection transport and publication-plugin capabilities were
modeled as one feature contract. The connector had no bounded SMP manifest
probe and no normalized capability snapshot for campaigns to consume.

**Patch.** Every connection mode now probes the public SMP manifest, validates
its identity, records explicit booleans for SMP, Summary, FAQ, Article Types,
audio, and Rank Math, and emits a secret-free activity event for each stage.
The completed activity log is embedded in the persisted connection report.

**Guard — do not remove.** Hosting and transport never prove SMP support. A
missing, invalid, or false manifest capability remains false, while ordinary
WordPress publishing stays available when its own transport is healthy.

---

## CAMPAIGN-BUG-083 — REST finalization rejected WordPress's generated slug

- **Severity:** High (prepared external articles could remain stranded as drafts)
- **Status:** Patched 2026-09-21 04:23:00 EST in 2.0.78.
- **Impact:** Her Forward HWS Base Tools operation 6878 completed preparation,
  including three WordPress media uploads and featured media 57011. Resumed
  publish operation 6877 then reverted post 57007 to draft because WordPress
  generated its normal permalink slug during the final status transition.

**Root cause.** WP Toolkit verification already predicts and binds the slug
that core assigns when an empty-slug draft becomes public. The shared REST/HWS
verifier instead carried the empty staging slug into final expectations, so its
exact readback treated the valid generated slug as an unauthorized rewrite.

**Patch.** When no slug was requested and an empty-slug REST draft enters a
public/final state, the verifier binds the slug returned by that exact status
mutation. Its independent final readback must preserve the same value
byte-for-byte; supplied slugs and all other fields remain strictly verified.

**Guard — do not remove.** Accept a WordPress-generated slug only for the exact
empty-draft final-status transition. Never relax supplied-slug verification or
skip the independent final readback.

---

## CAMPAIGN-BUG-078 — HWS author identity omitted the real WordPress login

- **Severity:** High (configured bridge authors could not be verified)
- **Status:** Patched 2026-09-21 02:47:53 EST in 2.0.77 and HWS Base Tools 13.2.20.
- **Impact:** Her Forward's complete 136-user HWS directory contained actor ID
  9, but Publish could not match the campaign's configured WordPress login
  because that account's nicename differs from its login.

**Root cause.** The signed plugin directory returned `slug` from
`user_nicename` and the package relabeled that value as `user_login`. The real
login was omitted despite the route already requiring HMAC authentication and
the administrator `list_users` capability.

**Patch.** HWS Base Tools now returns `login` explicitly. The package prefers
that field, retains the nicename separately as `slug`, and keeps slug fallback
for native core REST responses that do not expose WordPress logins.

**Guard — do not remove.** Never relabel a WordPress nicename as a login when
the selected transport supplies both. Keep native REST slug compatibility.

## CAMPAIGN-BUG-077 — REST author discovery stopped after the first 100 users

- **Severity:** High (configured campaign authors outside page 1 could not publish)
- **Status:** Patched 2026-09-21 02:45:15 EST in 2.0.77.
- **Impact:** Her Forward's HWS bridge returned 100 valid authors, but the site
  has 136 users and the selected campaign author was outside the first page.
  Campaign integrity therefore stopped operation 6871 before generation.

**Root cause.** WP Toolkit author inventory already loaded the complete bounded
directory, while native REST and HWS Base Tools requested only the first
100-row WordPress REST page and treated it as complete.

**Patch.** Both external transports now traverse consecutive 100-row author
pages until the final partial page, deduplicate by WordPress user ID and stop
at the existing 10,000-user safety bound. A page failure fails the lookup
instead of returning a misleading partial directory.

**Guard — do not remove.** A REST-backed author may not be declared absent from
page 1 alone. Native Application Password and HWS bridge discovery must share
the same bounded pagination behavior.

## CAMPAIGN-BUG-075 — REST field filtering erased the HWS author list

- **Severity:** High (all HWS bridge campaign operations stopped before generation)
- **Status:** Patched 2026-09-21 02:37:23 EST in 2.0.76.
- **Impact:** Her Forward operation 6871 authenticated and reached the dedicated
  author endpoint, but Publish received an empty author list. No article body,
  AI charge, WordPress post or media was created.

**Root cause.** The shared caller reused the native WordPress users query for
the custom HWS authors route, including `_fields=id,name,slug,email,roles`.
WordPress applied that filter to the custom route's top-level numeric list and
removed every row, returning HTTP 200 with `[]` even though the endpoint found
the site's users.

**Patch.** HWS author discovery now removes `_fields` only after translating
`users` to the custom signed `authors` route. Native Application Password
author discovery keeps its core REST field filter, and all other bridge
queries are unchanged.

**Guard — do not remove.** Never send a top-level `_fields` filter to the HWS
authors route unless that route first adopts a response schema on which the
filter is explicitly supported. Native `/wp/v2/users` requests must retain the
bounded field filter.

## CAMPAIGN-BUG-074 — HWS bridge author discovery used a protected core users path

- **Severity:** High (all HWS bridge campaign operations stopped before generation)
- **Status:** Patched 2026-09-21 02:06:03 EST in 2.0.75 and HWS Base Tools 13.2.19.
- **Impact:** Her Forward operation 6871 passed HMAC authentication but failed author resolution with `Sorry, you are not allowed to list users.` No article body, AI charge, WordPress post or media was created.

**Root cause.** The package routed HWS author discovery through the generic bridge path `/external-publishing/wp/v2/users`. Her Forward's WordPress security layer rejected that outer users path before HWS Base Tools could run its signed bridge permission callback.

**Patch.** HWS Base Tools exposes a dedicated signed `/external-publishing/authors` endpoint with its own `list_users` gate. The WordPress package routes only HWS author discovery to that endpoint; native Application Password and WP Toolkit author discovery are unchanged.

**Guard — do not remove.** HWS bridge author discovery must use the dedicated authors endpoint and must never fall back to Basic authentication or the protected generic users proxy.

## CAMPAIGN-BUG-065 — REST taxonomy resolution missed existing terms after page 1

- **Severity:** High (finished articles could fail before WordPress post creation)
- **Status:** Patched 2026-09-21 01:25:03 EST in 2.0.74.
- **Impact:** Her Forward operation 6865 could not resolve the existing `Law and
  Legal Services` category (term 8701). The pipeline uploaded media and then
  stopped before creating a post, leaving the paid article unpublished.

**Root cause.** The REST-backed taxonomy resolver treated the first 100 terms
returned by the collection endpoint as a complete inventory. When an older term
was not on that page, it attempted a duplicate create and treated WordPress's
`term_exists` response as a hard failure even though the response contained the
canonical existing term ID.

**Patch.** Every requested name absent from the initial page is now searched
directly through the taxonomy endpoint. A race or stale search that still
reaches duplicate creation recovers the existing ID from WordPress's
`term_exists` response. Both native Application Password and HWS Base Tools
transports use the same corrected resolver.

**Guard — do not remove.** A requested REST-backed taxonomy term must not be
declared missing solely because it is outside the first collection page, and a
valid `term_exists` response must resolve to its returned term ID.

## CAMPAIGN-BUG-064 — Plugin bridge stopped before complete article delivery

- **Severity:** High (bridge-only campaigns could not complete the WordPress feature set)
- **Status:** Patched 2026-09-21 00:17:10 EST in 2.0.73 and Publish app 18.17.43.
- **Impact:** The HWS Base Tools transport could authenticate and mutate posts,
  but media uploads, authors, categories, tags, article-type taxonomy, owned
  metadata, article audio and cache purge were either unavailable or still
  routed through native REST credentials.

**Root cause.** The first bridge implementation treated posts as a special case
instead of routing the bounded article-delivery contract through the selected
WordPress transport.

**Patch.** The package now maps posts, media, users and public post taxonomies
to an allowlisted HWS Base Tools proxy, streams media with a body-bound HMAC,
routes plugin-owned audio and cache actions explicitly, and exposes one
19-stage publication feature contract for WP Toolkit, Application Password and
HWS bridge connections.

**Guard — do not remove.** HWS bridge requests must never carry Basic
authentication or silently fall back to Application Password credentials.
Every mutating bridge request remains operation-ID-bound and every route remains
inside the explicit article-publishing allowlist.

---

## CAMPAIGN-BUG-046 — Draft REST updates failed verification after WordPress advanced the post date

- **Severity:** High (external-site drafts could be created but not updated)
- **Status:** Initial preservation attempt in 2.0.71; corrected
  2026-09-19 23:53 EST in 2.0.72.
- **Impact:** Both native WordPress REST and the HWS Base Tools bridge created,
  read, and deleted Her Forward drafts successfully, but an update that omitted
  the date failed closed with `REST post verification failed during staging:
  post_date.`

**Root cause.** WordPress advances an unpublished post's date when it receives
an update without an explicit date. The verifier treated that draft-owned clock
as immutable. Supplying the preflight date in 2.0.71 did not change WordPress's
behavior on the live site.

**Patch.** Explicit dates remain strictly verified. Updates to posts that were
already published, private, or scheduled still require the original date to be
preserved. For an unpublished draft or pending post whose caller supplied no
date, the verifier accepts WordPress's normal clock advancement while continuing
to verify every other field.

**Guard — do not remove.** Never fail an unpublished REST update solely because
WordPress advanced an implicit date. Explicit dates and dates on previously
published, private, or scheduled posts remain verification-bound.

## CAMPAIGN-BUG-045 — Plugin bridge duplicated SMP and reused WordPress passwords

- **Severity:** High (the requested independent plugin-authentication boundary
  was not implemented)
- **Status:** Patched 2026-09-19 23:34 EST in 2.0.70
- **Impact:** External publication exposed equivalent bridge routes through both
  SMP Publication Integration and HWS Base Tools, while both still depended on
  a WordPress username and Application Password. This created redundant plugin
  ownership and did not provide the separately revocable bridge credential the
  connection design required.

**Root cause.** The first transport change treated the two plugin names as two
publishing methods. The intended methods were native WordPress REST and one
plugin bridge, with HWS Base Tools owning the latter.

**Patch.** The package now recognizes only `hws_base_tools` as the plugin
transport and signs each bridge request with a dedicated key ID and secret,
timestamp, nonce, exact route, and SHA-256 body hash. Native REST continues to
use WordPress Application Passwords. Unsupported bridge operations fail closed
instead of silently falling back to Basic authentication.

**Guard — do not remove.** HWS bridge requests must never include an
`Authorization: Basic` header or reuse the WordPress REST credential fields.

## CAMPAIGN-BUG-013 — Staging verification rejected content rewritten by Post Hygiene

- **Severity:** High (paid, finished articles turned back into drafts)
- **Status:** Patched 2026-09-17 in 2.0.68
- **Impact:** Operation #6635 (breaking9to5.com, "National Life Group Earns Third
  Forbes Insurance Recognition") failed with "WordPress post verification failed
  during staging: post_content" and the post was forced back to draft. The same
  message appears on earlier failures (for example article 7339 on 2026-09-14).

**Root cause.** SMP Publication Integration's Post Hygiene hooks
`wp_insert_post_data` (`PostHygiene::sanitize_post_data`, priority 20) and runs
`wp_kses` over `post_content`. WordPress 7.1 stores an apostrophe inside an
attribute as `&apos;` (image alt text `displaying 'Insurance'`). The toolkit
mutation script predicts only core KSES on `content_save_pre`, so its expected
content kept `'` and the exact comparison failed. Hygiene can also strip spans,
inline styles, classes, ids and `data-*` attributes depending on site settings.

**Patch.** `VerifiesWordPressPostMutations` `$canonicalizeKsesField` also runs the
registered `PostHygiene::sanitize_post_data` callback (and no other
`wp_insert_post_data` callback) on expected content, with the post type and ID.

**Evidence.** On breaking9to5.com, inserting the real article 7476 body stored
5,330 bytes that differ from the raw body; the hygiene-aware prediction was
byte-identical to what WordPress stored.

**Guard — do not remove.** The Post Hygiene prediction in the staging expected
content.

**Follow-up.** REST-transport sites compute expected content in Laravel and
cannot run the plugin callback; they would need the plugin to expose its
normalized result.

## WORDPRESS-LINK-001 — Draft delivery returned login-only preview URLs

Severity: High. Consumers lacked an authoritative anonymous draft URL and substituted admin or internal review links. `getPublicPostUrl` reads the opt-in HWS Base Tools link through WP Toolkit or protected REST, returns published permalinks normally, and rejects missing/private/password-protected or foreign-origin results. It never changes post status or falls back to WordPress's login-only preview. Guard: focused public-post URL reads and refusal cases.

## WORDPRESS-AVATAR-001 — Author photos failed on One User Avatar sites with a custom table prefix

- Symptom: journalist push to valiantceo.com reported "Avatar write completed, but the active provider did not return the expected public image"; the author kept a generic placeholder avatar.
- Impact: every site running One User Avatar with a non-`wp_` table prefix (valiantceo.com uses `TrhGhvqp_`) could not receive a journalist photo.
- Root cause: the legacy provider wrote only the unprefixed `wp_user_avatar` key. One User Avatar reads `$wpdb->get_blog_prefix() . 'user_avatar'`, so get_avatar() fell back to Gravatar, verification failed and the write rolled back. Simple User Avatar sites read the unprefixed key and were unaffected.
- Patch: the legacy branch also writes and clears the blog-prefixed `user_avatar` key.
- Superseded by WORDPRESS-AVATAR-004: One User Avatar is no longer a supported photo destination; writes now reject it explicitly.

## WORDPRESS-AVATAR-002 — New author photo hidden by an older avatar key on Simple Local Avatars sites

- Symptom: a new journalist photo was saved and reported verified, but the site kept showing the old photo (investcourier.com, Jerome Knyszewski, 2026-10-28).
- Impact: author pages and contributor lists show an outdated portrait.
- Root cause: on Simple Local Avatars sites only `simple_local_avatar` was written; an older `wp_user_avatar` key from a previous avatar plugin stayed and is read first by other readers (SMP's author photo resolver).
- Patch: when those older keys exist, they are pointed at the new photo in the same write.
- Superseded by WORDPRESS-AVATAR-004: Legacy writes are forbidden; stale keys require explicit cleanup rather than silently updating another plugin.

## WORDPRESS-EVAL-002 (high): a clean native shell exit did not prove evaluation
- Symptom: native evaluation could return success/exit 0 with no output although a simple marker program never ran.
- Impact: consumers could mistake skipped reads or writes for successful work.
- Root cause: the evaluator trusted shell status without a receipt from the submitted program.
- Patch: flushed begin/end receipts around nested evaluation, removed from returned output. Only a completed exit-0 process with empty output may use one documented Toolkit pre-execution recovery route; any started payload, nonzero failure or transport uncertainty is never replayed.
- Guard: WordPressEvalExecutionTest covers false clean exits, recovery, receipt stripping, partial payloads, transport failures and a second route that also fails to execute.

## WORDPRESS-EVAL-003 (high): output trimming removed receipt boundary whitespace
- Root cause: the lower execution owner trims stdout, while receipt detection originally included outer newlines. Valid execution could therefore be mislabeled as not executed.
- Patch: identify the bound receipt tokens independently of transport whitespace, strip only their complete lines, and retain framed caller output.
- Guard: WordPressEvalExecutionTest covers trimmed stdout, receipt completion and unchanged payload frames.

## WORDPRESS-AVATAR-004 - Author photo delivery evidence and cleanup

- Severity: High
- Symptom: Unsupported avatar plugins appeared to accept photos; failed imports left resized files and photo activity omitted served URLs.
- Impact: Authors could appear verified through a fallback rather than the selected plugin.
- Cause: Legacy-key writes and attachment-only deletion did not match the active avatar provider.
- Patch: Require active Simple Local Avatars, reject competing providers, never write legacy avatar keys, remove outgoing SLA derivatives on rollback and expose served photo URLs.
- Guard: Provider precondition and outgoing derivative cleanup in the avatar writer; served URLs propagated from assignment to activity.

## WORDPRESS-AVATAR-005 - An older active provider hid a successfully pushed photo

- Severity: High
- Symptom: A journalist push saved the new attachment in Simple Local Avatars while WP User Avatars rendered an older portrait.
- Impact: Successful photo pushes could leave the author's public photo unchanged.
- Root cause: The writer recognized only Simple Local Avatars, omitted the plural WP User Avatars plugin, accepted any valid upload as public verification, and profile normalization preferred saved metadata.
- Patch: Detect both active providers, synchronize their per-user payloads without deleting shared old images, require get_avatar_url at both sizes to match the assigned attachment or its derivatives, and retain the rendered URL through readback.
- Guard: WORDPRESS-AVATAR-005 comments at provider detection, assignment, attachment identity verification and profile normalization. This extends WORDPRESS-AVATAR-004 to multiple supported providers while preserving derivative integrity and cleanup.

## WORDPRESS-CONTEXT-001 - Refresh ignored company details and founders

- Severity: High
- Symptom: A successful Peres Daily context refresh left the mission and about empty and omitted founders despite saved HWS Base Tools company details.
- Impact: Publish could not use the publication's current identity and founding team.
- Root cause: PublicationContextService read only legacy mission_statement, biography, biography_short and website option fields.
- Patch: Prefer the Website Identity read API and saved company subfields for mission and description, retain the company details, and read ordered public profiles from the Founders API. Legacy publication text remains a fallback for empty company text.
- Guard: WORDPRESS-CONTEXT-001 comment at the source-selection boundary; explicit empty-value selection prevents blank legacy or company fields from masking fallback text. Founders remain authoritative even when empty or hidden on the website.

## WORDPRESS-AVATAR-006 - One User Avatar blocked journalist photo delivery

- Severity: High
- Symptom: a journalist photo push refused an active One User Avatar plugin, including sites also running Simple Local Avatars.
- Impact: the supported Profiles photo operation could not update those authors.
- Root cause: provider detection explicitly classified One User Avatar as unsupported; its blog-prefixed attachment identity was absent from normalization.
- Patch: detect its native runtime, synchronize the active blog's user_avatar and attachment ownership metadata, expose a normalized read payload, and verify its identity together with the rendered image. Removal clears only this user's metadata, preserving shared images.
- Guard: WORDPRESS-AVATAR-006 comments in ManagesWordPressAvatars; existing assigned-image and pixel verification remain required. Extends WORDPRESS-AVATAR-001 and WORDPRESS-AVATAR-004 with explicit supported-provider behavior.

## WORDPRESS-VERIFY-007 - The delivery check failed every article with a link

- Severity: Critical
- Symptom: "WordPress post verification failed during staging: post_content." on every article whose body holds a quote mark inside a tag, which is every article with a link. 309 failures in 30 days on 26 sites, first on 2026-12-09. Each article was delivered a second time and left as a draft.
- Impact: finished articles were turned back into drafts and delivered twice; campaigns looked broken on every site at once.
- Root cause: WordPress hands `wp_insert_post_data` callbacks slashed text. SMP Publication Integration's Post Hygiene (2.13.31) now unslashes, cleans and slashes again. The check called that callback with plain text, so the expected body came back with a backslash before every quote (5,346 bytes expected against 5,314 stored for post 261378 on seoforpublicfigures.com).
- Patch: `$canonicalizeKsesField` in `VerifiesWordPressPostMutations` slashes the text it passes to `PostHygiene::sanitize_post_data` and unslashes the answer, exactly as `wp_insert_post()` does around that hook. No plugin version check: this is the real calling convention for every version.
- Evidence: on seoforpublicfigures.com, five stored posts with links: the old prediction matched 0 of 5, the new one 5 of 5 byte for byte.
- Guard: the WORDPRESS-VERIFY-007 comment at the call, and `test_post_hygiene_is_called_with_slashed_content_like_wordpress`. Extends the Publish application's CAMPAIGN-BUG-013.
