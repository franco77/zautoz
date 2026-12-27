# Zautoz

Tema de WooCommerce para tiendas de repuestos y accesorios de motos y carros. Lo usa ZZ Contigo para dar la misma imagen a todas sus sucursales, cada una con su logotipo, su color y sus datos.

![Versión](https://img.shields.io/badge/versi%C3%B3n-0.23.1-f47b20)
![WordPress](https://img.shields.io/badge/WordPress-7.0%2B-16181a)
![WooCommerce](https://img.shields.io/badge/WooCommerce-10.0%2B-16181a)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-16181a)

![Portada de la tienda con el slider de cauchos por medida](docs/capturas/portada.jpg)

El proyecto está en desarrollo: se prueba en un entorno local y en un sitio de pruebas antes de pasar a las tiendas.

## Qué incluye

**Encontrar la pieza**

- Buscador con sugerencias por nombre, medida y código. Reconoce la misma medida escrita de varias formas: `90/90-18`, `90-90-18` o `90.90-18`.
- Filtros por marca, precio y ofertas, que funcionan sin JavaScript.
- Títulos en mayúsculas suavizados al mostrarlos, sin cambiar el nombre guardado del producto.

**Comprar**

- Ficha con galería ampliable, datos técnicos, valoraciones y consulta por WhatsApp.
- Vista rápida y agregar al carrito sin recargar la página.
- Carrito, pago y Mi cuenta con diseño propio, adaptados al retiro en tienda.
- Campo de cédula o RIF con validación.

**Administrar**

- Portada editable en el editor de WordPress, con siete bloques propios.
- Sección «Slider» en el panel, con cuatro diseños, imagen para teléfonos y fechas de publicación.
- Panel «Sucursal» para el nombre, los teléfonos, el WhatsApp, el horario y la dirección de cada tienda.
- Dos colores por tienda, con vista previa: el principal, para comprar y buscar, y el distintivo de la sucursal. La letra de los botones se ajusta sola para que siempre se lea.
- Modo oscuro opcional. La tienda abre en claro, cada cliente lo cambia con un botón y las fotos conservan su fondo claro.

| Catálogo | Ficha de producto |
| --- | --- |
| ![Catálogo con filtros por marca](docs/capturas/catalogo.jpg) | ![Ficha con precio, existencias y botón de compra](docs/capturas/ficha.jpg) |

| Portada en el teléfono | Menú | Tienda |
| --- | --- | --- |
| ![Portada en el teléfono](docs/capturas/movil-portada.jpg) | ![Menú con categorías y WhatsApp](docs/capturas/movil-menu.jpg) | ![Tienda en el teléfono](docs/capturas/movil-catalogo.jpg) |

## Requisitos

| | Versión mínima | Probado hasta |
| --- | --- | --- |
| WordPress | 7.0 | 7.2 |
| WooCommerce | 10.0 | 11.4 |
| PHP | 8.1 | 8.5 |

WooCommerce es la única dependencia. El tema también se integra con estos plugins cuando están activos:

- **Contact Form 7:** formulario de la página de contacto.
- **ZZ Deseos:** lista de deseos. Es un plugin propio que no está en este repositorio; sin él, el tema oculta el corazón y el enlace.
- **WC Rewards:** puntos en las tarjetas, la ficha y la cuenta.

## Instalación

1. Clona el repositorio y crea el paquete, sin pruebas ni documentación:

   ```bash
   git clone https://github.com/franco77/zautoz.git
   cd zautoz
   git archive --format=zip --prefix=zautoz/ -o zautoz.zip HEAD
   ```

2. En WordPress, entra en **Apariencia → Temas → Añadir → Subir tema**, elige `zautoz.zip` y actívalo.

No hay que compilar nada: el CSS y el JavaScript se usan tal como están en el repositorio.

## Configuración

| Qué | Dónde |
| --- | --- |
| Datos de la tienda | Apariencia → Personalizar → Sucursal |
| Color principal y color de la sucursal | Apariencia → Personalizar → Colores de la tienda |
| Permitir modo oscuro | Apariencia → Personalizar → Colores de la tienda |
| Logotipo | Apariencia → Personalizar → Identidad del sitio |
| Menús de la cabecera y del pie | Apariencia → Menús |
| Slides de la portada | Slider |
| Fotos de categorías y logos de marcas | Productos → Categorías y Productos → Marcas |
| Portada | Editar la página de inicio; hay un patrón listo para insertar |

El carrito y el pago usan la versión clásica de WooCommerce. Sus páginas deben contener `[woocommerce_cart]` y `[woocommerce_checkout]`, no los bloques.

Para las páginas hay dos plantillas: **Contacto**, con el formulario y los datos de la tienda, y **Con cabecera**, para páginas informativas. Para esta última hay un patrón «Nosotros», con historia, datos, visión y misión.

### Bloques de la portada

| Bloque | Muestra |
| --- | --- |
| `zautoz/slider` | Los slides publicados |
| `zautoz/medidas` | Las medidas con más cauchos disponibles, o las que se escriban |
| `zautoz/categorias` | Las categorías principales con su foto |
| `zautoz/productos` | Destacados, más vendidos, ofertas o recién llegados |
| `zautoz/promos` | Banners por tipo de producto o por producto |
| `zautoz/marcas` | Las marcas con más productos disponibles |
| `zautoz/ayuda` | Una invitación a escribir o llamar a la tienda |

## Cómo está hecho

- **Arquitectura híbrida:** plantillas PHP, `theme.json` y una portada que se edita en el editor nativo. Sin constructores de páginas ni librerías de JavaScript.
- **WooCommerce por hooks:** el tema no sobrescribe ninguna plantilla de WooCommerce, así que hay menos que revisar en cada actualización.
- **Los datos no viven en el tema:** la información de la sucursal, los slides y los pedidos están en la base de datos y se conservan al cambiar de tema.
- **Cada página carga lo suyo:** los estilos están divididos por contexto en `assets/css/`.

```text
zautoz/
├── assets/        Estilos, scripts y tipografía
├── docs/          Capturas de este README
├── inc/           Funciones del tema, un archivo por función
├── patterns/      Patrón de la portada
├── tests/         Pruebas en PHP y en navegador
├── functions.php  Carga los archivos de inc/
├── page-*.php     Plantillas de página
└── theme.json     Colores, letra y espaciados
```

## Desarrollo

```bash
composer install
npm install
```

| Comprobación | Comando |
| --- | --- |
| Estándares de WordPress y compatibilidad con PHP | `composer revisar` |
| Navegador: páginas, anchos, teclado y compra | `npm run probar` |
| Servidor: búsqueda, filtros, pago y escape | `php tests/busqueda.php` (y los demás archivos `.php` de `tests/`) |

Las pruebas necesitan una tienda local con catálogo. Las del navegador usan Google Chrome y la dirección `http://zzexpress.test`, que se cambia con la variable `ZAUTOZ_URL`. Las de servidor usan ese mismo dominio, y algunas dependen de productos concretos de esa tienda.

> [!WARNING]
> No ejecutes las pruebas en una tienda real: algunas crean y borran pedidos, clientes y slides.

Las pruebas de pago se omiten si falta `tests/apoyo/pago-prueba.php` en `wp-content/mu-plugins/`. Ese archivo bloquea todos los correos del sitio, así que hay que borrarlo al terminar.

El código usa el prefijo `zautoz_` y los textos se pueden traducir con el dominio `zautoz`.

## Seguridad

Si encuentras una vulnerabilidad, no abras una incidencia pública. Avisa en privado a [@franco77](https://github.com/franco77).

## Licencia

Zautoz es software libre: puedes redistribuirlo y modificarlo según la [Licencia Pública General de GNU](LICENSE), versión 2 o, si lo prefieres, cualquier versión posterior. Se distribuye sin ninguna garantía.

## Créditos

Desarrollado por Juan David Franco para ZZ Contigo.

- Tipografía [Archivo](https://github.com/Omnibus-Type/Archivo), con [licencia SIL Open Font 1.1](assets/fonts/OFL.txt).
- Los logotipos, las marcas y las fotos de productos de las capturas pertenecen a sus dueños.
