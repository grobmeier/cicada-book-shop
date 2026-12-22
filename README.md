# Cicada book shop

Field Editions is a sample shop for digital books. It uses PHP 8.4, the standalone Cicada core and its PHP template renderer. You need no database, Composer packages, build tools or accounts.

## Try a sample

1. Extract the ZIP. Open a terminal in the directory that contains this file.
2. Start the PHP development server.

   ```sh
   php -S 127.0.0.1:8080 -t public public/index.php
   ```

3. Open [the shop](http://127.0.0.1:8080/). Select a book.
4. Select **Try demo checkout**. The shop takes no payment.
5. Select **Download TXT**. The file matches the copy in `samples/`.
6. Press Ctrl+C in the terminal to stop the server.

For a local Docker alternative, run this command from the same directory. It keeps temporary grants inside the container.

```sh
docker run --rm -p 127.0.0.1:8080:8080 -v "$PWD:/src:ro" php:8.4-cli sh -ec 'cp -R /src /tmp/shop && cd /tmp/shop && php -S 0.0.0.0:8080 -t public public/index.php'
```

## Edit the catalogue

Edit `catalogue.php` to change the shop name, tagline and books. Each key, such as `sky`, identifies one book. Use a lowercase letter first. Then use lowercase letters, digits or hyphens. The key sets the address, such as `/books/sky`.

Use short titles for the illustrated covers. The page also shows the full title. Use letters, digits, underscores or hyphens for the filename before its extension. Use `.txt`, `.pdf`, `.epub` or `.zip`. Keep paid files out of `samples/`.

## Configure a seller copy

The demo uses the PHP development server. Keep it local. For sales, use an HTTPS server with PHP 8.4 at the site root.

1. Make a separate copy. Create `books/` beside `public/`. Put your sale files in `books/`.
2. Create a hosted payment link for each book with your payment provider. Arrange to receive a buyer contact address there.
3. In `catalogue.php`, set `demo` to `false`. Set `origin` to your shop's HTTPS origin without a trailing slash.
4. Replace the sample entries. Set each displayed price to the amount and currency at checkout. Use a public checkout URL without credentials.
5. Set the web root to `public/` only. Route requests to `public/index.php`. Preserve the original request URI.
6. Create a private `grants/` directory beside `public/`. Run the CLI and PHP worker as the same user. Give that user read and write access to this directory. Keep code and books read-only for the worker.
7. Exclude download URLs from logs and analytics. Disable caching for this site. Check the configuration with test products before you accept payments.

Example seller entry inside `books` in the catalogue. Replace the placeholder URL before use.

```php
'river' => [
    'title' => 'The River',
    'author' => 'A. Writer',
    'description' => 'A walk from the spring to the sea.',
    'price' => '€6',
    'file' => 'river.pdf',
    'checkout' => 'https://checkout.example.org/river',
],
```

## Deliver a paid book

1. Check the payment status, book, amount and currency at the provider. A browser redirect cannot confirm payment.
2. After confirmation, run this command on the shop host. Replace `river` with the book ID.

   ```sh
   php shop.php grant river
   ```

3. Send the printed link privately to the buyer. Anyone with the link can use it.

The link expires after 24 hours. Opening the page leaves the link valid. The first download consumes it when the transfer starts. Issue a new link if the transfer fails. Delete the files in `grants/` to revoke all outstanding links before you reuse book IDs or replace files.

The shop deletes expired grants when it creates a new grant. It stores no order history. Keep payment records at the provider. The shop does not send email or check payments automatically.

## Read the code

- `public/index.php` defines the routes and streams the file.
- `shop.php` checks the catalogue and manages the download grants.
- `views/` contains the PHP templates, cover illustrations and CSS.
- `lib/` contains the two unmodified [Cicada files](https://github.com/grobmeier/cicada/tree/3a4ec8bc014c93a21acdd635629e5a9a6778f130/native) with their Apache licence and notice.

## Licence

The [Apache License 2.0](LICENSE) covers the entire demo, including the shop code, tests, cover artwork and three sample books. The bundled Cicada files retain their [licence](lib/LICENSE) and [notice](lib/NOTICE).
