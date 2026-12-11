/**
 * Aegis admin charts: an area line with gridlines, a hover tooltip, metric tabs and a summary row.
 *
 * window.aegisChart.render( element, {
 *     labels: [ '2026-01-01' ],
 *     series: [ { label: 'Views', values: [ 12 ] } ],
 *     ariaLabel: 'Views per day',
 *     text: { total: 'Total', average: 'Daily average', peak: 'Peak' },
 * } );
 *
 * Labels are days (YYYY-MM-DD). The reader can group them by week or month and open the
 * figures as a table.
 *
 * window.aegisChart.period( element, { from, to, text, onChange( from, to, days ) } );
 */
( () => {
	const SVG = 'http://www.w3.org/2000/svg';
	const HEIGHT = 240;
	const PAD = { top: 44, right: 12, bottom: 28, left: 44 };
	let uid = 0;

	const number = new Intl.NumberFormat( document.documentElement.lang || [] );
	const compact = new Intl.NumberFormat(
		document.documentElement.lang || [],
		{
			notation: 'compact',
		}
	);

	const day = ( label ) => {
		const parts = /^(\d{4})-(\d{2})-(\d{2})$/.exec( label );
		if ( ! parts ) {
			return String( label );
		}
		return new Intl.DateTimeFormat( document.documentElement.lang || [], {
			month: 'short',
			day: 'numeric',
			timeZone: 'UTC',
		} ).format( Date.UTC( parts[ 1 ], parts[ 2 ] - 1, parts[ 3 ] ) );
	};

	// A round number at or above the peak, so the four gridlines read cleanly.
	const ceiling = ( peak ) => {
		const raw = Math.max( 1, peak / 4 );
		const power = Math.pow( 10, Math.floor( Math.log10( raw ) ) );
		const step = [ 1, 2, 2.5, 5, 10 ].find( ( m ) => m * power >= raw );
		return Math.ceil( step * power ) * 4;
	};

	const iso = ( date ) =>
		[
			date.getFullYear(),
			String( date.getMonth() + 1 ).padStart( 2, '0' ),
			String( date.getDate() ).padStart( 2, '0' ),
		].join( '-' );

	// The first day of the week or month a day belongs to.
	const bucket = ( label, group ) => {
		if ( group === 'month' ) {
			return label.slice( 0, 7 ) + '-01';
		}
		if ( group === 'week' ) {
			const date = new Date( label + 'T00:00:00' );
			date.setDate( date.getDate() - ( ( date.getDay() + 6 ) % 7 ) );
			return iso( date );
		}
		return label;
	};

	const named = ( label, group ) => {
		if ( group !== 'month' ) {
			return day( label );
		}
		return new Intl.DateTimeFormat( document.documentElement.lang || [], {
			month: 'short',
			year: 'numeric',
			timeZone: 'UTC',
		} ).format( Date.parse( label ) );
	};

	const el = ( tag, className, text ) => {
		const node = document.createElement( tag );
		node.className = className;
		if ( text !== undefined ) {
			node.textContent = text;
		}
		return node;
	};

	const svg = ( tag, attributes ) => {
		const node = document.createElementNS( SVG, tag );
		Object.entries( attributes ).forEach( ( [ key, value ] ) =>
			node.setAttribute( key, value )
		);
		return node;
	};

	function render( host, options ) {
		const labels = options.labels || [];
		const series = options.series || [];
		const text = options.text || {};
		if ( ! host || ! labels.length || ! series.length ) {
			return;
		}

		let current = 0;
		let active = -1;
		// A year of single days is unreadable, so long periods start grouped.
		let group = 'day';
		if ( labels.length > 200 ) {
			group = 'month';
		} else if ( labels.length > 100 ) {
			group = 'week';
		}
		let keys = labels;
		const gradient = 'aegis-chart-fill-' + ++uid;

		const root = el( 'div', 'aegis-ui-chart' );
		const head = el( 'div', 'aegis-ui-chart-head' );
		const summary = el( 'dl', 'aegis-ui-chart-summary' );
		const tabs = el( 'div', 'aegis-ui-chart-tabs' );
		const plot = el( 'div', 'aegis-ui-chart-plot' );
		const tip = el( 'div', 'aegis-ui-chart-tip' );
		const live = el( 'span', 'screen-reader-text' );

		tip.hidden = true;
		live.setAttribute( 'aria-live', 'polite' );
		plot.tabIndex = 0;
		plot.setAttribute( 'role', 'img' );
		plot.setAttribute( 'aria-label', options.ariaLabel || '' );

		const groups = el( 'div', 'aegis-ui-chart-tabs' );
		const details = el( 'details', 'aegis-ui-chart-table' );

		head.append( summary );
		if ( series.length > 1 ) {
			series.forEach( ( item, index ) => {
				const tab = el( 'button', 'aegis-ui-chart-tab', item.label );
				tab.type = 'button';
				tab.addEventListener( 'click', () => {
					current = index;
					draw();
				} );
				tabs.append( tab );
			} );
			head.append( tabs );
		}
		if ( labels.length > 14 ) {
			[ 'day', 'week', 'month' ].forEach( ( name ) => {
				const button = el(
					'button',
					'aegis-ui-chart-tab',
					text[ name ] || name[ 0 ].toUpperCase() + name.slice( 1 )
				);
				button.type = 'button';
				button.dataset.group = name;
				button.addEventListener( 'click', () => {
					group = name;
					draw();
				} );
				groups.append( button );
			} );
			head.append( groups );
		}
		details.append( el( 'summary', '', text.table || 'Show figures' ) );
		root.append( head, plot, details, live );
		host.replaceChildren( root );

		// Sums each series into the chosen day, week or month.
		const grouped = () => {
			const rows = new Map();
			labels.forEach( ( label, i ) => {
				const key = bucket( label, group );
				const row = rows.get( key ) || series.map( () => 0 );
				series.forEach( ( item, s ) => {
					row[ s ] += Number( item.values[ i ] ) || 0;
				} );
				rows.set( key, row );
			} );
			return rows;
		};

		let points = [];
		let marker = null;

		const show = ( index ) => {
			active = Math.min( keys.length - 1, Math.max( 0, index ) );
			const [ x, y, value ] = points[ active ];
			marker.removeAttribute( 'visibility' );
			marker.firstChild.setAttribute( 'x', x - 5 );
			marker.lastChild.setAttribute( 'cx', x );
			marker.lastChild.setAttribute( 'cy', y );
			tip.replaceChildren(
				el( 'strong', '', number.format( value ) ),
				el( 'span', '', named( keys[ active ], group ) )
			);
			tip.hidden = false;
			const half = tip.offsetWidth / 2;
			tip.style.left =
				Math.min( plot.clientWidth - half, Math.max( half, x ) ) + 'px';
			tip.style.top = y - 10 + 'px';
			live.textContent = `${ named(
				keys[ active ],
				group
			) }: ${ number.format( value ) }`;
		};

		const hide = () => {
			active = -1;
			tip.hidden = true;
			marker?.setAttribute( 'visibility', 'hidden' );
		};

		function draw() {
			const rows = grouped();
			keys = [ ...rows.keys() ];
			const data = [ ...rows.values() ].map( ( row ) => row[ current ] );
			const total = data.reduce( ( sum, v ) => sum + v, 0 );
			const peak = Math.max( ...data );
			const max = ceiling( peak );
			const width = Math.max( 280, plot.clientWidth || 640 );
			const bottom = HEIGHT - PAD.bottom;
			const span = width - PAD.left - PAD.right;
			const x = ( i ) =>
				PAD.left +
				( data.length === 1
					? span / 2
					: ( i * span ) / ( data.length - 1 ) );
			const y = ( v ) => bottom - ( v / max ) * ( bottom - PAD.top );

			[ ...tabs.children ].forEach( ( tab, i ) =>
				tab.setAttribute( 'aria-pressed', String( i === current ) )
			);

			[ ...groups.children ].forEach( ( button ) =>
				button.setAttribute(
					'aria-pressed',
					String( button.dataset.group === group )
				)
			);

			const table = el( 'table', 'aegis-ui-table' );
			const header = table.createTHead().insertRow();
			[ text.date || 'Date', ...series.map( ( item ) => item.label ) ]
				.map( ( label ) => el( 'th', '', label ) )
				.forEach( ( cell ) => header.append( cell ) );
			const body = table.createTBody();
			[ ...rows ].reverse().forEach( ( [ key, row ] ) => {
				const line = body.insertRow();
				line.insertCell().textContent = named( key, group );
				row.forEach( ( v ) => {
					line.insertCell().textContent = number.format( v );
				} );
			} );
			details.replaceChildren( details.firstChild, table );

			summary.replaceChildren(
				...[
					[ text.total || 'Total', number.format( total ) ],
					[
						text.average || 'Daily average',
						number.format(
							Math.round( ( total / labels.length ) * 10 ) / 10
						),
					],
					[
						text.active || 'Days with activity',
						`${ number.format(
							labels.filter( ( _, i ) =>
								Number( series[ current ].values[ i ] )
							).length
						) } / ${ number.format( labels.length ) }`,
					],
					[
						text.peak || 'Peak',
						peak
							? `${ number.format( peak ) } · ${ named(
									keys[ data.indexOf( peak ) ],
									group
								) }`
							: '0',
					],
				].map( ( [ term, value ] ) => {
					const item = el( 'div', '' );
					item.append( el( 'dt', '', term ), el( 'dd', '', value ) );
					return item;
				} )
			);

			const chart = svg( 'svg', {
				viewBox: `0 0 ${ width } ${ HEIGHT }`,
				width: '100%',
				height: HEIGHT,
				'aria-hidden': 'true',
				focusable: 'false',
			} );
			const fill = svg( 'linearGradient', {
				id: gradient,
				x1: 0,
				x2: 0,
				y1: 0,
				y2: 1,
			} );
			fill.append(
				svg( 'stop', { offset: 0, class: 'aegis-ui-chart-stop' } ),
				svg( 'stop', {
					offset: 1,
					class: 'aegis-ui-chart-stop',
					'stop-opacity': 0,
				} )
			);
			chart.append( fill );

			for ( let step = 0; step <= 4; step++ ) {
				const value = ( max / 4 ) * step;
				chart.append(
					svg( 'line', {
						class: 'aegis-ui-chart-grid',
						x1: PAD.left,
						x2: width - PAD.right,
						y1: y( value ),
						y2: y( value ),
					} )
				);
				const tick = svg( 'text', {
					x: PAD.left - 10,
					y: y( value ) + 4,
					'text-anchor': 'end',
				} );
				tick.textContent = compact.format( value );
				chart.append( tick );
			}

			const every = Math.max(
				1,
				Math.ceil( data.length / Math.floor( span / 64 ) )
			);
			keys.forEach( ( label, i ) => {
				if ( i % every ) {
					return;
				}
				const tick = svg( 'text', {
					x: x( i ),
					y: HEIGHT - 8,
					'text-anchor': 'middle',
				} );
				tick.textContent = named( label, group );
				chart.append( tick );
			} );

			points = data.map( ( v, i ) => [ x( i ), y( v ), v ] );
			const line = points
				.map( ( [ px, py ] ) => `${ px },${ py }` )
				.join( ' L' );
			chart.append(
				svg( 'path', {
					d: `M${ x( 0 ) },${ bottom } L${ line } L${ x(
						data.length - 1
					) },${ bottom } Z`,
					fill: `url(#${ gradient })`,
				} ),
				svg( 'path', {
					class: 'aegis-ui-chart-line',
					d: `M${ line }`,
				} )
			);

			marker = svg( 'g', { visibility: 'hidden' } );
			marker.append(
				svg( 'rect', {
					class: 'aegis-ui-chart-band',
					y: PAD.top,
					width: 10,
					height: bottom - PAD.top,
					rx: 3,
				} ),
				svg( 'circle', { class: 'aegis-ui-chart-dot', r: 4 } )
			);
			chart.append( marker );

			plot.replaceChildren( chart, tip );
			hide();
		}

		plot.addEventListener( 'pointermove', ( event ) => {
			const at = event.clientX - plot.getBoundingClientRect().left;
			let nearest = 0;
			points.forEach( ( [ px ], i ) => {
				if (
					Math.abs( px - at ) <
					Math.abs( points[ nearest ][ 0 ] - at )
				) {
					nearest = i;
				}
			} );
			show( nearest );
		} );
		plot.addEventListener( 'pointerleave', hide );
		plot.addEventListener( 'blur', hide );
		plot.addEventListener( 'keydown', ( event ) => {
			const moves = { ArrowLeft: -1, ArrowRight: 1 };
			if ( moves[ event.key ] ) {
				event.preventDefault();
				show(
					active < 0 ? keys.length - 1 : active + moves[ event.key ]
				);
			} else if ( event.key === 'Escape' ) {
				hide();
			}
		} );

		draw();

		// The screen may still be hidden or resizing; follow the card's width.
		let drawnAt = plot.clientWidth;
		new window.ResizeObserver( () => {
			if ( plot.clientWidth && plot.clientWidth !== drawnAt ) {
				drawnAt = plot.clientWidth;
				draw();
			}
		} ).observe( plot );
	}

	/**
	 * Period picker: recent days, one month, one year, or two dates.
	 *
	 * @param {HTMLElement} host    Where to put it.
	 * @param {Object}      options from, to (YYYY-MM-DD), text and onChange( from, to, days );
	 *                              days is set for the recent-days choices only.
	 */
	function period( host, options ) {
		if ( ! host ) {
			return;
		}

		const text = options.text || {};
		const now = new Date();
		const today = iso( now );
		const root = el( 'div', 'aegis-ui-period' );
		const mode = el( 'select', 'aegis-ui-period-mode' );
		const fields = el( 'span', 'aegis-ui-period-fields' );
		const days = ( from, to ) =>
			Math.round( ( Date.parse( to ) - Date.parse( from ) ) / 864e5 ) + 1;

		const modes = [
			[ '7', text.days7 || 'Last 7 days' ],
			[ '30', text.days30 || 'Last 30 days' ],
			[ '90', text.days90 || 'Last 90 days' ],
			[ '365', text.days365 || 'Last 12 months' ],
			[ 'month', text.month || 'Month' ],
			[ 'year', text.year || 'Year' ],
			[ 'custom', text.custom || 'Custom dates' ],
		];
		modes.forEach( ( [ value, label ] ) =>
			mode.add( new window.Option( label, value ) )
		);
		mode.setAttribute( 'aria-label', text.period || 'Period' );

		// Work out which choice the dates already shown belong to.
		const { from = '', to = '' } = options;
		const length = from && to ? days( from, to ) : 30;
		const monthEnd = ( value ) => {
			const [ y, m ] = value.split( '-' ).map( Number );
			const end = iso( new Date( y, m, 0 ) );
			return end > today ? today : end;
		};
		const yearEnd = ( y ) =>
			`${ y }-12-31` > today ? today : `${ y }-12-31`;

		if (
			! from ||
			( to === today && [ 7, 30, 90, 365 ].includes( length ) )
		) {
			mode.value = String( length );
		} else if (
			from.endsWith( '-01-01' ) &&
			to === yearEnd( from.slice( 0, 4 ) )
		) {
			mode.value = 'year';
		} else if (
			from.endsWith( '-01' ) &&
			to === monthEnd( from.slice( 0, 7 ) )
		) {
			mode.value = 'month';
		} else {
			mode.value = 'custom';
		}

		const input = ( type, value, label ) => {
			const node = el( 'input', '' );
			node.type = type;
			node.value = value;
			node.max = type === 'month' ? today.slice( 0, 7 ) : today;
			node.setAttribute( 'aria-label', label );
			return node;
		};

		const choose = () => {
			fields.replaceChildren();

			if ( mode.value === 'month' ) {
				const month = input(
					'month',
					( from || today ).slice( 0, 7 ),
					text.month || 'Month'
				);
				month.addEventListener( 'change', () => {
					if ( month.value ) {
						options.onChange(
							month.value + '-01',
							monthEnd( month.value )
						);
					}
				} );
				fields.append( month );
			} else if ( mode.value === 'year' ) {
				const year = el( 'select', '' );
				year.setAttribute( 'aria-label', text.year || 'Year' );
				for (
					let y = now.getFullYear();
					y > now.getFullYear() - 5;
					y--
				) {
					year.add( new window.Option( y, y ) );
				}
				year.value = ( from || today ).slice( 0, 4 );
				year.addEventListener( 'change', () =>
					options.onChange(
						`${ year.value }-01-01`,
						yearEnd( year.value )
					)
				);
				fields.append( year );
			} else if ( mode.value === 'custom' ) {
				const start = input( 'date', from, text.from || 'From' );
				const end = input( 'date', to || today, text.to || 'To' );
				const apply = el(
					'button',
					'button aegis-ui-btn',
					text.apply || 'Apply'
				);
				apply.type = 'button';
				apply.addEventListener( 'click', () => {
					if (
						start.value &&
						end.value &&
						start.value <= end.value
					) {
						options.onChange( start.value, end.value );
					}
				} );
				fields.append( start, end, apply );
			}
		};

		mode.addEventListener( 'change', () => {
			choose();
			const count = Number( mode.value );
			if ( count ) {
				const start = new Date( now );
				start.setDate( start.getDate() - count + 1 );
				// The count lets the server work the dates out on the site's clock.
				options.onChange( iso( start ), today, count );
			} else if ( mode.value === 'month' ) {
				options.onChange( today.slice( 0, 7 ) + '-01', today );
			} else if ( mode.value === 'year' ) {
				options.onChange( today.slice( 0, 4 ) + '-01-01', today );
			}
		} );

		choose();
		root.append( mode, fields );
		host.replaceChildren( root );
	}

	window.aegisChart = { render, period };
} )();
