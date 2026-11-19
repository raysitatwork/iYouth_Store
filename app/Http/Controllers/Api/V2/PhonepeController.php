<?php

namespace App\Http\Controllers\Api\V2;

use App\Models\CombinedOrder;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Redirect;

class PhonepeController extends Controller
{
     public function pay( Request $request)
    {
        $phonepeVersion = get_setting('phonepe_version', '1');
        return $this->{"payByV$phonepeVersion"}($request);
    }



     public function payByV1($request) {   
        return response()->json(['result' => false, 'message' => translate('PhonePe V1 is deprecated, please use PhonePe V2')], 400);
    }

    public function phonepe_redirecturl(Request $request)
    {
        $payment_type = explode("-", $request['transactionId']);
        // auth()->login(User::findOrFail($payment_type[2]));
        // dd($payment_type[0], $payment_type[1], $request['merchantId'], $request['transactionId'], $request->all());

        if ($request['code'] == 'PAYMENT_SUCCESS') {
            return response()->json(['result' => true, 'message' => translate("Payment is successful")]);
        }
        return response()->json(['result' => false, 'message' => translate("Payment is failed")]);
    }

    public function phonepe_callbackUrl(Request $request)
    {
        $res = $request->all();
        $response = $res['response'];
        $decodded_response = json_decode(base64_decode($response));

        $payment_type = explode("-", $decodded_response->data->merchantTransactionId);
        $moid = $decodded_response->data->merchantTransactionId;
        $accessToken =   $decodded_response->data->accessToken;
        $statusData = $this->getPhonePeOrderStatus($moid, $accessToken);
        $decoded_data = $statusData->getData();
        $payment_details= $this->paymentDetails($decoded_data->data);
        $payment_type = explode("-", $moid);
        $amount = $decodded_response->data->amount;


        if ($decoded_data->data->state == 'COMPLETED') {
            if ($payment_type[0] == 'cart_payment') {
                checkout_done($payment_type[1], json_encode($payment_details));
            }
            elseif ($payment_type[0] == 'order_re_payment') {
                order_re_payment_done($payment_type[1], 'phonepe', json_encode($payment_details));
            }
            elseif ($payment_type[0] == 'wallet_payment') {
                wallet_payment_done($payment_type[2], $amount, 'phonepe', json_encode($payment_details));
            }
            elseif ($payment_type[0] == 'seller_package_payment') {
                seller_purchase_payment_done($payment_type[2], $payment_type[1], 'phonepe', json_encode($payment_details));
            }
            elseif ($payment_type[0] == 'customer_package_payment') {
                customer_purchase_payment_done($payment_type[2], $payment_type[1], 'phonepe', json_encode($payment_details));
            }
        }else {
            return response()->json(['result' => false, 'message' => translate('Payment failed')]);
        }

    }


    private function getPhonePeOrderStatus($moid, $accessToken)
    {
        $isSandbox = get_setting('phonepe_sandbox') == 1;
        $checkStatusUrl = $isSandbox
            ? "https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2/order/{$moid}/status"
            : "https://api.phonepe.com/apis/pg/checkout/v2/order/{$moid}/status";


        $url = $checkStatusUrl;
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'O-Bearer ' . $accessToken,
            ])->get($url);

            return response()->json([
                'status' => 'success',
                'data' => $response->json()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    function paymentDetails($data)
    {
        if (!isset($data->paymentDetails[0]) || !isset($data->paymentDetails[0]->splitInstruments[0])) {
            return null; 
        }

        $paymentDetail = $data->paymentDetails[0];
        $splitInstrument = $paymentDetail->splitInstruments[0];

        return [
            'orderId' => $data->orderId ?? null,
            'state' => $data->state ?? null,
            'amount' => $data->amount ?? null,
            'packageId' => $data->metaInfo->packageId ?? null,
            'userId' => $data->metaInfo->userId ?? null,
            'paymentType' => $data->metaInfo->paymentType ?? null,
            'paymentDetails' => [
                [
                    'paymentMode' => $paymentDetail->paymentMode ?? null,
                    'transactionId' => $paymentDetail->transactionId ?? null,
                    'amount' => $paymentDetail->amount ?? null,
                    'state' => $paymentDetail->state ?? null,
                    'paymentInstrument' => [
                        'type' => $splitInstrument->instrument->type ?? null,
                        'bankId' => $splitInstrument->instrument->bankId ?? null,
                    ]
                ]
            ]
        ];
    }


}
