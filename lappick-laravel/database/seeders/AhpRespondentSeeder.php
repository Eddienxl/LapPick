<?php

namespace Database\Seeders;

use App\Models\AhpRespondent;
use Illuminate\Database\Seeder;
use RuntimeException;

class AhpRespondentSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('../data/clean/group_ahp_respondents.json');
        if (! file_exists($path)) {
            $this->command?->warn("Dataset responden Group AHP tidak ditemukan di {$path}; lewati seeding responden (gunakan Import CSV di Wizard).");

            return;
        }

        $raw = json_decode((string) file_get_contents($path), true);
        if (! is_array($raw) || ! isset($raw['personas']) || ! is_array($raw['personas'])) {
            throw new RuntimeException('Format group_ahp_respondents.json tidak valid.');
        }

        $dataStatus = (string) ($raw['data_status'] ?? 'prototype_sample');
        $seenCodes = [];

        foreach ($raw['personas'] as $slug => $persona) {
            foreach (($persona['respondents'] ?? []) as $resp) {
                $code = (string) $resp['respondent_id'];
                $seenCodes[] = $code;
                AhpRespondent::updateOrCreate(
                    ['respondent_code' => $code],
                    [
                        'persona_slug' => (string) $slug,
                        'label_id' => (string) $resp['label_id'],
                        'label_en' => (string) ($resp['label_en'] ?? $resp['label_id']),
                        'context_id' => (string) ($resp['context_id'] ?? ''),
                        'saaty_scores' => $resp['saaty_scores'],
                        'pairwise_matrix' => $resp['pairwise_matrix'],
                        'weights' => $resp['weights'],
                        'lambda_max' => (float) $resp['lambda_max'],
                        'ci' => (float) $resp['ci'],
                        'cr' => (float) $resp['cr'],
                        'is_consistent' => (bool) $resp['is_consistent'],
                        'data_status' => $dataStatus,
                    ]
                );
            }
        }

        if (count($seenCodes) > 0) {
            AhpRespondent::query()->whereNotIn('respondent_code', $seenCodes)->delete();
        }
    }
}
