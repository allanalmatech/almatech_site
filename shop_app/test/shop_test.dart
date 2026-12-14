import 'package:almatech_shop/main.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

class FixtureApi extends ShopApi {
  @override
  Future<Json> call(
    String route, {
    Json? data,
    Map<String, String> params = const {},
  }) async {
    if (route != 'catalog') throw StateError('Unexpected API call: $route');
    return {
      'slides': [
        {'title': 'Website promotion'},
      ],
      'products': [
        {'id': 1, 'name': 'Travel charger', 'price': 10000},
      ],
      'currency': 'UGX',
    };
  }
}

void main() {
  testWidgets('website promotion and catalog are visible to guests', (
    tester,
  ) async {
    await tester.pumpWidget(MaterialApp(home: ShopHome(api: FixtureApi())));
    await tester.pumpAndSettle();
    expect(find.text('Website promotion'), findsOneWidget);
    expect(find.text('Latest products'), findsOneWidget);
    expect(find.text('Travel charger'), findsOneWidget);
    await tester.tap(find.text('Orders'));
    await tester.pumpAndSettle();
    expect(
      find.text('Sign in to access your orders and messages.'),
      findsOneWidget,
    );
  });
}
