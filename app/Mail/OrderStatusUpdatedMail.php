<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Models\Order;
use App\Support\Storefront\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public ?EmailTemplate $template = null;

    /** @var array<string, string> */
    public array $params = [];

    public function __construct(public Order $order)
    {
        EmailTemplate::ensureDefaults();

        $this->template = EmailTemplate::query()
            ->where('key', 'order_status_updated')
            ->where('active', true)
            ->first();

        $this->params = [
            'customer_name' => (string) $order->customerName(),
            'order_number' => (string) $order->number,
            'total' => Money::format($order->grand_total),
            'status' => $order->status->label(),
        ];
    }

    public function envelope(): Envelope
    {
        $subject = $this->template
            ? $this->template->render('subject', $this->params)
            : 'Sipariş durumunuz güncellendi — '.$this->order->number;

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order-status-updated');
    }
}
