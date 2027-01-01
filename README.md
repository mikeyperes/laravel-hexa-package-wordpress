# laravel-hexa-package-wordpress

Reads and writes WordPress sites: it remembers how each site is reached, delivers posts, media, people and fields, and proves each change by reading it back. It works over WP Toolkit, WordPress's own REST interface or the HWS Base Tools plugin. What to write, and whether it may be written, is decided by the caller.

## Identity

- Kind: Laravel package
- Package slug: `wordpress`
- Composer name: `hexawebsystems/laravel-hexa-package-wordpress`
- PHP namespace: `hexa_package_wordpress`
- Version: `2.13.1`
- Installed on: Billing, Code, Publish

## Required packages and tools

- PHP `^8.2`.
- `hexawebsystems/laravel-hexa-package-wptoolkit`, any version: sites on our own servers.
- `hexawebsystems/laravel-hexa-package-whm`, any version: servers and hosting accounts.
- `hexawebsystems/laravel-hexa-package-media`, any version: gets and checks images before an upload.
- `hexawebsystems/laravel-hexa-package-github` `^1.3`: the released version and archive of a WordPress plugin.
- `hexawebsystems/laravel-hexa-package-notion`, any version: a person's fields in Notion.
- `hexawebsystems/laravel-hexa-package-user-roles`, any version: only administrators may open its pages.
- `hexawebsystems/laravel-hexa-core` `^11.4.246`: guarded web requests (`SafeOutboundHttpClient`, `OutboundUrlGuard`), encrypted credentials, the log of long jobs (`OperationLog`), safe archives, sign-in checks, documentation page and the package list.

## Features

### Connections

`wordpress_connections` holds one row per WordPress site we can reach: its
address, transport (`wptoolkit`, `rest` or `hws_base_tools`), WHM server,
hosting account and install, REST user and HWS key id, last check and
capability report. Secrets (application password, HWS API secret) are stored
only in Core's `CredentialService` under `wordpress_connection_{id}`.

Tools keep a `wordpress_connection_id` and their own tool-specific data:
journalist publications (laravel-hexa-package-profiles), verified-profile
sites (laravel-hexa-package-smp-verified-profiles) and Publish sites.

Use `hexa_package_wordpress\Connections\WordPressConnectionRegistry`:

- `remember($facts, $overwrite = false)` finds a site by server and install
  (WP Toolkit) or host (other transports), creates it when new, and fills
  blank facts without erasing known ones.
- `storeSecret()` / `secret()` / `hasSecret()` read and write the vault.
- `target($connection, $context)` builds the `WordPressManagerService` target;
  WP Toolkit targets never read secrets.
- `recordCheck()` saves the outcome of a check; its report sections merge,
  so one tool's check never erases another's.

Models use the `Connections\Concerns\UsesWordPressConnection` trait and map
their own attribute names to connection facts in
`wordpressConnectionAttributes()` (`site_url`, `transport`, hosting facts,
`report:<section>`, `secret:<name>`, `relation:server`). Reads come from the
connection; writes are applied to it when the model saves, and a changed
address or install points the model at the matching connection instead of
rewriting a shared one. Scopes: `whereSiteHost($url)`,
`whereWordPressConnection(fn ($connection) => ...)`.

#### Connecting a site with WordPress's Authorize Application

`wordpress:app-password <site> [--label=] [--app="Hexa PR Wire"]` remembers the
site as a `rest` connection and prints its one-time
`/wp-admin/authorize-application.php` link (valid 30 minutes). A signed-in
administrator opens it and clicks **Yes, I approve of this connection**;
WordPress sends the new Application Password straight to
`/wordpress/app-password/callback/{state}`, which checks it is a working
administrator (`/wp/v2/users/me`), stores it through the registry and records
an `authorization` report section. The password never passes through a person.
`--status` reports the connection with the secret as present/missing only.
WordPress puts the password in the callback URL's query string, so the
approving browser's history and the web server's access log hold it; use a
trusted browser profile.

### Working on a site

`WordPressManagerService`, in `src/Services/WordPressManagerService.php`, is the entry point; its parts are in `src/Services/Concerns/WordPressManager`. Every call takes a target from the registry and works the same way over each transport.

