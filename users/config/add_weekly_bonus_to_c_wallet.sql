-- SQL Script to Manually Add Weekly Referral + Matching Bonuses to C Wallet
-- Run this script on your live server database
-- 
-- IMPORTANT: This script adds weekly bonuses for ALL active users
-- Make sure to backup your database before running this script
--
-- Usage:
-- 1. Connect to your database
-- 2. Run this script
-- 3. Or run individual INSERT statements for specific users

-- ============================================
-- OPTION 1: Add for ALL active users (automated)
-- ============================================
-- This will calculate and add weekly bonuses for all users who have pending weekly bonuses
-- Note: You'll need to calculate the weekly bonuses first using PHP functions
-- This SQL alone cannot calculate the bonuses - it only inserts them

-- ============================================
-- OPTION 2: Add for SPECIFIC USER (manual)
-- ============================================
-- Replace USER_ID, REFERRAL_AMOUNT, MATCHING_AMOUNT, and WEEK_START_DATE with actual values

-- Example for User ID 1:
-- INSERT INTO c_wallet (user_id, amount, match_count, description, created_at)
-- VALUES (
--     1,  -- USER_ID: Replace with actual user ID
--     150.00,  -- REFERRAL_AMOUNT + MATCHING_AMOUNT: Replace with sum of weekly bonuses
--     0,  -- match_count: 0 for weekly bonuses (not matching bonuses)
--     'Weekly Bonus - Referral: $100.00 + Matching: $50.00 (Week 2024-01-07)',  -- Description
--     NOW()  -- created_at: Current timestamp
-- );

-- ============================================
-- OPTION 3: Bulk insert for multiple users
-- ============================================
-- Use this format to add weekly bonuses for multiple users at once:

-- INSERT INTO c_wallet (user_id, amount, match_count, description, created_at) VALUES
-- (1, 150.00, 0, 'Weekly Bonus - Referral: $100.00 + Matching: $50.00 (Week 2024-01-07)', NOW()),
-- (2, 200.00, 0, 'Weekly Bonus - Referral: $120.00 + Matching: $80.00 (Week 2024-01-07)', NOW()),
-- (3, 75.00, 0, 'Weekly Bonus - Referral: $50.00 + Matching: $25.00 (Week 2024-01-07)', NOW());
-- -- Add more users as needed

-- ============================================
-- CHECK EXISTING C WALLET ENTRIES
-- ============================================
-- Run this to see all C wallet entries for a specific user:
-- SELECT * FROM c_wallet WHERE user_id = 1 ORDER BY created_at DESC;

-- Run this to see total C wallet balance for a user:
-- SELECT user_id, SUM(amount) as total_balance FROM c_wallet WHERE user_id = 1 GROUP BY user_id;

-- ============================================
-- DELETE DUPLICATE ENTRIES (if needed)
-- ============================================
-- If you accidentally added duplicate weekly bonuses, use this to remove them:
-- DELETE FROM c_wallet 
-- WHERE id IN (
--     SELECT id FROM (
--         SELECT id, ROW_NUMBER() OVER (
--             PARTITION BY user_id, DATE(created_at), description 
--             ORDER BY created_at DESC
--         ) as rn
--         FROM c_wallet
--         WHERE description LIKE 'Weekly Bonus%'
--     ) t WHERE rn > 1
-- );
