const { execFileSync } = require( 'child_process' );
const path = require( 'path' );
const { test, expect } = require( '@playwright/test' );

const TIENDA = '/?post_type=product';
const DESEOS = '/lista-de-deseos/';

test( 'vista rápida: abre, agrega dos y devuelve el foco', async ( { page } ) => {
	await page.goto( '/?s=914956&post_type=product&precio_min=1' );
	const boton = page.locator( '.ver-rapido' ).first();
	await boton.focus();
	await page.keyboard.press( 'Enter' );
	const rapida = page.locator( 'dialog.rapida' );
	await expect( rapida.locator( 'h2' ) ).toContainText( '185/65/14' );
	await rapida.getByRole( 'button', { name: 'Agregar uno' } ).click();
	await rapida.getByRole( 'button', { name: 'Agregar al carrito' } ).click();
	await expect( rapida.locator( '.aviso' ) ).toContainText( 'Agregado al carrito' );
	const carrito = await ( await page.request.get( '/wp-json/wc/store/v1/cart' ) ).json();
	expect( carrito.items_count ).toBe( 2 );
	await page.keyboard.press( 'Escape' );
	await expect( rapida ).toBeHidden();
	await expect( boton ).toBeFocused();
} );

test( 'si la vista rápida falla, lo dice', async ( { page } ) => {
	await page.route( /wc-ajax=zautoz_vista/, ( r ) => r.abort() );
	await page.goto( TIENDA );
	await page.locator( '.ver-rapido' ).first().focus();
	await page.keyboard.press( 'Enter' );
	await expect( page.locator( 'dialog.rapida' ) ).toContainText( 'No se pudo completar' );
} );

test( 'pedir más unidades de las que hay muestra el motivo', async ( { page } ) => {
	await page.goto( '/?p=593' );
	await page.locator( 'form.cart [name=quantity]' ).evaluate( ( c ) => {
		c.removeAttribute( 'max' );
		c.value = 9999;
	} );
	await page.locator( 'form.cart button[type=submit]' ).click();
	await expect( page.locator( '.woocommerce-error, .wc-block-components-notice-banner.is-error' ) ).toBeVisible();
} );

test( 'visitante: guarda, recarga, abre el panel y quita', async ( { page } ) => {
	await page.goto( TIENDA );
	const corazones = page.locator( 'li.product .zz-deseo' );
	await corazones.nth( 0 ).click();
	await corazones.nth( 1 ).click();
	await page.reload();
	await expect( corazones.nth( 1 ) ).toHaveAttribute( 'aria-pressed', 'true' );
	await expect( page.locator( '.cabecera [data-zz-deseos-total]' ) ).toHaveText( '2' );
	await page.locator( '.cabecera [data-abrir-deseos]' ).click();
	const panel = page.locator( 'dialog.cajon' );
	await expect( panel.locator( 'li.product' ) ).toHaveCount( 2 );
	await panel.locator( '.zz-deseo' ).first().click();
	await expect( panel.locator( 'li.product' ) ).toHaveCount( 1 );
	await page.goto( DESEOS );
	await expect( page.locator( 'main li.product' ) ).toHaveCount( 1 );
	await page.locator( 'main .zz-deseo' ).click();
	await expect( page.locator( 'main' ) ).toContainText( 'Tu lista está vacía' );
	expect( await page.locator( 'meta[name=robots]' ).getAttribute( 'content' ) ).toContain( 'noindex' );
} );

test( 'un agotado sigue en la lista y uno borrado se limpia', async ( { page } ) => {
	await page.addInitScript( () => localStorage.getItem( 'zz-deseos' ) || localStorage.setItem( 'zz-deseos', '[934,99999999,"<img>",-1]' ) );
	await page.goto( DESEOS );
	await expect( page.locator( 'main li.product' ) ).toHaveCount( 1 );
	await expect( page.locator( 'main .existencias--no' ) ).toHaveText( 'Agotado' );
	expect( await page.evaluate( () => localStorage.getItem( 'zz-deseos' ) ) ).toBe( '[934]' );
} );

