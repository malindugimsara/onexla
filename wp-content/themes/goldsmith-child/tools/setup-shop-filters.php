<?php
/**
 * Shop pages (2026-12-02): no Size or Colour chips in the Fast Filters bar (Goldsmith option shop_fast_filter_terms);
 * Best sellers, On sale and In stock stay. Running it again changes nothing.
 * Run: php tools/setup-shop-filters.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();

evoro_set_goldsmith( [ 'shop_fast_filter_terms' => [] ] );
evoro_log( 'Fast filters: Size and Colour chips off' );
evoro_log( 'Done' );
