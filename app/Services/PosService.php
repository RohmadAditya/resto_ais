<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\PosTransaction;
use App\Models\PosTransactionItem;
use App\Models\RestaurantSetting;
use App\Models\StockMovementWaste;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosService
{
    /**
     * Proses checkout POS dengan Database Transaction & Pessimistic Locking (anti-overselling).
     *
     * @param  array<int, array{menu_item_id: int, quantity: int}>  $cartItems
     */
    public function checkout(
        User $cashier,
        array $cartItems,
        int $paymentMethodId,
        ?float $cashReceived = null,
        ?string $paymentReference = null
    ): PosTransaction {
        if (empty($cartItems)) {
            throw ValidationException::withMessages(['items' => 'Keranjang belanja tidak boleh kosong.']);
        }

        return DB::transaction(function () use ($cashier, $cartItems, $paymentMethodId, $cashReceived, $paymentReference) {
            $paymentMethod = PaymentMethod::where('id', $paymentMethodId)
                ->where('is_active', true)
                ->first();

            if (! $paymentMethod) {
                throw ValidationException::withMessages(['payment_method_id' => 'Metode pembayaran tidak valid atau nonaktif.']);
            }

            if ($paymentMethod->requires_reference && blank($paymentReference)) {
                throw ValidationException::withMessages(['payment_reference' => "Nomor referensi wajib diisi untuk {$paymentMethod->name}."]);
            }

            // Gabungkan kuantitas jika ada item duplikat
            $requestedQtyById = [];
            foreach ($cartItems as $row) {
                $id = (int) $row['menu_item_id'];
                $qty = (int) $row['quantity'];
                if ($qty <= 0) {
                    throw ValidationException::withMessages(['items' => 'Kuantitas item harus minimal 1.']);
                }
                $requestedQtyById[$id] = ($requestedQtyById[$id] ?? 0) + $qty;
            }

            $itemIds = array_keys($requestedQtyById);
            sort($itemIds);

            // Pessimistic Lock (SELECT ... FOR UPDATE) dalam urutan deterministik
            $menuItems = MenuItem::whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($menuItems->count() !== count($itemIds)) {
                throw ValidationException::withMessages(['items' => 'Sebagian menu tidak ditemukan atau sudah dihapus.']);
            }

            $subtotal = 0;
            $preparedItems = [];

            foreach ($requestedQtyById as $id => $qty) {
                /** @var MenuItem $menu */
                $menu = $menuItems->get($id);

                if (! $menu->is_active) {
                    throw ValidationException::withMessages(['items' => "Menu '{$menu->name}' sedang nonaktif."]);
                }

                // Aturan Stok Tegas: hanya Porsi Tunggal Prasmanan yang memotong stok
                if ($menu->type === 'single_portion' && $menu->stock_qty < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok '{$menu->name}' tidak mencukupi (tersisa {$menu->stock_qty} porsi, diminta {$qty}).",
                    ]);
                }

                $lineSubtotal = (float) $menu->selling_price * $qty;
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'menu' => $menu,
                    'quantity' => $qty,
                    'unit_price' => (float) $menu->selling_price,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $setting = RestaurantSetting::current();
            $pb1Rate = $setting->pb1_enabled ? (float) $setting->pb1_rate : 0.0;
            $pb1Amount = round($subtotal * ($pb1Rate / 100), 0);
            $grandTotal = $subtotal + $pb1Amount;

            $changeAmount = null;
            if ($paymentMethod->type === 'cash') {
                if ($cashReceived === null || $cashReceived < $grandTotal) {
                    throw ValidationException::withMessages([
                        'cash_received' => 'Nominal uang tunai diterima kurang dari Grand Total.',
                    ]);
                }
                $changeAmount = $cashReceived - $grandTotal;
            } else {
                $cashReceived = null;
            }

            $transaction = PosTransaction::create([
                'transaction_code' => 'POS-'.now()->format('Ymd-His').'-'.strtoupper(Str::random(4)),
                'payment_method_id' => $paymentMethod->id,
                'payment_method_name_snapshot' => $paymentMethod->name,
                'subtotal' => $subtotal,
                'pb1_rate_snapshot' => $pb1Rate,
                'pb1_amount' => $pb1Amount,
                'grand_total' => $grandTotal,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'payment_reference' => $paymentMethod->type === 'non_cash' ? $paymentReference : null,
                'status' => 'completed',
                'cashier_id' => $cashier->id,
            ]);

            foreach ($preparedItems as $line) {
                /** @var MenuItem $menu */
                $menu = $line['menu'];
                $qty = $line['quantity'];

                PosTransactionItem::create([
                    'pos_transaction_id' => $transaction->id,
                    'menu_item_id' => $menu->id,
                    'menu_name_snapshot' => $menu->name,
                    'menu_type_snapshot' => $menu->type,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $qty,
                    'subtotal' => $line['subtotal'],
                ]);

                if ($menu->type === 'single_portion') {
                    $before = $menu->stock_qty;
                    $after = $before - $qty;
                    $menu->update(['stock_qty' => $after]);

                    StockMovementWaste::create([
                        'menu_item_id' => $menu->id,
                        'type' => 'pos_sale',
                        'quantity_change' => -$qty,
                        'stock_before' => $before,
                        'stock_after' => $after,
                        'reference_type' => PosTransaction::class,
                        'reference_id' => $transaction->id,
                        'notes' => "Penjualan POS {$transaction->transaction_code}",
                        'created_by' => $cashier->id,
                    ]);
                }
            }

            AuditLog::record('pos_checkout', $transaction, null, [
                'transaction_code' => $transaction->transaction_code,
                'grand_total' => $transaction->grand_total,
            ]);

            app(AccountingService::class)->postPosSale($transaction, $paymentMethod);

            return $transaction;
        });
    }

    /**
     * Eksekusi Void transaksi POS dengan anti double-void & pengembalian stok otomatis.
     */
    public function voidTransaction(PosTransaction $transaction, User $actor, string $reason): PosTransaction
    {
        if (blank($reason)) {
            throw ValidationException::withMessages(['void_reason' => 'Alasan void wajib diisi.']);
        }

        return DB::transaction(function () use ($transaction, $actor, $reason) {
            /** @var PosTransaction $lockedTx */
            $lockedTx = PosTransaction::where('id', $transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTx->status === 'void') {
                throw ValidationException::withMessages(['status' => 'Transaksi ini sudah berstatus Void sebelumnya.']);
            }

            $items = $lockedTx->items()->orderBy('menu_item_id')->get();
            $singlePortionIds = $items->where('menu_type_snapshot', 'single_portion')
                ->pluck('menu_item_id')
                ->unique()
                ->sort()
                ->values()
                ->all();

            $menuItems = MenuItem::withTrashed()
                ->whereIn('id', $singlePortionIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                if ($item->menu_type_snapshot !== 'single_portion') {
                    continue;
                }

                /** @var MenuItem|null $menu */
                $menu = $menuItems->get($item->menu_item_id);
                if (! $menu) {
                    continue;
                }

                $before = $menu->stock_qty;
                $after = $before + $item->quantity;
                $menu->update(['stock_qty' => $after]);

                StockMovementWaste::create([
                    'menu_item_id' => $menu->id,
                    'type' => 'pos_void',
                    'quantity_change' => $item->quantity,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'reference_type' => PosTransaction::class,
                    'reference_id' => $lockedTx->id,
                    'notes' => "Retur Void {$lockedTx->transaction_code}: {$reason}",
                    'created_by' => $actor->id,
                ]);
            }

            $lockedTx->update([
                'status' => 'void',
                'void_reason' => $reason,
                'voided_by' => $actor->id,
                'voided_at' => now(),
            ]);

            AuditLog::record('pos_void', $lockedTx, ['status' => 'completed'], [
                'status' => 'void',
                'void_reason' => $reason,
            ]);

            app(AccountingService::class)->postPosVoid($lockedTx);

            return $lockedTx;
        });
    }
}
