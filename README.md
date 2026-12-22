# myPOS for f-commerce

Card and IRIS payments with [myPOS Checkout](https://www.mypos.com). The customer pays on the secure page of myPOS and comes back to the shop.

- Cards, IRIS or everything your myPOS account has
- The order is marked as paid by a signed message from myPOS, never by the customer's browser
- Full and partial refunds from the order page
- Test mode that works without an account
- English and Greek

Needs f-commerce 2.8.0 or newer, and a shop on https.

## Install

In the admin, open **Extensions > Installer > Add from GitHub** and paste `https://github.com/fossasoft/f-commerce-mypos`. Then open **Extensions > Extensions > Payments**, press **Install** beside myPOS and then **Edit**.

Or over SSH, in the shop's folder:

```sh
php fc package github https://github.com/fossasoft/f-commerce-mypos
php fc extension install payment mypos
```

## Set up

1. Turn **Status** on with **Mode** on Test, and make an order. Test mode uses the public test store of myPOS. No money moves.
2. In your myPOS account, open Online > your store > Integration, make a key pair and copy its **configuration pack**.
3. Paste it in the settings, choose **Live** and save. The pack holds a private key: it is never shown again.
4. Pay a small order with your own card and refund it from the order page.

| Setting | |
|---|---|
| Payment methods | IRIS must also be turned on in your myPOS account. The test store does not show IRIS. |
| Name in the checkout | Empty shows a name such as "Card or IRIS" |
| Currencies | The currencies of your myPOS account. With another currency the method does not show. |
| Orders | The order status after a payment, when myPOS cancels one, and after a full refund |

Other user groups need access to `extension/mypos/payment/mypos` in System > Users > User Groups: "access" to see payments, "modify" to refund.

## Good to know

- myPOS sends its message to the shop from the internet. On a shop that runs only on your computer, or behind a password, payments are cancelled.
- If the cart changes in another tab while the customer pays, the payment is refused and the customer is not charged.
- Orders that went to myPOS and were not paid have no status. Find them in Sales > Orders with the filter for missing orders. The **myPOS** tab of an order can ask myPOS what happened.
- When myPOS gives no clear answer to a refund, the shop keeps the amount as refunded. Look in your myPOS account first.

## Remove

Uninstall it in Extensions > Payments, then in Extensions > Installer. The table with the payments (`mypos_payment`, after your table prefix) stays.

## Build

`./build.sh` writes `dist/mypos.fcmod.zip` and its checksum. Raise the version in `package/install.json` for each release.

This extension is made by Fossasoft. myPOS did not make it and does not support it.
