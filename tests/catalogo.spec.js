const { test, expect } = require( '@playwright/test' );

const TIENDA = '/?post_type=product';

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false } );
	test( 'filtra y quita filtros', async ( { page } ) => {
		await page.goto( '/?s=caucho&post_type=product' );
		await page.getByRole( 'checkbox', { name: /TIMSUN/ } ).check();
		await page.getByLabel( 'Hasta' ).fill( '60' );
		await page.getByRole( 'button', { name: 'Aplicar filtros' } ).click();
		await expect( page.locator( 'h1' ) ).toContainText( 'caucho' );
		await expect( page.locator( '.activos li' ) ).toHaveCount( 3 );
		for ( const marca of await page.locator( '.tarjeta__datos b' ).allTextContents() ) {
			expect( marca ).toBe( 'TIMSUN' );
		}
		expect( await page.locator( 'meta[name=robots]' ).getAttribute( 'content' ) ).toContain( 'noindex' );
		await page.getByRole( 'link', { name: 'Quitar: TIMSUN' } ).click();
		await expect( page.locator( '.activos li' ) ).toHaveCount( 2 );
		await page.getByRole( 'link', { name: 'Quitar todos' } ).click();
		await expect( page.locator( '.activos' ) ).toHaveCount( 0 );
		await expect( page.locator( 'h1' ) ).toContainText( 'caucho' );
	} );
	test( 'el panel móvil se abre', async ( { page } ) => {
		await page.setViewportSize( { width: 390, height: 844 } );
		await page.goto( TIENDA );
		await expect( page.locator( '#filtros' ) ).toBeHidden();
		await page.locator( '.abrir-filtros' ).click();
		await expect( page.locator( '#filtros' ) ).toBeVisible();
	} );
} );

test( 'los filtros se conservan al ordenar y al pasar de página', async ( { page } ) => {
	await page.goto( TIENDA + '&marca[]=a1-filters&precio_max=50' );
	await page.locator( 'select.orderby' ).selectOption( 'price' );
	await page.waitForURL( /orderby=price/ );
	await expect( page.locator( '.activos li' ) ).toHaveCount( 3 );
	await page.locator( '.page-numbers', { hasText: /^2$/ } ).click();
	await expect( page.locator( '.page-numbers.current' ) ).toHaveText( '2' );
	await expect( page.locator( '.activos li' ) ).toHaveCount( 3 );
	await page.getByRole( 'button', { name: 'Aplicar filtros' } ).click();
	await expect( page.locator( '.page-numbers.current' ) ).toHaveText( '1' );
	await expect( page.locator( 'select.orderby' ) ).toHaveValue( 'price' );
} );

test( 'filtrar hasta un resultado no salta a la ficha', async ( { page } ) => {
	await page.goto( '/?s=caucho&post_type=product&marca[]=aoqishi' );
	await expect( page.locator( 'li.product' ) ).toHaveCount( 1 );
} );

test( 'sin resultados ofrece una salida', async ( { page } ) => {
	await page.goto( TIENDA + '&precio_min=999999' );
	await page.getByRole( 'link', { name: 'Quitar filtros' } ).click();
	await expect( page.locator( 'li.product' ) ).toHaveCount( 24 );
} );

test( 'la tarjeta se maneja con teclado y nombra el producto', async ( { page } ) => {
	await page.goto( TIENDA );
	const tarjeta = page.locator( 'li.product' ).first();
	expect( await tarjeta.locator( 'a:not([tabindex="-1"])' ).count() ).toBe( 2 );
	const titulo = await tarjeta.locator( 'h2' ).innerText();
	await expect( tarjeta.getByLabel( 'Agregar al carrito: ' + titulo ) ).toHaveText( 'Agregar' );
	await expect( tarjeta.locator( 'img' ) ).not.toHaveAttribute( 'loading', 'lazy' );
} );

