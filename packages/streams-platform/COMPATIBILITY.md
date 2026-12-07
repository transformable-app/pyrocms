# Transformable compatibility fork

This copy comes from `transformable-backend` at commit `06fe6eaf3631078a9d7d1c92f85c3030b9dec639`.

This package starts from upstream `v1.10.2` at commit `dd087db3e24d55a0d35c7517bf8dfaf7c8421120`.
The source repository is https://github.com/laravel-streams/streams-core.
The local package version is `1.10.3`.
This version identifies the local fork, not an upstream release.

Composer installs this package through the root path repository.
The project includes the complete upstream source without a nested Git repository.
The root lockfile records the dependency versions for deployment.

The fork includes these compatibility changes:

- Laravel 12 and 13 dependency constraints.
- Deferred entry and translation observer registration after model boot.
- `Arr::first()` for addon lookup, which retains callback behavior on PHP 8.5.
- The existing migration command patch, including array paths and the seeder option.
- The existing nullable constructor patches in the HTML builders.

The Composer patch script continues to patch other Anomaly packages.
It excludes this package because the source contains its compatibility changes.

For upstream updates, compare the new source with this package before replacing files.
Run the compatibility tests from the application root after each update:

```sh
php -d memory_limit=512M bin/phpunit --no-configuration --bootstrap vendor/autoload.php tests/Laravel13CompatibilityTest.php
```

Keep observer registration, addon lookup, and migration options compatible.
