/* global jQuery, obmProductEditor */
jQuery( function ( $ ) {
	'use strict';

	const $type = $( '#product-type' );
	const $box = $( '#woocommerce-product-data' );

	/**
	 * WooCommerce toggles fields by exact product type, so let the book types follow the types they build on.
	 */
	function followCoreTypes() {
		$box.find( '.show_if_simple' ).addClass( 'show_if_book' );
		$box.find( '.hide_if_simple' ).addClass( 'hide_if_book' );
		$box.find( '.show_if_variable' ).addClass( 'show_if_book_variable' );
		$box.find( '.hide_if_variable' ).addClass( 'hide_if_book_variable' );
	}

	/**
	 * Name WooCommerce's identifier field ISBN on books.
	 */
	function labelIsbn() {
		const isBook = /^book/.test( $type.val() );
		$box.find( 'label[for^="_global_unique_id"], label[for^="variable_global_unique_id"]' ).each( function () {
			const $label = $( this );
			if ( undefined === $label.data( 'obm-label' ) ) {
				$label.data( 'obm-label', $label.html() );
			}
			$label.html( isBook ? $( '<span>' ).text( obmProductEditor.isbn ) : $label.data( 'obm-label' ) );
		} );
	}

	function refresh() {
		followCoreTypes();
		labelIsbn();
		const type = $type.val();
		if ( /^book/.test( type ) ) {
			$box.find( '.enable_variation' ).toggle( 'book_variable' === type );
		}
	}

	/**
	 * WooCommerce ticks "Used for variations" for its own variable products only. Do the same once for "Format".
	 */
	function useNewFormatForVariations() {
		$box.find( '.woocommerce_attribute[data-taxonomy="pa_format"]' ).each( function () {
			const $row = $( this );
			if ( 'book_variable' === $type.val() && ! $row.data( 'obm-seen' ) ) {
				$row.find( '.enable_variation input[type="checkbox"]' ).prop( 'checked', true ).trigger( 'change' );
			}
			$row.data( 'obm-seen', true );
		} );
	}

	refresh();
	// Saved rows keep the choice that was made.
	$box.find( '.woocommerce_attribute' ).data( 'obm-seen', true );
	$type.on( 'change', labelIsbn ).trigger( 'change' );
	$( document.body ).on( 'woocommerce_added_attribute', function () {
		refresh();
		useNewFormatForVariations();
	} );
	$box.on( 'woocommerce_variations_loaded woocommerce_variations_added', refresh );
	$( document ).on( 'ajaxComplete', function ( event, xhr, settings ) {
		if ( /action=woocommerce_(add_attribute|save_attributes|load_variations)/.test( String( settings.data ) ) ) {
			refresh();
		}
	} );

	$box.on( 'click', '.obm-add-row', function () {
		const $repeater = $( this ).closest( '.obm-repeater' );
		const $row = $( $repeater.find( 'template' )[ 0 ].content.firstElementChild.cloneNode( true ) );
		$repeater.find( '.obm-rows' ).append( $row );
		$row.find( 'input[type="text"], textarea' ).first().trigger( 'focus' );
	} );

	$box.on( 'click', '.obm-remove-row', function () {
		const $repeater = $( this ).closest( '.obm-repeater' );
		$( this ).closest( '.obm-row' ).remove();
		$repeater.find( '.obm-add-row' ).trigger( 'focus' );
	} );
} );
