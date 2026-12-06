/**
 * Settings page: repeaters of the term rules and the path rules, URL test,
 * save bar; log: confirmation before deleting the statistics.
 *
 * In each list the first matching rule wins, so the order of the rows is the
 * order of precedence. The form posts the rows in that order; their keys only tell
 * them apart, so moving a row never renames its fields.
 */
jQuery( function ( $ ) {
	$( '[data-confirm]' ).on( 'click', function () {
		return window.confirm( $( this ).data( 'confirm' ) );
	} );

	var $form = $( '#sc404-settings' );

	if ( ! $form.length ) {
		return;
	}

	var $lists = $form.find( '.sc404-rules' );
	var $status = $form.find( '.sc404-status' );
	var $discard = $form.find( '.sc404-discard' );
	var $result = $form.find( '.sc404-result' );
	var savedStatus = $status.text();
	var newKeys = 0;
	var timer;
	var request;

	/**
	 * Form data without the test URL, which is not a setting.
	 *
	 * @return {string} Serialized form.
	 */
	function settingsState() {
		return $form.find( ':input' ).not( '#sc404-test-url' ).serialize();
	}

	var initial = settingsState();

	/**
	 * Disable the arrows that lead nowhere, show the empty state and update
	 * the save bar.
	 */
	function refresh() {
		var dirty = settingsState() !== initial;

		$lists.each( function () {
			var $rows = $( this ).children();
			var last = $rows.length - 1;

			$rows.each( function ( index ) {
				$( this ).find( '.sc404-up' ).prop( 'disabled', 0 === index );
				$( this ).find( '.sc404-down' ).prop( 'disabled', last === index );
			} );

			$( this ).closest( '.sc404-card' ).find( '.sc404-empty' ).prop( 'hidden', last >= 0 );
		} );

		$status.toggleClass( 'is-dirty', dirty ).text( dirty ? $status.data( 'dirty' ) : savedStatus );
		$discard.prop( 'hidden', ! dirty );
	}

	/**
	 * Test the URL and check the regular expressions on the server, with the
	 * unsaved values, after typing has paused.
	 */
	function test() {
		clearTimeout( timer );
		timer = setTimeout( function () {
			if ( request ) {
				request.abort();
			}

			var data = $form.serializeArray();

			data.push( { name: 'action', value: 'shawesome_c404_test' } );
			data.forEach( function ( field ) {
				// A path without a scheme always starts at the root.
				if ( 'test_url' === field.name && field.value && ! /^[a-z][a-z0-9+.-]*:\/\//i.test( field.value ) ) {
					field.value = '/' + field.value.replace( /^\/+/, '' );
				}
			} );

			request = $.post( $form.data( 'ajax-url' ), $.param( data ) ).done( function ( response ) {
				if ( ! response.success ) {
					return;
				}

				$result.text( response.data.result );
				$lists.each( function () {
					var invalid = response.data.invalid[ $( this ).data( 'name' ) ] || [];

					$( this ).children().each( function () {
						markInvalid( $( this ), -1 !== invalid.indexOf( String( $( this ).data( 'key' ) ) ) );
					} );
				} );
			} );
		}, 300 );
	}

	/**
	 * Mark a rule as invalid: color, message linked to its field, and an
	 * announcement when the rule becomes invalid.
	 *
	 * @param {jQuery}  $row    Rule.
	 * @param {boolean} invalid Whether the rule is invalid.
	 */
	function markInvalid( $row, invalid ) {
		var $error = $row.find( '.sc404-rule__error' );
		var $field = $row.find( 'input.code' );

		if ( invalid && ! $row.hasClass( 'is-invalid' ) ) {
			wp.a11y.speak( $error.text() );
		}

		$row.toggleClass( 'is-invalid', invalid );
		$error.prop( 'hidden', ! invalid );
		$field.attr( 'aria-invalid', String( invalid ) );
		if ( invalid ) {
			$field.attr( 'aria-describedby', $error.attr( 'id' ) );
		} else {
			$field.removeAttr( 'aria-describedby' );
		}
	}

	/**
	 * Announce the new position of a moved rule.
	 *
	 * @param {jQuery} $row Moved rule.
	 */
	function announcePosition( $row ) {
		wp.a11y.speak( String( $form.data( 'moved' ) ).replace( '%1$s', $row.index() + 1 ).replace( '%2$s', $row.siblings().length + 1 ) );
	}

	/**
	 * Add an empty rule.
	 *
	 * @param {jQuery} $list   List of rules.
	 * @param {string} pattern Pattern to fill in.
	 * @return {jQuery} The new row.
	 */
	function addRule( $list, pattern ) {
		newKeys++;

		var template = document.getElementById( $list.data( 'template' ) );
		var $row = $( template.innerHTML.trim().split( '__key__' ).join( 'new' + newKeys ) );

		$row.find( 'input[type="text"]' ).val( pattern );
		$list.append( $row );

		return $row;
	}

	/**
	 * Keep the focus in a row after moving it, as an arrow can get disabled.
	 *
	 * @param {jQuery} $row    Moved row.
	 * @param {jQuery} $button Pressed arrow.
	 */
	function focusArrow( $row, $button ) {
		( $button.prop( 'disabled' ) ? $row.find( '.sc404-up, .sc404-down' ).not( ':disabled' ) : $button ).first().trigger( 'focus' );
	}

	$form.find( '[data-add]' ).on( 'click', function () {
		var $row = addRule( $( '#' + $( this ).data( 'add' ) ), '' );

		refresh();
		$row.find( 'input:checked, select' ).first().trigger( 'focus' );
	} );

	$lists.on( 'click', '.sc404-remove', function () {
		var $card = $( this ).closest( '.sc404-card' );

		$( this ).closest( 'li' ).remove();
		refresh();
		test();
		$card.find( '[data-add]' ).trigger( 'focus' );
	} );

	$lists.on( 'click', '.sc404-up, .sc404-down', function () {
		var $row = $( this ).closest( 'li' );

		if ( $( this ).hasClass( 'sc404-up' ) ) {
			$row.insertBefore( $row.prev() );
		} else {
			$row.insertAfter( $row.next() );
		}

		refresh();
		test();
		focusArrow( $row, $( this ) );
		announcePosition( $row );
	} );

	$lists.on( 'change', 'input[type="radio"]', function () {
		var regex = 'regex' === this.value;

		$( this ).closest( 'li' ).toggleClass( 'is-regex', regex ).find( 'input[type="text"]' ).attr( 'placeholder', regex ? '^/(sale|offers)/' : 'shop/sale' );
	} );

	$lists.sortable( {
		axis: 'y',
		handle: '.sc404-handle',
		forcePlaceholderSize: true,
		stop: function () {
			refresh();
			test();
		}
	} );

	$form.on( 'input change', ':input', function () {
		refresh();
		test();
	} );

	// A rule handed over from the log stays unsaved until it is saved.
	if ( $form.data( 'prefill-rule' ) ) {
		addRule( $( '#sc404-rules' ), String( $form.data( 'prefill-rule' ) ) ).find( 'select' ).trigger( 'focus' );
	}

	refresh();

	if ( $( '#sc404-test-url' ).val() ) {
		test();
	}
} );
