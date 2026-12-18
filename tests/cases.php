<?php
// Served by the PHP built-in server. The answer is HTTP 200 only when every check passed without PHP warnings,
// otherwise HTTP 500: run it with "curl -f".
ob_start();
header('Content-Type: text/plain');
$done = false;
register_shutdown_function(function () use (&$done) { if (!$done) { http_response_code(500); echo "\nFAIL the run did not finish\n"; } });
// run.sh checks that the answer comes from the server it has started, and from this run
$run_id = preg_replace('~[^A-Za-z0-9]~', '', (string)getenv('SEO_PRO_RUN_ID'));
if (isset($_GET['ping'])) { $done = true; echo "seo_pro cases ready $run_id\n"; return; }
require __DIR__ . '/test_seo_pro.php';
echo "SAPI " . php_sapi_name() . "\n\n-- links\n";
check('product with path', link_('product/product', 'path=10&product_id=1'), 'http://shop.test/moto/enduro/tyre.html');
check('product, path taken from main category', link_('product/product', 'product_id=1'), 'http://shop.test/moto/enduro/tyre.html');
check('product without path setting', link_('product/product', 'path=10&product_id=1', ['config_seo_url_include_path' => 0]), 'http://shop.test/tyre.html');
check('product keeps all params (F03)', link_('product/product', 'product_id=1&option_id=7&popup=1'), 'http://shop.test/moto/enduro/tyre.html?option_id=7&amp;popup=1');
check('product without alias keeps params', link_('product/product', 'product_id=77&option_id=7'), 'http://shop.test/index.php?route=product/product&amp;path=10&amp;product_id=77&amp;option_id=7');
check('product without alias, no path setting', link_('product/product', 'product_id=77&option_id=7', ['config_seo_url_include_path' => 0]), 'http://shop.test/index.php?route=product/product&amp;product_id=77&amp;option_id=7');
check('category nested', link_('product/category', 'path=11'), 'http://shop.test/moto/enduro/');
check('category 12 levels (F11)', link_('product/category', 'path=111'), 'http://shop.test/' . implode('/', array_map(fn($i) => "c$i", range(100, 111))) . '/');
check('product in 12-level category', link_('product/product', 'product_id=9'), 'http://shop.test/' . implode('/', array_map(fn($i) => "c$i", range(100, 111))) . '/deep.html');
check('manufacturer', link_('product/manufacturer/info', 'manufacturer_id=5'), 'http://shop.test/heidenau.html');
check('information', link_('information/information', 'information_id=4'), 'http://shop.test/about.html');
check('route keyword', link_('information/contact'), 'http://shop.test/contact/');
check('search keeps params', link_('product/search', 'search=a b&category_id=10'), 'http://shop.test/search/?search=a+b&amp;category_id=10');
check('action route stays (F05)', link_('product/product/write', 'product_id=1'), 'http://shop.test/index.php?route=product/product/write&amp;product_id=1');
check('cart remove stays', link_('checkout/cart/remove'), 'http://shop.test/index.php?route=checkout/cart/remove');
check('home', link_('common/home'), 'http://shop.test/');
check('home tracking %26 (F04)', link_('common/home', 'tracking=' . rawurlencode('a&b=c')), 'http://shop.test/?tracking=a%26b%3Dc');
check('product tracking %26 (F04)', link_('product/product', 'product_id=1&tracking=' . rawurlencode('a&b=c')), 'http://shop.test/moto/enduro/tyre.html?tracking=a%26b%3Dc');
check('dot keyword link', link_('product/product', 'product_id=2', ['config_seo_url_include_path' => 0]), 'http://shop.test/road.tyre.html');
check('duplicate keyword: second product plain', link_('product/product', 'product_id=6', ['config_seo_url_include_path' => 0]), 'http://shop.test/index.php?route=product/product&amp;product_id=6');
[$r, $c] = boot([]); $c->index();
check('rewrite no query', $c->rewrite('http://shop.test/'), 'http://shop.test/');
check('rewrite scheme-relative', $c->rewrite('//shop.test/index.php?route=information/contact'), 'http://shop.test/contact/');
check('rewrite empty', $c->rewrite(''), '');
check('url->link("")', $r->get('url')->link(''), 'http://shop.test/index.php?route=');

echo "\n-- decode\n";
$x = req('/moto/enduro/tyre.html'); check('product page', [$x['route'] ?? $x, $x['get']['path'] ?? null], ['product/product', '10_11']);
$x = req('/road.tyre.html', 'GET', ['config_seo_url_include_path' => 0]); check('dot keyword decodes (F07)', [$x['route'] ?? $x, $x['get']['product_id'] ?? null], ['product/product', '2']);
$x = req('/tyre.htm', 'GET', ['config_seo_url_include_path' => 0]); check('other extension -> 404', $x['route'] ?? $x, 'error/not_found');
$x = req('/moto/enduro/'); check('category page', $x['route'] ?? $x, 'product/category');
$x = req('/heidenau.html'); check('manufacturer page', $x['route'] ?? $x, 'product/manufacturer/info');
$x = req('/contact/'); check('contact page', $x['route'] ?? $x, 'information/contact');
$x = req('/information/contact'); check('route address: one 301 to absolute', $x, ['redirect' => 'http://shop.test/contact/', 'status' => 301]);
$x = req('/information/contact', 'POST'); check('POST to route address: no 301, route kept', $x['route'] ?? $x, 'information/contact');
$x = req('/index.php?route=product/product&product_id=1'); check('old address -> 301 to SEO', $x, ['redirect' => 'http://shop.test/moto/enduro/tyre.html', 'status' => 301]);
$x = req('/index.php?route=product/product&product_id=1', 'POST'); check('POST old address: no 301', $x['route'] ?? $x, 'product/product');
$x = req('/index.php?route=product/product&product_id=1', 'HEAD'); check('HEAD old address: 301', $x['status'] ?? $x, 301);
$x = req('/moto/enduro/tyre.html?tracking=a%26b%3Dc'); check('tracking %26 opens without 301', $x['route'] ?? $x, 'product/product');
$x = req('/moto/enduro/tyre.html?option_id=7'); check('extra product param: no 301 (canonical)', $x['route'] ?? $x, 'product/product');
$x = req('/search/?search=a%20b'); check('space as %20: no 301', $x['route'] ?? $x, 'product/search');
$x = req('/search/?search=a+b'); check('space as +: no 301', $x['route'] ?? $x, 'product/search');
$x = req('/moto/?page=0'); check('page=0 -> 301', $x, ['redirect' => 'http://shop.test/moto/', 'status' => 301]);
$x = req('/moto/?page=-1'); check('page=-1 -> 301', $x['redirect'] ?? $x, 'http://shop.test/moto/');
$x = req('/moto/?page=2'); check('page=2 stays', $x['route'] ?? $x, 'product/category');
$x = req('/foo.html'); check('keyword of store 1 in store 0 -> 404 (multistore)', $x['route'] ?? $x, 'error/not_found');
$x = req('/shina.html', 'GET', ['config_seo_url_include_path' => 0]); check('keyword of other language: found, 301 to current language', $x, ['redirect' => 'http://shop.test/tyre.html', 'status' => 301]);
$x = req('/sitemap.xml', 'GET', ['feed_google_sitemap_status' => 1]); check('enabled Google sitemap via _route_ (F15)', $x['res'] ?? $x, 'extension/feed/google_sitemap');
$x = req('/sitemap.xml', 'GET', ['feed_sitemap_ml_status' => 1]); check('sitemap_ml via _route_', $x['res'] ?? $x, 'extension/feed/sitemap_ml');
$x = req('/index.php?route=extension/feed/google_base'); check('feed: no 301', $x['route'] ?? $x, 'extension/feed/google_base');
$x = req('/tyre.html', 'GET', ['config_seo_url_include_path' => 0]); check('duplicate keyword opens first product', $x['get']['product_id'] ?? $x, '1');
$x = req('/'); check('home', $x['route'] ?? $x, 'common/home');
$x = req('/?tracking=a%26b%3Dc'); check('home tracking no 301', $x['route'] ?? $x, 'common/home');

