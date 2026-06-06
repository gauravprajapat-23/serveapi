<x-mail::message>
# Payment Receipt

Dear {{ $customerName }},

Your payment has been received successfully.

---

**Booking Number:** {{ $bookingNumber }}
**Amount Paid:** ₹{{ $amount }}
**Payment Method:** {{ $paymentMethod }}
**Transaction ID:** {{ $transactionId }}
@if($gatewayName)
**Gateway:** {{ $gatewayName }}
@endif
**Paid At:** {{ $paidAt }}

---

Thank you for your payment!

<x-mail::button :url="url('/')">
View Booking
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
