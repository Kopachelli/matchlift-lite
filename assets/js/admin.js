/* global jQuery, MatchLiftAdmin */
( function ( $ ) {
	'use strict';

	var A = window.MatchLiftAdmin || {};
	var S = A.strings || {};

	function notify( message, ok ) {
		var cls = ok ? 'ml-ok' : 'ml-err';
		$( '#matchlift-notice' ).html( '<div class="' + cls + '">' + message + '</div>' );
		if ( ok ) {
			setTimeout( function () { $( '#matchlift-notice' ).empty(); }, 3500 );
		}
	}

	function post( action, data ) {
		data = data || {};
		data.action = action;
		data.nonce = A.nonce;
		return $.post( A.ajaxUrl, data );
	}

	// Toggle a campaign on/off.
	$( document ).on( 'change', '.matchlift-toggle', function () {
		var $el = $( this );
		var id = $el.data( 'campaign-id' );
		var enabled = $el.is( ':checked' );
		$el.prop( 'disabled', true );
		post( 'matchlift_toggle_campaign', { campaign_id: id, enabled: enabled ? 1 : 0 } )
			.done( function ( res ) {
				if ( res && res.success ) {
					notify( S.saved || 'Saved.', true );
				} else {
					$el.prop( 'checked', ! enabled );
					notify( ( res && res.message ) || S.error, false );
				}
			} )
			.fail( function () {
				$el.prop( 'checked', ! enabled );
				notify( S.error, false );
			} )
			.always( function () { $el.prop( 'disabled', false ); } );
	} );

	// Select all.
	$( document ).on( 'change', '#matchlift-check-all', function () {
		$( '.matchlift-row-check' ).prop( 'checked', $( this ).is( ':checked' ) );
	} );

	// Bulk apply.
	$( '#matchlift-bulk-apply' ).on( 'click', function () {
		var action = $( '#matchlift-bulk-action' ).val();
		var ids = $( '.matchlift-row-check:checked' ).map( function () { return $( this ).val(); } ).get();
		if ( action === '-1' || ! ids.length ) {
			notify( S.bulkSelect || 'Select an action and at least one campaign.', false );
			return;
		}
		var $btn = $( this ).prop( 'disabled', true );
		post( 'matchlift_bulk', { bulk_action: action, campaign_ids: ids } )
			.done( function ( res ) {
				if ( res && res.success ) {
					$( '.matchlift-row-check:checked' ).each( function () {
						var id = $( this ).val();
						$( '.matchlift-toggle[data-campaign-id="' + id + '"]' ).prop( 'checked', action === 'enable' );
					} );
					notify( res.message || S.saved, true );
				} else {
					notify( ( res && res.message ) || S.error, false );
				}
			} )
			.fail( function () { notify( S.error, false ); } )
			.always( function () { $btn.prop( 'disabled', false ); } );
	} );

	// Search (debounced) + pagination re-fetch.
	var searchTimer = null;
	$( '#matchlift-search' ).on( 'input', function () {
		clearTimeout( searchTimer );
		var term = $( this ).val();
		searchTimer = setTimeout( function () { loadCampaigns( 1, term ); }, 350 );
	} );

	$( document ).on( 'click', '#matchlift-pagination button', function () {
		var page = $( this ).data( 'page' );
		loadCampaigns( page, $( '#matchlift-search' ).val() );
	} );

	function loadCampaigns( page, search ) {
		var $rows = $( '#matchlift-rows' );
		$rows.css( 'opacity', 0.5 );
		post( 'matchlift_get_campaigns', { page: page, search: search } )
			.done( function ( res ) {
				if ( ! res || ! res.success ) { notify( S.error, false ); return; }
				renderRows( res.data.campaigns );
				renderPagination( res.data.pagination );
			} )
			.fail( function () { notify( S.error, false ); } )
			.always( function () { $rows.css( 'opacity', 1 ); } );
	}

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function renderRows( campaigns ) {
		var $rows = $( '#matchlift-rows' ).empty();
		if ( ! campaigns.length ) {
			$rows.append( '<tr><td colspan="4" class="matchlift-empty">' + esc( S.noForms || 'No forms.' ) + '</td></tr>' );
			return;
		}
		campaigns.forEach( function ( c ) {
			var checked = c.enabled ? 'checked' : '';
			var html = '' +
				'<tr data-campaign-id="' + c.id + '">' +
					'<th scope="row" class="check-column"><input type="checkbox" class="matchlift-row-check" value="' + c.id + '"></th>' +
					'<td class="matchlift-col-title"><a href="' + esc( c.editLink ) + '"><strong>' + esc( c.title || '(no title)' ) + '</strong></a>' +
						'<div class="row-actions"><span class="matchlift-id">#' + c.id + '</span></div></td>' +
					'<td class="matchlift-col-status"><label class="matchlift-switch">' +
						'<input type="checkbox" class="matchlift-toggle" data-campaign-id="' + c.id + '" ' + checked + '>' +
						'<span class="matchlift-slider"></span></label></td>' +
					'<td class="matchlift-col-mult">' + multCell() + '</td>' +
				'</tr>';
			$rows.append( html );
		} );
	}

	function multCell() {
		if ( A.isPro ) { return ''; }
		return '<a class="matchlift-pro-hint" href="' + esc( A.upgradeUrl ) + '" target="_blank" rel="noopener">Per-campaign &rarr; Pro</a>';
	}

	function renderPagination( p ) {
		var $p = $( '#matchlift-pagination' ).empty();
		if ( ! p || p.pages <= 1 ) { return; }
		for ( var i = 1; i <= p.pages; i++ ) {
			var cls = i === p.current_page ? 'button current' : 'button';
			$p.append( '<button class="' + cls + '" data-page="' + i + '">' + i + '</button>' );
		}
	}

	// Save global settings.
	$( '#matchlift-save-settings' ).on( 'click', function () {
		var $btn = $( this ).prop( 'disabled', true );
		var settings = {
			enabled: $( '#matchlift-settings-form [name="enabled"]' ).is( ':checked' ) ? 1 : 0,
			multiplier: $( '#matchlift-multiplier' ).val(),
			currency_symbol: $( '#matchlift-currency' ).val(),
			debug: $( '#matchlift-settings-form [name="debug"]' ).is( ':checked' ) ? 1 : 0
		};
		post( 'matchlift_save_settings', { settings: settings } )
			.done( function ( res ) {
				notify( ( res && res.message ) || ( res && res.success ? S.saved : S.error ), !! ( res && res.success ) );
			} )
			.fail( function () { notify( S.error, false ); } )
			.always( function () { $btn.prop( 'disabled', false ); } );
	} );

}( jQuery ) );
