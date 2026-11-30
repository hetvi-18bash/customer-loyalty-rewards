# Architecture

PHP renders both portals and handles form validation. The customer portal uses PHP sessions and password hashes. Each factory request checks the authenticated account's role on the server. phpMyAdmin handles database setup and administration. MariaDB or MySQL with InnoDB provides transaction isolation, row locks, and unique constraints for claims and stock changes.

~~~mermaid
flowchart LR
    Owner[Factory owner] --> Admin[PHP factory dashboard]
    Admin -->|Issue unique code| Box[Code inside sealed box]
    Box --> Buyer[Customer]
    Buyer --> Portal[PHP customer portal]
    Portal -->|Claim points or reserve reward| DB[(MySQL or MariaDB)]
    Admin -->|Manage rewards and fulfill requests| DB
~~~

## Data model

| Table | Responsibility |
| --- | --- |
| `accounts` | Customer email sign-in, unique owner usernames, password hashes, roles, and the current claim-attempt window |
| `products` | Factory product names and points per box |
| `code_batches` | Product, quantity, and issuance date |
| `box_codes` | Unique hash, short display suffix, points at issue, and claim or void status |
| `rewards` | Reward names, current point prices, stock, and visibility |
| `redemptions` | Customer, reserved reward, point price paid, and fulfillment state |
| `point_ledger` | One positive entry per claimed code and one negative entry per redemption |

During a claim, the transaction locks the customer account first and records an attempt. It then locks the matching unused code. Claiming the code and creating the positive ledger entry commit together. A rejected claim still consumes one attempt. The code hash and the unique ledger reference prevent duplicate credit.

During redemption, the transaction locks the customer and the reward. It checks the displayed price, wallet balance and stock before reserving one unit, creating the pending request, and recording the debit. The owner can then fulfill the pending request. All redemption writes commit together.
