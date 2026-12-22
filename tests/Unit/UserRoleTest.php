<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_it_defines_all_five_roles_with_expected_values_and_labels(): void
    {
        $expected = [
            ['case' => UserRole::Admin, 'value' => 'admin', 'label' => 'Admin'],
            ['case' => UserRole::PM, 'value' => 'pm', 'label' => 'PM'],
            ['case' => UserRole::ProductOwner, 'value' => 'product_owner', 'label' => 'Product Owner'],
            ['case' => UserRole::Developer, 'value' => 'developer', 'label' => 'Developer'],
            ['case' => UserRole::QA, 'value' => 'qa', 'label' => 'QA'],
        ];

        $this->assertCount(5, UserRole::cases());

        foreach ($expected as $item) {
            $this->assertSame($item['value'], $item['case']->value);
            $this->assertSame($item['label'], $item['case']->label());
        }
    }

    public function test_values_helper_returns_all_backing_strings(): void
    {
        $this->assertSame(
            ['admin', 'pm', 'product_owner', 'developer', 'qa'],
            UserRole::values(),
        );
    }
}
