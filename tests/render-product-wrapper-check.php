<?php
// existing-checked: tests/print-visibility-check.php - it covers mayPrint and stock only; this checks the renderer's product wrapper.
// Run: php tests/render-product-wrapper-check.php
// Each catalog product's blocks share one .folio-product wrapper (so print columns keep it whole);
// the price list stays a bare table with no wrapper.
define('ABSPATH', '/');
define('FOLIO_DIR', dirname(__DIR__) . '/');
function get_option($k, $d = false) { return $d; }
function __($s) { return $s; }
function _n($s, $p, $n) { return 1 === $n ? $s : $p; }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_url($s) { return (string) $s; }
function sanitize_html_class($s) { return preg_replace('/[^A-Za-z0-9_-]/', '', (string) $s); }
foreach (['Document/Block', 'Document/Document', 'Service/Texts', 'Service/Settings', 'Render/HtmlRenderer'] as $f) {
    require FOLIO_DIR . "src/$f.php";
}
use Folio\Document\Block;
use Folio\Document\Document;

$r       = new Folio\Render\HtmlRenderer(new Folio\Service\Settings());
$product = static fn (int $id) => [
    Block::of(Block::HEADING, ['text' => "P$id", 'product_id' => $id]),
    Block::of(Block::FIELDS, ['product_id' => $id, 'pairs' => [['key' => 'sku', 'label' => 'SKU', 'value' => "S$id"]]]),
];
$fail = 0;

$html = $r->render(new Document('Cat', 'catalog', [Block::of(Block::HEADER, ['title' => 'Cat']), ...$product(1), ...$product(2), Block::of(Block::FOOTER)]));
$ok   = 2 === substr_count($html, '<div class="folio-product">')
    && 1 === preg_match('~<div class="folio-product">\s*<h2[^>]*>P1</h2>\s*<dl.*?S1.*?</dl>\s*</div>\s*<div class="folio-product">\s*<h2[^>]*>P2</h2>\s*<dl.*?S2.*?</dl>\s*</div>\s*<footer~s', $html);
echo 'catalog: each product wrapped whole, footer outside: ', $ok ? 'yes' : "no\n$html", "\n";
$fail += $ok ? 0 : 1;

$html = $r->render(new Document('PL', 'pricelist', [
    Block::of(Block::FIELDS, ['role' => 'columns', 'columns' => [['key' => 'name', 'label' => 'Product']]]),
    Block::of(Block::ROW, ['product_id' => 1, 'cells' => ['name' => 'P1']]),
    Block::of(Block::ROW, ['product_id' => 2, 'cells' => ['name' => 'P2']]),
    Block::of(Block::FOOTER),
]));
$ok = ! str_contains($html, 'folio-product') && 1 === preg_match('~</tbody></table>\s*<footer~', $html);
echo 'price list: no wrapper, table closed before footer: ', $ok ? 'yes' : "no\n$html", "\n";
$fail += $ok ? 0 : 1;

echo $fail ? "FAIL ($fail)\n" : "PASS\n";
exit($fail ? 1 : 0);
