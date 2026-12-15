# Database Table Structure

## packages
- `id` INT, primary key, auto-increment
- `name` VARCHAR(100), unique package name
- `price` DECIMAL(10,2), package cost
- `points` INT, points awarded on activation
- `commission_rate` DECIMAL(5,2), percentage used to pay the referrer based on their package
- `status` ENUM('active','inactive'), package availability
- `created_at` TIMESTAMP, creation datetime
- `updated_at` TIMESTAMP, last update datetime

## package_purchases
- `id` INT, primary key, auto-increment
- `user_id` INT, purchaser (foreign key `users.id`)
- `package_id` INT, purchased package (foreign key `packages.id`)
- `package_name` VARCHAR(100), snapshot of package title
- `price` DECIMAL(10,2), snapshot of package price
- `points` INT, snapshot of package points
- `payment_screenshot` VARCHAR(255), optional proof of payment
- `status` ENUM('pending','approved','rejected','completed'), purchase workflow state
- `activation_key` VARCHAR(50), key assigned upon approval
- `admin_notes` TEXT, staff notes
- `verified_at` TIMESTAMP, when user activated the key
- `created_at`/`updated_at` TIMESTAMP, audit columns

## wallets
- `id` INT, primary key, auto-increment
- `user_id` INT, owner (foreign key `users.id`)
- `balance` DECIMAL(10,2), current balance
- `total_earned` DECIMAL(10,2), lifetime earnings
- `total_withdrawn` DECIMAL(10,2), lifetime payouts
- `created_at`/`updated_at` TIMESTAMP, audit columns

## wallet_transactions
- `id` INT, primary key, auto-increment
- `wallet_id` INT, related wallet (foreign key `wallets.id`)
- `transaction_type` ENUM('commission','bonus','reward','payout','transfer'), classification
- `amount` DECIMAL(10,2), transaction amount
- `description` TEXT, context for the movement
- `status` ENUM('pending','completed','failed'), processing status
- `created_at` TIMESTAMP, timestamp of the transaction

## commissions
- `id` INT, primary key, auto-increment
- `user_id` INT, earner (foreign key `users.id`)
- `order_id` INT, optional related order (nullable)
- `amount` DECIMAL(10,2), commission amount
- `commission_type` ENUM('direct','indirect','bonus'), commission category
- `status` ENUM('pending','paid','cancelled'), settlement status
- `created_at` TIMESTAMP, record timestamp

## tbl_account
- `id` INT, primary key, auto-increment
- `acc_name` VARCHAR(150), account holder name
- `acc_no` VARCHAR(150), account number or wallet ID
- `acc_bank` VARCHAR(150), bank or payment channel name
- `acc_type` VARCHAR(50), descriptor such as `company`, `personal`, or `crypto`
- `status` ENUM('active','inactive'), controls visibility to users
- `instructions` TEXT, optional payment notes to display in the portal
- `created_at` TIMESTAMP, creation datetime
