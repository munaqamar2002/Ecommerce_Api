<?php

namespace App\Traits\ItemBundleComponent;

use App\Models\Item\Item;

trait HandlesBundleComponentSyncing
{

    protected function syncBundleComponents(Item $item, ?array $bundleComponentsData): void
    {
        if (!method_exists($item, 'bundleComponents')) {
            return;
        }

        if ($bundleComponentsData === null) {
            return;
        }

        $processedChildIds = [];

        foreach ($bundleComponentsData as $data) {
            if (!isset($data['child_item_id'])) {
                continue;
            }

            $join = $item->bundleComponents()->updateOrCreate(
                ['child_item_id' => $data['child_item_id']],
                ['quantity' => $data['quantity'] ?? 1]
            );

            $processedChildIds[] = $data['child_item_id'];
        }

        $item->bundleComponents()->whereNotIn('child_item_id', $processedChildIds)->delete();
    }
}
