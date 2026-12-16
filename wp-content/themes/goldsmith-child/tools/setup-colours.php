<?php
/**
 * Dot colours for Evoro's Colour terms (shown on product cards). Only fills colours that have none, and
 * applies once; after that the client sets them on Products → Attributes → Colour. --force re-applies
 * (still never overwrites a colour already set).
 * Run: php tools/setup-colours.php   (from the child theme folder)
 */
require __DIR__ . '/bootstrap.php';
evoro_tool_boot();
evoro_apply_once( 'setup-colours' );

$set = evoro_seed_colour_hexes( [
	'Navy'  => '#1B2236',
	'Ivory' => '#F5EFE3',
	'Sand'  => '#D8C3A0',
	'Black' => '#111111',
	'White' => '#FFFFFF',
] );
evoro_log( "Colour dots: {$set} set" );

evoro_mark_applied( 'setup-colours' );
