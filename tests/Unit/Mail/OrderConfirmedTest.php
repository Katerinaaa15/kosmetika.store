<?php
namespace Tests\Unit\Mail;
use App\Mail\OrderConfirmed;
use App\Models\Order;
use Tests\TestCase;
/**
 * Pasūtījuma apstiprinājuma e-pasta (OrderConfirmed) testi.
 */
class OrderConfirmedTest extends TestCase
{
    // Pasūtījums tiek saglabāts e-pasta objektā, lai to varētu attēlot veidnē
    public function test_order_is_stored_in_mailable(): void
    {
        $order = new Order();
        $mail = new OrderConfirmed($order);
        $this->assertSame($order, $mail->order);
    }

    // E-pastam ir pareiza tēma, skats (emails.order_confirmed) un nav pielikumu
    public function test_mailable_has_correct_subject_and_view(): void
    {
        $order = new Order();
        $mail = new OrderConfirmed($order);
        $builtMail = $mail->build();
        $this->assertSame(
            'Pasūtījuma apstiprinājums',
            $builtMail->subject
        );

        $this->assertSame(
            'emails.order_confirmed',
            $builtMail->view
        );

        $this->assertSame([], $mail->attachments());
    }
}