echo "\n-- 1.8.1: listings, feeds and HTTPS fallback\n";
foreach ([
    ['product/category', 'path=10', '/moto/', '?'],
    ['product/manufacturer/info', 'manufacturer_id=5', '/heidenau.html', '?'],
    ['product/search', 'search=tyre', '/search/?search=tyre', '&'],
    ['product/special', '', '/index.php?route=product/special', '&'],
] as [$listing, $args, $url, $sep]) {
    $extras = 'filter=4%2C5&sort=p.price&utm_source=a%26b';
    $target = 'http://shop.test' . $url . $sep . $extras;
    check("$listing link omits page=1, keeps filters", html_entity_decode(link_($listing, ($args !== '' ? $args . '&' : '') . 'page=1&' . $extras)), $target);
    foreach (['GET', 'HEAD'] as $method) {
        $x = req($url . $sep . 'page=1&' . $extras, $method);
        check("$method $listing first page: exactly one 301 to absolute target", $x, ['redirect' => $target, 'status' => 301]);
        $x = req($url . $sep . $extras, $method);
        check("$method $listing target: no second redirect", $x['route'] ?? $x, $listing);
        $x = req($url . $sep . 'page=2&' . $extras, $method);
        check("$method $listing second page intact", [$x['route'] ?? $x, $x['get']['page'] ?? null], [$listing, '2']);
    }
    foreach ([['GET', ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']], ['POST', []]] as [$method, $headers]) {
        $x = req($url . $sep . 'page=1', $method, [], $headers);
        check("$listing no redirect/mutation for $method AJAX=" . (int)!!$headers, [$x['route'] ?? $x, $x['get']['page'] ?? null], [$listing, '1']);
    }
}
$x = req('/contact/?page=1');
check('no special treatment on unrelated controller', [$x['route'] ?? $x, $x['get']['page'] ?? null], ['information/contact', '1']);
$x = req('/moto/?page%5Bx%5D=1');
check('no special treatment for an array', $x['get']['page'] ?? $x, ['x' => '1']);
$x = req('/index.php?route=product/category&path=10&page=1');
check('plain route and first page normalize in one hop', $x, ['redirect' => 'http://shop.test/moto/', 'status' => 301]);

$secure = ['config_url' => 'https://shop.test/', 'config_ssl' => ''];
foreach (['GET', 'HEAD'] as $method) {
    foreach (['/' => 'common/home', '/contact/' => 'information/contact', '/moto/' => 'product/category'] as $uri => $route) {
        $x = req($uri, $method, $secure, ['HTTPS' => 'on']);
        check("HTTPS fallback $method: $uri stays", $x['route'] ?? $x, $route);
    }
    $x = req('/index.php?route=product/category&path=10&page=1', $method, $secure, ['HTTPS' => 'on']);
    check("HTTPS fallback $method: old category absolute", $x, ['redirect' => 'https://shop.test/moto/', 'status' => 301]);
}
foreach ([[0,0,'error/not_found'],[1,0,'extension/feed/google_sitemap'],[0,1,'extension/feed/sitemap_ml'],[1,1,'extension/feed/sitemap_ml']] as [$g,$ml,$expected]) {
    $cfg = ['feed_google_sitemap_status' => $g, 'feed_sitemap_ml_status' => $ml];
    $x = req('/sitemap.xml', 'GET', $cfg);
    check("map via _route_ g=$g ml=$ml", [$x['route'] ?? $x, $x['res'] ?? null], [$expected, $expected]);
    // Simulate both a plain front controller and stock Apache .htaccess (no _route_).
    foreach ([[], ['route' => 'extension/feed/google_sitemap']] as $incoming) {
        foreach (['/' => '/sitemap.xml','/shop/' => '/shop/sitemap.xml?lang=ru'] as $dir => $uri) {
            [$r,$c] = boot(['get'=>$incoming,'config'=>$cfg + ['config_url'=>'https://shop.test' . $dir,'config_ssl'=>''],'server'=>['REQUEST_URI'=>$uri,'HTTPS'=>'on']]);
            $c->index();
            check("map without _route_ $uri incoming=" . (int)!!$incoming . " g=$g ml=$ml", $r->get('request')->get['route'] ?? null, $expected);
        }
    }
    $x = req('/index.php?route=extension/feed/google_sitemap', 'GET', $cfg);
    check("direct Google route not remapped g=$g ml=$ml", $x['route'] ?? $x, 'extension/feed/google_sitemap');
    $x = req('/index.php?route=extension/feed/sitemap_ml', 'GET', $cfg);
    check("direct ML route not remapped g=$g ml=$ml", $x['route'] ?? $x, 'extension/feed/sitemap_ml');
}

echo "\n-- 1.8.1: a web server rule that sends sitemap.xml to another feed\n";
// The rule has set a route of a third-party map and no _route_: the route is kept, without a redirect, whatever the stock feeds are
foreach (['extension/feed/yandex_sitemap', 'extension/module/oc_box_sitemap', 'extension/feed/sitemap_ml'] as $feed) {
    foreach ([[0,0],[1,0],[0,1],[1,1]] as [$g,$ml]) {
        foreach ([['http://shop.test/', '/sitemap.xml', 0], ['http://shop.test/', '/sitemap.xml?lang=ru&utm_source=a%26b', 0],
                  ['https://shop.test/shop/', '/shop/sitemap.xml', 1], ['https://shop.test/shop/', '/shop/sitemap.xml?lang=ru', 1]] as [$store, $uri, $https]) {
            foreach (['GET', 'HEAD'] as $method) {
                $server = ['REQUEST_URI' => $uri, 'REQUEST_METHOD' => $method] + ($https ? ['HTTPS' => 'on'] : []);
                [$r, $c] = boot(['get' => ['route' => $feed], 'config' => ['feed_google_sitemap_status' => $g, 'feed_sitemap_ml_status' => $ml, 'config_url' => $store, 'config_ssl' => ''], 'server' => $server]);
                try { $c->index(); $got = $r->get('request')->get['route'] ?? null; } catch (Redirect $e) { $got = 'redirect ' . $e->status . ' ' . $e->url; }
                check("third-party map $feed kept: $method $uri g=$g ml=$ml", $got, $feed);
            }
        }
    }
}
// The stock rule still chooses, and gives 404 when both stock feeds are off, at the root, with a query string and in a directory
foreach ([['http://shop.test/', '/sitemap.xml'], ['http://shop.test/', '/sitemap.xml?lang=ru'], ['http://shop.test/shop/', '/shop/sitemap.xml?lang=ru']] as [$store, $uri]) {
    [$r, $c] = boot(['get' => ['route' => 'extension/feed/google_sitemap'], 'config' => ['feed_google_sitemap_status' => 0, 'feed_sitemap_ml_status' => 0, 'config_url' => $store], 'server' => ['REQUEST_URI' => $uri]]);
    $c->index();
    check("stock rule, both feeds off: 404 at $uri", $r->get('request')->get['route'] ?? null, 'error/not_found');
}
// Another path keeps the usual handling: a third-party route on its own address is not a map
$x = req('/index.php?route=extension/feed/yandex_sitemap&x=1');
check('third-party feed on index.php: not taken for the map', $x['route'] ?? $x, 'extension/feed/yandex_sitemap');

echo "\n-- 1.6.2 F02: route address goes through validate()\n";
$x = req('/product/search?search=tyre'); check('route address keeps params in 301', $x, ['redirect' => 'http://shop.test/search/?search=tyre', 'status' => 301]);
$x = req('/product/search?search=a%26b&category_id=10'); check('route address keeps encoded params', $x, ['redirect' => 'http://shop.test/search/?search=a%26b&category_id=10', 'status' => 301]);
$x = req('/product/search?search=tyre', 'HEAD'); check('route address HEAD: 301', $x['status'] ?? $x, 301);
$x = req('/product/search?search=tyre', 'GET', [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']); check('route address XHR: no 301', [$x['route'] ?? $x, $x['get']['search'] ?? null], ['product/search', 'tyre']);
$x = req('/product/search?search=tyre', 'POST'); check('route address POST: no 301', $x['route'] ?? $x, 'product/search');
$x = req('/extension/feed/google_sitemap'); check('feed route address with keyword: no 301', [$x['route'] ?? $x, $x['res'] ?? null], ['extension/feed/google_sitemap', 'extension/feed/google_sitemap']);
$x = req('/gsitemap/'); check('feed keyword opens feed', $x['route'] ?? $x, 'extension/feed/google_sitemap');
$x = req('/information/contact'); check('contact: still one 301 to absolute', $x, ['redirect' => 'http://shop.test/contact/', 'status' => 301]);
$x = req('/contact/'); check('contact keyword: no second 301', $x['route'] ?? $x, 'information/contact');

echo "\n-- 1.6.2 F03: category keyword ending with the postfix\n";
check('link category cat', link_('product/category', 'path=30'), 'http://shop.test/cat/');
check('link category cat.html', link_('product/category', 'path=31'), 'http://shop.test/cat.html/');
check('link nested sub.html', link_('product/category', 'path=31_32'), 'http://shop.test/cat.html/sub.html/');
$x = req('/cat/'); check('decode /cat/', [$x['route'] ?? $x, $x['get']['path'] ?? null], ['product/category', '30']);
$x = req('/cat.html/'); check('decode /cat.html/', [$x['route'] ?? $x, $x['get']['path'] ?? null], ['product/category', '31']);
$x = req('/cat.html/sub.html/'); check('decode /cat.html/sub.html/', [$x['route'] ?? $x, $x['get']['path'] ?? null], ['product/category', '31_32']);
$x = req('/cat.html/sub.html/?page=2'); check('nested with page', [$x['route'] ?? $x, $x['get']['path'] ?? null], ['product/category', '31_32']);
$x = req('/cat.html'); check('/cat.html is keyword cat + postfix -> 301 to /cat/', $x, ['redirect' => 'http://shop.test/cat/', 'status' => 301]);
$np = ['config_seo_url_include_path' => 0];
check('link product box', link_('product/product', 'product_id=41', $np), 'http://shop.test/box.html');
check('link category box.html', link_('product/category', 'path=33'), 'http://shop.test/box.html/');
$x = req('/box.html', 'GET', $np); check('/box.html opens product box, not category box.html', [$x['route'] ?? $x, $x['get']['product_id'] ?? null, isset($x['get']['path'])], ['product/product', '41', false]);
$x = req('/box.html/', 'GET', $np); check('/box.html/ opens category box.html', [$x['route'] ?? $x, $x['get']['path'] ?? null], ['product/category', '33']);
$x = req('/legacy.html', 'GET', $np); check('whole-address keyword still found when nothing else matches', $x, ['redirect' => 'http://shop.test/legacy.html.html', 'status' => 301]);
$x = req('/cat'); check('/cat without slash -> 301 to /cat/', $x, ['redirect' => 'http://shop.test/cat/', 'status' => 301]);
$x = req('/moto/enduro/'); check('nested categories still decode', [$x['route'] ?? $x, $x['get']['path'] ?? null], ['product/category', '10_11']);
$x = req('/moto/enduro/tyre.html'); check('product in categories still decodes', [$x['route'] ?? $x, $x['get']['product_id'] ?? null], ['product/product', '1']);
$x = req('/road.tyre.html', 'GET', ['config_seo_url_include_path' => 0]); check('road.tyre.html still decodes', $x['get']['product_id'] ?? $x, '2');
$x = req('/tyre.htm', 'GET', ['config_seo_url_include_path' => 0]); check('/tyre.htm still 404', $x['route'] ?? $x, 'error/not_found');
$x = req('/tyre.html/', 'GET', ['config_seo_url_include_path' => 0]); check('/tyre.html/ (postfix + slash) -> 404', $x['route'] ?? $x, 'error/not_found');
$x = req('/heidenau.html'); check('manufacturer still decodes', $x['route'] ?? $x, 'product/manufacturer/info');

echo "\n-- 1.6.2 A01: schema not ready\n";
// Decisions 10/12: unavailable schema never guesses a category; product paths are request-local.
[$r, $c] = boot(['config' => ['seo_pro_schema_failed' => true]]); $c->index(); $r->get('db')->p2c[88] = 11;
check('schema failed: plain address without guessed category', $r->get('url')->link('product/product', 'product_id=88'), 'http://shop.test/index.php?route=product/product&amp;product_id=88');
check('schema failed: no pc join', count(preg_grep('~JOIN oc_product_to_category~', $r->get('db')->log)), 0);
check('schema failed: no column read', count(preg_grep('~pc.main_category~', $r->get('db')->log)), 0);
[$r, $c] = boot([]); $c->index(); $r->get('db')->p2c[89] = 11; $r->get('url')->link('product/product', 'product_id=89');
check('schema ready: joined marks', sql($r, 'product_address'), 1);

echo "\n-- current product data and independent cached category paths\n";
new_request(); [$r, $c] = boot([]); $c->index(); $cache = $r->get('cache'); $cache->sets = [];
check('current product path', $r->get('url')->link('product/product', 'product_id=1'), 'http://shop.test/moto/enduro/tyre.html');
check('product generation does not write path groups', $cache->sets, []);
$n = sql($r, 'all'); $r->get('url')->link('product/product', 'product_id=1'); check('repeat product uses memory', sql($r, 'all'), $n);
check('standalone category still uses category group', $r->get('url')->link('product/category', 'path=11'), 'http://shop.test/moto/enduro/');
check('only standalone category group written', $cache->sets, ['seo_pro.path.c.11']);
check('category group value', $cache->d['seo_pro.path.c.11'] ?? null, [11 => '10_11']);
$r->get('db')->p2c[34] = 999;
check('invalid product hierarchy', call($c, 'getPathByProduct', 34), false);
check('ids below 1', [call($c, 'getPathByProduct', 0), call($c, 'getPathByCategory', -3)], [false, false]);
check('product without categories', call($c, 'getPathByProduct', 35), false);
new_request();

echo "\n-- type switch (F02)\n";
[$r, $c] = boot(['config' => ['config_seo_url_type' => 'seo_url']]);
$res = $c->index();
check('seo_url type delegates', [$res, $r->get('load')->calls], ['delegated:startup/seo_url', ['startup/seo_url']]);
check('seo_url type: no seo_url queries', count($r->get('db')->log), 0);
[$r, $c] = boot(['config' => ['config_seo_url_type' => null]]);
check('missing type delegates', $c->index(), 'delegated:startup/seo_url');

echo "\n-- 1.6.3 F1: lookup methods, the search stops at the first unknown part\n";
[$x, $r] = run('/' . implode('/', array_map(fn($i) => "u$i", range(1, 2000))));
check('2000 unknown parts -> 404', $x['route'] ?? $x, 'error/not_found');
check('2000 unknown parts: one fallback query, one map load, MAX(seo_url_id), no check of the map', [sql($r, 'fallback'), sql($r, 'map'), sql($r, 'max'), sql($r, 'verify'), sql($r, 'all')], [1, 1, 1, 0, 3]);
[$x, $r] = run('/moto/unknown/' . implode('/', array_map(fn($i) => "x$i", range(1, 500))));
check('known category, unknown part, long tail -> 404', $x['route'] ?? $x, 'error/not_found');
check('the tail costs no queries', [sql($r, 'fallback'), sql($r, 'all')], [1, 3]);
[$x, $r] = run('/moto//enduro/'); check('empty inner part -> 404 without a query', [$x['route'] ?? $x, sql($r, 'fallback')], ['error/not_found', 0]);
$whole = [[0,1,'information_id=7','docs/terms']];
[$x, $r] = run('/docs/terms', 'POST', ['seo' => $whole]);
check('unknown path that is a whole-address keyword still opens', [$x['route'] ?? $x, $x['get']['information_id'] ?? null, sql($r, 'fallback')], ['information/information', '7', 1]);
[$r, $c] = boot([]); $c->index();
check('keyword -> query, current language', call($c, 'getQueryByKeyword', 'moto'), 'category_id=10');
check('keyword -> query, other language needs the fallback', [call($c, 'getQueryByKeyword', 'shina'), call($c, 'getQueryByKeyword', 'shina', true)], [null, 'product_id=1']);
check('keyword -> query, unknown is null', call($c, 'getQueryByKeyword', 'nope', true), null);
check('duplicate keyword belongs to the first query', [call($c, 'getQueryByKeyword', 'tyre'), $r->get('url')->link('product/product', 'product_id=1'), $r->get('url')->link('product/product', 'product_id=6')], ['product_id=1', 'http://shop.test/moto/enduro/tyre.html', 'http://shop.test/index.php?route=product/product&amp;product_id=6']);
check('the map keeps no queries of products: their links are built from their own records', [call($c, 'getKeywordByQuery', 'product_id=1'), call($c, 'getKeywordByQuery', 'category_id=10')], [null, 'moto']);
check('query -> keyword and back', call($c, 'getQueryByKeyword', call($c, 'getKeywordByQuery', 'information/contact')), 'information/contact');
check('query -> keyword knows only the current language', call($c, 'getKeywordByQuery', 'product_id=3'), null);
[$r, $c] = boot(['seo' => [[0,1,'','blank'], [0,1,'information_id=8','']]]); $c->index();
check('empty query is a string, not null', call($c, 'getQueryByKeyword', 'blank'), '');
check('empty keyword is a string, not null', call($c, 'getKeywordByQuery', 'information_id=8'), '');
[$r, $c] = boot([]); $c->index(); $before = sql($r, 'all');
foreach ([['product/product', 'product_id=1'], ['product/category', 'path=11'], ['information/contact', ''], ['product/product', 'product_id=1'], ['product/product', 'product_id=77'], ['information/information', 'information_id=99']] as [$a, $b]) $r->get('url')->link($a, $b);
check('links: no seo_url query for an alias', [sql($r, 'map'), sql($r, 'fallback')], [1, 0]);
$n = sql($r, 'all'); $r->get('url')->link('product/product', 'product_id=1'); $r->get('url')->link('product/category', 'path=11');
check('repeated path: no new query', sql($r, 'all'), $n);
check('links do not add headers and keep the session', [$r->get('response')->headers, $r->get('session')->data], [[], ['language' => 'en-gb']]);
$np = ['config_seo_url_include_path' => 0];
[$r, $c] = boot(['config' => $np]); $c->index();
check('store 0 map', [$r->get('url')->link('product/product', 'product_id=3'), $r->get('url')->link('product/product', 'product_id=2')], ['http://shop.test/index.php?route=product/product&amp;product_id=3', 'http://shop.test/road.tyre.html']);
$r->get('config')->d['config_store_id'] = 1;
check('store 1 gets its own map', [$r->get('url')->link('product/product', 'product_id=3'), $r->get('url')->link('product/product', 'product_id=2'), sql($r, 'map')], ['http://shop.test/foo.html', 'http://shop.test/index.php?route=product/product&amp;product_id=2', 1]);
$r->get('config')->d['config_store_id'] = 0; $r->get('config')->d['config_language_id'] = 2;
check('language 2 gets its own map', [$r->get('url')->link('product/product', 'product_id=1'), sql($r, 'map')], ['http://shop.test/shina.html', 1]);
// Product links read their addresses by SQL and never load the map of the new scope: this is not evidence of map isolation,
// which is checked below with information pages
check('product links of other scopes load no persistent map', array_keys($r->get('cache')->d), map_keys(0, 1));

echo "\n-- persistent map isolation by store and language (information/information, native route)\n";
// The keys of the map of a scope: its queries, then the groups of its keywords
function map_keys($s, $l) { $k = [Seo_pro_cache::mapKey($s, $l)]; for ($g = 0; $g < Seo_pro_cache::KEYWORD_GROUPS; $g++) $k[] = sprintf('%s.k.%02d', $k[0], $g); return $k; }
// Every keyword stored in the groups of a scope
function map_keywords($cache, $s, $l) { $all = []; foreach (array_slice(map_keys($s, $l), 1) as $k) $all += $cache->d[$k]['keywords'] ?? []; return $all; }
// The regression as [name, got, expected] rows, so that the negative probe can run it with a cache that shares one key
function map_isolation($cache) {
	$scopes = [[0, 1], [1, 1], [0, 2], [1, 2]]; $out = [];
	$db = new DB();
	foreach ($scopes as [$s, $l]) $db->seo[] = [$s, $l, 'information_id=4', "info-s$s-l$l"];
	$link = function ($s, $l, $r) { $r->get('config')->d['config_store_id'] = $s; $r->get('config')->d['config_language_id'] = $l; return $r->get('url')->link('information/information', 'information_id=4'); };
	$scope = function ($s, $l) use ($db, $cache) { [$r, $c] = boot(['db' => $db, 'cache' => $cache, 'config' => ['config_store_id' => $s, 'config_language_id' => $l]]); $r->get('url')->addRewrite($c); return [$r, $c]; };
	foreach (['cold' => [[1], 1], 'warm' => [[], 0]] as $phase => [$sets, $maps]) {
		foreach ($scopes as [$s, $l]) {
			$key = "seo_pro.$s.$l"; $cache->gets = []; $cache->sets = [];
			[$r, $c] = $scope($s, $l);
			$out[] = ["$phase $key: href of its own alias", $link($s, $l, $r), "http://shop.test/info-s$s-l$l.html"];
			$out[] = ["$phase $key: cache get and set keys", [$cache->gets, $cache->sets], [[$key], $sets ? map_keys($s, $l) : []]];
			$out[] = ["$phase $key: full map SELECTs, MAX checks counted separately, no other SQL", [sql($r, 'map'), sql($r, 'max'), sql($r, 'all')], [$maps, 1, $maps + 1]];
			$out[] = ["$phase $key: no core rewrite, the router of the core is never asked", [sql($r, 'core'), prop($c, 'core'), prop($c, 'core_links')], [0, false, []]];
		}
		if ($phase === 'cold') {
			$keys = array_keys($cache->d); sort($keys);
			$exp = array_merge(map_keys(0, 1), map_keys(0, 2), map_keys(1, 1), map_keys(1, 2)); sort($exp);
			$out[] = ['cold: exactly the persisted keys of the four maps', $keys, $exp];
			foreach ($scopes as [$s, $l]) {
				$map = $cache->d["seo_pro.$s.$l"] ?? [];
				$out[] = ["cold seo_pro.$s.$l: stored map of its scope", [$map['queries']['information_id=4'] ?? null, map_keywords($cache, $s, $l)["info-s$s-l$l"] ?? null, count(map_keywords($cache, $s, $l)), $map['foreign'] ?? null, $map['max_id'] ?? null], ["info-s$s-l$l", 'information_id=4', 1, false, 4]];
			}
		}
	}
	// One controller switches scopes and returns to an earlier one: each switch reads its own stored map, none is built
	$cache->gets = []; $cache->sets = [];
	[$r, $c] = $scope(0, 1); $hrefs = []; $order = [[0, 1], [1, 1], [1, 2], [0, 2], [0, 1]];
	foreach ($order as [$s, $l]) $hrefs[] = $link($s, $l, $r);
	$out[] = ['same controller: hrefs follow the scope, also back to the first one', $hrefs, array_map(function ($x) { return "http://shop.test/info-s{$x[0]}-l{$x[1]}.html"; }, $order)];
	$out[] = ['same controller: one get per switch, no set', [$cache->gets, $cache->sets], [array_map(function ($x) { return "seo_pro.{$x[0]}.{$x[1]}"; }, $order), []]];
	$out[] = ['same controller: no full map SELECT, one MAX check', [sql($r, 'map'), sql($r, 'max')], [0, 1]];
	return $out;
}
foreach (map_isolation(new Cache()) as [$name, $got, $exp]) check('map isolation, ' . $name, $got, $exp);
// Negative probe: the same regression with one shared key must fail, otherwise it would only check hrefs, not isolation
$broken = array_values(array_filter(map_isolation(new SharedKeyCache()), function ($x) { return $x[1] !== $x[2]; }));
check('negative probe: a shared map key fails the isolation regression', count($broken) > 0, true);
check('negative probe: wrong scoped hrefs are detected', count(array_filter($broken, function ($x) { return strpos($x[0], 'href') !== false; })) > 0, true);
check('negative probe: the shared persisted key is detected', count(array_filter($broken, function ($x) { return strpos($x[0], 'cache get and set keys') !== false || strpos($x[0], 'persisted keys') !== false; })) > 0, true);

echo "\n-- 1.6.3 F2: the kinds of query\n";
[$r, $c] = boot([]);
foreach (['category_id=10' => 'category_id', 'product_id=1' => 'product_id', 'manufacturer_id=5' => 'manufacturer_id', 'information_id=4' => 'information_id', 'product_id=2147483647' => 'product_id',
	'common/home' => 'route', 'product/product/write' => 'route', 'extension/module/example' => 'route', 'Account_2/x' => 'route'] as $q => $type) check("valid: $q", call($c, 'classifyQuery', $q)['type'] ?? null, $type);
$bad = ['product_id=0', 'product_id=01', 'product_id=-1', 'product_id=+1', 'product_id=1x', 'product_id=', 'product_id=1.0', 'product_id=1e3', 'product_id= 1', 'product_id=1 ', "product_id=1\n", 'product_id=2147483648', 'product_id=99999999999',
	'product_id[]=1', 'foo=1', 'path=10_11', 'route=product/product', 'product_id=1&path=10', 'category_id=10&category_id=11', '', '/common/home', 'common/home/', 'common//home', 'common/home?x=1', 'common/home&x=1', 'a.b/c', 'a\\b', 'a=b/c', 'a b', "common/home\n"];
foreach ($bad as $q) check('invalid: ' . json_encode($q), call($c, 'classifyQuery', $q), null);
check('invalid: not a string', [call($c, 'classifyQuery', null), call($c, 'classifyQuery', ['product_id=1']), call($c, 'classifyQuery', 1)], [null, null, null]);

echo "\n-- 1.6.3 F2: sequences\n";
$x = req('/moto/enduro/'); check('categories', [$x['route'] ?? $x, $x['get']['path'] ?? null], ['product/category', '10_11']);
$x = req('/tyre.html', 'GET', $np); check('product', [$x['route'] ?? $x, $x['get']['product_id'] ?? null], ['product/product', '1']);
$x = req('/moto/enduro/tyre.html'); check('categories and product', [$x['route'] ?? $x, $x['get']['path'] ?? null, $x['get']['product_id'] ?? null], ['product/product', '10_11', '1']);
$x = req('/heidenau.html'); check('manufacturer', [$x['route'] ?? $x, $x['get']['manufacturer_id'] ?? null], ['product/manufacturer/info', '5']);
$x = req('/about.html'); check('information', [$x['route'] ?? $x, $x['get']['information_id'] ?? null], ['information/information', '4']);
$x = req('/contact/'); check('route keyword', [$x['route'] ?? $x, $x['res'] ?? null], ['information/contact', 'information/contact']);
foreach (['/tyre/moto/' => 'category after product', '/tyre/road.tyre.html' => 'two products', '/moto/heidenau.html' => 'manufacturer after category', '/moto/about.html' => 'information after category',
	'/heidenau/tyre.html' => 'product after manufacturer', '/about/heidenau.html' => 'two entities', '/contact/tyre.html' => 'route and product', '/moto/contact/' => 'category and route',
	'/contact/search/' => 'two routes', '/moto/moto/' => 'the same category twice', '/moto/enduro/moto/' => 'the same category again'] as $uri => $name) {
	foreach (['GET', 'POST'] as $method) { $x = req($uri . '?product_id=1&path=10', $method); check("$name -> 404 ($method)", $x['route'] ?? $x, 'error/not_found'); }
}
// Since 1.8 the records of $bad that are not wrong records of the module are foreign and go to the router of the core.
// Here it is the unmodified one, which reads none of them: still 404. cases_foreign.php has the router with a modification
$rows = []; foreach ($bad as $i => $q) $rows[] = [0, 1, $q, "bad$i"];
foreach ($bad as $i => $q) {
	[$x, $r] = run("/bad$i.html?product_id=1&information_id=4", 'GET', ['seo' => $rows, 'config' => $np]);
	check('record ' . json_encode($q) . ' -> 404, ids of the visitor do not open a page', [$x['route'] ?? $x, $x['res'] ?? null], ['error/not_found', 'error/not_found']);
}
$x = req('/max.html', 'GET', $np, [], [[0,1,'product_id=2147483647','max']]); check('largest id opens', [$x['route'] ?? $x, $x['get']['product_id'] ?? null], ['product/product', '2147483647']);
$x = req('/moto/zzz/?product_id=1'); check('unknown part after a category -> 404 with product_id', $x['route'] ?? $x, 'error/not_found');
$x = req('/moto/enduro/tyre.html/zzz?product_id=1'); check('unknown tail after a product -> 404', $x['route'] ?? $x, 'error/not_found');
$x = req('/zzz?route=product/product&product_id=1'); check('unknown address with GET route -> 404', [$x['route'] ?? $x, $x['res'] ?? null], ['error/not_found', 'error/not_found']);
foreach (['/index.php?route[]=x', '/index.php?route[a][b]=x', '/index.php?_route_[]=x', '/zzz?route[]=product/product&product_id=1'] as $uri) {
	foreach (['GET', 'POST'] as $method) { $x = req($uri, $method, $np); check("$uri: a route sent as an array -> 404 without a redirect ($method)", [$x['route'] ?? $x, $x['res'] ?? null, isset($x['get']['_route_'])], ['error/not_found', 'error/not_found', false]); }
}
$x = req('/tyre.html?route[]=x', 'GET', $np); check('an array route next to an address is dropped by the redirect', $x['redirect'] ?? $x, 'http://shop.test/tyre.html');
$x = req('/tyre.html?route[]=x', 'POST', $np); check('an array route does not replace the page (POST)', [$x['route'] ?? $x, $x['res'] ?? null], ['product/product', 'product/product']);
$x = req('/zzz?manufacturer_id=5'); check('unknown address with manufacturer_id -> 404', $x['route'] ?? $x, 'error/not_found');
$x = req('/zzz?information_id=4', 'POST'); check('unknown address with information_id, POST -> 404', $x['route'] ?? $x, 'error/not_found');
$x = req('/tyre.html?route=account/login', 'POST', $np); check('GET route does not replace the page', [$x['route'] ?? $x, $x['res'] ?? null], ['product/product', 'product/product']);
$x = req('/tyre.html?route=account/login', 'GET', $np); check('GET route is not in the canonical address', $x, ['redirect' => 'http://shop.test/tyre.html', 'status' => 301]);
$x = req('/about.html?product_id=1'); check('product_id of the visitor does not replace the information page', [$x['route'] ?? $x, $x['get']['information_id'] ?? null, $x['get']['product_id'] ?? null], ['information/information', '4', '1']);
$x = req('/heidenau.html?product_id=1&path=10', 'POST'); check('ids of the visitor do not replace the manufacturer', [$x['route'] ?? $x, $x['get']['manufacturer_id'] ?? null], ['product/manufacturer/info', '5']);
$x = req('/moto/?path=99', 'POST'); check('path of the address wins over the path of the visitor', [$x['route'] ?? $x, $x['get']['path'] ?? null], ['product/category', '10']);
$x = req('/tyre.html?product_id=2', 'POST', $np); check('product of the address wins over product_id of the visitor', [$x['route'] ?? $x, $x['get']['product_id'] ?? null], ['product/product', '1']);
$x = req('/moto/?path=99'); check('path of the visitor -> 301 to the category', $x, ['redirect' => 'http://shop.test/moto/', 'status' => 301]);
$x = req('/shina.html', 'POST', $np); check('keyword of other language opens the product', [$x['route'] ?? $x, $x['get']['product_id'] ?? null], ['product/product', '1']);
$x = req('/docs/terms', 'GET', [], [], $whole); check('whole-address keyword with "/" is one record', $x['redirect'] ?? $x, 'http://shop.test/docs%2Fterms.html');
$x = req('/index.php?route=foo/bar&product_id=1&x=1'); check('index.php?route= is not restricted', [$x['route'] ?? $x, $x['get']['x'] ?? null], ['foo/bar', '1']);
$x = req('/index.php?route=product/product/write&product_id=1'); check('index.php action route keeps working', $x['route'] ?? $x, 'product/product/write');

echo "\n-- 1.6.3 F2: an action route with a keyword\n";
$write = [[0,1,'product/product/write','write']];
check('link to the action', link_('product/product/write', 'product_id=1', [], $write), 'http://shop.test/write/?product_id=1');
[$x, $r] = run('/write/?product_id=1', 'POST', ['seo' => $write, 'post' => ['name' => 'A', 'text' => str_repeat('t', 30), 'rating' => '5']]);
check('POST to the keyword opens the action, not the product', [$x['route'] ?? $x, $x['res'] ?? null, $x['get']['product_id'] ?? null], ['product/product/write', 'product/product/write', '1']);
check('POST body is kept', $r->get('request')->post, ['name' => 'A', 'text' => str_repeat('t', 30), 'rating' => '5']);
$x = req('/write/?product_id=1', 'GET', [], [], $write); check('GET to the keyword: no 301', $x['route'] ?? $x, 'product/product/write');
$x = req('/write/?product_id=1', 'GET', [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'], $write); check('XHR to the keyword', $x['route'] ?? $x, 'product/product/write');
$x = req('/product/product/write?product_id=1', 'POST', [], [], $write); check('route address with product_id, POST: the action', [$x['route'] ?? $x, $x['res'] ?? null], ['product/product/write', 'product/product/write']);
$x = req('/product/product/write?product_id=1', 'GET', [], [], $write); check('route address with product_id, GET: 301 to the keyword', $x, ['redirect' => 'http://shop.test/write/?product_id=1', 'status' => 301]);
$x = req('/product/product/write?product_id=1', 'POST'); check('route address without a keyword -> 404, product_id does not open the product', $x['route'] ?? $x, 'error/not_found');
$x = req('/product/product/write?product_id=1&route=product/product', 'POST'); check('GET route does not open it either', $x['route'] ?? $x, 'error/not_found');
foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
	$x = req('/index.php?route=product/product&product_id=1', $method); check("$method old address: no 301", [$x['route'] ?? $x, $x['get']['product_id'] ?? null], ['product/product', '1']);
	$x = req('/information/contact', $method); check("$method route address: no 301", $x['route'] ?? $x, 'information/contact');
}
foreach (['GET', 'HEAD'] as $method) { $x = req('/index.php?route=product/product&product_id=1', $method); check("$method old address: 301", $x['status'] ?? $x, 301); }
$x = req('/index.php?route=product/product&product_id=1', 'GET', [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']); check('XHR old address: same 301 as GET (decision 5)', $x, ['redirect' => 'http://shop.test/moto/enduro/tyre.html', 'status' => 301]);

echo "\n-- 1.6.3 F5: names of parameters in the canonical address\n";
foreach (['/?a%26b=1' => ['a&amp;b' => '1'], '/?a%22b=1' => ['a&quot;b' => '1'], '/?a%3Cb%3E=1' => ['a&lt;b&gt;' => '1'], '/?%26amp%3Bx=1' => ['&amp;amp;x' => '1'], '/?%D1%8F=%D0%B6' => ['я' => 'ж'],
	'/?f%5Ba%26b%5D%5Bc%22d%5D=1' => ['f' => ['a&amp;b' => ['c&quot;d' => '1']]], '/?tracking=x&option_id=7' => ['tracking' => 'x', 'option_id' => '7'],
	'/?q=a%26b' => ['q' => 'a&amp;b'], '/?q=%26amp%3B' => ['q' => '&amp;amp;'], '/?q=a%20b%2Bc' => ['q' => 'a b+c'], '/moto/?a%26b=1&page=2' => ['a&amp;b' => '1', 'page' => '2'],
	'/moto/enduro/tyre.html?a%26b%3Dc=d%26e' => ['a&amp;b=c' => 'd&amp;e'], '/search/?search=a%26b&f%5Bx%26y%5D=1' => ['search' => 'a&amp;b', 'f' => ['x&amp;y' => '1']]] as $uri => $exp) {
	[$n, $x] = follow($uri);
	check("stable without 301: $uri", [$n, params($x)], [0, $exp]);
}
// PHP itself renames these parameters: one 301 to the name PHP uses, then the address is stable
foreach (['/?a%20b=1' => ['a_b' => '1'], '/?f%5B%5D=1&f%5B%5D=2' => ['f' => ['1', '2']]] as $uri => $exp) { [$n, $x] = follow($uri); check("stable after one 301: $uri", [$n, params($x)], [1, $exp]); }
foreach (['/index.php?route=product/category&path=10&a%26b=1' => ['http://shop.test/moto/?a%26b=1', ['a&amp;b' => '1']],
	'/index.php?route=information/contact&f%5Ba%26b%5D%5Bc%22d%5D=1&q=%26amp%3B' => ['http://shop.test/contact/?f%5Ba%26b%5D%5Bc%22d%5D=1&q=%26amp%3B', ['f' => ['a&amp;b' => ['c&quot;d' => '1']], 'q' => '&amp;amp;']],
	'/index.php?route=common/home&%26amp%3Bx=%D0%B6' => ['http://shop.test/?%26amp%3Bx=%D0%B6', ['&amp;amp;x' => 'ж']],
	'/index.php?route=product/product&product_id=1&tracking=a%26b&option_id=7' => ['http://shop.test/moto/enduro/tyre.html?tracking=a%26b&option_id=7', ['tracking' => 'a&amp;b', 'option_id' => '7']]] as $uri => [$location, $exp]) {
	check("301: $uri", req($uri), ['redirect' => $location, 'status' => 301]);
	[$n, $x] = follow($uri);
	check('one 301, then the address is stable and the parameters are the same', [$n, params($x)], [1, $exp]);
}

echo "\n-- the map follows records written to seo_url past the models of the core\n";
// warm(): a request that leaves the map in the cache. Then the table is changed and the next requests use the same table and cache
function warm() { [, $r] = run('/moto/'); return ['db' => $r->get('db'), 'cache' => $r->get('cache')]; }
$o = warm();
[$x, $r] = run('/moto/enduro/tyre.html', 'GET', $o);
check('map from the cache: MAX(seo_url_id) and one check of the address, no map load', [$x['route'] ?? $x, sql($r, 'max'), sql($r, 'verify'), sql($r, 'map'), sql($r, 'fallback'), sql($r, 'all')], ['product/product', 1, 1, 0, 0, 5]);
[$x, $r] = run('/index.php?route=product/product&path=10&product_id=77', 'GET', $o);
check('address without keywords: MAX(seo_url_id) only', [$x['route'] ?? $x, sql($r, 'max'), sql($r, 'verify'), sql($r, 'map')], ['product/product', 1, 0, 0]);
[$x, $r] = run('/nope/', 'GET', $o);
check('unknown address: no check of the map', [$x['route'] ?? $x, sql($r, 'verify'), sql($r, 'map')], ['error/not_found', 0, 0]);

$o = warm(); $o['db']->seo[] = [0,1,'product_id=77','fresh'];
[$x, $r] = run('/moto/fresh.html', 'GET', $o);
check('INSERT: the new keyword opens its page without a redirect', [$x['route'] ?? $x, $x['get']['product_id'] ?? null, sql($r, 'map')], ['product/product', '77', 1]);
$o = warm(); $o['db']->seo[] = [0,1,'product_id=77','fresh'];
[$r, $c] = boot($o); $c->index();
check('INSERT: links get the new keyword at once', $r->get('url')->link('product/product', 'product_id=77'), 'http://shop.test/moto/fresh.html');
check('INSERT: the address without the keyword is redirected to it', run('/index.php?route=product/product&path=10&product_id=77', 'GET', $o)[0], ['redirect' => 'http://shop.test/moto/fresh.html', 'status' => 301]);

$o = warm(); $o['db']->seo[row($o['db'], 'heidenau')][3] = 'heidenau-tyres';
[$x, $r] = run('/heidenau-tyres.html', 'GET', $o);
check('UPDATE of a keyword: the new keyword opens without a redirect', [$x['route'] ?? $x, $x['get']['manufacturer_id'] ?? null, sql($r, 'map')], ['product/manufacturer/info', '5', 1]);
$o = warm(); $o['db']->seo[row($o['db'], 'heidenau')][3] = 'heidenau-tyres';
[$x, $r] = run('/heidenau.html', 'GET', $o);
check('UPDATE of a keyword: the old keyword is 404, the map is built again', [$x['route'] ?? $x, sql($r, 'verify'), sql($r, 'map')], ['error/not_found', 1, 1]);
[$r, $c] = boot($o); $c->index();
check('UPDATE of a keyword: links use the new keyword after that', [$r->get('url')->link('product/manufacturer/info', 'manufacturer_id=5'), sql($r, 'map')], ['http://shop.test/heidenau-tyres.html', 0]);
$o = warm(); $o['db']->seo[row($o['db'], 'heidenau')][3] = 'heidenau-tyres';
check('UPDATE of a keyword: no 301 to the old keyword', run('/index.php?route=product/manufacturer/info&manufacturer_id=5', 'GET', $o)[0], ['redirect' => 'http://shop.test/heidenau-tyres.html', 'status' => 301]);

$o = warm(); $o['db']->seo[row($o['db'], 'about')][2] = 'information_id=8';
[$x, $r] = run('/about.html', 'GET', $o);
check('UPDATE of a query: the keyword opens the new page', [$x['route'] ?? $x, $x['get']['information_id'] ?? null], ['information/information', '8']);

$o = warm(); unset($o['db']->seo[row($o['db'], 'contact')]);
[$x, $r] = run('/contact/', 'GET', $o);
check('DELETE: the keyword is 404', [$x['route'] ?? $x, sql($r, 'map')], ['error/not_found', 1]);
$o = warm(); unset($o['db']->seo[row($o['db'], 'contact')]);
[$x, $r] = run('/index.php?route=information/contact', 'GET', $o);
check('DELETE: the route is not redirected to the deleted keyword', [$x['route'] ?? $x, sql($r, 'map')], ['information/contact', 1]);
$o = warm(); unset($o['db']->seo[row($o['db'], 'contact')]);
[$x, $r] = run('/information/contact', 'GET', $o);
check('DELETE: the address made of the route is 404 as without a keyword', $x['route'] ?? $x, 'error/not_found');
$o = warm(); unset($o['db']->seo[row($o['db'], 'moto')]);
[$x, $r] = run('/moto/enduro/tyre.html', 'GET', $o);
check('DELETE of a category keyword: the product address with it is 404', $x['route'] ?? $x, 'error/not_found');

$o = warm(); $o['db']->seo[] = [0,2,'information_id=9','uber'];
[$x, $r] = run('/uber.html', 'GET', $o);
check('a new keyword of another language builds the map once', sql($r, 'map'), 1);
[$x, $r] = run('/uber.html', 'GET', $o);
check('a keyword of another language is not a reason to build the map again', [sql($r, 'map'), sql($r, 'fallback')], [0, 1]);
$o = warm(); $map = $o['cache']->d['seo_pro.0.1']; unset($map['max_id']); $o['cache']->d['seo_pro.0.1'] = $map;
[$x, $r] = run('/moto/', 'GET', $o);
check('a map cached by an older version is built again', [$x['route'] ?? $x, sql($r, 'map'), isset($o['cache']->d['seo_pro.0.1']['max_id'])], ['product/category', 1, true]);
[$x, $r] = run('/moto/', 'GET', $o);
check('unchanged table: the map is not built again', [sql($r, 'map'), sql($r, 'max'), sql($r, 'verify')], [0, 1, 1]);

echo "\n-- the keywords of the map are read by groups\n";
$o = warm(); $o['cache']->gets = [];
[$x, $r] = run('/moto/enduro/tyre.html', 'GET', $o);
$read = array_values(array_unique(preg_grep('~^seo_pro\.0\.1\.k\.~', $o['cache']->gets)));
$need = array_values(array_unique(array_map(fn($k) => Seo_pro_cache::keywordKey(0, 1, $k), ['moto', 'enduro', 'tyre']))); sort($read); sort($need);
check('a warm request reads only the groups of the keywords of its address', [$x['route'] ?? $x, $read, sql($r, 'map')], ['product/product', $need, 0]);
check('every group carries the gen of its map', count(array_filter(map_keys(0, 1), fn($k) => $k === 'seo_pro.0.1' || ($o['cache']->d[$k]['gen'] ?? null) === $o['cache']->d['seo_pro.0.1']['gen'])), 1 + Seo_pro_cache::KEYWORD_GROUPS);
$o = warm(); $k = Seo_pro_cache::keywordKey(0, 1, 'moto'); $o['cache']->d[$k]['gen'] = 'other';
[$x, $r] = run('/moto/', 'GET', $o);
check('a group of another build of the map: the map is built again once', [$x['route'] ?? $x, sql($r, 'map'), $o['cache']->d[$k]['gen'] === $o['cache']->d['seo_pro.0.1']['gen']], ['product/category', 1, true]);
$o = warm(); unset($o['cache']->d[Seo_pro_cache::keywordKey(0, 1, 'moto')]);
[$x, $r] = run('/moto/', 'GET', $o);
check('a missing group (evicted, expired): the map is built again once', [$x['route'] ?? $x, sql($r, 'map'), isset($o['cache']->d[Seo_pro_cache::keywordKey(0, 1, 'moto')])], ['product/category', 1, true]);
$o = warm(); $map = $o['cache']->d['seo_pro.0.1']; $o['cache']->d['seo_pro.0.1'] = ['max_id' => $map['max_id'], 'foreign' => false, 'keywords' => map_keywords($o['cache'], 0, 1), 'queries' => $map['queries']];
[$x, $r] = run('/moto/', 'GET', $o);
check('a map of 1.8 (every keyword under one key) is built again', [$x['route'] ?? $x, sql($r, 'map'), isset($o['cache']->d['seo_pro.0.1']['gen']), isset($o['cache']->d['seo_pro.0.1']['keywords'])], ['product/category', 1, true, false]);
[$x, $r] = run('/moto/', 'GET', $o);
check('after the rebuild of a group: no further build', sql($r, 'map'), 0);
$o = warm(); $o['cache']->gets = [];
$r = run('/', 'GET', $o)[1]; $r->get('url')->link('product/category', 'path=10'); $r->get('url')->link('information/information', 'information_id=4');
check('links of categories and pages read the map, not the groups of keywords', [count(preg_grep('~^seo_pro\.0\.1\.k\.~', $o['cache']->gets)), in_array('seo_pro.0.1', $o['cache']->gets, true)], [0, true]);

echo "\nnotices: {$GLOBALS['notices']}, failed: $fail\n";
if ($fail > 0 || $GLOBALS['notices'] > 0) http_response_code(500);
else echo "seo_pro cases finished $run_id\n";
$done = true;
