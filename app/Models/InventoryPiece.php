<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryPiece extends Model
{
    protected $fillable = ['variant_id', 'serial', 'location', 'hallmark', 'certificate_id', 'state'];
}
