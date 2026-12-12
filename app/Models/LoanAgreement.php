<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class LoanAgreement extends Model
{
    use HasUuids;
    use BelongsToTenant;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = [
        'particulars' => 'array',
        'terms_explained' => 'boolean',
        'borrower_signed_at' => 'datetime',
        'guarantor_signed_at' => 'datetime',
        'official_signed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function loan() { return $this->belongsTo(Loan::class); }
    public function guarantor() { return $this->belongsTo(Guarantor::class); }
    public function official() { return $this->belongsTo(User::class, 'official_id'); }

    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }
}
