import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

void main() => runApp(const ShopApp());

typedef Json = Map<String, dynamic>;
List<Json> rows(dynamic value) => (value as List? ?? []).cast<Json>();
String label(dynamic value) => '$value'.replaceAll('_', ' ');

class ShopApi {
  static const endpoint = String.fromEnvironment(
    'SHOP_API',
    defaultValue: 'https://almatechconsults.com/shop/app_api.php',
  );
  final HttpClient _client = HttpClient()
    ..connectionTimeout = const Duration(seconds: 12);
  String? token;

  Future<Json> call(
    String route, {
    Json? data,
    Map<String, String> params = const {},
  }) async {
    final uri = Uri.parse(endpoint)
        .replace(queryParameters: {'r': route, ...params});
    if (uri.scheme != 'https') {
      throw const FormatException('The shop requires HTTPS.');
    }
    final request = await _client
        .openUrl(data == null ? 'GET' : 'POST', uri)
        .timeout(const Duration(seconds: 15));
    request.followRedirects = false;
    request.headers.set('Accept', 'application/json');
    if (token != null) request.headers.set('Authorization', 'Bearer $token');
    if (data != null) {
      request.headers.contentType = ContentType.json;
      request.write(jsonEncode(data));
    }
    final response = await request.close().timeout(const Duration(seconds: 15));
    final raw = await utf8.decoder
        .bind(response)
        .join()
        .timeout(const Duration(seconds: 15));
    final Json body;
    try {
      body = jsonDecode(raw) as Json;
    } catch (_) {
      throw const FormatException(
        'The shop service is unavailable. Try again later.',
      );
    }
    if (response.statusCode >= 300) {
      throw FormatException(body['error']?.toString() ?? 'Request failed.');
    }
    return body;
  }
}

class ShopApp extends StatelessWidget {
  const ShopApp({super.key});
  @override
  Widget build(BuildContext context) => MaterialApp(
    title: 'Alma Tech Shop',
    debugShowCheckedModeBanner: false,
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xffc24c13)),
      useMaterial3: true,
    ),
    home: const ShopHome(),
  );
}

class ShopHome extends StatefulWidget {
  const ShopHome({super.key, this.api});
  final ShopApi? api;
  @override
  State<ShopHome> createState() => _ShopHomeState();
}

class _ShopHomeState extends State<ShopHome> {
  late final api = widget.api ?? ShopApi();
  Timer? updates;
  Json? user;
  Json catalog = {};
  List<Json> orders = [], threads = [], couriers = [];
  int tab = 0, page = 1, slide = 0;
  bool working = false;
  String? error;
  String filter = '';
  String get role => user?['role']?.toString() ?? 'guest';
  bool get staff => role == 'admin' || role == 'seller';
  bool get courier => role == 'courier';
  String get currency => '${catalog['currency'] ?? 'UGX'}';

  @override
  void initState() {
    super.initState();
    refresh();
    updates = Timer.periodic(const Duration(seconds: 20), (_) {
      if (user != null &&
          (courier ? tab == 0 : tab == 1 || tab == 2) &&
          ModalRoute.of(context)?.isCurrent == true) {
        refresh();
      }
    });
  }

  @override
  void dispose() {
    updates?.cancel();
    super.dispose();
  }

  Future<void> run(Future<void> Function() action) async {
    if (working) return;
    setState(() {
      working = true;
      error = null;
    });
    try {
      await action();
    } catch (e) {
      if (mounted) {
        setState(
          () => error = e is FormatException
              ? e.message
              : 'Could not connect. Please try again.',
        );
      }
    } finally {
      if (mounted) setState(() => working = false);
    }
  }

  Future<void> refresh() => run(() async {
    if (tab == 0 && !courier) {
      catalog = await api.call('catalog');
      page = 1;
      slide = 0;
    } else if (user != null && (courier ? tab == 0 : tab == 1)) {
      orders = rows((await api.call('orders'))['orders']);
      if (staff) couriers = rows((await api.call('couriers'))['couriers']);
    } else if (user != null && tab == 2 && !courier) {
      threads = rows((await api.call('threads'))['threads']);
    }
  });
  void changeTab(int value) {
    setState(() {
      tab = value;
      error = null;
    });
    refresh();
  }

