<?php

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class IdentifierPresentationTest extends TestCase
{
    public function test_uuid_is_short_on_screen_but_full_value_is_inspectable_and_copyable(): void
    {
        $id = '1b2f6183-0000-4000-8000-00000000db4d';
        $html = Blade::render('<x-admin-identifier :value="$id" field="booking_id" />', compact('id'));

        $this->assertStringContainsString('1b2f6183…db4d', $html);
        $this->assertStringContainsString('data-full-id="'.$id.'"', $html);
        $this->assertStringContainsString('title="'.$id.'"', $html);
        $this->assertStringContainsString('Copy full ID', $html);
    }

    public function test_numeric_and_transaction_references_are_not_shortened(): void
    {
        $numeric = Blade::render('<x-admin-identifier :value="$value" field="id" />', ['value' => 42]);
        $reference = Blade::render('<x-admin-identifier :value="$value" field="bill_code" />',
            ['value' => '1b2f6183-0000-4000-8000-00000000db4d']);

        $this->assertStringContainsString('42', $numeric);
        $this->assertStringNotContainsString('data-full-id', $numeric);
        $this->assertStringContainsString('1b2f6183-0000-4000-8000-00000000db4d', $reference);
        $this->assertStringNotContainsString('data-full-id', $reference);
    }
}
