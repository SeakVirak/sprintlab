<?php

namespace Tests\Unit;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use PHPUnit\Framework\TestCase;

class ItemEnumsTest extends TestCase
{
    public function test_item_type_values_and_labels(): void
    {
        $this->assertSame(['epic', 'story', 'task', 'bug'], ItemType::values());
        $this->assertSame('Epic', ItemType::Epic->label());
        $this->assertSame('Story', ItemType::Story->label());
        $this->assertSame('Task', ItemType::Task->label());
        $this->assertSame('Bug', ItemType::Bug->label());
    }

    public function test_item_priority_values_and_labels(): void
    {
        $this->assertSame(['low', 'medium', 'high', 'critical'], ItemPriority::values());
        $this->assertSame('Low', ItemPriority::Low->label());
        $this->assertSame('Medium', ItemPriority::Medium->label());
        $this->assertSame('High', ItemPriority::High->label());
        $this->assertSame('Critical', ItemPriority::Critical->label());
    }

    public function test_item_status_values_and_labels(): void
    {
        $this->assertSame(['todo', 'in_progress', 'review', 'done'], ItemStatus::values());
        $this->assertSame('To do', ItemStatus::Todo->label());
        $this->assertSame('In progress', ItemStatus::InProgress->label());
        $this->assertSame('Review', ItemStatus::Review->label());
        $this->assertSame('Done', ItemStatus::Done->label());
    }
}
