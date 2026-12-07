<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderReceive;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderReciverController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $result = DB::transaction(function () use ($id) {
            $receiver = OrderReceive::findOrFail($id);
            $order = $receiver->order;
            $old = [
                'order_id' => $receiver->order_id,
                'parcel_code' => $receiver->parcel_code,
                'receive_name' => $receiver->receive_name,
                'receive_mobile' => $receiver->receive_mobile,
                'parcel_pice' => (float) $receiver->getParcelPriceValue(),
                'payment_type' => $receiver->payment_type,
                'delivery_status' => $receiver->delivery_status,
            ];

            $receiver->delete();

            if ($order) {
                $remainingReceivers = $order->receivers()->get();
                $order->update([
                    'parcel_amount' => $remainingReceivers->count(),
                    'parcel_total' => $remainingReceivers->sum(fn ($r) => $r->getParcelPriceValue()),
                ]);
            }

            app(ActivityLogger::class)->log(
                'order_receive.deleted',
                $receiver,
                $old,
                [],
                'ลบรายการพัสดุ ' . $receiver->parcel_code
            );

            return [
                'deleted' => true,
                'id' => (int) $id,
            ];
        });

        return response()->json($result);
    }
}
