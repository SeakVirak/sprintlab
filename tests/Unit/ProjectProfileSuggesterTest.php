<?php

namespace Tests\Unit;

use App\Enums\ProjectCriticality;
use App\Enums\ProjectProfile;
use App\Services\ProjectProfileSuggester;
use PHPUnit\Framework\TestCase;

class ProjectProfileSuggesterTest extends TestCase
{
    private ProjectProfileSuggester $suggester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->suggester = new ProjectProfileSuggester;
    }

    public function test_external_customer_suggests_formal(): void
    {
        $profile = $this->suggester->suggest(
            teamSize: 2,
            durationWeeks: 3,
            hasExternalCustomer: true,
            hasContract: false,
            criticality: ProjectCriticality::Low,
        );

        $this->assertSame(ProjectProfile::Formal, $profile);
    }

    public function test_contract_suggests_formal(): void
    {
        $profile = $this->suggester->suggest(
            teamSize: 2,
            durationWeeks: 4,
            hasExternalCustomer: false,
            hasContract: true,
            criticality: ProjectCriticality::Low,
        );

        $this->assertSame(ProjectProfile::Formal, $profile);
    }

    public function test_high_criticality_suggests_formal(): void
    {
        $profile = $this->suggester->suggest(
            teamSize: 1,
            durationWeeks: 2,
            hasExternalCustomer: false,
            hasContract: false,
            criticality: ProjectCriticality::High,
        );

        $this->assertSame(ProjectProfile::Formal, $profile);
    }

    public function test_small_short_internal_project_at_boundary_suggests_lite(): void
    {
        $profile = $this->suggester->suggest(
            teamSize: 3,
            durationWeeks: 6,
            hasExternalCustomer: false,
            hasContract: false,
            criticality: ProjectCriticality::Medium,
        );

        $this->assertSame(ProjectProfile::Lite, $profile);
    }

    public function test_team_size_four_with_six_weeks_suggests_standard(): void
    {
        $profile = $this->suggester->suggest(
            teamSize: 4,
            durationWeeks: 6,
            hasExternalCustomer: false,
            hasContract: false,
            criticality: ProjectCriticality::Low,
        );

        $this->assertSame(ProjectProfile::Standard, $profile);
    }

    public function test_team_size_three_with_seven_weeks_suggests_standard(): void
    {
        $profile = $this->suggester->suggest(
            teamSize: 3,
            durationWeeks: 7,
            hasExternalCustomer: false,
            hasContract: false,
            criticality: ProjectCriticality::Low,
        );

        $this->assertSame(ProjectProfile::Standard, $profile);
    }

    public function test_reason_explains_matched_rule(): void
    {
        $formalReason = $this->suggester->reason(2, 3, true, true, ProjectCriticality::High);
        $this->assertStringContainsString('Formal', $formalReason);
        $this->assertStringContainsString('external customer', $formalReason);
        $this->assertStringContainsString('contract', $formalReason);
        $this->assertStringContainsString('high criticality', $formalReason);

        $liteReason = $this->suggester->reason(3, 6, false, false, ProjectCriticality::Low);
        $this->assertStringContainsString('Lite', $liteReason);

        $standardReason = $this->suggester->reason(5, 10, false, false, ProjectCriticality::Medium);
        $this->assertStringContainsString('Standard', $standardReason);
    }
}
