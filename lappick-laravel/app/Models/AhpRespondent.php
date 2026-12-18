<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $persona_slug
 * @property string $respondent_code
 * @property string $label_id
 * @property string|null $label_en
 * @property string|null $context_id
 * @property array<int, int|float> $saaty_scores
 * @property array<int, array<int, float>> $pairwise_matrix
 * @property array<string, float> $weights
 * @property float $lambda_max
 * @property float $ci
 * @property float $cr
 * @property bool $is_consistent
 * @property string $data_status
 */
class AhpRespondent extends Model
{
    protected $fillable = [
        'persona_slug',
        'respondent_code',
        'label_id',
        'label_en',
        'context_id',
        'saaty_scores',
        'pairwise_matrix',
        'weights',
        'lambda_max',
        'ci',
        'cr',
        'is_consistent',
        'data_status',
    ];

    protected function casts(): array
    {
        return [
            'saaty_scores' => 'array',
            'pairwise_matrix' => 'array',
            'weights' => 'array',
            'lambda_max' => 'float',
            'ci' => 'float',
            'cr' => 'float',
            'is_consistent' => 'boolean',
        ];
    }

    public function localizedLabel(): string
    {
        if (app()->getLocale() === 'en' && ! empty($this->label_en)) {
            return $this->label_en;
        }

        return $this->label_id;
    }
}
