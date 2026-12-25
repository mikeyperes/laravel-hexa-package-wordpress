# What this package owns

WordPress site management and verified post delivery: saved site connections, the transport to a site, login links and media.

- `Schema::create('wordpress_connections'`: its own table `wordpress_connections`.

## How to call it

- Call `hexa_package_wordpress\Services\WordPressManagerService`
- Call `hexa_package_wordpress\Services\WordPressHttpTransport`
- Call `hexa_package_wordpress\Services\WordPressLoginUrlService`