- Posts: `createPost()`, `updatePost()`, `getPost()`, `listPosts()`, `getPostSnapshot()`, `deletePost()`. A written post is read back and compared.
- Media: `uploadMedia()`, `updateMedia()`, `renameMediaFile()`, `listMedia()`, `deleteMedia()`.
- Categories and tags: `listTerms()`, `ensureTerms()`, `setPostTerms()`.
- People: `listUsers()`, `createUser()`, `updateUser()`, `setUserRole()`, `getUserProfile()`, `setUserAvatar()`, `recreateUserWithUsername()`.
- Fields and options: `getAcfValues()`, `updateAcfField()`, `updatePostMeta()`, `updateUserMeta()`, `getOption()`, `updateOption()`.
- The site: `setSiteIcon()`, `purgeSiteCache()`, `inspectPlugin()`, `syncPluginFromGitHub()`, `generateLoginUrl()`, `connectionReport()`.

### Images where they belong

`WordPressMediaAssignmentService::assign($target, $input, $destination, $options)` uploads an image, or finds the same one already there, sets it, checks what the site shows, and puts the earlier one back when the check fails. The destinations are a post's featured image, a post's gallery field and a person's photo. Main file: `src/Media/WordPressMediaAssignmentService.php`.

### Author photos

WP Toolkit photo pushes synchronize every active supported provider for the selected
user: WP User Avatars, Simple Local Avatars and One User Avatar, including sites
running multiple providers. One User Avatar uses the active blog prefix and
attachment ownership metadata; assignment and removal preserve shared images.
Other recognized unsupported providers are refused explicitly. Existing WP User
Avatars files are retained because another author may share them. Public
verification reads get_avatar_url at 96 and 250 pixels and requires the assigned
attachment or one of its derivatives, as well as image integrity. User profile
reads preserve the rendered URL rather than substituting a saved metadata field.

### Author addresses

