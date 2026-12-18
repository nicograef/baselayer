# Open questions

Decisions that wait for the owner. Each names the default the code or plan follows until answered.
Delete an entry once it is decided and the decision lives in the PRD, the plan or the code.

## Product

| # | Question | Default until answered |
| --- | --- | --- |
| 1 | May hosts where PHP runs as another user than the FTP account stay unsupported? There the FTP account cannot read the setup code, back up `data/` or reset the password. Looser file modes would fix that, but expose the password hash to other accounts on some shared hosts. | Unsupported. `data/` is 0700, its files 0600. |
| 2 | Should a link with non-ASCII characters be accepted, such as a Wikipedia address ending in `Köln`? It needs percent-encoding inside `safe_url()`, new code on a security path. | Refused in the link field; left as plain text in a text. |
| 3 | Should the "your PHP is too old" message also reach PHP 5 hosts? `public/index.php` parses on PHP 7.0 and newer. | PHP 7.0 is the floor. |
| 4 | Should the used setup code be scrubbed from `data/auth.bak.php`? It is useless once a password exists. | Left in the backup file. |
| 5 | Behind a TLS proxy all visitors may share one address. Five wrong logins by anyone then lock the owner out for 15 minutes. Accept this? | Accepted. The throttle uses `REMOTE_ADDR` only. |
| 6 | The cut fields: site tagline, footer text and a custom link label were removed as unneeded. The link shows the target's host name. Do the two sites need any of them? | Removed. |
| 7 | Is `gallery`, `paper`, `mono` the right set of themes, and should a site-specific accent colour exist? | Three themes, no colour setting. |

## Release

| # | Question | Default until answered |
| --- | --- | --- |
| 8 | The repository is private; this session could only create a private one. When may it become public? The release attestation needs a public repository. | Private. Phase 1 of the plan waits for the go. |
| 9 | Is the copyright line "Nico Gräf" in `LICENSE` right? | As written. |
| 10 | The repositories `website` and `joshuakocher` pin `shivammathur/setup-php` with the comment `# v2`. The pinned commit is release 2.40.0, and zizmor reports the mismatch. Fix it there too? | Fixed in Baselayer only. |

## Pilot sites

| # | Question | Default until answered |
| --- | --- | --- |
| 11 | The painter's site runs on Firebase Hosting, which has no PHP. Which PHP host takes it, and when may the DNS move? | The plan assumes a new host and a DNS switch in Phase 4. |
| 12 | Entries have no year field. Where does a work's year go: summary or title? | Summary. |
| 13 | Which address serves as staging for the reporter's site? It must lie outside the live web root, whose deploy deletes unknown files. | A subdomain with its own web root. |
| 14 | The reporter's podcast entry has three episode links; an entry holds one. Are links in the text enough? | Yes, links in the text. |
