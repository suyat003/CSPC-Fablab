{{-- OrderPriced's email: FabLab set the final price of an order the customer
     submitted for approval, and it waits for them to check out or decline. --}}
@extends('emails.layout')

@section('content')
    <p style="margin:0 0 16px;font-weight:bold;color:#0e2e45;font-size:16px;">Hello {{ $order->user->fullname }},</p>

    <table role="presentation" cellpadding="0" cellspacing="0" width="100%"
        style="background-color:#f7f9fb;border:1px solid #e3e7ec;border-radius:8px;margin:0 0 20px;">
        <tr>
            <td style="padding:16px 20px;">
                <div style="color:#6c757d;font-size:12px;letter-spacing:1px;">ORDER</div>
                <div style="color:#0e2e45;font-size:18px;font-weight:bold;">#{{ $order->order_number }}</div>
            </td>
            <td align="right" style="padding:16px 20px;">
                <span
                    style="display:inline-block;background-color:#ffc508;color:#0e2e45;font-size:12px;font-weight:bold;letter-spacing:1px;padding:6px 14px;border-radius:999px;">
                    READY FOR CHECKOUT
                </span>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 12px;">FabLab has reviewed your order and set the final price at
        <strong>&#8369;{{ number_format((float) $order->total_amount, 2) }}</strong>.
        @if ($order->priceWasAdjusted())
            Your estimate was &#8369;{{ number_format($order->estimatedTotal(), 2) }}; the final price is the one you pay.
        @endif
    </p>

    <p style="margin:0 0 12px;">To go ahead, open the order in My Orders and choose <strong>Check Out</strong>:
        pay at PAXS, or through a Purchase Request if an office is buying it. If you would rather not, choose
        <strong>Decline</strong> and nothing is charged.</p>

    @if ($order->checkout_deadline)
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%"
            style="background-color:#fff8e1;border-left:4px solid #ffc508;border-radius:4px;margin:0 0 16px;">
            <tr>
                <td style="padding:12px 16px;color:#5c4a03;">
                    Please check out by <strong>{{ $order->checkout_deadline->format('j M Y') }}</strong>. Your items
                    are held until then; after that the order is cancelled and they are released.
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:0 0 12px;">Thank you for choosing CSPC FabLab.</p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 8px;">
        <tr>
            <td style="background-color:#ffc508;border-radius:8px;">
                <a href="{{ route('customer.orders.index') . '#order-' . $order->order_id }}"
                    style="display:inline-block;padding:12px 24px;color:#0e2e45;font-size:14px;font-weight:bold;text-decoration:none;">
                    Check Out in My Orders
                </a>
            </td>
        </tr>
    </table>
@endsection
