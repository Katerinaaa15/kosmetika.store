<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;
// E-pasta klase, kas tiek izmantota, lai nosūtītu pasūtījuma apstiprinājuma e-pastu lietotājam
class OrderConfirmed extends Mailable
{
    use Queueable, SerializesModels; // Nodrošina, ka e-pasta ziņojums var tikt ievietots rindā un serializēts
    /**
     * Izveido jaunu e-pasta ziņojuma instanci
     */
    public $order;
// Nodrošina, ka pasūtījuma dati ir pieejami e-pasta skatā
    public function __construct(Order $order)
    {
        $this->order = $order;
    }
// Konfigurē e-pasta ziņojuma saturu un skatu, kas tiks izmantots, lai nosūtītu pasūtījuma apstiprinājuma e-pastu
    public function build()
    {
        return $this->subject('Pasūtījuma apstiprinājums')
                    ->view('emails.order_confirmed');
    }
    /**
     * Sniedz e-pasta ziņojuma aploksnes informāciju, piemēram, tēmu un adresātu
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
