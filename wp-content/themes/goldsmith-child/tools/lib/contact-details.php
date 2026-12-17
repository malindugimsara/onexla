<?php
/**
 * ONEXLA contact details, shared by the footer and Contact page.
 */

/** @return array{address: string, maps: string, office: string, mobile: string, tel: string, whatsapp: string, email: string} */
function evoro_contact_details(): array {
	$address = '140/1, Moratuwa Road, Piliyandala';
	return [
		'address'  => $address,
		'maps'     => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address . ', Sri Lanka' ),
		'office'   => '0112 617 664',
		'mobile'   => '077 434 1227',
		'tel'      => 'tel:+94774341227',
		'whatsapp' => 'https://wa.me/94774341227?text=' . rawurlencode( 'Hello ONEXLA, I would like to inquire about HETXA ERP / POS devices.' ),
		'email'    => 'info@onexla.com',
	];
}
