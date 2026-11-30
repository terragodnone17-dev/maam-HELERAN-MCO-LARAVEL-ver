<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

final class StationData
{
    public const KEYS = [
        'Customers' => 'customer_id',
        'Products' => 'product_id',
        'Orders' => 'order_id',
        'Order_Items' => 'order_item_id',
        'Payments' => 'payment_id',
        'Cash_Refunds' => 'refund_id',
        'Customer_Account_Ledger' => 'entry_id',
        'Container_Ledger' => 'container_entry_id',
        'Inventory_Movements' => 'movement_id',
        'Delivery_Riders' => 'rider_id',
        'Delivery_Trips' => 'trip_id',
        'Delivery_Trip_Orders' => 'trip_order_id',
        'Expenses' => 'expense_id',
        'Cash_Closings' => 'closing_id',
        'Audit_Logs' => 'log_id',
        'Backup_History' => 'backup_id',
    ];

    public function snapshot(): array
    {
        $tables = [];
        foreach (self::KEYS as $table => $key) {
            $tables[$table] = DB::table($table)->orderBy($key)->get()->all();
        }

        $sequences = DB::table('sqlite_sequence')->whereIn('name', array_keys($tables))
            ->orderBy('name')->pluck('seq', 'name')->all();

        return [
            'tables' => $tables,
            'sequences' => (object) $sequences,
            'revision' => hash('sha256', json_encode([$tables, $sequences], JSON_THROW_ON_ERROR)),
        ];
    }

    public function audit(string $action, string $entity, string $record, string $reason): void
    {
        DB::table('Audit_Logs')->insert([
            'admin_id' => 1,
            'action_type' => $action,
            'entity_name' => $entity,
            'record_id' => $record,
            'reason' => $reason,
            'created_at' => now()->toISOString(),
        ]);
    }

    public function columns(string $table): array
    {
        return array_column(DB::select('PRAGMA table_info("'.$table.'")'), 'name');
    }

    public function apply(array $change): void
    {
        $table = $change['table'] ?? '';
        abort_unless(is_string($table) && isset(self::KEYS[$table]), 422, 'Unknown station table.');
        $key = self::KEYS[$table];
        $action = $change['action'] ?? '';
        $row = $change['row'] ?? [];
        abort_unless(is_array($row) && !array_diff(array_keys($row), $this->columns($table)), 422, 'Invalid record fields.');
        abort_if($table === 'Audit_Logs' && $action !== 'insert', 422, 'Audit entries are read-only.');

        $query = DB::table($table);
        if ($action === 'insert') {
            abort_unless(isset($row[$key]) && is_int($row[$key]) && $row[$key] > 0, 422, 'Record ID is required.');
            if ($table === 'Inventory_Movements' && ($row['movement_type'] ?? null) === 'sale_deduction') {
                $productId = $row['product_id'] ?? null;
                $quantity = $row['quantity'] ?? null;
                abort_unless(is_int($productId) && is_int($quantity) && $quantity > 0, 422, 'Invalid stock deduction.');
                $product = DB::table('Products')->where('product_id', $productId)->first();
                abort_unless($product && $product->is_active && $product->tracks_stock, 422, 'The stock item is unavailable.');
                $stock = DB::table('Inventory_Movements')->where('product_id', $productId)->selectRaw(
                    "COALESCE(SUM(CASE
                        WHEN movement_type IN ('production_refill', 'initial_stock', 'manual_add', 'customer_return') THEN quantity
                        WHEN movement_type IN ('sale_deduction', 'damage', 'loss', 'manual_subtract') THEN -quantity
                        ELSE 0 END), 0) AS units"
                )->first()->units;
                abort_if($quantity > $stock, 422, 'Insufficient stock for '.$product->name.'.');
            }
            $query->insert($row);
            return;
        }
        if ($action === 'clear') {
            abort_unless($table === 'Inventory_Movements', 422, 'This table cannot be cleared.');
            $query->delete();
            return;
        }

        $id = $change['id'] ?? null;
        abort_unless(is_int($id) && $id > 0 && in_array($action, ['update', 'delete'], true), 422, 'Invalid record operation.');
        $query->where($key, $id);
        if ($action === 'delete') {
            $query->delete();
        } else {
            abort_if(isset($row[$key]), 422, 'Record IDs cannot be changed.');
            $query->update($row);
        }
    }
}
