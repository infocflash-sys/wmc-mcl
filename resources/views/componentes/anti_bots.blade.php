{{--
  Campos de defensa anti-robots para formularios publicos (ver App\Nucleo\Seguridad\ProtegerFormularioPublico):
  - `sitio_web`: trampa (honeypot), invisible para personas; si llega con texto, es un robot.
  - `_t`: token cifrado con la hora de emision; el servidor rechaza envios demasiado rapidos o vencidos.
--}}
<div class="trampa" aria-hidden="true"><label>No completar <input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>
<input type="hidden" name="_t" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) time()) }}">