for ( const ancho of [ 320, 390, 800, 1400 ] ) {
	test( `rejillas alineadas a ${ ancho }px`, async ( { page } ) => {
		await page.setViewportSize( { width: ancho, height: 900 } );
		for ( const ruta of [ TIENDA + '&marca[]=timsun', '/?p=593', '/?s=caucho&post_type=product&precio_min=999999', '/?product_cat=cauchos-y-tripas' ] ) {
			await page.goto( ruta );
			const r = await page.evaluate( () => {
				const cajas = [ ...document.querySelectorAll( '.rejilla > li' ) ].map( ( e ) => e.getBoundingClientRect() );
				const lista = document.querySelector( '.rejilla' )?.getBoundingClientRect();
				const botones = [ ...document.querySelectorAll( '.rejilla a.button' ) ];
				return {
					desborde: document.documentElement.scrollWidth - document.documentElement.clientWidth,
					primera: ! cajas.length || Math.abs( cajas[ 0 ].left - lista.left ) < 1,
					recortes: [ ...document.querySelectorAll( '.sin-foto b' ) ].filter( ( b ) => b.scrollWidth > b.closest( '.sin-foto' ).clientWidth ).length,
					botones: botones.every( ( b ) => b.offsetHeight >= 44 && getComputedStyle( b ).display === 'flex' ),
				};
			} );
			expect( r, ruta ).toEqual( { desborde: 0, primera: true, recortes: 0, botones: true } );
		}
	} );
}

test( 'cabecera del catálogo: ruta, título y foto dentro del contenido', async ( { page } ) => {
	for ( const [ url, titulo, foto ] of [ [ '/tienda/', 'Tienda', 0 ], [ '/categoria-producto/cauchos-y-tripas/', 'Cauchos y Tripas', 1 ], [ '/tienda/page/2/', 'Tienda', 0 ] ] ) {
		await page.goto( url );
		const cabecera = page.locator( 'main .cabecera-pagina' );
		await expect( cabecera.locator( 'h1' ) ).toHaveText( titulo );
		await expect( page.locator( '.woocommerce-breadcrumb' ) ).toHaveCount( 1 );
		await expect( cabecera.locator( '.woocommerce-breadcrumb' ) ).toHaveCount( 1 );
		await expect( cabecera.locator( 'img' ) ).toHaveCount( foto );
		await expect( cabecera.locator( '.huella' ) ).toHaveCount( 1 - foto );
	}
	await page.goto( '/?s=' + encodeURIComponent( '<img src=x onerror=alert(1)>' ) + '&post_type=product' );
	await expect( page.locator( '.cabecera-pagina img' ) ).toHaveCount( 0 );
	// La ficha conserva su ruta de siempre.
	await page.goto( '/?p=775&post_type=product' );
	await expect( page.locator( '.woocommerce-breadcrumb' ) ).toHaveCount( 1 );
	await expect( page.locator( '.cabecera-pagina' ) ).toHaveCount( 0 );
} );

test( 'los puntos salen una sola vez por tarjeta y no tapan el corazón', async ( { page } ) => {
	for ( const ruta of [ '/', '/tienda/' ] ) {
		for ( const width of [ 390, 1040, 1366 ] ) {
			await page.setViewportSize( { width, height: 900 } );
			await page.goto( ruta );
			const pastillas = page.locator( '.rejilla .wc-rewards-loop-product' );
			test.skip( ! await pastillas.count(), 'Necesita WC Rewards con los puntos en las tarjetas.' );
			await expect( pastillas.first() ).toHaveText( /Gana\s+[\d.]+\s+puntos/ );
			expect( await page.locator( '.wc-rewards-points-badge-overlay:visible' ).count() ).toBe( 0 );
			const sueltas = await pastillas.evaluateAll( ( lista ) => lista.filter( ( e ) => {
				const pastilla = e.getBoundingClientRect();
				const tarjeta = e.closest( '.product' ).getBoundingClientRect();
				const boton = e.closest( '.tarjeta__pie' ).querySelector( '.button' ).getBoundingClientRect();
				return pastilla.right > tarjeta.right + 1 || ( pastilla.right > boton.left && pastilla.bottom > boton.top );
			} ).length );
			expect( sueltas, `${ ruta } a ${ width }px` ).toBe( 0 );
			// Sin la pastilla queda la insignia de la foto, lejos del corazón.
			await pastillas.evaluateAll( ( lista ) => lista.forEach( ( e ) => e.remove() ) );
			const tapados = await page.locator( '.rejilla .wc-rewards-points-badge-overlay' ).evaluateAll( ( lista ) => lista.filter( ( e ) => {
				const insignia = e.getBoundingClientRect();
				const corazon = e.closest( '.product' ).querySelector( '.zz-deseo' )?.getBoundingClientRect();
				return ! insignia.width || ( corazon && insignia.top < corazon.bottom );
			} ).length );
			expect( tapados ).toBe( 0 );
		}
	}
} );
