<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A rewards setting saved in the app. A saved value wins over the .env default. */
#[Fillable(['name', 'value', 'updated_by'])]
class RewardSetting extends Model
{
}
