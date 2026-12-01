<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EligibilityRule extends Model
{
    use HasFactory;

    public const REQUIREMENTS = [
        'crop_types' => 'Crop Type',
        'min_land_size' => 'Minimum Land Size',
        'max_land_size' => 'Maximum Land Size',
        'requires_rsbsa' => 'RSBSA Registration',
        'requires_association' => 'Farmers Association Membership',
        'requires_4ps' => '4Ps Beneficiary Status',
    ];

    protected $fillable = [
        'program_id',
        'program_benefit_id',
        'crop_types',
        'min_land_size',
        'max_land_size',
        'requires_rsbsa',
        'requires_valid_id',
        'requires_association',
        'requires_4ps',
        'critical_requirements',
    ];

    protected function casts(): array
    {
        return [
            'crop_types' => 'array',
            'critical_requirements' => 'array',
            'min_land_size' => 'decimal:2',
            'max_land_size' => 'decimal:2',
            'requires_rsbsa' => 'boolean',
            'requires_valid_id' => 'boolean',
            'requires_association' => 'boolean',
            'requires_4ps' => 'boolean',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function benefit(): BelongsTo
    {
        return $this->belongsTo(ProgramBenefit::class, 'program_benefit_id');
    }
}
