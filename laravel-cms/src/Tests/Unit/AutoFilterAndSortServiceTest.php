<?php

namespace HMsoft\Cms\Tests\Unit;

use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use HMsoft\Cms\Models\Shop\Item;
use HMsoft\Cms\Data\DynamicFilterData;
use PHPUnit\Framework\TestCase;

class AutoFilterAndSortServiceTest extends TestCase
{
    /** @test */
    public function it_applies_surgical_select_on_main_table_columns()
    {
        $service = new AutoFilterAndSortService(new Item());
        $query = Item::query();

        // محاكاة طلب حقلين فقط
        $service->buildQuery(new DynamicFilterData(columns: 'id,sku'));

        $sql = $query->toSql();

        // التحقق أن الاستعلام يحتوي فقط على الحقول المطلوبة
        $this->assertStringContainsString('select `items`.`id`, `items`.`sku` from `items`', $sql);
    }

    /** @test */
    public function it_automatically_injects_foreign_keys_for_relations()
    {
        $service = new AutoFilterAndSortService(new Item());
        $query = Item::query();

        // طلب كائن التصنيف كاملًا
        $service->buildQuery(new DynamicFilterData(columns: 'id,category.*'));

        $sql = $query->toSql();

        // التحقق أن المحرك استنتج وجود category_id وحقنه في الـ Select لضمان عمل الربط
        $this->assertStringContainsString('`items`.`category_id`', $sql);
    }

    /** @test */
    public function it_loads_nested_relations_dynamically()
    {
        $service = new AutoFilterAndSortService(new Item());
        $query = Item::query();

        $service->buildQuery(new DynamicFilterData(columns: 'id,vendor.profile.*'));

        // التحقق أن العلاقات المشحونة تحتوي على السلسلة كاملة
        $this->assertArrayHasKey('vendor.profile', $query->getEagerLoads());
    }
}
