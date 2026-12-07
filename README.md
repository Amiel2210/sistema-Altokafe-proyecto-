# Sistema Altokafe - Inventario y Trazabilidad de Cafe de Especialidad

## Rutas del Sistema (Middleware auth / guest / api)

```text


## Rutas y Seguridad (Autenticación)

- **Rutas públicas (`guest`):** `/login` (solo accesible si no hay sesión iniciada).
- **Rutas protegidas (`auth`):** `/`, `/inventario`, `/lotes`, `/movimientos`, `/proveedores` y `POST /logout` (requieren sesión activa; redirigen a `/login` si no hay usuario autenticado).
- **Rutas API (`auth:sanctum`):** `/api/lotes` y `/api/movimientos`.

```text
ANY       / ..................................... Illuminate\Routing › RedirectController
  POST      api/login ................................................... routes/api.php:10
  GET|HEAD  api/lotes ....................... api.lotes.index › Api\LoteApiController@index
  POST      api/lotes ....................... api.lotes.store › Api\LoteApiController@store
  GET|HEAD  api/lotes/{lote} .................. api.lotes.show › Api\LoteApiController@show
  GET|HEAD  api/movimientos ..... api.movimientos.index › Api\MovimientoApiController@index
  POST      api/movimientos ..... api.movimientos.store › Api\MovimientoApiController@store
  GET|HEAD  inventario .... inventario.index › Livewire\Mechanisms › LivewirePageController
  GET|HEAD  livewire-5f2c5658/css/{component}.css vendor/livewire/livewire/src/Features/Su…
  GET|HEAD  livewire-5f2c5658/css/{component}.global.css vendor/livewire/livewire/src/Feat…
  GET|HEAD  livewire-5f2c5658/js/{component}.js vendor/livewire/livewire/src/Features/Supp…
  GET|HEAD  livewire-5f2c5658/livewire.csp.min.js.map Livewire\Mechanisms › FrontendAssets…
  GET|HEAD  livewire-5f2c5658/livewire.js Livewire\Mechanisms › FrontendAssets@returnJavaS…
  GET|HEAD  livewire-5f2c5658/livewire.min.js.map Livewire\Mechanisms › FrontendAssets@maps
  GET|HEAD  livewire-5f2c5658/preview-file/{filename} livewire.preview-file › Livewire\Fea…
  POST      livewire-5f2c5658/update default-livewire.update › Livewire\Mechanisms › Handl…
  POST      livewire-5f2c5658/upload-file livewire.upload-file › Livewire\Features › FileU…
  GET|HEAD  login .................... login › Livewire\Mechanisms › LivewirePageController
  POST      logout ............................................. logout › routes/web.php:23
  GET|HEAD  lotes .............. lotes.index › Livewire\Mechanisms › LivewirePageController
  GET|HEAD  movimientos .. movimientos.index › Livewire\Mechanisms › LivewirePageController
  GET|HEAD  proveedores .. proveedores.index › Livewire\Mechanisms › LivewirePageController
  GET|HEAD  sanctum/csrf-cookie sanctum.csrf-cookie › Laravel\Sanctum › CsrfCookieControll…
  GET|HEAD  storage/{path} storage.local › vendor/laravel/framework/src/Illuminate/Filesys…
  PUT       storage/{path} storage.local.upload › vendor/laravel/framework/src/Illuminate/…
  GET|HEAD  up ........................................ Illum
