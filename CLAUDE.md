# Alpha Planet Bridge (MLM System)

Project notes for working on this codebase. Keep this file up to date: add a section
to the **Feature log** whenever a feature is added or changed.

## Stack & environment

- Plain PHP (no framework), run locally on **WAMP** at `C:\wamp64\www\Alpha`
  → http://localhost/Alpha/
- PHP CLI: `C:\wamp64\bin\php\php8.3.14\php.exe` (WAMP's active version is 8.3.14)
- MySQL database: `mlm_system` (root, empty password locally)
- Git: `main` branch → https://github.com/Fasika101/alpha.git. Deploy to cPanel is described in `DEPLOY.md` (`.cpanel.yml`, rsync, no delete).
  Git on this machine needs `-c safe.directory=C:/wamp64/www/Alpha` (the folder has a different Windows owner).
- **Never commit server-only files** (see `.gitignore`): DB configs, `secrets.php`, `email_config.php`, uploads, logs, readme/dd password files.
  Templates are the `*.example.php` files next to them. New code must get DB access through `users/config/config.php` (`getDB()`)
  or `super/include/config.php` (`$connection`). Never hardcode credentials.
- Brand colour: `#f0b21f` (gold). Member area uses gold gradient `#FFD700 → #B8860B`.

## Layout

| Path | What it is |
|------|------------|
| `/` (root) | Public website: `index.php`, `about.php`, `opportunities.php`, `blog*.php`, `contact.php`, `register.php` (registration, uses `users/config/config.php`) |
| `/api` | Public AJAX endpoints (countries, regions, zones, branches, user search, position check) |
| `/users` | **Member portal** (Bootstrap 5 + Bootstrap Icons via CDN) |
| `/super` | **Super admin panel** (theme in `super/assets`, Remix icons `ri-*`, jQuery + DataTables) |

### Member portal (`/users`)
- DB: **PDO** via `getDB()` in `users/config/config.php` (also starts the session).
- Auth: `users/config/auth.php` → `$mlmAuth` (`login`, `requireLogin`, `getUserProfile`…).
  Nearly every page does `require_once 'config/auth.php'; $mlmAuth->requireLogin();`.
- Login page: `users/login.php`; logout: `users/config/logout.php`.
- Layout includes: `users/includes/header.php`, `sidebar.php`, `navbar.php`, `footer.php`.
- Package buying: `package_upgrade.php` → `package_upgrade_payment.php` (screenshot uploads go to `super/uploads/payment/`).
- Dead leftovers from an old template: `users/account.php`, `add_accounts.php`, `auth-login.php`, `auth-logout.php`.

### Super admin (`/super`)
- DB: **mysqli** `$connection` from `super/include/config.php`.
- Auth: `require_once 'include/require_auth.php';` → `$superAuth` (session check, CSRF helpers
  `generateCSRFToken()` / `validateCSRFToken()`). Admin id is `$_SESSION['adminid']`.
  Details: `super/include/AUTH_README.md`.
- Page pattern: `include 'header.php'`, then `<div class="wrapper">` + `include 'sidebar.php'` + `content-page`,
  scripts `assets/js/vendor.min.js`, DataTables, `assets/js/app.min.js`, `include 'footer.php'`.
- New admin pages must also be linked in `super/sidebar.php`.
- **Every admin page must load `super/include/boot.php` first** (header.php, require_auth.php and auth.php already do).
  It starts output buffering and the session. Live cPanel has `output_buffering` off, so without it redirects fail (blank page)
  and the session never starts. Pages that start with raw HTML begin with `<?php require_once __DIR__ . '/include/boot.php'; ?>`.

## Database notes

See `database_table_structure.md` for core tables. Key facts:

- `users` (role: admin/member/sponsor; status: active/inactive/suspended), `user_profiles`, `user_ranks`, `mlm_ranks`.
- `packages` — important ids: **15 = Platinum**, **16 = Diamond** (older purchases of id 16 are named "Signature Package").
- `package_purchases` — a member owns a package when status is `approved` or `completed`.
- `tbl_account` — company bank accounts shown to members (`status = 'active'`).
- Earnings: `commissions` (earner = `user_id`), `wallets` / `wallet_transactions` (`commission`, `bonus`),
  `c_wallet` (weekly team-building bonus).

## Other docs
- `PASSWORD_RESET_DEPLOYMENT.md`: password reset feature
- `users/config/RANK_SYSTEM_MIGRATION.md`: **outdated** (describes old CT/MT/TT ranks); see "Rank system" below
- `super/include/AUTH_README.md`: admin auth

## Conventions
- Use prepared statements for anything new (some old admin pages build SQL by string concatenation).
- Escape output with `htmlspecialchars`.
- Uploaded proofs live under `super/uploads/...`. The DB stores the path from the project root (e.g. `super/uploads/renewals/x.png`),
  so admin pages show them as `'../' . $path`.

## Rank system (current)

Ranks live in `mlm_ranks` (ids 6–14) and each user's rank is in `user_ranks` (`rank_id`, `rank_title`, `points`).
The tree is the **placement tree** (`users.position_id`), not the sponsor tree. "Points" means `points.total_points`.

**Legs:** a user's legs are their 4 direct children. A leg is the direct child **plus everyone below them**, at any depth.
**Inactive members count** like anyone else (as direct children, deeper in a leg, and they get a rank themselves).
For each leg, the direct child is checked first; if they don't meet the requirement, the leg is searched below them for the best rank or points.

| Level | Rank | Requirement |
|---|---|---|
| 0 | No Rank | No package purchase at all |
| 1 | Entry Level | Has a package, and personal points < 5,000 (or does not meet Distributor) |
| 2 | Distributor | Personal points ≥ 5,000, **exactly 4** direct children, and in each leg someone (the child or anyone below) has ≥ 200 points |
| 3 | Regional Director | Distributor, and each leg has someone with **Distributor or higher** |
| 4 | National Director | Each leg has **Regional Director or higher** |
| 5 | International Director | Each leg has **National Director or higher** |
| 6 | Global Ambassador | Each leg has **International Director or higher** |
| 7 | Royal Crown Diamond | Each leg has **Global Ambassador or higher** |
| 8 | Presidential Ambassador | Each leg has **Royal Crown Diamond or higher** |

Other details:
- Fewer or more than 4 direct children: the user can't go above Entry Level.
- Any package purchase counts, even `pending` or `rejected`.
- Users without a row in `points` get No Rank and no `user_ranks` row is saved.

**Where the rules live: one place only.** `users/config/rank_engine.php` → `rankEngineDecide()` (and `RANK_ENGINE_LEVELS`).
- It loads the whole tree once and computes everyone bottom-up in one pass (about 0.04 s for 3,000 users).
- It is used by **Super Admin › Rank Processing** (`super/api/process_ranks.php`), which saves to `user_ranks`.
- `MLMData::calculateUserRank()` in `users/config/mlm_data.php` also calls the engine (cached per request),
  so member pages (`ranking.php`, `getRankDetails()`) follow the same rules.
- Dashboards show the saved rank (`getUserRank()` reads `user_ranks`), so run Rank Processing after rule changes.
- `rankEngineProgress($db, $userId, $currentRank)` builds the **requirements checklist** for the next rank
  (package, personal points, 4 legs, per-leg check). `users/ranking.php` shows it. Thresholds are constants
  `RANK_ENGINE_MIN_POINTS` (5,000) and `RANK_ENGINE_LEG_POINTS` (200).

---

## Feature log

### Revoke an approved renewal (Dec 2026)
- `super/subscription_renewals.php`: approved rows have a **Revoke** button. It moves the payment back to `pending` (approved by mistake)
  or to `rejected` (reason required, shown to the member). Logic: `renewalRevoke()` in `users/config/renewal.php`.
- Revoking blocks members who are already logged in: it changes `access_stamp` in `renewal_settings`, and `$_SESSION['renewal_ok']`
  holds the stamp (`renewalAccessStamp()`) the member was let in with. The gate in `users/config/auth.php` re-checks when they differ.

### Contact form and admin messages (Dec 2026)
- **Problem:** the public form posted to the template author's demo server, `contact_table` did not exist, and `super/view-contact.php`
  had a syntax error. Messages never reached the admin.
- `includes/contact_messages.php` holds the table (`CONTACT_TABLE_SQL`, created automatically), the topics (`CONTACT_TOPICS`) and
  `contactSaveMessage()` (validation, max 5 messages per hour per IP). `contact.php` adds CSRF and a hidden anti-bot field.
- Admin: `super/contact.php` (new/read), `contact-replied.php`, `view-contact.php` (opening marks it read; "Mark as Replied").
- No email is sent when a message arrives; it only shows in the admin panel.

### Security: admin pages require an admin login (Dec 2026)
- The member portal and the admin panel share one PHP session and both set `logged_in`. Admin pages must therefore also check `adminid`,
  which only the admin login sets. `require_auth.php` does this (`hasAdminSession()` in `super/include/auth.php`).
- Every new file in `super/` must load `include/require_auth.php`; JSON endpoints check `logged_in` **and** `adminid` and return 401.
- Unused leftovers that had no login check now load it too (`update-code.php`, `blog_admin.php`, `setup_database.php`, `add_accounts.php`,
  the horizontal-scroll scripts, `include/complete_order.php`).

### Faster admin members lists (Dec 2026)
- **Problem:** `super/members.php` ran 4 extra queries and printed 2 hidden modals per member: 39 MB of HTML and about 6 s locally.
- **Fix:** DataTables server-side processing. `super/api/members_data.php` returns one page of rows (search, sort, package filter and
  `zero_points` are done in SQL) and the details pop-up (`?action=detail&id=`). It requires `adminid` in the session.
- `super/include/members_table.php` is the table, the pop-ups and the script, shared by `members.php` and `members-new.php`.
- The form's "User" role is saved as `member` (`users.role` has no `user` value, so it was stored blank). Most existing members have a blank role.
- For other long admin lists, follow the same pattern instead of printing every row.

### Reactivation fee by commission received (Dec 2026)
- From the "Former Members Account Reactivation" notice. A Platinum/Diamond member whose **paid Direct + Team Building commission**
  reaches a level pays that level's fee **instead of** the package price. Below the first level the package price applies.
  Starting levels: $2,000→$250, $4,000→$350, $6,000→$900, $8,000→$1,000, $10,000→$1,200, $15,000→$2,500, $20,000→$2,800, $25,000+→$3,200.
  A level applies until the next one starts ($3,999 pays the $2,000 fee).
- **What counts** (`renewalCommissionTotals`): `commissions` rows with status `paid`. Type `matching` = Team Building; **blank** type = Direct
  (`process_weekly_commissions.php` writes `referral`, which is not in the ENUM, so MySQL stores it blank).
  `c_wallet` (shown to members as "Monthly Commission, not withdrawable") and all bonuses are excluded.
- Table `renewal_commission_tiers` (min_commission, fee, late_fee) is filled once (`commission_tiers_seeded` setting).
  Setting `commission_fees_enabled` turns it off. `subscription_renewals.commission_total` stores the total the fee was based on.
- Admin (`super/subscription_renewals.php`): levels are edited under **Prices & deadline**; the **Charged by commission** tab lists every
  affected member. A pending payment lower than the member's current fee shows "Fee is now $X".
- Member (`users/renewal.php`): "Why do I pay $X?" card with their direct, team building and total commission, and the fee table.

### Profile uplines + subscription dates, unlimited genealogy (Dec 2026)
- **Profile:** shows Position ID (`users.position_id`) and Referral ID (`users.referral_id`, else `sponsor_id`) with username and name.
  Below "Member Since" it shows when the admin approved the renewal payment and the next expiry date (one year later).
  Dates come from `renewalSubscriptionDates()` in `config/renewal.php`. No approved payment: "No yearly subscription paid yet".
  The expiry date is **display only**: the login gate still works per **cycle**, not per member date.
- **Genealogy:** no depth limit (each level loads when opened), "Direct Children" is now "Direct Downline", and "View Details"
  opens a pop-up with rank, points, ID and downline counts. The rank shown is the saved one (`saved_rank` in
  `api/get_user_details.php`), the same as the member sees. Before, the link opened the viewer's own profile.

### Profile phone + ranking requirements (Dec 2026)
- **Phone not saving:** it did save, but `MLMData::getDashboardData()` didn't select `up.phone`, so the profile page showed it empty.
  The query now includes the phone. `setup_action.php` also validates the phone (max 20 chars, the column size), and the input has `maxlength="20"`.
- **Ranking page:** replaced its own outdated leg logic with `rankEngineProgress()`. It shows a checklist for the next rank:
  personal points (5,000, with a progress bar and how many are missing), exactly 4 legs, and the per-leg check
  (200 points for Distributor, previous rank or higher for the ranks above). It also has a "still needed" summary, and inactive legs are shown.

### Fix: blank admin page after login on live (Dec 2026)
- Cause: admin pages printed HTML (header.php, or `<!DOCTYPE` before `<?php`) before `header('Location')` and `session_start()`.
  Local WAMP hides this with `output_buffering = 4096`; live cPanel doesn't buffer, so the login redirect failed (blank page) and the session never started.
- Fix: `super/include/boot.php` (ob_start + session_start), loaded first by every admin page. All `session_start()` calls are now guarded.
- Tested with a PHP server run with `-d output_buffering=0`: login → dashboard, renewals and purchases all work.

### New leg rules for ranks (Dec 2026)
- Legs now include the direct child itself, any depth below them, and **inactive** members.
- A **higher rank counts** (previously the rank had to match exactly).
- Distributor's 200-point check: the direct child, or if not, anyone in that leg.
- `calculateUserRank()` now delegates to the engine, so there's one rule set.
- A dry run on live data (before saving) showed 9 users moving Distributor → Regional Director, and nobody moving down.

### Rank processing fix (Dec 2026)
- **Problem:** "Process ranks" stopped partway. It processed all ~3,000 users in one request, and each top-level user walked its whole
  downline once per rank level, with no index on `users.position_id` and debug `error_log` lines for every user (~4 MB per run).
  That took about 70 s, so the Apache limits (`Timeout 60`, `FcgidIOTimeout 120`) killed it.
  Users were also not processed truly bottom-up, so higher ranks could need several runs.
- **Fix:** a new in-memory bottom-up engine (`rank_engine.php`), wired into `super/api/process_ranks.php` (all, missing and specific modes).
  It also adds index `idx_position_id` on `users.position_id` (automatically, if missing) and removes the debug logging from `mlm_data.php`.
- Checked against the old `calculateUserRank()` for all 3,032 active users: 0 differences.

### Subscription renewal for Platinum & Diamond distributors (Dec 2026)

**Goal:** members who bought Platinum or Diamond must pay a membership renewal to a company bank
account, upload a screenshot, and be approved by the super admin before they can use the member area.

**Pricing** (editable by admin):

| Distributor | Until deadline | Rule |
|-------------|----------------|------|
| New Platinum | $19 | has never received company commissions or bonuses |
| Old Platinum | $38 | has received commissions/bonuses (reactivation) |
| New Diamond | $38 | as above |
| Old Diamond | $76 | as above |

- Deadline: **31 Dec 2026**. After it, the "late" prices apply if the admin has set them. If a late price is empty, the normal price stays.
- **Old vs new** (`renewalDistributorType`): "old" if the user has any `commissions` row with status approved/paid,
  OR a `c_wallet` row with amount > 0, OR a `wallet_transactions` row of type `commission`. Otherwise "new".
  ("Package purchase credit" bonus transactions do **not** count.)
- A member with both packages is treated as **Diamond**.
- Users with role `admin` are never blocked.

**Files**
- `users/config/renewal.php`: all logic (shared by member + admin side). Creates the tables automatically
  (`renewalEnsureTables`), reads settings, works out package, type, price and the latest request.
  The main entry point is `renewalRequirement($pdo, $userId, $role)`. It returns `null` when the user may use the portal.
- `users/config/auth.php`: the **gate** at the bottom. For a logged-in user without a current `$_SESSION['renewal_ok']`, it checks
  `renewalRequirement()`. If renewal is needed it redirects to `renewal.php` (API/AJAX calls get a 403 JSON response with `renewal_required: true`).
  Once the user is OK it caches `renewal_ok` (the access stamp) in the session. `login()` clears that flag so every login re-checks.
- `users/renewal.php`: member page (standalone, no sidebar). Shows the amount, a countdown to the deadline, the price table,
  bank account cards with copy buttons, and the screenshot upload (images only, max 5 MB, CSRF protected).
  It also shows the "under review" state and the reject reason. The amount is always worked out on the server.
- `super/subscription_renewals.php`: admin page. Shows stats, status tabs, and a table with screenshot preview.
  Approve/reject is done in a modal (a reject reason is required and shown to the member). There is also a **Prices & deadline** panel
  (enable switch, cycle, deadline, 4 normal and 4 late prices). It uses its own PDO connection.
- `super/sidebar.php`: "Subscription Renewals" link.
- Uploads: `super/uploads/renewals/`.

**Tables**
- `subscription_renewals`: id, user_id, package_id, package_name, distributor_type (new/old), amount, cycle,
  account_id, transaction_ref, payment_screenshot, status (pending/approved/rejected), admin_notes,
  reviewed_by, reviewed_at, created_at, updated_at.
- `renewal_settings`: key/value pairs. Keys: `enabled`, `cycle` (default `2026`), `deadline`, `platinum_new`, `platinum_old`,
  `diamond_new`, `diamond_old`, and `*_late` variants.

**Notes / how-to**
- An approval counts only for the current **cycle**. Changing the cycle (e.g. to `2027`) makes every Platinum/Diamond member renew again.
- Turning off "Require renewal to log in" lifts the block for everyone without deleting data.
- The late prices were left for the owner to set in the admin panel.
