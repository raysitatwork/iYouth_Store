<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class AamarpayController extends Controller
{
 


    function redirect_to_merchant($url)
    {
        if (get_setting('aamarpay_sandbox') == 1) {
            $base_url = 'https://sandbox.aamarpay.com/';
        } else {
            $base_url = 'https://secure.aamarpay.com/';
        }

?>
        <html xmlns="http://www.w3.org/1999/xhtml">

        <head>
            <script type="text/javascript">
                function closethisasap() {
                    document.forms["redirectpost"].submit();
                }
            </script>
        </head>

        <body onLoad="closethisasap();">

            <form name="redirectpost" method="post" action="<?php echo $base_url . $url; ?>"></form>

        </body>

        </html>
<?php
        exit;
    }

    public function success(Request $request)
    {
        $payment_type = $request->opt_a;

        if ($payment_type == 'cart_payment') {
            checkout_done($request->opt_b, json_encode($request->all()));
        }
        elseif ($payment_type == 'order_re_payment') {
            order_re_payment_done($request->opt_c, 'AmarPay', json_encode($request->all()));
        }
        elseif ($payment_type == 'wallet_payment') {
            wallet_payment_done($request->opt_d, $request->amount, 'AmarPay', json_encode($request->all()));
        }
        elseif ($payment_type == 'customer_package_payment') {
            customer_purchase_payment_done($request->opt_d, $request->opt_c, 'AmarPay', json_encode($request->all()));
        }
        elseif ($payment_type == 'seller_package_payment') {
            seller_purchase_payment_done($request->opt_d, $request->opt_c, 'AmarPay', json_encode($request->all()));
        }
        return response()->json(['result' => true, 'message' => translate("Payment is successful")]);
    }

    public function fail(Request $request)
    {
        return response()->json(['result' => false, 'message' => translate("Payment is failed")]);
    }
}
