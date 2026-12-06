<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $type
 * @property string|null $ticket_no
 * @property string|null $name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $company
 * @property string|null $monthly_requirement
 * @property string|null $blend_name
 * @property string|null $message
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Inquiry extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'type',
        'ticket_no',
        'name',
        'phone',
        'email',
        'company',
        'monthly_requirement',
        'blend_name',
        'message',
        'status',
    ];
}
