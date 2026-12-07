# Foundation Theme

Foundation Theme for PyroCMS by 3twenty9 Design, LLC.

This copy comes from `transformable-backend` at commit `d16958e`.
The local copy uses Foundation 6.9.0, jQuery 4.1.0, and what-input 6.0.2 from Cloudflare cdnjs.
The script tags load these libraries in dependency order and include integrity hashes.
The local initialization script runs after Foundation loads.

Font Awesome 7.3.1 uses cdnjs with its compatibility stylesheet for existing icon names.
Work Sans loads from Google Fonts.
Streams Platform publishes the custom CSS, initialization script, and referenced background images.
The theme does not require an npm build.

The unused slider, popup, map, parallax, and isotope libraries were removed.
The unused font files, demo images, and dashboard styles were also removed.
The templates use Foundation's XY grid.

The public theme namespace is `threetwentynine.theme.foundation`.
The Variables and Navigation modules supply the site identity and the `main` menu.
Empty site identity variables fall back to the application name.

The local fixes cover nested navigation, registration redirects, optional forum content, and error pages without database access.
The local JavaScript preserves an existing country selection.

Pages can still add assets through the `styles.css` and `scripts.js` collections.
When you update a CDN version, update its integrity hash.

Run the frontend checks from the application root:

```sh
php -d memory_limit=512M bin/phpunit --testsuite Frontend --no-coverage
```
