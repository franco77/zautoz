const { test, expect } = require( '@playwright/test' );
const { execFileSync } = require( 'child_process' );
const contraste = require( './apoyo/contraste' );

// Necesita WC Wholesale Prices con "ambos precios". Crea un cliente mayorista y lo borra.
const cliente = ( accion ) => execFileSync( 'php', [ 'tests/apoyo/mayorista.php', accion ], { encoding: 'utf8' } );
test.describe.configure( { mode: 'serial' } );
let sesion;
test.beforeAll( () => {
	sesion = JSON.parse( cliente( 'crear' ) );
} );
test.afterAll( () => {
	cliente( 'borrar' );
} );

// Textos o botones fuera de su tarjeta, precio que pisa el botón y líneas a distinta altura en la misma fila.
const fallos = ( page ) => page.evaluate( () => {
	const malos = [];
	for ( const lista of document.querySelectorAll( '.rejilla' ) ) {
		const filas = {};
		for ( const tarjeta of lista.querySelectorAll( ':scope > .product' ) ) {
			const caja = tarjeta.getBoundingClientRect();
			const nombre = tarjeta.querySelector( '.tarjeta__titulo' ).textContent;
			const pie = tarjeta.querySelector( '.tarjeta__pie' );
			for ( const e of pie.querySelectorAll( '*:not(.screen-reader-text)' ) ) {
				const r = e.getBoundingClientRect();
				if ( r.width && ( r.right > caja.right - 5 || r.left < caja.left + 5 || r.bottom > caja.bottom - 5 ) ) {
					malos.push( `fuera: ${ nombre } ${ e.className }` );
				}
			}
			const boton = pie.querySelector( '.button' )?.getBoundingClientRect();
			for ( const e of pie.querySelectorAll( '.precio, .precio * ' ) ) {
				const r = e.getBoundingClientRect();
				if ( boton && r.right > boton.left + 1 && r.bottom > boton.top + 1 ) {
					malos.push( `pisa el botón: ${ nombre } ${ e.className }` );
				}
			}
			( filas[ Math.round( caja.top ) ] ??= [] ).push( pie.getBoundingClientRect().top );
		}
		if ( ! lista.closest( '.bloque-productos--ofertas' ) ) {
			Object.values( filas ).filter( ( f ) => Math.max( ...f ) - Math.min( ...f ) > 1 ).forEach( ( f ) => malos.push( `líneas: ${ f }` ) );
		}
	}
	return [ ...new Set( malos ) ].concat( document.documentElement.scrollWidth > document.documentElement.clientWidth ? [ 'desborda' ] : [] );
} );

for ( const [ ruta, mayorista ] of [ [ '/tienda/', true ], [ '/', true ], [ '/?p=1216', true ], [ '/tienda/', false ], [ '/', false ] ] ) {
	test( `tarjetas de ${ ruta } para un cliente ${ mayorista ? 'mayorista' : 'normal' }`, async ( { page, context, baseURL } ) => {
		if ( mayorista ) {
			await context.addCookies( [ { ...sesion, url: baseURL } ] );
		}
		await page.goto( ruta );
		const dobles = page.locator( '.rejilla .wcwp-public' );
		if ( mayorista ) {
			test.skip( ! await dobles.count(), 'Necesita WC Wholesale Prices mostrando los dos precios.' );
		} else {
			await expect( dobles ).toHaveCount( 0 );
		}
		const anchos = [ 320, 390, 600, 820, 1040, 1210, 1366 ];
		for ( const width of anchos ) {
			await page.setViewportSize( { width, height: 900 } );
			expect( await fallos( page ), `a ${ width }px` ).toEqual( [] );
		}
		expect( await contraste( page ) ).toEqual( [] );
		// Importes mucho más largos que los de la tienda.
		await page.evaluate( () => document.querySelectorAll( '.rejilla bdi' ).forEach( ( e ) => e.append( '.000.000' ) ) );
		for ( const width of anchos ) {
			await page.setViewportSize( { width, height: 900 } );
			expect( await fallos( page ), `importes largos a ${ width }px` ).toEqual( [] );
		}
	} );
}
