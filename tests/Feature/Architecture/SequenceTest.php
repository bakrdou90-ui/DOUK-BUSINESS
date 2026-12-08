<?php

namespace Tests\Feature\Architecture;

use App\Enums\SequenceType;
use App\Models\Company;
use App\Models\Product;
use App\Services\SequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SequenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_are_sequential_and_separate_per_company(): void
    {
        $service = app(SequenceService::class);
        [$a, $b] = Company::factory()->count(2)->create();

        $this->assertSame('PRD-00001', $service->next($a, SequenceType::Product));
        $this->assertSame('PRD-00002', $service->next($a, SequenceType::Product));
        $this->assertSame('PRD-00001', $service->next($b, SequenceType::Product));
    }

    public function test_yearly_sequences_restart_each_year(): void
    {
        $service = app(SequenceService::class);
        $company = Company::factory()->create();

        $this->assertSame('TR-2026-00001', $service->next($company, SequenceType::StockTransfer, Carbon::create(2026, 12, 31)));
        $this->assertSame('TR-2026-00002', $service->next($company, SequenceType::StockTransfer, Carbon::create(2026, 12, 31)));
        $this->assertSame('TR-2027-00001', $service->next($company, SequenceType::StockTransfer, Carbon::create(2027, 1, 1)));
    }

    public function test_auto_sku_skips_manually_used_references(): void
    {
        $company = Company::factory()->create();
        $this->useCompany($company);
        Product::factory()->create(['company_id' => $company->id, 'sku' => 'PRD-00001']);

        $auto = Product::factory()->create(['company_id' => $company->id]);

        $this->assertSame('PRD-00002', $auto->sku);
    }

    public function test_counter_can_be_aligned_for_data_migration(): void
    {
        $service = app(SequenceService::class);
        $company = Company::factory()->create();

        $service->ensureAtLeast($company, SequenceType::Product, 500);
        $service->ensureAtLeast($company, SequenceType::Product, 10); // ne recule jamais

        $this->assertSame('PRD-00501', $service->next($company, SequenceType::Product));
    }
}
