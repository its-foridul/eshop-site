<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One SMS the website tried to send, and what the SMS company answered.
 */
#[Fillable(['phone', 'event', 'message', 'status', 'response'])]
class SmsLog extends Model {}
