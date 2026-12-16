<?php
/**
 * Evoro's contact details, in one place for the footer (tools/lib/footer.php) and the Contact page
 * (tools/lib/pages.php). Given by the client on 2026-11-25.
 */

/** @return array{address: string, maps: string, office: string, mobile: string, tel: string, whatsapp: string, email: string} */
function evoro_contact_details(): array {
	$address = 'No. 76/6, Jayamawatha, Maps, Piliyandala';
	return [
		'address'  => $address,
		'maps'     => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address . ', Sri Lanka' ),
		'office'   => '076 864 5760',
		'mobile'   => '076 864 5760',
		'tel'      => 'tel:+94768645760',
		'whatsapp' => 'https://wa.me/94768645760',
		'email'    => 'info@evoro.lk',
	];
}