  Future<void> loadMore() => run(() async {
    final next = await api.call('catalog', params: {'page': '${page + 1}'});
    catalog['products'] = [
      ...rows(catalog['products']),
      ...rows(next['products']),
    ];
    catalog['has_more'] = next['has_more'];
    page++;
  });
  Future<void> openLink(String value) async {
    final uri = Uri.tryParse(value);
    if (uri == null || uri.scheme != 'https') return;
    try {
      if (await launchUrl(uri, mode: LaunchMode.externalApplication)) return;
    } catch (_) {
      /* Show the same message when no app can handle the link. */
    }
    if (mounted) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Could not open the link.')));
    }
  }

  Future<Json?> ask(String title, List<(String, String, bool)> fields) async {
    final form = GlobalKey<FormState>();
    final result = <String, String>{};
    return showDialog<Json>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(title),
        content: SingleChildScrollView(
          child: Form(
            key: form,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                for (final (key, title, secret) in fields)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: TextFormField(
                      obscureText: secret,
                      decoration: InputDecoration(
                        labelText: title,
                        border: const OutlineInputBorder(),
                      ),
                      validator: (v) =>
                          (v ?? '').trim().isEmpty ? 'Required' : null,
                      onSaved: (v) => result[key] = secret ? v! : v!.trim(),
                      keyboardType: key == 'email'
                          ? TextInputType.emailAddress
                          : key == 'phone'
                          ? TextInputType.phone
                          : key == 'quantity'
                          ? TextInputType.number
                          : null,
                    ),
                  ),
              ],
            ),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialog),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () {
              if (form.currentState!.validate()) {
                form.currentState!.save();
                Navigator.pop(dialog, result);
              }
            },
            child: const Text('Continue'),
          ),
        ],
      ),
    );
  }

  Future<void> signIn(bool register) async {
    final data = await ask(register ? 'Create customer account' : 'Sign in', [
      if (register) ('name', 'Full name', false),
      ('email', 'Email', false),
      ('password', register ? 'Password (12+ characters)' : 'Password', true),
    ]);
    if (data == null || !mounted) return;
    await run(() async {
      final session = await api.call(
        register ? 'register' : 'login',
        data: data,
      );
      api.token = session['token'] as String;
      user = session['user'] as Json;
      tab = role == 'customer'
          ? 0
          : courier
          ? 0
          : 1;
    });
    if (user != null && mounted) await refresh();
  }

  Future<void> place(Json p) async {
    if (user == null) {
      await signIn(false);
      return;
    }
    final data = await ask('Order ${p['name']}', [
      ('quantity', 'Quantity (1–20)', false),
      ('address', 'Delivery address', false),
      ('phone', 'Phone number', false),
    ]);
    if (data == null || !mounted) return;
    await run(() async {
      await api.call('place', data: {...data, 'product_id': p['id']});
      tab = 1;
      orders = rows((await api.call('orders'))['orders']);
    });
  }

  Future<void> startThread({Json? product}) async {
    if (user == null) {
      await signIn(false);
      return;
    }
    final data = await ask(
      product == null ? 'Contact the shop' : 'Ask about ${product['name']}',
      [
        if (product == null) ('subject', 'Subject', false),
        ('message', 'Message', false),
      ],
    );
    if (data == null || !mounted) return;
    await run(() async {
      await api.call(
        'thread',
        data: {
          ...data,
          'subject': product?['name'] ?? data['subject'],
          'kind': product == null ? 'report' : 'product',
        },
      );
      tab = 2;
      threads = rows((await api.call('threads'))['threads']);
    });
  }

  Future<void> orderAction(String action, Json data) async {
    await run(() async {
      await api.call(action, data: data);
      orders = rows((await api.call('orders'))['orders']);
    });
  }

  Future<void> openOrder(Json o) async {
    final next = {
      'assigned': 'collected',
      'collected': 'out_for_delivery',
      'out_for_delivery': 'delivered',
    }[o['status']];
    final choice = await showModalBottomSheet<String>(
      context: context,
      showDragHandle: true,
      isScrollControlled: true,
      builder: (ctx) => SafeArea(
        child: FractionallySizedBox(
          heightFactor: .75,
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              Text(
                'Order #${o['id']} · ${o['product_name']}',
                style: Theme.of(ctx).textTheme.titleLarge,
              ),
              Text('${o['quantity']} × ${o['currency']} ${o['unit_price']}'),
              Text('${o['address']} · ${o['phone']}'),
              const Text('Payment: arrange directly with the shop.'),
              const Divider(),
              for (final e in rows(o['tracking']))
                ListTile(
                  leading: const Icon(Icons.check_circle_outline),
                  title: Text(label(e['status'])),
                  subtitle: Text('${e['created_at']}'),
                ),
              if (o['feedback'] != null)
                ListTile(
                  title: const Text('Delivery feedback'),
                  subtitle: Text('${o['feedback']}'),
                ),
              if (staff && o['status'] == 'placed') ...[
                const Text('Assign a delivery courier'),
                if (couriers.isEmpty)
                  const Text('No active couriers are available.'),
                for (final c in couriers)
                  ListTile(
                    title: Text('${c['name']}'),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => Navigator.pop(ctx, 'courier:${c['id']}'),
                  ),
              ],
              if (courier && next != null)
                FilledButton(
                  onPressed: () => Navigator.pop(ctx, 'advance'),
                  child: Text('Mark ${label(next)}'),
                ),
              if (role == 'customer' && o['status'] == 'delivered')
                OutlinedButton(
                  onPressed: () => Navigator.pop(ctx, 'feedback'),
                  child: const Text('Leave delivery feedback'),
                ),
            ],
          ),
        ),
      ),
    );
    if (!mounted || choice == null) return;
    if (choice.startsWith('courier:')) {
      await orderAction('assign', {
        'order_id': o['id'],
        'courier_id': choice.split(':').last,
      });
    }
    if (choice == 'advance') {
      await orderAction('advance', {'order_id': o['id'], 'status': next});
    }
    if (choice == 'feedback') {
      final data = await ask('Delivery feedback', [
        ('feedback', 'How was the delivery?', false),
      ]);
      if (data != null && mounted) {
        await orderAction('feedback', {...data, 'order_id': o['id']});
      }
    }
  }

  Widget image(dynamic value) {
    final uri = Uri.tryParse('$value');
    if (uri?.scheme != 'https') {
      return const Center(child: Icon(Icons.inventory_2_outlined, size: 42));
    }
    return Image.network(
      '$value',
      width: double.infinity,
      fit: BoxFit.cover,
      errorBuilder: (_, _, _) =>
          const Center(child: Icon(Icons.image_not_supported_outlined)),
    );
  }

  Widget product(Json p) {
    final discount = num.tryParse('${p['discount_price']}');
    final price = num.tryParse('${p['price']}') ?? 0;
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => showModalBottomSheet<void>(
          context: context,
          showDragHandle: true,
          isScrollControlled: true,
          builder: (ctx) => SafeArea(
            child: FractionallySizedBox(
              heightFactor: .8,
              child: ListView(
                padding: const EdgeInsets.all(20),
                children: [
                  SizedBox(height: 210, child: image(p['image'])),
                  const SizedBox(height: 16),
                  Text(
                    '${p['name']}',
                    style: Theme.of(ctx).textTheme.headlineSmall,
                  ),
                  Text(
                    '$currency ${discount != null && discount > 0 && discount < price ? discount : price}',
                  ),
                  if ('${p['short_description'] ?? ''}'.isNotEmpty)
                    Text('${p['short_description']}'),
                  const SizedBox(height: 16),
                  if (role == 'customer' || user == null) ...[
                    FilledButton.icon(
                      onPressed:
                          p['stock_qty'] != null && '${p['stock_qty']}' == '0'
                          ? null
                          : () {
                              Navigator.pop(ctx);
                              place(p);
                            },
                      icon: const Icon(Icons.shopping_bag_outlined),
                      label: const Text('Place delivery order'),
                    ),
                    OutlinedButton.icon(
                      onPressed: () {
                        Navigator.pop(ctx);
                        startThread(product: p);
                      },
                      icon: const Icon(Icons.chat_outlined),
                      label: const Text('Chat with the shop'),
                    ),
                  ],
                  if ('${catalog['whatsapp'] ?? ''}'.isNotEmpty)
                    OutlinedButton.icon(
                      onPressed: () => openLink(
                        'https://wa.me/${catalog['whatsapp']}?text=${Uri.encodeComponent("Hello Alma Tech, I’m interested in ${p['name']}.")}',
                      ),
                      icon: const Icon(Icons.send_outlined),
                      label: const Text('Ask on WhatsApp'),
                    ),
                ],
              ),
            ),
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Expanded(child: image(p['image'])),
            Padding(
              padding: const EdgeInsets.fromLTRB(10, 8, 10, 0),
              child: Text(
                '${p['name']}',
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(10, 4, 10, 10),
              child: Text(
                '$currency ${discount != null && discount > 0 && discount < price ? discount : price}',
              ),
            ),
          ],
        ),
      ),
    );
  }

  List<Widget> shop() {
    final slides = rows(catalog['slides']);
    final products = rows(catalog['products'])
        .where(
          (p) => '${p['name']} ${p['category']}'.toLowerCase().contains(filter),
        )
        .toList();
    final offers = rows(catalog['offers']);
    return [
      if (slides.isNotEmpty) ...[
        SizedBox(
          height: 214,
          child: PageView.builder(
            itemCount: slides.length,
            onPageChanged: (i) => setState(() => slide = i),
            itemBuilder: (_, i) {
              final s = slides[i];
              return Card(
                clipBehavior: Clip.antiAlias,
                color: const Color(0xff172236),
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    if ('${s['image'] ?? ''}'.isNotEmpty)
                      Opacity(opacity: .26, child: image(s['image'])),
                    Padding(
                      padding: const EdgeInsets.all(18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${s['eyebrow']}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Color(0xffffb88d)),
                          ),
                          Text(
                            '${s['title']}',
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 21,
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            '${s['text']}',
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Colors.white70),
                          ),
                          if ('${s['link'] ?? ''}'.isNotEmpty)
                            TextButton(
                              onPressed: () => openLink('${s['link']}'),
                              child: Text(
                                '${s['link_label']}',
                                style: const TextStyle(
                                  color: Color(0xffffb88d),
                                ),
                              ),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
              );
            },
          ),
        ),
        Center(child: Text('${slide + 1} / ${slides.length}')),
      ],
      const SizedBox(height: 12),
      TextField(
        onChanged: (v) => setState(() => filter = v.trim().toLowerCase()),
        decoration: const InputDecoration(
          prefixIcon: Icon(Icons.search),
          labelText: 'Filter products loaded',
          border: OutlineInputBorder(),
        ),
      ),
      if (offers.isNotEmpty && filter.isEmpty) ...[
        const Padding(
          padding: EdgeInsets.only(top: 16, bottom: 8),
          child: Text(
            'Offers',
            style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold),
          ),
        ),
        SizedBox(
          height: 200,
          child: ListView(
            scrollDirection: Axis.horizontal,
            children: [
              for (final p in offers) SizedBox(width: 158, child: product(p)),
            ],
          ),
        ),
      ],
      const Padding(
        padding: EdgeInsets.only(top: 16, bottom: 8),
        child: Text(
          'Latest products',
          style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold),
        ),
      ),
      if (products.isEmpty && !working) const Text('No matching products.'),
      GridView.builder(
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        itemCount: products.length,
        gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
          maxCrossAxisExtent: 220,
          mainAxisExtent: 210,
        ),
        itemBuilder: (_, i) => product(products[i]),
      ),
      if (catalog['has_more'] == true)
        OutlinedButton(
          onPressed: working ? null : loadMore,
          child: const Text('Load more products'),
        ),
    ];
  }

  @override
  Widget build(BuildContext context) {
    final currentRole = role;
    final isOrders = courier ? tab == 0 : tab == 1;
    final isShop = !courier && tab == 0;
    final isChat = !courier && tab == 2;
    final items = courier
        ? const [
            NavigationDestination(
              icon: Icon(Icons.local_shipping_outlined),
              label: 'Deliveries',
            ),
            NavigationDestination(
              icon: Icon(Icons.person_outline),
              label: 'Account',
            ),
          ]
        : const [
            NavigationDestination(
              icon: Icon(Icons.storefront_outlined),
              label: 'Shop',
            ),
            NavigationDestination(
              icon: Icon(Icons.receipt_long_outlined),
              label: 'Orders',
            ),
            NavigationDestination(
              icon: Icon(Icons.chat_bubble_outline),
              label: 'Inbox',
            ),
            NavigationDestination(
              icon: Icon(Icons.person_outline),
              label: 'Account',
            ),
          ];
    return Scaffold(
      appBar: AppBar(
        title: Text(
          staff
              ? 'Alma Tech · ${currentRole == 'admin' ? 'Admin' : 'Seller'}'
              : courier
              ? 'Alma Tech · Deliveries'
              : 'Alma Tech Shop',
        ),
        actions: [
          IconButton(
            onPressed: working ? null : refresh,
            tooltip: 'Refresh',
            icon: const Icon(Icons.refresh),
          ),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: tab,
        destinations: items,
        onDestinationSelected: working ? null : changeTab,
      ),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(14),
          children: [
            if (working) const LinearProgressIndicator(),
            if (error != null)
              Card(
                child: ListTile(
                  leading: const Icon(Icons.error_outline),
                  title: Text(error!),
                  trailing: IconButton(
                    onPressed: working ? null : refresh,
                    icon: const Icon(Icons.refresh),
                  ),
                ),
              ),
            if (isShop) ...shop(),
            if ((isOrders || isChat) && user == null) ...[
              const Text('Sign in to access your orders and messages.'),
              FilledButton(
                onPressed: working ? null : () => signIn(false),
                child: const Text('Sign in'),
              ),
            ],
            if (isOrders && user != null) ...[
              if (orders.isEmpty && !working) const Text('No orders yet.'),
              for (final o in orders)
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.local_shipping_outlined),
                    title: Text('#${o['id']} · ${o['product_name']}'),
                    subtitle: Text(label(o['status'])),
                    onTap: () => openOrder(o),
                  ),
                ),
            ],
            if (isChat && user != null) ...[
              if (role == 'customer')
                FilledButton.icon(
                  onPressed: () => startThread(),
                  icon: const Icon(Icons.flag_outlined),
                  label: const Text('Contact or report an issue'),
                ),
              if (threads.isEmpty && !working)
                const Text('No conversations yet.'),
              for (final t in threads)
                Card(
                  child: ListTile(
                    title: Text('${t['subject']}'),
                    subtitle: Text(
                      t['kind'] == 'report' ? 'Report' : 'Product enquiry',
                    ),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => Navigator.push(
                      context,
                      MaterialPageRoute<void>(
                        builder: (_) => Chat(api: api, thread: t),
                      ),
                    ),
                  ),
                ),
            ],
            if (!isShop && !isOrders && !isChat) ...[
              if (user == null) ...[
                FilledButton(
                  onPressed: working ? null : () => signIn(false),
                  child: const Text('Sign in'),
                ),
                OutlinedButton(
                  onPressed: working ? null : () => signIn(true),
                  child: const Text('Create customer account'),
                ),
              ] else ...[
                ListTile(
                  title: Text('${user!['name']}'),
                  subtitle: Text(label(currentRole)),
                ),
                OutlinedButton(
                  onPressed: working
                      ? null
                      : () async {
                          await run(() async {
                            try {
                              await api.call('logout', data: {});
                            } finally {
                              api.token = null;
                              user = null;
                              orders = [];
                              threads = [];
                              couriers = [];
                              tab = 0;
                            }
                          });
                          if (mounted) await refresh();
                        },
                  child: const Text('Sign out'),
                ),
              ],
            ],
          ],
        ),
      ),
    );
  }
}

