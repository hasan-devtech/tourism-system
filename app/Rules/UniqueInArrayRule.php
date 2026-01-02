<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

class UniqueInArrayRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Extract the base attribute name (e.g., 'activities.*.name' becomes 'activities')
        $attributeName = explode('.', $attribute)[0];

        // Get all the values for this attribute from the request
        $allValues = request($attributeName);

        // Flatten the array to get all the names
        $names = Arr::pluck($allValues, 'name');

        // Count the occurrences of each name
        $counts = array_count_values($names);

        // Check if the current value has more than one occurrence
        if (isset($counts[$value]) && $counts[$value] > 1) {
            $fail('The activities name must be unique.');
        }
    }
}
