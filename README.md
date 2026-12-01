# strata-engineering.co.za

Repo: alwynbronkhorst-create/strata-engineering-website

Static website for Strata Engineering (Pty) Ltd, a Strata Group company.

## How it works
- Everything in `public_html/` is the live site.
- Every push to `main` that changes `public_html/` runs the **Deploy to Domains.co.za** GitHub Action, which uploads only the changed files over FTPS.
- The deploy keeps a `.ftp-deploy-sync-state.json` file on the server to track what was uploaded. Don't delete it, or the next run re-uploads everything (harmless, just slower).

## Hosting
- Domains.co.za, package "DA Starter" (DirectAdmin, server da14.domains.co.za).
- Server path: `/domains/strata-engineering.co.za/public_html`. Private backups are in `/domains/strata-engineering.co.za/site-backups/`.
- PHP 8.0. `contact.php` emails enquiries to admin@strata-group.co.za.

## GitHub secrets (Settings → Secrets and variables → Actions)
| Secret | Value |
|---|---|
| `FTP_SERVER` | `da14.domains.co.za` |
| `FTP_USERNAME` | the deploy FTP account, e.g. `deploy@strata-engineering.co.za` |
| `FTP_PASSWORD` | that account's password |

The FTP account's home folder must be `public_html` itself, so the deploy can't touch anything outside the website.

## Rolling back
Revert the commit on GitHub (or `git revert <sha>` and push). The action re-uploads the previous version.
