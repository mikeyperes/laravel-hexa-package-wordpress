# What this package owns

WordPress site management and verified post delivery: saved site connections, the transport to a site, login links and media.

- `Schema::create('wordpress_connections'`: its own table `wordpress_connections`.
- `class WordPressManagerService`: the one entry point for work on a WordPress site.
- `class WordPressHttpTransport`: the one place a WordPress site's REST interface is called with a password or key.

## How to call it

- Call `hexa_package_wordpress\Services\WordPressManagerService`: posts, media, people, fields and the site itself, over any transport.
- Call `hexa_package_wordpress\Connections\WordPressConnectionRegistry`: finds or remembers a site and gives the target for the calls above.
- Call `hexa_package_wordpress\Media\WordPressMediaAssignmentService`: `assign` puts an image where it belongs and proves it.
- Call `hexa_package_wordpress\Services\WordPressHttpTransport`: requests to a site's REST interface.
- Call `hexa_package_wordpress\Services\WordPressLoginUrlService`: a login link for one WordPress user.
