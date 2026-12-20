<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One WhatsApp message about an order (unique per order and event).
 *
 * @property int $id
 * @property int $order_id
 * @property string $event
 * @property string $status
 * @property string|null $error
 */
class WhatsAppMessage extends Model
{
    public const SENDING = 'sending';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    protected $table = 'whatsapp_messages';

    protected $fillable = ['order_id', 'event', 'status', 'error'];
}
