<?php

namespace App\Services\Pricing;

use App\Models\MetalGrade;
use App\Models\MetalRate;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RateVersionService
{
    public function publish(MetalGrade $grade, array $input, User $actor): MetalRate
    {
        $values = Validator::make($input, [
            'currency' => ['required', 'in:INR'],
            'rate_per_gram' => ['required', 'string', 'regex:/^\d{1,12}(?:\.\d{1,6})?$/D', 'numeric', 'min:0.000001'],
            'effective_at' => ['required', 'date'],
            'source' => ['required', 'string', 'max:200'],
        ])->validate();
        $values['effective_at'] = Carbon::parse($values['effective_at'])->utc()->format('Y-m-d H:i:s.u');

        return DB::transaction(function () use ($grade, $actor, $values): MetalRate {
            MetalGrade::query()->lockForUpdate()->findOrFail($grade->getKey());

            if ($grade->rates()->where('currency', $values['currency'])->where('effective_at', $values['effective_at'])->exists()) {
                throw ValidationException::withMessages(['effective_at' => 'A rate already exists for this grade, currency and effective time.']);
            }

            return $grade->rates()->create($values + ['published_by' => $actor->getKey()]);
        }, attempts: 3);
    }
}