`WordPressManagerService::changeAuthorSlug($target, $userId, $newSlug, $redirectFrom = [])`
changes one author page address (`/author/<slug>/`, the user's `user_nicename`)
on a WP Toolkit site. The login, posts and profile stay the same. Every earlier
address gets a permanent (301) redirect in Rank Math's redirect manager, which
is switched on when it is off. It refuses an address another user owns or one
a Rank Math redirect already sends elsewhere, and undoes the change when the
redirect cannot be saved. Only the old and new author pages are cleared from
LiteSpeed; the site cache is never purged. Profiles calls it from
`profiles:journalist-author-address`.

### Author photo delivery

Require active Simple Local Avatars, reject competing providers, never write legacy avatar keys, remove outgoing SLA derivatives on rollback and expose served photo URLs.

### Our records and their page

Records that tie something of ours to one WordPress object (a journalist to a
WordPress user, a verified profile to a WordPress post) use
`Connections\Concerns\AttachesToWordPressObject`. The model names its site
relation, object kind, id column, snapshot columns and sync columns in
`wordpressAttachment()`, and gets `wordpressPullAttributes()`,
`wordpressPushAttributes()`, `wordpressOutdatedAttributes()`,
`wordpressRemovedAttributes()`, `markWordPressOutdated()`, `remoteSnapshot()`
and `wordpressEditUrl()`. Every stored copy passes through
`WordPressSnapshot::clean()`, which drops passwords, activation keys, login
sessions and application-password hashes.

### PHP on a site, with proof

`WordPressManagerService::evaluatePhp` is the shared owner for plugin-loaded evaluation. Each submitted program has flushed begin/end receipts; a zero shell exit alone never proves execution. Receipts are removed from returned user output. Started or uncertain payloads are never replayed, preserving mutation safety.

One deliberate second route is allowed here: a native process that completes with exit 0 and entirely empty output did not reach the begin receipt. The shared evaluator then makes one WP Toolkit CLI attempt, recording `execution_route`, `native_exit_code`, `evaluation_started` and `evaluation_completed`. It never retries a partial payload, a nonzero native failure or an uncertain transport result. Consumers call this evaluator once and do not implement transport fallbacks.

Receipt matching is independent of transport boundary whitespace; only complete bound receipt lines are removed from caller output.

### What a publication is about

`PublicationContextService::inspect($target, true)` refreshes a site's context.
HWS Base Tools Website Identity is the primary source: company mission maps to
`mission_statement`, and company description maps to `about_full` and
`about_short`, including their plain-text companions. Empty company text falls
back to the legacy mission/biography fields and then the old website group.
The public `hws_site_identity()` read API supplies `company_details`; saved
`options_hws_company_*` mission, description and URL values are also supported.
`hws_publication_founders()` supplies ordered public founder profiles under
`founders`, independently of whether the website displays the section. An empty
Founders list remains empty; no private WordPress user data is exported.
Successful reads retain the existing 30-day cache and connection-report flow.

### Plugins

`WordPressPluginIntegrityService` compares an installed plugin with its GitHub release, file by file, and updates it only from an archive whose SHA-256 it checked. Main file: `src/Services/WordPressPluginIntegrityService.php`.

### People and Notion

`WordPressUserFieldBridgeService` compares a WordPress person with their Notion page and copies a field either way. The caller gives the list of fields; a journalist's is in the Profiles package. Main file: `src/Services/WordPressUserFieldBridgeService.php`.

## How it is used

These run through `web`, `auth`, `locked`, `system_lock`, `two_factor`, `role`, `EnsureAdminAccess`: a signed-in user whose role allows that route name:

| Route | Name | What it does |
| --- | --- | --- |
| `GET /raw-wordpress` | `wordpress.index` | A page to try the package |
| `POST /wordpress/acf/article-metadata` | `wordpress.acf.article-metadata` | The title and date of articles by their address |
| `POST /wordpress/acf/education-metadata` | `wordpress.acf.education-metadata` | The details of schools |
| `POST /wordpress/categories` | `wordpress.categories` | A site's categories |
| `POST /wordpress/create-post` | `wordpress.create-post` | Creates a test post |
| `GET /wordpress/media-operations/{operationId}` | `wordpress.media-operations.show` | How far an image upload is |
| `POST /wordpress/tags` | `wordpress.tags` | A site's tags |
| `POST /wordpress/test-connection` | `wordpress.test-connection` | Tests a site's connection |

These run through `web`, `throttle:30,1`, with no sign-in:

| Route | Name | What it does |
| --- | --- | --- |
| `GET /wordpress/app-password/callback/{state}` | `wordpress.app-password.callback` | Receives an Application Password from a site. Checks the one-time state, valid 30 minutes |

Commands:

- `wordpress:app-password <site> [--label=] [--app=] [--status]`: starts a site's authorization, or reports its connection without secrets.
- `wordpress:post <site> --packet=<file.json> [--confirm]`: uploads photos and creates or updates one prepared post. Without `--confirm` it only checks the file and the site.

## Settings

It has no settings page. `config/wordpress.php` holds `version`. A site's Application Password or HWS key is kept encrypted by Core's credential store, one entry per connection.

## Stored data

- `wordpress_connections`: one row per site. The migration is in `database/migrations/`.

Snapshots of posts, publication details and the progress of uploads are in the app's cache.

## Extension points

- `WordPressMediaDestination`: a new place for an image (`capture`, `assign`, `verify`, `rollback`).
- `WordPressPostSnapshotExtension`, added with `WordPressPostSnapshotExtensionRegistry::register()`: adds a package's own details to a post's snapshot.
- `UsesWordPressConnection` and `AttachesToWordPressObject`: for models that belong to a site or to something on it.

## What it calls

- The WordPress sites, and `en.wikipedia.org` for schools.
- `WpToolkitService` of WP Toolkit, `HostingAccount` and `WhmServer` of WHM, `MediaAcquisitionPipeline` of Media, `GithubApi` of GitHub, and `NotionService` of Notion.
- Hexa Core: `SafeOutboundHttpClient`, `OutboundUrlGuard`, `CredentialService`, `OperationLog`, `PackageAssetRegistry`, `PackageRegistryService` and `DocumentationService`.

## Code layout

- `src/Connections`, `src/Models`: how a site is reached.
- `src/Services`: posts, people, plugins, login links and requests.
- `src/Media`: images and where they go.
- `src/Acf`: Advanced Custom Fields: their values and structures.
- `src/Data`, `src/Contracts`: a post's data, and what others can add.
- `src/Console`, `src/Http/Controllers`: commands and pages.
- `BUGLOG.md`: every critical and high bug of post delivery, its cause and fix. Read it before changing how a post is written or checked. Code marked `CRITICAL` with an entry of it must not be removed or simplified. A new critical bug is logged in the same commit as its fix.

## Tests

Covered: posts and their proof, images and putting them back, author photos and addresses, connections and Application Passwords, PHP with proof, plugins, people and private addresses refused. No live request.

Run from the application root: `php scripts/test-packages.php --package=laravel-hexa-package-wordpress`
