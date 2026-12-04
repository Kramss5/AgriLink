# AgriLink feature test checklists

Apply `update_features.sql` to the existing `agrilink_db` database first. Keep Apache, MySQL, and the PHP development server running while checking the site. Use test accounts and listings where possible.

## 1. Administrator

- Sign in at `/agrilink_new/auth/login.php` as `admin@agrilink.test` with password `password`.
- Confirm the admin dashboard shows counts and the admin sidebar appears.
- Suspend a test farmer or buyer, confirm the action, and verify the account cannot log in or continue using protected pages.
- Reactivate the account and verify it can sign in again.
- Remove a test listing with a reason. Verify it is hidden from buyers and its farmer receives a notice.
- Add a remark to a test order, flag it, reload, and verify both changes remain.

## 2. Notifications

- Place an order as a buyer and verify the farmer has an unread notice.
- Accept, decline, and complete test orders as the farmer; verify the buyer receives a notice for each action.
- Mark a notice as read and verify the unread count decreases.
- Remove a listing as admin and verify the farmer receives the removal reason.

## 3. Shopping cart

- Add produce from the marketplace and product detail page.
- Change a cart quantity, remove an item, and verify the cart total changes.
- Add items from two different farmers and continue to checkout.
- Verify a successful checkout creates one order for each farmer, deducts stock, and clears the cart.
- Try a quantity above available stock; checkout should stop without creating any orders.

## 4. Order scheduling

- At checkout, enter today or a later date and a time; submit an order.
- Try a date in the past and verify it is rejected.
- Choose direct delivery with a blank address and verify it is rejected; check that the buyer profile address is prefilled.
- Check the preferred date, time, and receiving address on both buyer order history and farmer orders.
- Use the existing “Order now” flow and verify it still places a scheduled order.

## 5. Seller fulfillment settings

- As a farmer, save pickup only; confirm checkout offers pickup and shows the saved pickup address.
- Enable delivery with a delivery area; confirm checkout offers delivery and shows the area.
- Disable an option and verify buyers can no longer select it.

## 6. Profiles and farm page

- Update farmer and buyer profile details and verify the dashboard/header name updates.
- Try changing a password with the wrong current password; it should fail. Change it with the correct current password and verify the new password works.
- Open a farm link from a product card and verify farm name, location, and active listings appear.

## 7. Marketplace, sales, and product photos

- Filter the marketplace by minimum price, maximum price, and farm location.
- Complete an order as farmer and mark it completed; verify Sales totals and per-produce amounts.
- Add a product with a JPG, PNG, or WebP photo up to 2 MB and a harvest date. Verify both appear on farmer and buyer product cards/details.
- Edit an older listing to add its actual harvest date and photo.
