> **OUTDATED:** the CT/MT/TT rank system below is no longer used. Current ranks (Entry Level → Presidential Ambassador) are documented in `/CLAUDE.md` under "Rank system".

# MLM Rank System Migration Guide

## Overview
This migration switches from dynamic rank calculation to database-based ranking using the `mlm_ranks` and `user_ranks` tables.

## Steps to Migrate

### Step 1: Add Ranks to mlm_ranks Table
Run the migration script to add CT/MT/TT/NTB/IBB/GEB ranks:

```bash
php users/config/add_mlm_ranks.php
```

This will add the following ranks:
- **No Rank** (Level 0, 0 points)
- **CT** (Level 1, 100 points required)
- **MT** (Level 2, 5,000 points required)
- **TT** (Level 3, 10,000 points required)
- **NTB** (Level 4, 50,000 points required)
- **IBB** (Level 5, 100,000 points required)
- **GEB** (Level 6, 500,000 points required)

### Step 2: Sync All User Ranks
After adding the ranks, sync all existing users:

```bash
php users/config/sync_user_ranks.php
```

This will:
- Calculate each user's rank based on their points and downline structure
- Update the `user_ranks` table with the calculated rank
- Create `user_ranks` records for users who don't have one

### Step 3: How It Works Now

#### Automatic Rank Updates
The `calculateUserRank()` function now automatically:
1. Calculates the rank based on points and downline structure
2. Updates the `user_ranks` table with the calculated rank
3. Returns the rank data

#### Fetching Ranks
The ranking page (`users/ranking.php`) now:
1. Calculates rank (which updates the database)
2. Also fetches from `user_ranks` table for consistency
3. Uses database values when they match calculated values

#### Rank Display
All pages that display ranks will now fetch from:
- `user_ranks` table (joined with `mlm_ranks` for rank details)
- This ensures consistency across the entire system

## Rank Requirements

### CT (Community Team) - Level 1
- Personal Points >= 100

### MT (Master Team) - Level 2
- Points from direct legs (children with >= 200 points) >= 5,000

### TT (Top Team) - Level 3
- Points from direct legs (children with >= 200 points) >= 10,000
- At least 2 direct children must be MT rank

### NTB (National Team Builder) - Level 4
- All 4 direct children must be TT rank
- Their total points >= 50,000

### IBB (International Business Builder) - Level 5
- Four direct children must be NTB rank

### GEB (Global Executive Builder) - Level 6
- Four direct children must be IBB rank

## Notes

- The old "Bronze/Silver/Gold" ranking system remains in the database but is not used for the new CT/MT/TT system
- Ranks are automatically updated whenever `calculateUserRank()` is called
- The `sync_user_ranks.php` script can be run periodically to ensure all users have correct ranks