class Chat extends StatefulWidget {
  const Chat({super.key, required this.api, required this.thread});
  final ShopApi api;
  final Json thread;
  @override
  State<Chat> createState() => _ChatState();
}

class _ChatState extends State<Chat> {
  Timer? updates;
  final controller = TextEditingController();
  List<Json> messages = [];
  String? error;
  bool busy = false;
  @override
  void initState() {
    super.initState();
    sync(false);
    updates = Timer.periodic(const Duration(seconds: 12), (_) => sync(false));
  }

  @override
  void dispose() {
    updates?.cancel();
    controller.dispose();
    super.dispose();
  }

  Future<void> sync(bool send) async {
    final text = controller.text.trim();
    if (busy || (send && text.isEmpty)) return;
    setState(() {
      busy = true;
      error = null;
    });
    try {
      if (send) {
        await widget.api.call(
          'message',
          data: {'thread_id': widget.thread['id'], 'message': text},
        );
        if (mounted) controller.clear();
      }
      messages = rows(
        (await widget.api.call(
          'messages',
          params: {'thread_id': '${widget.thread['id']}'},
        ))['messages'],
      );
    } catch (e) {
      error = e is FormatException ? e.message : 'Could not connect.';
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text('${widget.thread['subject']}'),
      actions: [
        IconButton(
          onPressed: busy ? null : () => sync(false),
          icon: const Icon(Icons.refresh),
        ),
      ],
    ),
    body: SafeArea(
      child: Column(
        children: [
          if (busy) const LinearProgressIndicator(),
          if (error != null) Text(error!),
          Expanded(
            child: ListView(
              children: [
                for (final m in messages)
                  ListTile(
                    title: Text('${m['body']}'),
                    subtitle: Text('${m['author']} · ${m['created_at']}'),
                  ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(12),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: controller,
                    maxLength: 500,
                    decoration: const InputDecoration(labelText: 'Message'),
                  ),
                ),
                IconButton(
                  onPressed: busy ? null : () => sync(true),
                  tooltip: 'Send',
                  icon: const Icon(Icons.send),
                ),
              ],
            ),
          ),
        ],
      ),
    ),
  );
}
