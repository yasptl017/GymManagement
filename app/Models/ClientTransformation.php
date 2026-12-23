<?php

namespace App\Models;

use Database\Factories\ClientTransformationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientTransformation extends Model
{
    /** @use HasFactory<ClientTransformationFactory> */
    use HasFactory;

    public const UNITS = ['Days', 'Weeks', 'Months', 'Years'];

    protected $fillable = [
        'branch_id', 'trainer_id', 'client_name', 'period', 'unit', 'title', 'description',
    ];

    protected function casts(): array
    {
        return ['period' => 'integer'];
    }

    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }
}
