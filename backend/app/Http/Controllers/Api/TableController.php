<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Models\Reservation;
use Illuminate\Http\Request;

class TableController extends Controller
{
    public function createTable(Request $request)
    {
        $data = $request->all();
        if (isset($data['restaurant'])) {
            $data['restaurant_id'] = $data['restaurant'];
            unset($data['restaurant']);
        }
        if (isset($data['tableNumber'])) {
            $data['table_number'] = $data['tableNumber'];
            unset($data['tableNumber']);
        }
        if (isset($data['tableType'])) {
            $data['table_type'] = $data['tableType'];
            unset($data['tableType']);
        }
        unset($data['id'], $data['_id']);

        $table = RestaurantTable::create($data);
        return response()->json($table, 201);
    }

    public function getTablesByRestaurant(Request $request, $restaurantId)
    {
        $tables = RestaurantTable::where('restaurant_id', $restaurantId)
            ->where('status', '!=', 'Disabled')
            ->get();

        if ($request->filled('eventId')) {
            $eventId = $request->eventId;
            $activeTableIds = Reservation::where('event_id', $eventId)
                ->whereIn('reservation_status', ['pending', 'confirmed'])
                ->pluck('table_id')
                ->toArray();

            $tables = $tables->filter(fn($t) => !in_array($t->id, $activeTableIds))->values();
        }

        return response()->json($tables);
    }

    public function updateTable(Request $request, $id)
    {
        $table = RestaurantTable::find($id);
        if (!$table) {
            return response()->json(['message' => 'Table not found'], 404);
        }

        $data = $request->all();
        if (isset($data['tableNumber'])) {
            $data['table_number'] = $data['tableNumber'];
            unset($data['tableNumber']);
        }
        if (isset($data['tableType'])) {
            $data['table_type'] = $data['tableType'];
            unset($data['tableType']);
        }
        unset($data['id'], $data['_id'], $data['restaurant_id']);

        $table->update($data);
        return response()->json($table);
    }

    public function deleteTable($id)
    {
        $table = RestaurantTable::find($id);
        if (!$table) {
            return response()->json(['message' => 'Table not found'], 404);
        }
        $table->delete();
        return response()->json(['message' => 'Table removed']);
    }
}