test( 'al iniciar sesión, la lista del visitante pasa a la cuenta', async ( { page } ) => {
	await page.addInitScript( () => {
		let datos;
		Object.defineProperty( window, 'zzDeseos', { get: () => datos, set: ( v ) => { datos = { ...v, cliente: true, nonce: 'x', ids: [ 41 ] }; } } );
		sessionStorage.getItem( 'puesto' ) || localStorage.setItem( 'zz-deseos', '[593]' );
		sessionStorage.setItem( 'puesto', '1' );
	} );
	const enviados = [];
	await page.route( /wc-ajax=zz_deseos_guardar/, ( r ) => {
		enviados.push( r.request().postData() );
		return r.fulfill( { json: { success: true, data: { ids: [ 41, 593 ] } } } );
	} );
	await page.goto( TIENDA );
	await expect( page.locator( '.cabecera [data-zz-deseos-total]' ) ).toHaveText( '2' );
	expect( enviados ).toEqual( [ 'nonce=x&ids%5B%5D=593' ] );
	expect( await page.evaluate( () => localStorage.getItem( 'zz-deseos' ) ) ).toBeNull();

	await page.route( /wc-ajax=zz_deseos_guardar/, ( r ) => r.fulfill( { status: 403, json: { success: false } } ) );
	await page.locator( 'li.product .zz-deseo' ).first().click();
	await expect( page.locator( '.aviso' ) ).toContainText( 'No se pudo guardar' );
	await expect( page.locator( 'li.product .zz-deseo' ).first() ).toHaveAttribute( 'aria-pressed', 'false' );
} );

test( 'las rutas públicas no guardan ni muestran lo que no deben', async ( { page, request } ) => {
	await page.goto( '/' );
	expect( ( await request.post( '/?wc-ajax=zz_deseos_guardar', { form: { 'ids[]': '593', nonce: 'x' } } ) ).status() ).toBe( 403 );
	for ( const id of [ '99999999', '9', "1' OR 1=1", '' ] ) {
		expect( ( await request.get( '/?wc-ajax=zautoz_vista&id=' + encodeURIComponent( id ) ) ).status(), id ).toBe( 404 );
	}
	const lista = await ( await request.post( '/?wc-ajax=zz_deseos_productos', { form: { 'ids[]': '9' } } ) ).json();
	expect( lista.data ).toEqual( { html: '', ids: [] } );
	for ( const ruta of [ '/?p=593', '/?wc-ajax=zautoz_vista&id=593' ] ) {
		expect( await ( await request.get( ruta ) ).text() ).not.toMatch( /_technical_specs|purchase_price|wholesale_price/ );
	}
} );

test( 'sin JavaScript se compra y se ven las fotos', async ( { browser, baseURL } ) => {
	const contexto = await browser.newContext( { javaScriptEnabled: false, baseURL } );
	const page = await contexto.newPage();
	await page.goto( '/?p=593' );
	await expect( page.locator( '.ficha__foto img' ).first() ).toBeVisible();
	await expect( page.locator( '.zz-deseo' ).first() ).toBeHidden();
	await expect( page.locator( '.datos' ) ).toBeVisible();
	await expect( page.locator( '#review_form #rating' ) ).toBeVisible();
	await page.locator( 'form.cart button[type=submit]' ).click();
	await expect( page.locator( '.carrito-cabecera .acceso__cuenta' ) ).toHaveText( '1' );
	await contexto.close();
} );

test( 'ficha: miniaturas, datos estructurados y pestañas', async ( { page } ) => {
	await page.goto( '/?p=593' );
	await page.locator( '.ficha__miniaturas a' ).nth( 1 ).click();
	await expect.poll( () => page.locator( '.ficha__fotos' ).evaluate( ( e ) => Math.round( e.scrollLeft / e.clientWidth ) ) ).toBe( 1 );
	await expect( page.locator( '.ficha__miniaturas a' ).nth( 1 ) ).toHaveAttribute( 'aria-current', 'true' );
	const datos = ( await page.locator( 'script[type="application/ld+json"]' ).allTextContents() ).join();
	expect( datos ).toContain( '"Product"' );
	await expect( page.locator( '#review_form' ) ).toBeHidden();
	const pestana = page.getByRole( 'tab', { name: /Valoraciones/ } );
	await page.getByRole( 'tab' ).first().focus();
	await page.keyboard.press( 'ArrowRight' );
	await page.keyboard.press( 'Enter' );
	await expect( pestana ).toHaveAttribute( 'aria-selected', 'true' );
	await expect( page.locator( '#review_form' ) ).toBeVisible();
	await expect( page.locator( '.datos' ) ).toBeHidden();
	await page.locator( '.stars .star-4' ).click();
	await expect( page.locator( '#rating' ) ).toHaveValue( '4' );
} );

