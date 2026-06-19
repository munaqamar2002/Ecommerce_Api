<?php

namespace App\Repositories\Contracts;

use App\Models\Order;
use HMsoft\Cms\Repositories\Contracts\BaseRepositoryInterface;

interface OrderRepositoryInterface extends BaseRepositoryInterface
{
    // public function updateStatus(Order $order, string $status): Order;

    // public function accept(Order $order): Order;

    // public function reject(Order $order, string $message): Order;

    // public function cancel(Order $order, ?string $message = null): Order;

    // public function deleteByUser(Order $order, int $userId): bool;

    // public function cancelByUser(Order $order, int $userId, ?string $message = null): Order;

    // public function markAsDelivering(Order $order): Order;

    // public function markAsCompleted(Order $order): Order;

       // Unified Status Method
       public function changeStatus(Order $order, string $newStatus, $user, ?string $reason = null): Order;

       // Unified Delete Method
       public function deleteOrder(Order $order, $user): bool;
}

