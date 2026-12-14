# Alma Tech Shop

Flutter storefront for Android with an iOS project ready for future testing. Products, offers, promotions, currency and the WhatsApp number come from the website. The shop API stores orders, delivery updates and conversations.

## Deploy the shop API

1. Apply `../sql/shop_app.sql` to the Alma Tech website database. It creates separate tables without modifying the existing catalog. Keep `shop_app/` and `sql/` out of the public document root or deny access at the server.
2. Deploy the updated `shop/` and `includes/shop_promos.php`. The API uses PHP 8.1+, PDO MySQL and HTTPS. Forward the `Authorization` header to PHP.
3. Customers self-register. Have the database administrator provision named seller, admin and courier accounts in `shop_accounts`, using PHP `password_hash()` for initial passwords. These accounts are separate from website admin accounts; public registration cannot choose staff roles.
4. Verify account isolation, assignment, delivery transitions and chat on staging before use. Orders are single-product requests: staff confirm availability, and payment is arranged with the shop. Mobile money, stock reservation, GPS tracking and push notifications are future integrations. The app refreshes active order lists and conversations while open.

## Build and test

From `shop_app/`, run `flutter pub get`, `flutter analyze`, and `flutter test`. Supply `--dart-define=SHOP_API=https://your-staging-host/shop/app_api.php` to point the app at staging.

Run `flutter build apk --release` with `SHOP_ANDROID_KEYSTORE`, `SHOP_ANDROID_STORE_PASSWORD`, `SHOP_ANDROID_KEY_ALIAS`, and `SHOP_ANDROID_KEY_PASSWORD` set privately for a production-signed build. `SHOP_PREVIEW_SIGNING=1` enables debug signing for an internal preview. A preview using a different signer must be uninstalled before installing the distribution APK. The artifact lands at `build/app/outputs/flutter-apk/app-release.apk`. An iOS release requires macOS, Xcode, Apple signing and device testing.

## Getting Started

This project is a starting point for a Flutter application.

A few resources to get you started if this is your first Flutter project:

- [Learn Flutter](https://docs.flutter.dev/get-started/learn-flutter)
- [Write your first Flutter app](https://docs.flutter.dev/get-started/codelab)
- [Flutter learning resources](https://docs.flutter.dev/reference/learning-resources)

For help getting started with Flutter development, view the
[online documentation](https://docs.flutter.dev/), which offers tutorials,
samples, guidance on mobile development, and a full API reference.
