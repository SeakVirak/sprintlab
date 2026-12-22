<?php

namespace App\Services;

use App\Enums\ProjectCriticality;
use App\Enums\ProjectProfile;

class ProjectProfileSuggester
{
    public function suggest(
        int $teamSize,
        int $durationWeeks,
        bool $hasExternalCustomer,
        bool $hasContract,
        ProjectCriticality $criticality,
    ): ProjectProfile {
        if ($hasExternalCustomer || $hasContract || $criticality === ProjectCriticality::High) {
            return ProjectProfile::Formal;
        }

        if ($teamSize <= 3 && $durationWeeks <= 6) {
            return ProjectProfile::Lite;
        }

        return ProjectProfile::Standard;
    }

    /**
     * Return a human-readable explanation for the suggested profile.
     */
    public function reason(
        int $teamSize,
        int $durationWeeks,
        bool $hasExternalCustomer,
        bool $hasContract,
        ProjectCriticality $criticality,
    ): string {
        $formalTriggers = [];

        if ($hasExternalCustomer) {
            $formalTriggers[] = 'external customer';
        }

        if ($hasContract) {
            $formalTriggers[] = 'contract';
        }

        if ($criticality === ProjectCriticality::High) {
            $formalTriggers[] = 'high criticality';
        }

        if ($formalTriggers !== []) {
            return 'Suggested Formal because of: '.implode(', ', $formalTriggers).'.';
        }

        if ($teamSize <= 3 && $durationWeeks <= 6) {
            return 'Suggested Lite because team size is 3 or fewer and duration is 6 weeks or fewer.';
        }

        return 'Suggested Standard because team size or duration exceeds Lite limits without Formal triggers.';
    }
}
