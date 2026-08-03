# SQL helpers (not in the phpBB.com package)

These files stay in the Git repo for board maintenance. They are excluded from archives (`export-ignore` in `.gitattributes`) and **must not** be included in the phpBB.com / EPV zip.

| File | Purpose |
|------|---------|
| `cleanup_legacy_digests.sql` | Clean legacy Digests migrations / inconsistent state before enable (after backup) |

See the root README for when to run it.
