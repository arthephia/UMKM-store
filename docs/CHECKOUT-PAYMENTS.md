# Checkout and Midtrans

## Configuration

Set these variables in `.env` using the keys from the Midtrans dashboard:

```dotenv
MIDTRANS_SERVER_KEY=your-server-key
MIDTRANS_CLIENT_KEY=your-client-key
MIDTRANS_IS_PRODUCTION=false
```

Use sandbox keys with `MIDTRANS_IS_PRODUCTION=false` for local testing. Configure the Midtrans payment notification URL to:

```text
https://your-store.example/midtrans/notifications
```

The notification route is intentionally excluded from CSRF validation. It accepts signed Midtrans server notifications only.

## Shipping rates

Active entries in `shipping_rates` are used for estimates and checkout. Exact province rates take priority; `provinsi = "*"` rates are used only when there is no active exact match. Chargeable weight rounds up to whole kilograms, and the shipping amount is the greater of the per-kilogram charge and `tarif_minimum`, rounded up to whole rupiah.

The bag estimate shows the least expensive available service for the selected province. Checkout presents the available services and revalidates the selected rate, address, current product price, and stock before reserving inventory.

## Payment lifecycle

Checkout requires an authenticated, verified account. It creates a pending order, snapshots item prices, decrements stock and writes stock movement records in one database transaction, then requests a Snap token. The confirmation page links to the saved Snap redirect URL.

The webhook validates Midtrans `signature_key` and `gross_amount`. `settlement` and accepted `capture` notifications mark an order paid. `deny`, `cancel`, and `expire` notifications mark it failed/cancelled and restore reserved stock once, guarded by `stock_restored_at`. Duplicate notifications do not repeat stock movements.

Unpaid pending orders expire after 24 hours by default. Change `ORDER_PENDING_EXPIRATION_MINUTES` to adjust the window. The `orders:expire-pending` command is scheduled every minute; production must run Laravel's scheduler (for example, `php artisan schedule:work` or the standard cron entry).

Order confirmation, payment updates, and shipment tracking emails are queued on the configured queue connection. Keep a queue worker running with `php artisan queue:work`; configure `MAIL_MAILER` and its transport in `.env` to deliver email.
