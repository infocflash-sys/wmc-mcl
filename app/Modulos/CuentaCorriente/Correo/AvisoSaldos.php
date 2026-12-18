<?php

namespace App\Modulos\CuentaCorriente\Correo;

use App\Modulos\CuentaCorriente\Modelos\AlertaRegla;
use App\Modulos\CuentaCorriente\Servicios\CondicionesAlerta;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** MAIL DE ALERTA DE SALDOS: asunto con la regla, tabla de clientes que la cumplen (saldo, vencido, atraso, ultimo pago) y, si se pidio, el Excel adjunto. */
class AvisoSaldos extends Mailable
{
    public function __construct(public AlertaRegla $regla, public Collection $filas, public ?string $rutaExcel = null)
    {
    }

    /** Asunto: nombre de la regla y cantidad de clientes. */
    public function envelope(): Envelope
    {
        return new Envelope(subject: '[WMS MCL] Alerta de saldos: ' . $this->regla->nombre . ' (' . $this->filas->count() . ($this->filas->count() === 1 ? ' caso)' : ' casos)'));
    }

    /** Cuerpo HTML con la tabla de clientes. */
    public function content(): Content
    {
        return new Content(view: 'cuenta_corriente.correo_alerta', with: ['regla' => $this->regla, 'filas' => $this->filas, 'condicion' => CondicionesAlerta::CATALOGO[$this->regla->condicion] ?? null]);
    }

    /** Excel con el detalle (solo si la regla lo pide). */
    public function attachments(): array
    {
        return $this->rutaExcel ? [Attachment::fromPath($this->rutaExcel)->as('alerta-saldos-' . now()->format('Ymd') . '.xlsx')] : [];
    }
}
