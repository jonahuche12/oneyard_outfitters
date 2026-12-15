<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Who changed a rewards setting, from what, to what, and why. */
#[Fillable(['name', 'old_value', 'new_value', 'reason', 'actor_id'])]
class RewardSettingAudit extends Model
{
}
