<p align="center">
  <picture>
    <source media="(prefers-reduced-motion: reduce) and (prefers-color-scheme: dark)" srcset=".github/assets/loop-dark-still.webp">
    <source media="(prefers-reduced-motion: reduce)" srcset=".github/assets/loop-light-still.webp">
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/loop-dark.webp">
    <img src=".github/assets/loop-light.webp" alt="Looping 3D animation: a card taps a payment terminal and a receipt comes out" width="480">
  </picture>
</p>

<h1 align="center">myPOS for f-commerce</h1>

<p align="center">Card and IRIS payments with <a href="https://www.mypos.com">myPOS Checkout</a>, with refunds from the order page.</p>

<p align="center">
  <a href="https://github.com/fossasoft/f-commerce-mypos/releases/latest"><img src="https://img.shields.io/github/v/release/fossasoft/f-commerce-mypos?style=flat-square&label=release&color=171717&labelColor=52525b" alt="Latest release"></a>
  <a href="https://f-commerce.io"><img src="https://img.shields.io/badge/f--commerce-2.8.0%20or%20newer-171717?style=flat-square&labelColor=52525b" alt="f-commerce: 2.8.0 or newer"></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/badge/licence-GPL--3.0-171717?style=flat-square&labelColor=52525b" alt="licence: GPL-3.0"></a>
</p>

<p align="center">
  <a href="https://f-commerce.io">f-commerce.io</a> ·
  <a href="https://docs.f-commerce.io/extensions">Documentation</a> ·
  <a href="https://github.com/fossasoft/f-commerce-mypos/releases/latest">Download</a> ·
  <a href="https://github.com/fossasoft/f-commerce-mypos/issues">Report a problem</a> ·
  <a href="https://fossasoft.com">Fossasoft</a>
</p>

```sh
php fc package github https://github.com/fossasoft/f-commerce-mypos
php fc extension install payment mypos
```

## What it does

| | |
|---|---|
| **Cards, IRIS or everything** | What your myPOS account has |
| **Signed messages only** | An order is marked as paid by a signed message from myPOS, never by the customer's browser |
| **Refunds** | Full or partial, from the order page |
| **Test mode** | Works without an account |
| **Languages** | English and Greek |

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/settings-dark.webp">
    <img src=".github/assets/settings-light.webp" alt="The settings page of myPOS in the f-commerce admin" width="760">
  </picture>
</p>

## How it works

1. The customer chooses card or IRIS at the checkout.
2. They pay on the secure page of myPOS. Card numbers never reach your shop.
3. myPOS sends a signed message to the shop, and the order is marked as paid.
4. If something goes back, refund all or a part of it from the order.

## What you need

- f-commerce 2.8.0 or newer
- A shop on https that the internet can reach
- A myPOS account for live payments. Test mode needs none.

## Install

**In the admin**

1. Open **Extensions > Installer > Add from GitHub** and paste:

   ```text
   https://github.com/fossasoft/f-commerce-mypos
   ```

2. Open **Extensions > Extensions > Payments**, press **Install** beside myPOS and then **Edit**.

**Over SSH**, in the shop's folder, run the commands at the top of this page.

**From a file:** download `mypos.fcmod.zip` from the [latest release](https://github.com/fossasoft/f-commerce-mypos/releases/latest) and upload it in **Extensions > Installer**. Keep the file name: it is the extension's code.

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

## Update

**Extensions > Installer > Check** looks for a new release here, then press **Update**. Your settings stay. To update by itself, turn on **Automatic updates** for the package and schedule this from the shop's folder:

```sh
php fc package auto-update
```

## Remove

Uninstall it in Extensions > Payments, then in Extensions > Installer. The table with the payments (`mypos_payment`, after your table prefix) stays.

## For developers

`./build.sh` writes `dist/mypos.fcmod.zip` and its checksum. Raise the version in `package/install.json` for each release.

How extensions are made: [docs.f-commerce.io/extensions](https://docs.f-commerce.io/extensions).

## More for your shop

| | |
|---|---|
| Payments | [Piraeus Bank](https://github.com/fossasoft/f-commerce-piraeus-bank) |
| Couriers | [ACS Courier](https://github.com/fossasoft/f-commerce-acs-courier) · [ELTA Courier](https://github.com/fossasoft/f-commerce-elta-courier) |
| Marketplaces and feeds | [Skroutz](https://github.com/fossasoft/f-commerce-skroutz) · [BestPrice](https://github.com/fossasoft/f-commerce-bestprice) · [Product Feeds](https://github.com/fossasoft/f-commerce-product-feeds) |
| Analytics and ads | [Google Analytics and Ads](https://github.com/fossasoft/f-commerce-google) · [Meta Pixel](https://github.com/fossasoft/f-commerce-meta) · [TikTok Pixel](https://github.com/fossasoft/f-commerce-tiktok) |
| Search | [Smart Search](https://github.com/fossasoft/f-commerce-smart-search) |
| Alerts | [Telegram Alerts](https://github.com/fossasoft/f-commerce-telegram) |
| Languages | [Greek language pack](https://github.com/fossasoft/f-commerce-greek) |

The extensions that come with the shop are in the [catalog](https://f-commerce.io/marketplace).

## Licence

[GNU GPL version 3](LICENSE.md). This extension is made by Fossasoft. myPOS did not make it and does not support it.

---

<p align="center">
  Made by <a href="https://fossasoft.com">Fossasoft</a> for <a href="https://f-commerce.io">f-commerce</a>, the free, open source shop you host yourself.<br>
  <a href="https://github.com/fossasoft/f-commerce">Source code</a> · <a href="https://docs.f-commerce.io">Documentation</a> · <a href="https://demo.f-commerce.io">Live demo</a> · <a href="https://discord.gg/4hR8AMYH6">Discord</a>
</p>
