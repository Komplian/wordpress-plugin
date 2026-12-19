/**
 * The Komplian form and Komplian calendar blocks in the editor.
 *
 * Plain JavaScript on WordPress's own globals, with no build step: what the
 * directory publishes is what runs. The page itself is drawn by PHP (the same
 * function as the shortcodes) and by Komplian's embed scripts.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var Placeholder = wp.components.Placeholder;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ExternalLink = wp.components.ExternalLink;
	var useRef = wp.element.useRef;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;

	var data = window.komplianEditor || { connected: false, settingsUrl: '', forms: [], calendars: [] };

	var KINDS = {
		form: {
			list: data.forms || [],
			title: __( 'Komplian form', 'komplian-sales-os-connector' ),
			pick: __( 'Form', 'komplian-sales-os-connector' ),
			none: __( 'Your workspace has no published forms yet. Publish one in Komplian, then come back.', 'komplian-sales-os-connector' ),
			button: __( 'Contact us', 'komplian-sales-os-connector' ),
			icon: 'feedback'
		},
		calendar: {
			list: data.calendars || [],
			title: __( 'Komplian calendar', 'komplian-sales-os-connector' ),
			pick: __( 'Calendar', 'komplian-sales-os-connector' ),
			none: __( 'Your workspace has no booking calendars yet. Create one in Komplian, then come back.', 'komplian-sales-os-connector' ),
			button: __( 'Book a time', 'komplian-sales-os-connector' ),
			icon: 'calendar-alt'
		}
	};

	function controls( kind, attributes, setAttributes ) {
		var meta = KINDS[ kind ];
		var options = [ { value: '', label: __( 'Choose…', 'komplian-sales-os-connector' ) } ].concat(
			meta.list.map( function ( item ) {
				return { value: item.slug, label: item.label };
			} )
		);
		var children = [
			el( SelectControl, {
				key: 'slug',
				label: meta.pick,
				value: attributes.slug,
				options: options,
				onChange: function ( slug ) {
					setAttributes( { slug: slug } );
				},
				__nextHasNoMarginBottom: true
			} ),
			el( SelectControl, {
				key: 'display',
				label: __( 'How it shows', 'komplian-sales-os-connector' ),
				value: attributes.display,
				options: [
					{ value: 'inline', label: __( 'In the page', 'komplian-sales-os-connector' ) },
					{ value: 'button', label: __( 'A button that opens it over the page', 'komplian-sales-os-connector' ) }
				],
				onChange: function ( display ) {
					setAttributes( { display: display } );
				},
				__nextHasNoMarginBottom: true
			} )
		];
		if ( attributes.display === 'button' ) {
			children.push(
				el( TextControl, {
					key: 'label',
					label: __( 'Button text', 'komplian-sales-os-connector' ),
					value: attributes.label,
					placeholder: meta.button,
					onChange: function ( label ) {
						setAttributes( { label: label } );
					},
					__nextHasNoMarginBottom: true
				} )
			);
		}
		return children;
	}

	function edit( kind ) {
		return function ( props ) {
			var meta = KINDS[ kind ];
			var attributes = props.attributes;
			var blockProps = useBlockProps();
			// The preview as tall as the page inside says it is (the same message the embed scripts read).
			var frameRef = useRef( null );
			var heightState = useState( null );
			var height = heightState[ 0 ];
			var setHeight = heightState[ 1 ];
			useEffect( function () {
				var frame = frameRef.current;
				if ( ! frame ) {
					return undefined;
				}
				var view = frame.ownerDocument.defaultView;
				function onMessage( event ) {
					var message = event.data;
					if ( event.source !== frame.contentWindow || ! message || message.type !== 'komplian-' + kind + ':height' ) {
						return;
					}
					setHeight( Math.max( 240, Math.min( 2400, Number( message.height ) || 0 ) ) );
				}
				view.addEventListener( 'message', onMessage );
				return function () {
					view.removeEventListener( 'message', onMessage );
				};
			} );
			var chosen = meta.list.filter( function ( item ) {
				return item.slug === attributes.slug;
			} )[ 0 ];
			var body;

			if ( ! data.connected ) {
				body = el(
					'p',
					null,
					__( 'Connect this site to Komplian first (Settings → Komplian).', 'komplian-sales-os-connector' ),
					data.settingsUrl ? ' ' : null,
					data.settingsUrl ? el( ExternalLink, { href: data.settingsUrl }, __( 'Open the settings', 'komplian-sales-os-connector' ) ) : null
				);
			} else if ( ! meta.list.length ) {
				body = el( 'p', null, meta.none );
			} else if ( chosen && attributes.display !== 'button' && data.preview && data.preview[ kind ] ) {
				// The page itself, as visitors will see it; clicks go to the block, not into the preview.
				var src = data.preview[ kind ] + encodeURIComponent( chosen.slug ) + '?embed=inline' + ( data.language ? '&kp_lang=' + data.language : '' );
				return el(
					'div',
					blockProps,
					el(
						InspectorControls,
						null,
						el( PanelBody, { title: meta.title }, controls( kind, attributes, props.setAttributes ) )
					),
					el( 'iframe', {
						ref: frameRef,
						src: src,
						title: chosen.label,
						loading: 'lazy',
						tabIndex: -1,
						style: { width: '100%', height: ( height || ( kind === 'calendar' ? 640 : 560 ) ) + 'px', border: 0, pointerEvents: 'none', display: 'block' }
					} )
				);
			} else if ( chosen ) {
				body = el(
					'p',
					null,
					attributes.display === 'button'
						? el( 'span', { className: 'wp-block-button__link wp-element-button' }, attributes.label || meta.button )
						: el( 'strong', null, chosen.label )
				);
			} else {
				body = el( 'div', { style: { minWidth: '260px' } }, controls( kind, attributes, props.setAttributes ) );
			}

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el( PanelBody, { title: meta.title }, data.connected && meta.list.length ? controls( kind, attributes, props.setAttributes ) : null )
				),
				el( Placeholder, { icon: meta.icon, label: meta.title }, body )
			);
		};
	}

	Object.keys( KINDS ).forEach( function ( kind ) {
		registerBlockType( 'komplian/' + kind, {
			edit: edit( kind ),
			save: function () {
				return null;
			}
		} );
	} );
}( window.wp ) );
