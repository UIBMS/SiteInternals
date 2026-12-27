# Site Internals validation

In GitHub, open **Actions → Site Internals validation → Run workflow** and select the ref to validate. The workflow runs only on manual dispatch. The standard jobs verify the installable ZIP against the selected commit and run syntax checks and focused Plugin Inspector fixtures on PHP 7.4, 8.4 and 8.5. The ZIP and its SHA-256 checksum are available as a seven-day artifact.

Select **wordpress_smoke** to install that exact ZIP in disposable WordPress 6.4 and MariaDB 10.11 on the runner. The job checks activation, verifies that the plugin loads and checks deactivation. Full release compatibility and database concurrency checks are separate.

Run the same baseline locally with `bash scripts/ci-checks.sh` (PHP with XML and tokenizer extensions, plus Node) and `bash scripts/ci-package.sh` (Git, Bash and Python 3). The package script reads the committed product tree at `HEAD`.

The former image workflow is in [the archive](archive/ci-images.yml). Existing fixtures remain available under `tests/` for targeted and release validation.
