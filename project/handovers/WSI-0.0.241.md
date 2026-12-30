# WSI-14 v0.0.241 validation build

Base f57f469e (v0.0.240). All 805 files matched the Git tree. Only version metadata and the readme changelog changed in the plugin. Tests are outside the installation archive.

- PHP 7.4.33, 8.0.30, 8.1.34, 8.2.36, 8.3.37, 8.4.28 and 8.5.13 parsed 733 PHP files with TOKEN_PARSE and passed tests/manual/wsi-14-offline.php and tests/manual/wsi-14-native.php. For restricted runs use php -d disable_functions=is_readable tests/manual/wsi-14-native.php --restricted and repeat separately with file_get_contents and set_error_handler.
- PHP 7.4, 8.3, 8.4 and 8.5 each passed 69 broader checks. Four JS tests, Web Server JS syntax, selected PHPCS checks, local CI script and package build passed.
- WordPress 6.4.3 with the installed plugin active, Plugin Check 2.2.0 default WP-CLI run returned zero errors and two warnings. RequestInput::search reads a bounded sanitized GET value for the frontend search filter. NativeProbe temporarily handles E_WARNING to isolate diagnostic reads and restores the previous handler in finally. Both warnings remain visible. No suppression or rule changes.
- Acceptance remains open for installed host checks, direct and proxied responses, native LiteSpeed, restricted hosting, role and module changes, multisite, mobile AJAX and full first-party standards review. No deployment.

Installation ZIP SHA-256 `9bd01b64d37d72e1bda54746ae3d75be08c75bfead9f60b9e659c9525cb1c08c`.
