# Business Manager catalogue sync

The website remains the owner of marketing fields: slug, short description, long description, discount price, featured flag, video, ratings and views.

Business Manager supplies and syncs:

- Stable product ID and SKU/barcode
- Name
- Category
- Retail price
- Stock quantity, summed across Business Manager locations
- Active/inactive status
- Product images

## Configure

1. In Business Manager `config/app.php`, add a long random value:

   ```php
   'catalog_api_key' => 'replace-with-a-long-random-secret',
   'public_url' => 'https://almatechconsults.com/system',
   ```

2. In the website `.env`, add the same key:

   ```text
   BM_CATALOG_API_URL=https://almatechconsults.com/system/api/v1/index.php?r=catalog/products
   BM_CATALOG_API_KEY=replace-with-a-long-random-secret
   BM_CATALOG_TIMEOUT=30
   ```

3. Apply `sql/update.sql` to the website database. The sync script also creates its three linkage columns on first run as a safety net.

4. Run a first sync:

   ```text
   php scripts/sync_business_manager.php
   ```

5. Add a hosting cron job, for example every five minutes:

   ```text
   */5 * * * * php /home/USER/public_html/scripts/sync_business_manager.php >> /home/USER/logs/business-manager-sync.log 2>&1
   ```

The admin Products page also has **Sync Business Manager** for a manual run. Existing website products are matched by Business Manager ID, then SKU, then exact name. Once matched, sync updates only the Business Manager-owned fields and does not overwrite the website's marketing fields.
