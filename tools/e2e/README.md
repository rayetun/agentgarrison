# Agent Control end-to-end test (local, throwaway)

Checks Agent Control against a real WordPress 7.1.5 + MCP Adapter 0.7.4 site over MCP.
`final-run.txt` is the run from 29 Dec 2026 (18 PASS, 0 FAIL).

1. Unzip WordPress 7.1.5 into `site/`. Add the SQLite Database Integration plugin and its `db.copy` as `wp-content/db.php` (fill its two placeholders).
2. Copy in `mcp-adapter`, this plugin, and `ag-test-abilities.php` (as an mu-plugin). Use a `wp-config.php` with `DB_ENGINE` set to `sqlite` and `WP_ENVIRONMENT_TYPE` set to `local`.
3. Run `php -d extension=pdo_sqlite -d extension=sqlite3 setup.php site creds.json`. This writes app passwords for this test site only. Never commit `creds.json`.
4. Run `php ... ctl.php site activate`.
5. Start the server with `php ... -S 127.0.0.1:8899 -t site`.
6. Run `python scenarios.py site <path to php.exe>`.