test( 'ficha: flechas, foto ampliada con teclado y copiar enlace', async ( { page, context } ) => {
	await context.grantPermissions( [ 'clipboard-read', 'clipboard-write' ] );
	await page.goto( '/?p=593' );
	const mini = page.locator( '.ficha__miniaturas a' );
	await page.locator( '.ficha__visor' ).getByRole( 'button', { name: 'Foto siguiente' } ).click();
	await expect( mini.nth( 1 ) ).toHaveAttribute( 'aria-current', 'true' );
	await page.locator( '.ficha__ampliar' ).nth( 1 ).click();
	const grande = page.locator( 'dialog.ampliada img' );
	const segunda = await page.locator( '.ficha__ampliar' ).nth( 1 ).evaluate( ( a ) => a.href );
	await expect( grande ).toHaveJSProperty( 'src', segunda );
	await page.keyboard.press( 'ArrowRight' );
	await expect( grande ).not.toHaveJSProperty( 'src', segunda );
	expect( await grande.evaluate( ( i ) => i.decode().then( () => i.naturalWidth ) ) ).toBeGreaterThan( 0 );
	await page.keyboard.press( 'Escape' );
	await expect( page.locator( 'dialog.ampliada' ) ).toBeHidden();
	await expect( mini.nth( 0 ) ).toHaveAttribute( 'aria-current', 'true' );
	await expect( page.locator( '.summary .existencias' ) ).toHaveCount( 1 );
	// La etiqueta de rebaja no queda debajo de la foto.
	expect( await page.locator( '.ficha__galeria > .etiqueta' ).evaluate( ( e ) => {
		e.scrollIntoView( { block: 'center' } );
		const { x, y } = e.getBoundingClientRect();
		return e.contains( document.elementFromPoint( x + 5, y + 5 ) );
	} ) ).toBe( true );
	await expect( page.locator( '.ficha__ventajas' ) ).toContainText( 'Paga al retirar' );
	const copiar = page.getByRole( 'button', { name: 'Copiar enlace' } );
	if ( await copiar.isVisible() ) {
		await copiar.click();
		await expect( page.locator( '.aviso' ) ).toContainText( 'Enlace copiado' );
	}
} );

test( 'teléfono táctil: los botones no tapan la medida ni la etiqueta', async ( { browser, baseURL } ) => {
	const contexto = await browser.newContext( { baseURL, hasTouch: true, isMobile: true, viewport: { width: 360, height: 780 } } );
	const page = await contexto.newPage();
	await page.goto( '/?product_cat=cauchos-y-tripas&marca[]=cotechoo' );
	const choques = await page.evaluate( () => [ ...document.querySelectorAll( 'li.product' ) ].flatMap( ( li ) => {
		const botones = [ ...li.querySelectorAll( '.ver-rapido, .zz-deseo' ) ].map( ( b ) => b.getBoundingClientRect() );
		const textos = [ ...li.querySelectorAll( '.sin-foto b, .etiqueta' ) ].map( ( b ) => b.getBoundingClientRect() );
		return textos.filter( ( t ) => botones.some( ( b ) => t.left < b.right && b.left < t.right && t.top < b.bottom && b.top < t.bottom ) );
	} ).length );
	expect( choques ).toBe( 0 );
	await page.screenshot( { path: 'test-results/tarjetas-movil.png' } );
	await contexto.close();
} );

test( 'puntos: se ofrecen solo si el producto se puede comprar', async ( { page } ) => {
	await page.goto( '/?p=139' );
	await expect( page.locator( '.summary .existencias--no' ) ).toHaveText( 'Agotado' );
	await expect( page.locator( '.summary' ) ).not.toContainText( 'puntos' );
	await page.goto( '/?p=593' );
	await expect( page.locator( '.summary' ) ).toContainText( 'puntos' );
} );

test.describe( 'con valoraciones', () => {
	const apoyo = ( accion ) => execFileSync( 'php', [ path.join( __dirname, 'apoyo/valoraciones.php' ), accion ] );
	test.describe.configure( { mode: 'serial' } );
	test.beforeAll( () => apoyo( 'crear' ) );
	test.afterAll( () => apoyo( 'borrar' ) );

	for ( const width of [ 360, 1366 ] ) {
		test( `resumen y opiniones a ${ width } px`, async ( { page } ) => {
			await page.setViewportSize( { width, height: 900 } );
			await page.goto( '/?p=593' );
			await page.locator( '.summary .woocommerce-review-link' ).click();
			await expect( page.locator( '.opiniones__media' ) ).toContainText( '4,7' );
			await expect( page.locator( '.opiniones__notas li' ).first() ).toContainText( '2' );
			await expect( page.locator( '.commentlist > li' ) ).toHaveCount( 3 );
			await expect( page.locator( '.commentlist script' ) ).toHaveCount( 0 );
			expect( await page.evaluate( () => document.documentElement.scrollWidth <= innerWidth ) ).toBe( true );
			if ( process.env.FOTOS ) {
				await page.locator( '.stars .star-3' ).click();
				await page.mouse.move( 0, 0 );
				await page.locator( '.pestanas' ).screenshot( { path: `${ process.env.FOTOS }/val-${ width }.png` } );
			}
		} );
	}
} );
