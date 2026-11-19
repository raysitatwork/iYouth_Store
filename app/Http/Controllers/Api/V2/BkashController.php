<?php


namespace App\Http\Controllers\Api\V2;

use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use phpDocumentor\Reflection\Types\This;

class BkashController extends Controller
{
    private $base_url;
    public function __construct()
    {
        if (get_setting('bkash_sandbox', 1)) {
            $this->base_url = "https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/";
        } else {
            $this->base_url = "https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/";
        }
    }



    public function callback(Request $request)
    {

        $allRequest = $request->all();
        if (isset($allRequest['status']) && $allRequest['status'] == 'success') {
            $resultdata = $this->execute($allRequest['paymentID']);

            if (!$resultdata) {
                $resultdata = $this->query($allRequest['paymentID']);
            }
            $response = json_decode($resultdata, true);
            $payerReference = explode("-", $response['payerReference']);

            if (isset($response['statusCode']) && $response['statusCode'] == "0000" && $response['transactionStatus'] == "Completed") {
                $payment_type = $payerReference[0];

                if ($payment_type == 'cart_payment') {
                    checkout_done($payerReference[1], json_encode($response));
                } elseif ($request->payment_type == 'order_re_payment') {
                    order_re_payment_done($payerReference[1], 'Bkash', json_encode($response));
                } elseif ($payment_type == 'wallet_payment') {
                    wallet_payment_done($payerReference[2], $payerReference[1], 'Bkash', json_encode($response));
                } elseif ($payment_type == 'customer_package_payment') {
                    customer_purchase_payment_done($payerReference[2], $payerReference[1], 'Bkash', json_encode($response));
                } elseif ($payment_type == 'seller_package_payment') {
                    seller_purchase_payment_done($payerReference[2], $payerReference[1], 'Bkash', json_encode($response));
                }

                return response()->json(['result' => true, 'message' => translate("Payment is successful")]);
            } else {
                self::fail($allRequest);
            }
        } else {
            self::fail($allRequest);
        }
    }

    public static function fail($payment_details)
    {
        return response()->json([
            'result' => false,
            'message' => translate('Payment Failed'),
            'payment_details' => $payment_details
        ]);
    }

}
