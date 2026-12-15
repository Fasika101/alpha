# Deploying to the live server (cPanel)

Code goes **local → GitHub → cPanel**. Server-only files are never in git, so a deploy
can't overwrite or delete them.

## Files that are NOT in git (each server keeps its own copy)

Upload these to the live server **once, by hand** (cPanel File Manager), with the live values:

| File on server | Template in git | Holds |
|---|---|---|
| `users/config/config.php` | `users/config/config.example.php` | Database name/user/password (member portal, site, renewals, ranks) |
| `super/include/config.php` | `super/include/config.example.php` | Database name/user/password (admin panel) |
| `super/include/secrets.php` | `super/include/secrets.example.php` | Payment keys (Chapa, SantimPay), SMTP |
| `users/secret/email_config.php` | `users/secret/email_config.example.php` | Member emails (password reset etc.) |
| `super/secret/email_config.php` | `super/secret/email_config.example.php` | Admin emails |

Also never in git: `includes/config.php`, `users/uploads/`, `super/uploads/`, logs,
`users/readme`, `super/readme`, `users/dd`, `super/dd`, `users/config/setup_default_account.php`.

If a live file already exists and works, **keep it**. Only upload the ones that are missing.

## One-time setup in cPanel

1. **cPanel → Git™ Version Control → Create**
   - Turn **Clone a Repository** on.
   - Clone URL: `https://github.com/Fasika101/alpha.git`.
     If the repo is private, use the SSH URL and add the server's SSH key on GitHub as a Deploy key.
   - Repository Path: e.g. `/home/<cpanel-user>/repositories/alpha`. Do **not** use `public_html`.
2. Check `.cpanel.yml`: `DEPLOYPATH` must be the folder where the live site is (default `$HOME/public_html/`).

## Every time you change something locally

```powershell
git add -A
git commit -m "Describe the change"
git push
```

Then in **cPanel → Git™ Version Control → Manage → Pull or Deploy**:
1. Click **Update from Remote**.
2. Click **Deploy HEAD Commit**.

The deploy copies the files into the site with `rsync` and **no delete**. So:
- Changed and new files are updated.
- Config files, uploads and logs on the server are left alone.
- A file you delete from git is **not** deleted on the server. Remove it in File Manager if needed.

## Database changes
Git doesn't change the database. New tables used by features (e.g. `subscription_renewals`,
`renewal_settings`, the `users.position_id` index) are created automatically by the code the first time
the feature runs. Any other schema change must be run on the live database by hand (phpMyAdmin).
