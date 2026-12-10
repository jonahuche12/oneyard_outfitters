<?php

namespace Tests\Feature\Stores;

use App\Models\StoreExpense;
use Tests\TestCase;

class StoreExpenseCategoriesTest extends TestCase
{
    public function test_the_non_operating_list_is_goods_and_debts_only(): void
    {
        $this->assertEqualsCanonicalizing(
            [StoreExpense::CATEGORY_GOODS_PURCHASE, StoreExpense::CATEGORY_DEBT_REPAYMENT],
            StoreExpense::NON_OPERATING_CATEGORIES
        );
    }

    public function test_every_non_operating_category_is_a_real_category(): void
    {
        foreach (StoreExpense::NON_OPERATING_CATEGORIES as $category) {
            $this->assertContains($category, StoreExpense::CATEGORIES);
        }
    }

    public function test_the_threshold_list_follows_the_shared_list(): void
    {
        $this->assertSame(StoreExpense::NON_OPERATING_CATEGORIES, StoreExpense::THRESHOLD_EXCLUDED_CATEGORIES);
    }

    public function test_running_costs_are_not_in_the_non_operating_list(): void
    {
        foreach ([
            StoreExpense::CATEGORY_TRANSPORTATION,
            StoreExpense::CATEGORY_STAFF_EXPENSES,
            StoreExpense::CATEGORY_UTILITIES,
            StoreExpense::CATEGORY_OTHER,
        ] as $category) {
            $this->assertNotContains($category, StoreExpense::NON_OPERATING_CATEGORIES);
        }
    }
}
