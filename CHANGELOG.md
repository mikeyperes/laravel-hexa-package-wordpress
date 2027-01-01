# Changelog

## 2.13.1 - 2027-01-01
- Fixed: the delivery check no longer fails every article that contains a link. The expected body is now predicted by calling the site's Post Hygiene the way WordPress does, with slashed text, and unslashing its answer (WORDPRESS-VERIFY-007).

## 2.13.0 - 2026-12-27
- Removed: `WordPressUserFieldMap`, the list of a journalist's fields. Only the Profiles package used it, and it holds the list since its version 3.16.0.
- Before installing: an app with the Profiles package takes Profiles 3.16.0 or newer first. An older Profiles stops on the journalist pages without this class.

## 2.12.8 - 2026-12-27
- Changed: `composer.json` declares Hexa Core `^11.4.246`, the lowest version that holds everything this package calls. It was used without being declared.

## 2.12.7 - 2026-12-26
- Changed: The tests follow three behaviors changed on purpose: an author photo clears only that author's cache (WORDPRESS-AVATAR-003), a photo whose sizes cannot be made fails (WORDPRESS-AVATAR-004), and a program sent to a site carries run receipts (WORDPRESS-EVAL-002). No change to the package's own code.

## 2.12.6 - 2026-11-28
- Changed: Refer to the Publish application's bug log without embedding the application package name in shared WordPress files.

## 2.12.5 - 2026-11-28
- Changed: Use the GitHub package for Laravel-side plugin commit lookups and archive downloads while retaining immutable archive verification.

## 2.12.4 - 2026-11-18
- Changed: WORDPRESS-AVATAR-006: Support One User Avatar alone or alongside other supported providers, including custom blog prefixes, verified photo readback and safe removal.

## 2.12.3 - 2026-11-10
- Changed: WORDPRESS-CONTEXT-001: Refresh publication context from HWS Base Tools Website Identity and its ordered Founders list. Prefer company mission and description, preserve company details and founder profiles, and use legacy publication fields only for missing text.

## 2.12.2 - 2026-11-08
- Changed: Synchronize active WP User Avatars and Simple Local Avatars for a selected author. Verify the rendered avatar against the assigned attachment, and preserve rendered URLs in profile reads.

## 2.12.1 - 2026-11-08
- Changed: WORDPRESS-AVATAR-004: Require active Simple Local Avatars, reject competing providers, never write legacy avatar keys, remove outgoing SLA derivatives on rollback and expose served photo URLs.

## 2.12.0 - 2026-11-07
- Changed: `changeAuthorSlug()` changes one author page address and keeps every earlier address redirecting (301) through Rank Math's redirect manager, clearing only those two author pages from LiteSpeed.

## 2.11.5 - 2026-11-01
- Changed: WORDPRESS-EVAL-003: recognize execution receipts after transport stdout trimming and preserve the caller payload.

## 2.11.4 - 2026-11-01
- Changed: WORDPRESS-EVAL-002: begin/end execution receipts reject false clean exits and incomplete evaluation. One explicit shared pre-execution recovery route handles completed empty native bootstraps; started/uncertain payloads are never replayed.

## 2.11.3 - 2026-10-30
- Changed: Post lists read through WP Toolkit now include each post's featured image ID, as the REST lists already did, so an author audit can flag posts without one.

## 2.11.2 - 2026-10-28
- Changed: Author photos: on Simple Local Avatars sites, older avatar keys from a previous avatar plugin now point at the new photo, so the old portrait no longer shows (WORDPRESS-AVATAR-002).
