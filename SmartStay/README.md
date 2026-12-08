# SmartStay – Hotel Management System

Local hotel operations MVP with public room search, guest reservations, customer accounts, admin room/staff/reservation management, front-desk check-in/check-out, payment records, room-service menu and orders, and optional Razorpay checkout.

The bundled Unsplash room photos are illustrative examples, not photos of this property. Sources: [single](https://images.unsplash.com/photo-1611892440504-42a792e24d32), [double](https://images.unsplash.com/photo-1590490360182-c33d57733427), [deluxe](https://images.unsplash.com/photo-1566665797739-1674de7a421a), [family](https://images.unsplash.com/photo-1618773928121-c32242e63f39), [suite](https://images.unsplash.com/photo-1618221195710-dd6b41faaea6). Replace them with hotel-owned photos before production.

## Run locally
1. Start MySQL/MariaDB and PHP 8.2+ with `pdo_mysql` and `mbstring` enabled.
2. Copy `.env.example` to `.env` and set your database credentials.
3. Import `database/database.sql` into MySQL/MariaDB.
4. From this folder, run `php -S 127.0.0.1:8080` and open http://127.0.0.1:8080/.
5. Open `/install.php` once to create the first admin. Enable the demo checkbox for local staff and guest accounts. Do not expose the installer on a public server.

Demo logins (only if you ticked the box): `staff@smartstay.test` / `Staff@123`, `guest@smartstay.test` / `Guest@123`. Admin uses the email and password you chose.

## Staff access
Staff can use the **Staff access** link in the site navigation to sign in and open the front-desk dashboard. An admin creates staff accounts from **Management → Staff**, then gives each staff member their email and temporary password. Only active accounts with the staff role can use the staff sign-in portal; disable accounts there to revoke access.

## Help
The public **Help** page links to guest and staff sign-in, account registration and room service instructions. Staff sign-in requires an active staff account created by an administrator.

## Room service
The **Food menu** link shows a sample hotel menu with Indian, Continental and Asian dishes. Checked-in guests can submit an order to their room. Staff update its preparation/delivery status and record cash, UPI, card or bank-transfer payment separately; food charges are not included in the room bill. For an existing database, import `database/food_orders.sql` once. Fresh installations include these tables in `database/database.sql`.

## Razorpay test payments
Create test API keys in the Razorpay dashboard and set `RAZORPAY_KEY_ID` and `RAZORPAY_KEY_SECRET` in `.env`. The secret is used only server-side; never publish it or commit `.env`. Without keys, guests can still request reservations and the front desk can record cash, UPI, card, or bank-transfer payments. Do not use live keys until the site is deployed securely over HTTPS.

## Production deployment
Use HTTPS, set `APP_ENV=production` and `APP_DEBUG=false`, configure production database credentials and live Razorpay keys in a server-side `.env`, import the schema, and remove or block `install.php` after setup. Never publish `.env` or use live payment keys on an insecure site.
